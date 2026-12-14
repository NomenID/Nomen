<h1>Il percorso di una richiesta</h1>

Dal momento in cui il visitatore clicca sul link fino a quando il browser riceve l'HTML, ci sono in mezzo una decina di passaggi fissi. Quando indaghi su «perché qui non ha effetto» o «perché sono stato rimandato a un'altra pagina», verificare in quest'ordine è più veloce che disseminare `var_dump` ovunque.

## Fasi

| # | Dove | Cosa fa |
| --- | --- | --- |
| 1 | nginx | I file statici vengono serviti direttamente; `try_files` affida le altre richieste a `public/index.php` |
| 2 | `public/index.php` | Controlla se è installato; se no, 302 a `/nomen-install/` |
| 3 | Idem | Carica `src/I18n.php`; la `t()` globale è definita qui |
| 4 | Idem | Emette gli header di risposta di sicurezza (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Legge i cookie, ripristina la sessione, decide se rinnovarla in base a `login_ttl` / `login_max_ttl` |
| 6 | `I18n::init()` | Determina la lingua: `?lang` \> preferenze account \> cookie \> browser \> predefinita del sito |
| 7 | `Plugins::boot()` | Legge `config/plugins.php`, valida `requires`, registra autoload / hook / pagine speciali / pagine admin / punti di aggancio, poi chiama il `boot` di ogni plugin |
| 8 | `Nav::add()` del core, ecc. | Registra la navigazione core e i menu admin |
| 9 | I due blocchi | Email non verificata → `/activate`; modalità di ripristino → `/recovery/secure` |
| 10 | `new Router()` | Le route dei plugin vengono inserite prima, quelle del core dopo (il core con lo stesso nome le sovrascrive); le route delle pagine admin dei plugin vengono prima del core |
| 11 | `Router::dispatch()` | Corrispondenza esatta → corrispondenza con parametri → se nessuna corrisponde, 404 |
| 12 | Controller | Interroga il database, valida il CSRF, prepara i dati |
| 13 | `Response::view()` | `Skins::template()` trova il template → lo renderizza in `$content` → `Skins::layoutFile()` trova il layout → output |
| 14 | `Url::filterHtml()` | Riscrive i link interni in modalità senza URL rewriting, poi li consegna al browser |

## I due blocchi (passo 9)

Questi due segmenti vengono eseguiti **prima** del routing, quindi anche le pagine dei plugin rientrano nel loro ambito.

**Blocco verifica email**: un account connesso che non ha ancora verificato nessun indirizzo di ricezione viene sempre rimandato con 302 a `/activate`, tranne le pagine del flusso di attivazione stesso. La whitelist è `/activate*`, `/logout`, `/settings/emails/verify*`.

Due eccezioni non vengono bloccate:

- `/nomen-api*`: l'API del sito decide i permessi da sola tramite token; se rimandata alla pagina di attivazione, non si può più accedere via programma.
- `/.well-known/openid-configuration` e `/oidc/*`: il documento di discovery e le chiavi pubbliche di OIDC devono restare raggiungibili in anonimo.

**Blocco modalità di ripristino**: quando un account entra nel flusso di ripristino di sicurezza, tutti i **GET di tipo pagina** vengono rispediti a `/recovery/secure`; passano solo `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`. POST / AJAX non vengono bloccati — l'azione di ripristino è essa stessa una POST; bloccarla renderebbe inutilizzabile l'interfaccia.

Per verificare questi due stati dal tuo plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Ordine delle route

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Le route dei plugin vengono registrate per prime, ma il core, registrandosi dopo, le sovrascrive con **percorsi esatti omonimi**. Quindi:

- un plugin non può sovrascrivere le voci core come `/login`, `/oauth/*` — è voluto;
- al contrario, un plugin potrebbe intercettare moltissimi indirizzi con una singola route wildcard molto ampia: non farlo.

## Rendering

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: skin corrente → skin predefinita → `templates/` del core.
1. Dopo `extract($data)` si fa `require` del template, bufferizzato in `$content`.
1. `Skins::layoutFile('default')`: skin corrente → **skin predefinita** (non c'è fallback del core, quindi la skin deve includere tre layout).
1. Il layout viene bufferizzato e stampato, e l'intero blocco passa da `Url::filterHtml()` — modifica i link interni solo in modalità senza URL rewriting.

`Response::viewPartial()` esegue il primo e il secondo passo, senza applicare il layout, e restituisce direttamente la stringa. Usalo quando il plugin compone frammenti per sé.

## In quale passo si trovano gli hook

| Hook | Momento |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | Nel controller, prima/dopo la modifica della sessione |
| `nav.items` | Quando il layout chiama `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | Durante il rendering del layout (chiamati dalla skin) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | Rendering della homepage |
| `admin.*` | Prima che `/api/admin/*` restituisca i dati |
| `meta.tags` | Quando i meta nell'head sono stati assemblati |

L'elenco completo è in [riferimento hook](../hooks/index.nomen).

## Ordine per la risoluzione dei problemi

Quando qualcosa non va, individua prima in quale passo è:

| Sintomo | Più probabile in quale passo |
| --- | --- |
| 302 continuo a `/activate` | Passo 9, blocco email |
| 302 continuo a `/recovery/secure` | Passo 9, modalità di ripristino |
| 404 ma l'indirizzo è giusto | Al passo 11 non corrisponde (route del plugin non registrata? URL rewriting non configurato?) |
| 500 e la pagina è solo testo puro | Fallback di `ErrorPage`, guarda il log degli errori |
| Gli stili non vengono caricati | Passo 1 (nginx blocca `/plugin-assets/`) o passo 13 (risorsa non registrata) |
| Tutti i link interni diventano `?page=` | La modalità senza URL rewriting è attiva, è normale |
