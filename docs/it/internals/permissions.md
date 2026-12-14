<h1>Modello delle autorizzazioni</h1>

In Nomen, «chi può fare cosa» è un sistema di **gruppi + capacità**: la verifica chiede solo la capacità, non il ruolo. Chi confonde le due cose crede facilmente che «accedere basti per vedere» o che «le pagine di amministrazione siano alla portata di qualsiasi plugin».

Da ciascuno dei tre sistemi di riferimento un punto: la verifica delle capacità da WordPress (`current_user_can`), l'accumulo dei gruppi da MediaWiki (`$wgGroupPermissions`) e la dichiarazione dei plugin da Flarum (l'estensione registra da sé il proprio ability).

## Struttura a tre livelli

| Livello | Dove vive | Chi lo modifica |
| --- | --- | --- |
| Capacità ability | registrata nel codice, es. `users.manage` | il nucleo e i plugin |
| Gruppo group | dichiarato in `config/permissions.php`; le regole del pannello sovrascrivono la tabella `group_rules` | l'amministratore del sito |
| Gruppi dell'utente | tabella `user_groups` | pagina dei dettagli utente nel pannello / CLI |

Un utente può stare in più gruppi contemporaneamente; le capacità si uniscono. I gruppi predefiniti sono in `config/permissions.php`:

- `*`: gruppo implicito, tutti i richiedenti (anche non autenticati). Non mettere qui capacità sensibili.
- `user`: gruppo implicito; qualsiasi account autenticato in stato normale ne fa parte automaticamente.
- `administrator`: gli amministratori, per impostazione predefinita `*` (tutte le capacità, incluse quelle che i plugin registreranno in futuro).

`users.role` esiste ancora, ma solo come istantanea di compatibilità: la verifica si basa sui gruppi; `role = 'admin'` su un database vecchio senza migrazioni equivale all'appartenenza al gruppo `administrator`. `user:promote` / `user:demote` e «Concedi amministratore» nel pannello modificano entrambi i lati insieme.

## Verifica

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
```

Le regole, in ordine:

1. Si uniscono tutti i gruppi dell'utente; **se un qualsiasi gruppo nega esplicitamente la capacità, si rifiuta**; altrimenti si passa se un qualsiasi gruppo la consente.
1. Nessun gruppo menziona questa capacità → rifiuto predefinito.
1. Le capacità con checker registrato, superata la verifica dei gruppi, passano anche dal checker («questo record è mio?»).
1. L'hook di filtro `gate.check` dà ai plugin un ultimo voto.

Il risultato della verifica è memorizzato nella cache per richiesta, non nella sessione: **modificare gruppi o regole ha effetto immediato sulla sessione corrente**, senza un nuovo accesso.

## Middleware delle rotte

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

Le rotte senza middleware sono pubbliche, accessibili in forma anonima. Un nome di middleware sbagliato produce un 500, mai un passaggio predefinito.

Gli endpoint del pannello sono separati per capacità: la pagina utenti richiede `users.manage`, la pagina log `logs.view`, la pagina impostazioni `settings.manage`… l'involucro `/admin` richiede solo `admin.access`. Il gruppo `administrator` è `*`, quindi gli amministratori vedono le stesse cose di prima.

## API del sito

Il terzo parametro di `Api::action/list/meta/prop`:

| access | chi |
| --- | --- |
| `public` | leggibile in forma anonima |
| `admin` | `admin.access`: sessione di amministratore, o token OAuth Bearer di un **amministratore** |
| nome di capacità, es. `users.manage` | l'utente della sessione o del token possiede quella capacità |

Un nome di access sbagliato produce un 500, mai un passaggio predefinito.

## Scope OAuth / OIDC

| scope | cosa concede |
| --- | --- |
| `openid` | `sub` (identificativo a livello di applicazione) |
| `profile` | nickname, avatar |
| `email` | e-mail verificata |

**Lo scope è per l'applicazione, non un'autorizzazione visibile all'utente**; è una dimensione ortogonale a questo sistema di capacità. Nella pagina di conferma l'utente vede esattamente queste voci; cose come «l'utente può cambiare la password?» non sono di competenza dello scope.

Il `sub` è generato per applicazione (`user_app_subjects`), quindi lo stesso utente è un'identità diversa in applicazioni diverse — le applicazioni non possono usarlo per collegare account tra loro.

## Plugin: dichiara le capacità, non giudicare tu gli amministratori

I plugin registrano le proprie capacità (chiamato in `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Per «operare solo sul proprio contenuto» usa il `Permissions::owns()` già pronto, senza scrivere tu una closure. Confronta l'autore della risorsa per campo e può far passare anche chi ha il diritto di gestione:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Se il secondo parametro contiene un nome di capacità di gestione, chi la possiede può modificare anche i contenuti altrui; se è vuoto, solo l'autore stesso. `owns()` accetta sia array sia oggetti.

