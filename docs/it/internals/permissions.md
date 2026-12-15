<h1>Modello delle autorizzazioni</h1>

In Nomen, «chi può fare cosa» è un sistema di **gruppi + capacità**: la verifica chiede solo la capacità, non il ruolo. Chi confonde le due cose crede facilmente che «accedere basti per vedere» o che «le pagine di amministrazione siano alla portata di qualsiasi plugin».

Da ciascuno dei tre sistemi di riferimento un punto: la verifica delle capacità da WordPress (`current_user_can`), l'accumulo dei gruppi da MediaWiki (`$wgGroupPermissions`) e la dichiarazione dei plugin da Flarum (l'estensione registra da sé il proprio ability).

## Struttura a tre livelli

| Livello | Dove vive | Chi lo modifica |
| --- | --- | --- |
| Capacità ability | registrata nel codice, es. `users.manage` | il nucleo e i plugin |
| Gruppo group | I gruppi predefiniti sono dichiarati in `config/permissions.php`, i gruppi creati nel pannello sono salvati in `permission_groups`; le sovrascritture delle regole si scrivono nella tabella `group_rules` | Amministratore del sito |
| Gruppi dell'utente | tabella `user_groups` | pagina dei dettagli utente nel pannello / CLI |

Un utente può stare in più gruppi contemporaneamente; le capacità si uniscono. I gruppi predefiniti sono in `config/permissions.php`:

- `*`: gruppo implicito, tutti i richiedenti (anche non autenticati). Non mettere qui capacità sensibili.
- `user`: gruppo implicito; qualsiasi account autenticato in stato normale ne fa parte automaticamente.
- `administrator`: gli amministratori, per impostazione predefinita `*` (tutte le capacità, incluse quelle che i plugin registreranno in futuro).

`users.role` esiste ancora, ma solo come istantanea di compatibilità: la verifica si basa sui gruppi; `role = 'admin'` su un database vecchio senza migrazioni equivale all'appartenenza al gruppo `administrator`. `user:promote` / `user:demote` e «Concedi amministratore» nel pannello modificano entrambi i lati insieme.

## Verifica

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // una qualsiasi delle capacità è sufficiente
```

Le regole, in ordine:

1. Si uniscono tutti i gruppi dell'utente; **se un qualsiasi gruppo nega esplicitamente la capacità, si rifiuta**; altrimenti si passa se un qualsiasi gruppo la consente.
1. Nessun gruppo menziona questa capacità → rifiuto predefinito.
1. Le capacità con checker registrato, superata la verifica dei gruppi, passano anche dal checker («questo record è mio?»).
1. L'hook di filtro `gate.check` dà ai plugin un ultimo voto.

Il risultato della verifica è memorizzato nella cache per richiesta, non nella sessione: **modificare gruppi o regole ha effetto immediato sulla sessione corrente**, senza un nuovo accesso.

## Visualizzazione e privacy

Anche la visualizzazione è un permesso; lettura e scrittura sono separate:

| Capacità | Cosa si vede / cosa si può fare |
| --- | --- |
| `users.view` | Elenco utenti e dati di base |
| `users.view.private` | Email, data di nascita, paese/area, sesso, IP di accesso / attività, nonché metodi di accesso, app autorizzate, registri di recupero, relazioni familiari |
| `users.manage` | Creazione account, attivazione/disattivazione, reimpostazione password, interruttore di consegna, criteri di autenticazione a due fattori |
| `users.groups` | Modificare i gruppi dell'utente e lo stato di administrator |
| `permissions.manage` | Vedere e modificare la griglia dei permessi e i gruppi personalizzati |

L'elenco e i dettagli utente richiedono uno tra `users.view`, `users.manage` o `users.groups`; senza `users.view.private` il server elimina direttamente i campi privati e anche la ricerca per email non è disponibile. I log richiedono comunque `logs.view` a parte; nella pagina di panoramica log, utenti online, integrità del sito, Redis e schede statistiche sono mostrati in base alle rispettive capacità.

## Middleware delle rotte

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Le rotte senza middleware sono pubbliche e accessibili in forma anonima. Un nome di middleware scritto male produce un 500, senza consentire l'accesso per impostazione predefinita. `can:pages.view|pages.manage` significa che basta che una delle capacità sia soddisfatta.

Le API del pannello di amministrazione sono divise per capacità: elenco e dettagli utente richiedono `users.view`, `users.manage` o `users.groups`; la pagina log richiede `logs.view`; la pagina impostazioni richiede `settings.manage`; la pagina permessi richiede `permissions.manage`… la shell `/admin` richiede solo `admin.access`. Il gruppo `administrator` è `*`, quindi gli amministratori vedono le stesse cose di prima.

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
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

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
Gate::can('pages.edit', $page)
```

