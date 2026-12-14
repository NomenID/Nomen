<h1>Hook</h1>

Gli hook sono aperture deliberate che il core mette a disposizione, in due varietà: `run` significa «è successo qualcosa — avvisa», `filter` significa «puoi ancora modificare questo valore».

**La decisione su chi passa — controllo password, verifica in due passaggi, revisione del recupero — spetta comunque al core**; un plugin non può far superare la verifica al posto dell'utente. Quando devi decidere «questo accesso va prima bloccato?» in base a IP, dispositivo o punteggio di rischio, usa `auth.login.pre` / `auth.register.pre`: possono solo consentire, rifiutare o richiedere un controllo umano aggiuntivo: non vedono mai la password e non possono aggirare il secondo fattore.

## Le due semantiche

|  | Il callback riceve | Il callback restituisce | Chi ne risente |
| --- | --- | --- | --- |
| `run` | Argomenti dell'evento | `null` / `true` continua, `false` interrompe | Solo i callback successivi |
| `filter` | Valore corrente + argomenti di contesto | `null` non modifica, qualsiasi altro valore sostituisce | Il risultato che riceve il core |

I callback di `run` **possono restituire solo `null`, `true` o `false`**. Qualsiasi altro valore — un array, una stringa — fa lanciare `UnexpectedValueException` e un 500 sull'intera richiesta: è la trappola in cui è più facile cadere, e una scrittura come `return $this->log(...)` è semplicemente sbagliata.

Gli eventi `run` sono interrompibili per impostazione predefinita (il primo callback che restituisce `false` ferma tutti quelli successivi). Negli eventi dichiarati `abortable: false`, restituire `false` lancia direttamente `RuntimeException`.

## Registrazione nel manifest

Tre forme; la priorità predefinita è 10, i numeri più piccoli girano per primi:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

Puoi anche registrare nel codice (dentro `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Se il manifest lo può esprimere, non scrivere codice: le registrazioni nel codice sono più difficili da trovare e per il debug devi controllare due punti.

## Rimuovere e sostituire i callback altrui

I plugin non devono modificare il codice degli altri; chi viene caricato dopo può rimuovere ciò che l'altro ha agganciato:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` riporta se è riuscito davvero a rimuovere. Contano anche i vecchi nomi registrati tramite alias (`Hooks::alias()`): non devi rimuovere in due punti.

Per sostituire un comportamento del core, aggancia la tua implementazione su `Hooks::EARLY` e poi `remove()` il callback del core. I callback del core hanno origine marcata come `core`; `php bin/nomen hooks` mostra chi c'è su ogni evento.

Costanti di priorità: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). I numeri funzionano comunque.