Poi:

```php
Gate::can('pages.edit', $page)   // false：不是作者
```

Questa colonna appare automaticamente nella pagina «Autorizzazioni» del pannello; l'amministratore del sito la concede al gruppo che preferisce, e quel gruppo può usarla — **il plugin non deve modificare il nucleo né aggiungere un interruttore nel pannello**.

I plugin devono comunque verificare da sé la titolarità delle proprie risorse. `Gate` risponde «posso toccare questo tipo di cose?», non «questo record è tuo?» — la seconda cosa o tramite un checker, o nella query con `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Il modo più comune per superare le autorizzazioni** è prendere l'id e poi cancellare senza verificare la titolarità. Il punto chiave del codice sopra è la riga `$row['user_id'] !== $userId`.

## Ruoli predefiniti

L'amministratore del sito non deve spuntare le capacità una a una. La sezione `roles` di `config/permissions.php` dà un nome alle combinazioni comuni (es. `moderator` = gestire utenti + esaminare i recuperi + vedere i log); nella pagina «Autorizzazioni» del pannello si sceglie gruppo + ruolo e si applica con un clic.

Applicare scrive le capacità del ruolo una a una come regole allow del gruppo, **solo aggiunte, mai rimozioni** — dopo si può ancora modificare una singola voce. Passa dalla stessa verifica della griglia: i gruppi impliciti e il gruppo superadmin non si applicano, le capacità protette richiedono ancora sudo per essere concesse. Modificare la definizione di un ruolo incide solo sulle applicazioni successive, non torna a modificare i gruppi già applicati.

## Cosa vede l'utente

In «Impostazioni → Cosa posso fare», l'utente vede l'elenco delle capacità che ottiene in base ai gruppi e sa cosa può fare il suo account su questo sito. Le capacità con verifica di titolarità sono marcate «solo il tuo contenuto» senza aprire i dettagli della verifica; le capacità protette non vengono mostrate.

## Riga di comando

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
```

La griglia nel pannello permette di rendere il gruppo `administrator` privo di qualsiasi permesso — è la libertà dell'amministratore del sito. Se davvero ti chiudi fuori, salvati con l'ultimo comando.

## Famiglie e minori

Attivando la funzionalità `guardians` si aggiunge un livello di **relazioni**, che non è una capacità:

- Gli account dei minori appartengono a un gruppo familiare; i tutori possono vedere parte delle informazioni del bambino e dare il consenso per suo conto.
- Quando l'account del bambino non ha una propria e-mail di verifica, la conferma del genitore (`consent_at`) vale anche come superamento del cancello di verifica.
- Queste relazioni vivono in `family_members`; `FamilyHelper` contiene funzioni di controllo pronte.

Per ciò che in un plugin deve essere «visibile solo ai tutori», usa `FamilyHelper`; non scrivere SQL tuo per determinare le relazioni.

## Cosa non è

- **Gli hook non sono autorizzazioni**. Un hook `run` che restituisce `false` può interrompere i callback successivi, ma non serve a decidere «se questa persona può accedere».
- **Gli skin non sono autorizzazioni**. Lo skin decide solo l'aspetto; i dati nel template li fornisce il controller; uno skin può nascondere un pulsante, ma non l'endpoint.
- **Nascondere un menu non è un'autorizzazione**. `menu => false` lo esclude solo dalla barra laterale; l'indirizzo resta accessibile; per bloccarlo serve middleware o `access`.
- **`users.role` non è una fonte di autorizzazioni**. È un'istantanea di compatibilità; la verifica guarda i gruppi; quando i due non coincidono, prevale l'unione di gruppi e `role`.

## Elenco di controllo

- [ ] Ogni rotta che modifica dati ha `auth` (o qualcosa di più severo)
- [ ] Ogni POST chiama `Csrf::verify()`
- [ ] Ogni recupero di dati per id verifica la titolarità
- [ ] Gli endpoint di gestione usano middleware (`can:xxx` / `admin`), non un `if (!isAdmin()) return 404;` scritto a mano dentro le funzioni
- [ ] Le nuove funzionalità dei plugin registrano capacità, invece di lasciare che le configuri l'amministratore del sito
- [ ] L'accesso non autorizzato a una risorsa privata restituisce 404, non 403