Questa colonna appare automaticamente nella pagina «Autorizzazioni» del pannello; l'amministratore del sito la concede al gruppo che preferisce, e quel gruppo può usarla — **il plugin non deve modificare il nucleo né aggiungere un interruttore nel pannello**.

I plugin devono comunque verificare da sé la titolarità delle proprie risorse. `Gate` risponde «posso toccare questo tipo di cose?», non «questo record è tuo?» — la seconda cosa o tramite un checker, o nella query con `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Il modo più comune per superare le autorizzazioni** è prendere l'id e poi cancellare senza verificare la titolarità. Il punto chiave del codice sopra è la riga `$row['user_id'] !== $userId`.

Punti di ingresso per collegare un plugin al sistema dei permessi:

- Nelle pagine di amministrazione scrivi `ability` (nel manifest `adminPages.<slug>.ability` o `Admin::page()['ability']`); menu, rotte degli endpoint e controller vengono bloccati tutti da questo.
- Nelle pagine speciali `access` può essere `can:bookmarks.manage` (o `can:a|b`), senza dover scrivere controlli di accesso e amministrazione.
- Nel codice usa `Gate::canAny()` / `Gate::userCanAny()` per valutare “una qualsiasi capacità”, e `Permissions::canManageTarget()` / `canGrantGroup()` per valutare i limiti dell'operazione.
- L'hook di filtro `gate.groups` aggiunge o rimuove gruppi all'utente prima della valutazione (mappatura SSO, directory esterna); `permissions.changed` scatta dopo modifiche a regole, ruoli, gruppi personalizzati e appartenenze, per svuotare la cache o sincronizzare sistemi esterni.
- Gruppi personalizzati e regole possono usare gli endpoint di amministrazione oppure chiamare `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (passando l'id dell'operatore corrente; la convalida è la stessa del pannello).

## Ruoli predefiniti

L'amministratore del sito non deve spuntare le capacità una a una. La sezione `roles` di `config/permissions.php` dà un nome alle combinazioni comuni (es. `moderator` = gestire utenti + esaminare i recuperi + vedere i log); nella pagina «Autorizzazioni» del pannello si sceglie gruppo + ruolo e si applica con un clic.

Applicare scrive le capacità del ruolo una a una come regole allow del gruppo, **solo aggiunte, mai rimozioni** — dopo si può ancora modificare una singola voce. Passa dalla stessa verifica della griglia: i gruppi impliciti e il gruppo superadmin non si applicano, le capacità protette richiedono ancora sudo per essere concesse. Modificare la definizione di un ruolo incide solo sulle applicazioni successive, non torna a modificare i gruppi già applicati.

## Gruppi personalizzati

Nella pagina “Permessi” del pannello si possono creare, rinominare ed eliminare gruppi personalizzati (salvati in `permission_groups`); i gruppi predefiniti restano definiti nella configurazione. Si possono eliminare solo i gruppi vuoti; i gruppi predefiniti e `superadmin` non si possono eliminare; le regole si scrivono come sempre in `group_rules`.

## Limiti di delega

Un amministratore non è automaticamente un gestore dei permessi; ogni azione deve soddisfare insieme capacità e ambito:

- Modificare la griglia dei permessi richiede `permissions.manage`. Si possono concedere solo capacità già possedute (i wildcard vengono espansi nelle capacità registrate attuali e controllati una per una) e non si possono modificare regole di gruppi con capacità superiori alle proprie; le capacità protette riconoscono comunque solo `sudo.access`.
- Modificare i gruppi richiede `users.groups`. Puoi aggiungere solo gruppi che riesci a coprire, non puoi modificare account con capacità superiori alle tue (tranne il superamministratore), non puoi modificare i tuoi gruppi e l'ultimo root non può essere revocato.
- L'account di destinazione di una modifica (reimpostazione password, criteri di autenticazione a due fattori, disattivazione ecc.) non può avere permessi superiori all'operatore; eliminare un amministratore richiede comunque `users.delete.any`.

## Cosa vede l'utente

In «Impostazioni → Cosa posso fare», l'utente vede l'elenco delle capacità che ottiene in base ai gruppi e sa cosa può fare il suo account su questo sito. Le capacità con verifica di titolarità sono marcate «solo il tuo contenuto» senza aprire i dettagli della verifica; le capacità protette non vengono mostrate.

## Riga di comando

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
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
- [ ] Gli endpoint per vedere i campi privati richiedono separatamente `users.view.private`, non vale “chi entra nel pannello può vedere”
- [ ] Le operazioni di concessione verificano se l'operatore ha questa capacità e se l'account di destinazione è superiore al suo, non si limitano a guardare menu o nomi di ruolo
- [ ] Le nuove funzionalità dei plugin registrano capacità, invece di lasciare che le configuri l'amministratore del sito
- [ ] L'accesso non autorizzato a una risorsa privata restituisce 404, non 403