## Esaminare il contesto dentro un callback

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: quante volte l'evento è stato attivato nella richiesta corrente, inclusa l'esecuzione interrotta.
- `Hooks::doing($event)`: se sei dentro lo stack di callback di questo evento in questo momento (utile con l'attivazione annidata).
- `Hooks::current()`: il nome dell'evento attualmente in esecuzione; restituisce `null` fuori da un callback.

## all: un hook che vede ogni evento

Per il debug, il tracciamento o le metriche non devi agganciarti evento per evento:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Viene chiamato prima di ogni evento e riceve il nome dell'evento e l'array degli argomenti. **Il valore restituito viene sempre ignorato** e non può interrompere nulla — per cambiare i valori agganciati all'evento specifico. `all` stesso non attiva mai di nuovo `all`: non c'è ricorsione.

## Scrivere un filter

Il primo argomento è il valore corrente, gli argomenti successivi sono il contesto:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

Restituire `null` significa «non modificare». Se vuoi «lasciare che gli altri modifichino per primi e rifinire io per ultimo», imposta un `priority` più grande.

**Il valore restituito da un `filter` viene usato così com'è**: quando inserisci stringhe in hook come `meta.tags` o `layout.head`, devi fuggire tu stesso qualsiasi input utente al loro interno: `htmlspecialchars()`.

## Alcuni hook comuni

### `auth.notice` / `homepage.sections`: iniettare contenuti nella pagina

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` compare sotto l'intestazione delle pagine di accesso e di registrazione e ha effetto sia nella resa PHP sia in quella Vue: è il posto più comodo per «appendere un annuncio». `homepage.sections` è un array: restituisce un array di frammenti HTML che vengono aggiunti al corpo della homepage predefinita.

### `nav.items`: aggiungere link alla navigazione

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

Il layout PHP e la shell Vue condividono questo risultato: lo aggiungi una volta ed è presente in entrambi. `href` deve essere un indirizzo interno al sito o un URL assoluto completo.

### `user.registered` / `user.login.succeeded`: registrare la tua copia

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Per i callback di `run`, **nessun valore restituito** equivale a restituire `null`: non scrivere espressioni diverse da `return true;`.

### `meta.tags`: aggiungere meta tag

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Le chiavi che iniziano con `og:` vengono emesse come `property`, le altre come `name`. I valori vengono fuggiti una volta.

### `oauth.authorize.quick`: saltare la pagina di conferma

È un hook di policy di prodotto; il primo argomento che riceve è `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

La stringa restituita viene inviata al provider come parametro `spicallogin`, quindi non metterci informazioni dell'utente. La logica di decisione devi scriverla tu in modo chiaro; restituire `null` di default è la scelta più sicura.

Le app già autorizzate vengono reindirizzate direttamente (l'utente ha già cliccato su «consenti» in precedenza); quelle non ancora autorizzate mostrano prima una pagina intermedia (animazione di spunta) e poi inviano la richiesta automaticamente. La pagina intermedia non trasporta `spicallogin`, così il provider non mostra di nuovo un prompt.

### `oauth.authorize.quick.settings`: l'ingresso alle impostazioni dalla pagina intermedia

La pagina intermedia mostra la frase «puoi disattivare l'accesso rapido in qualsiasi momento nelle impostazioni»; questo hook decide dove punta il link:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Viene attivato solo quando `oauth.authorize.quick` ha approvato l'accesso rapido e la pagina intermedia deve essere resa. Il core non codifica l'indirizzo della pagina impostazioni di nessun plugin.

### `oauth.scopes`: il plugin aggiunge i propri scope

Restituisce la tabella completa «scope =\> descrizione nella pagina di autorizzazione». Il core include già `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; il plugin aggiunge semplicemente le proprie voci; la pagina di autorizzazione, la registrazione delle app e il documento di discovery OIDC le leggono tutte:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Lo scope stabilisce solo «cosa puoi ottenere»; i dati devi aggiungerli tu in `userinfo.claims` (`/api/userinfo`) o in `oidc.claims` (id\_token). Anche l'app deve spuntare questo scope in fase di registrazione, altrimenti verrà scartato nelle richieste di autorizzazione.

## Controllo rischi di accesso / registrazione: `auth.login.pre` / `auth.register.pre`

Questi due sono hook «che bloccano qualcosa» e restituiscono un array:

| Chiave | Descrizione |
| --- | --- |
| `decision` | `allow` (consenti), `block` (rifiuta), `challenge` (richiedi una verifica umana), `degraded` (il servizio da cui dipendi non è disponibile) |
| `message` | Il testo finale mostrato all'utente; se lasciato vuoto, il core usa il testo di riserva integrato |
| `payload` | Viene incluso solo nella risposta di errore AJAX, per il front-end (ad esempio per attivare una proof-of-work) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` copre password, codici di verifica via email e accesso di terze parti; `auth.register.pre` copre la pagina di registrazione del core e la prima creazione dell'account tramite terze parti. `context` fornisce `identifier`, `accounts` (solo `id` / `username` / `email`), `ip` e `user_agent` — **niente password**. Restituire `challenge` fa sì che al tentativo successivo questo client debba risolvere un captcha con immagini.

Quando il servizio di controllo del rischio stesso non è disponibile, scegli esplicitamente una strategia: restituisci `allow` (consenti) o `degraded` (rifiuta e indica che il servizio non è disponibile). Non lasciare che le eccezioni fuoriescano dall'hook: trasformerebbero l'accesso di tutti in un 500.

Per registrare i tentativi falliti e riportare i risultati del controllo rischi, usa `auth.login.failed` (`message, userId, context`). Per l'accesso riuscito usa `user.login.succeeded`; per la registrazione riuscita, `user.registered`.

`auth.page` (`page, context`) viene attivato prima della resa delle pagine di accesso / registrazione / chiave temporanea: adatto per impostare cookie di dispositivo o pre-inizializzare lo stato della sfida. Gira solo quando queste pagine vengono davvero rese, non a ogni richiesta.

## Intercettare i flussi di password / recupero: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Questi tre hook usano la stessa forma di decisione del controllo accessi, ma **non c'è `challenge`** — i flussi di password e recupero non hanno un ingresso per la verifica umana. `decision` può essere solo `allow` (consenti), `block` (interrompi questa operazione) o `degraded` (il servizio da cui dipendi non è disponibile); `message` è il testo finale e `payload` viene incluso solo nella risposta di errore AJAX.

`user.password.change.pre` viene attivato prima che la password venga salvata con il nuovo hash e copre quattro ingressi, distinguibili tramite `context.source`: `settings` (cambio password dalla pagina impostazioni), `recovery` (cambio password nel flusso di recupero), `email_code` (reset tramite codice via email), `admin` (reset da parte dell'amministratore, che fornisce anche `admin_id` / `admin_username`). `context.new_password` è la **nuova password in chiaro**: adatta a confronti con password deboli / database di password trapelate; il plugin deve fare attenzione a non scriverla nei log. Il core esegue prima i controlli di lunghezza, conferma della password e vecchia password; il plugin intercetta i casi «la validazione passa ma la policy non lo consente».

`recovery.submit.pre` viene attivato prima che la richiesta di recupero venga salvata nel database e venga inviata la notifica; `context` contiene `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` e `user_agent`. Se viene bloccata, si torna alla pagina di richiesta conservando i contenuti compilati e non viene creato nessun ticket.

`recovery.review.pre` viene attivato prima che l'amministratore approvi / rifiuti / rinvii il link di recupero; `context.action` è `approve` / `reject` / `resend`, e vengono forniti anche `request` (riga del ticket), `user` (riga dell'account), `admin_id`, `admin_username` e `note`. Adatto a policy del sito come «i ticket ad alto rischio richiedono una doppia revisione».

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## Verifica umana: `auth.human_check`

Se il sito vuole sostituire il captcha aritmetico del core con soluzioni come PoW o sfide di terze parti, usa questo filter:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: se questa volta serve un captcha; con `false` la pagina non mostra il campo di input.
- `verified`: il plugin ha già completato la verifica umana; con `true` il core non controlla più il captcha.
- `context.page` è `login` / `register`; `context.stage` è `render` (resa della pagina) / `verify` (all'invio).
- Il valore predefinito è il comportamento originale del core: per l'accesso dipende dalla frequenza per IP, per la registrazione è sempre richiesto. Un ritorno non-array o un'eccezione vengono trattati come il valore predefinito.

## SEO e header di risposta

### `meta.robots`: controllare noindex

Restituisce un array di direttive. Il layout dell'area di amministrazione è già `noindex, nofollow` di default; per le altre pagine puoi decidere in base al percorso:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

Le direttive vengono assemblate in `<meta name="robots" content="noindex, nofollow">`; un array vuoto significa che questa riga non viene emessa. Anche `meta.tags` può modificare `robots`, ma `meta.robots` è più esplicito: usalo quando decidi in base al percorso.

### `http.headers`: header di risposta come CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` è `view` / `json` / `redirect`. Un array di valori viene inviato come più header con lo stesso nome; i caratteri di nuova riga nel nome e nel valore degli header vengono rimossi.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): prima dell'output dell'intera pagina HTML; adatto a iniettare script di analytics o a modificare i link in modo uniforme.
- `robots.txt` (`body`): restituisce il corpo completo; puoi aggiungere direttive `Disallow`.
- `sitemap.xml` (`xml`): restituisce l'XML completo.

## Ciclo di vita della richiesta

Questi hook non riguardano funzioni specifiche: offrono punti di innesto sul**la richiesta stessa**:

| Hook | Tipo | Argomenti | Uso |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Prima del match del routing; restituire `false` indica che hai già emesso la risposta e non deve fare il match |
| `route.not_found` | run | `method, path` | Prima del 404 uniforme quando nessuna rotta corrisponde; restituire `false` indica che l'hai gestito tu |
| `api.request` | filter | `params` | Dopo l'unione dei parametri di `/nomen-api` e prima della validazione; puoi modificare i parametri |
| `api.response` | filter | `data` | Prima della codifica della risposta normale di `/nomen-api` |

`request.before` è adatto a pagine di manutenzione, blocchi per IP o redirect dell'intero sito; `route.not_found` è adatto a permalink personalizzati o redirect da vecchi indirizzi. Quando restituisci `false` in entrambi, **devi inviare tu la risposta** (`Response::redirect()` / `Response::view()` / `echo` vanno bene), altrimenti i visitatori vedranno un 200 vuoto.

## Notifiche di modifica dell'account

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) e `user.deleted` (`userId, username, email`) vengono attivati dopo il successo dell'azione corrispondente. `source` è `settings` / `recovery` / `email_code`: usalo quando devi distinguere la provenienza del cambio password. L'hook dell'avatar fornisce il nome del file, senza il prefisso `/assets/avatars/`. Questi hook girano dopo la scrittura nel database; quello per l'eliminazione dell'account gira prima.

## Gli hook del tuo plugin

Un plugin può anche aprire i propri hook, così altri plugin possono agganciarsi. Prima dichiarali in `plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

Un valore stringa è una semplice descrizione; un oggetto può includere `type` (`run` / `filter`), `args` e `since`.

Regole:

- Il nome dell'hook deve iniziare con lo slug del plugin seguito da un punto (`bookmarks.`); il core registra un log e salta i nomi non conformi.
- La dichiarazione è solo una registrazione; l'attivazione vera avviene comunque chiamando `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Puoi anche registrare nel codice dentro `boot`; l'effetto è lo stesso:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Gli altri plugin si sottoscrivono come per un hook normale, sia nel campo `hooks` del manifest sia in `boot`.
- `php bin/nomen hooks` elenca il catalogo degli hook del core (tipi e argomenti), i listener **a runtime**, quali hook dichiara il plugin e quali sono deprecati; `php bin/nomen hooks bookmarks.saved` mostra tipo, argomenti e listener di un singolo hook. Il catalogo del core viene fornito da `src/HookCatalog.php`; docgen lo genera da `hooks.json` e CI verifica che non sia obsoleto.

### Rinomina e deprecazione: `Hooks::alias()`

Quando devi cambiare il nome di un hook, non eliminare direttamente il vecchio nome: i plugin più vecchi fallirebbero in silenzio. Aggiungi un alias:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Funziona in entrambe le direzioni: attivando il nuovo nome i vecchi listener girano comunque, attivando il vecchio nome girano anche i nuovi; il primo uso del vecchio nome scrive un avviso di deprecazione in `error_log`. **Gli argomenti devono restare compatibili**: l'alias cambia solo il nome, non l'ordine o il significato degli argomenti.

## Tutti gli hook

L'elenco completo raggruppato per dominio (tipi, argomenti, tempistiche, file che li attivano) è in [Riferimento agli hook](../hooks/index.nomen). Quella è generata: quando un hook viene rimosso dal codice e la documentazione non lo segue, CI segnala un errore.

## Debug

Prima verifica che il plugin sia caricato:

```bash
php bin/nomen plugins list
```

Poi controlla che l'hook sia stato registrato. Il modo più rapido è scrivere temporaneamente nella prima riga del tuo callback:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` scrive nel log degli errori del server e non compare nella pagina. Ricorda di eliminarlo a debug finito.

Se un hook non ha effetto sulle pagine rese da Vue, distingui prima il percorso di resa: `auth.notice` segue entrambi i percorsi, mentre la serie `admin.*` tocca solo i dati restituiti da `/api/admin/*`; la cache della pagina o lo stato del front-end possono farti credere che non abbia avuto effetto.
