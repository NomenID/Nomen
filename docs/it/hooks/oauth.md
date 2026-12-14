# Hook: OAuth e OIDC

> Questa pagina è generata da `code-scripts/docgen.php`; dopo aver modificato il codice, basta rigenerarla: le modifiche manuali vengono sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata di `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Parametri | Quando |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Dopo l'emissione del codice di autorizzazione; `silent` indica che questa volta non è stata mostrata la pagina di conferma (già autorizzato, `prompt=none` o un plugin ha approvato il percorso rapido) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Nella fase di decisione della richiesta di autorizzazione; restituire una stringa non vuota = la richiesta riceve il codice direttamente senza conferma, e il callback include `spicallogin=<valore restituito>` (restituire `null` segue il flusso di conferma normale). Le applicazioni già autorizzate vengono reindirizzate direttamente; quelle non ancora autorizzate passano da una pagina intermedia (animazione del segno di spunta + invio automatico). È un hook di strategia di prodotto: se saltare o meno la conferma lo decide il plugin stesso |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Si attiva quando un plugin ha approvato l'accesso rapido ma l'applicazione non è ancora autorizzata e bisogna visualizzare la pagina intermedia; restituisce un percorso interno al sito (che inizia con /) come collegamento per sapere dove disattivare l'accesso rapido; se restituisce una stringa vuota non viene mostrato alcun collegamento (sono accettati solo percorsi interni al sito; gli indirizzi esterni vengono ignorati) |
| `oauth.scopes` | filter | scopes | Durante la lettura della tabella degli scope OAuth concedibili (pagina di autorizzazione, registrazione delle applicazioni, documento di discovery OIDC); i plugin aggiungono le proprie voci come «scope => descrizione», e i dati corrispondenti devono essere aggiunti da loro stessi in `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Dopo l'emissione dell'access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Dopo che l'endpoint di revoca ha terminato l'elaborazione |
| `oidc.claims` | filter | claims, user, scopes | Dopo l'assemblaggio dei claims dell'id_token; `/api/userinfo` non passa da questo hook |
| `userinfo.claims` | filter | claims, user, scopes | Dopo che `/api/userinfo` ha assemblato i claims |

## Punti di attivazione

### oauth.authorize.approved

- Tipo: run
- Parametri: userId, clientId, scope, silent
- Quando: Dopo l'emissione del codice di autorizzazione; `silent` indica che questa volta non è stata mostrata la pagina di conferma (già autorizzato, `prompt=none` o un plugin ha approvato il percorso rapido)
- Punti di attivazione:
  - `controllers/OAuthController.php` (run, 2 punti)

### oauth.authorize.quick

- Tipo: filter
- Parametri: null, userId, client, scopes
- Quando: Nella fase di decisione della richiesta di autorizzazione; restituire una stringa non vuota = la richiesta riceve il codice direttamente senza conferma, e il callback include `spicallogin=<valore restituito>` (restituire `null` segue il flusso di conferma normale). Le applicazioni già autorizzate vengono reindirizzate direttamente; quelle non ancora autorizzate passano da una pagina intermedia (animazione del segno di spunta + invio automatico). È un hook di strategia di prodotto: se saltare o meno la conferma lo decide il plugin stesso
- Punti di attivazione:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Tipo: filter
- Parametri: '', userId, client
- Quando: Si attiva quando un plugin ha approvato l'accesso rapido ma l'applicazione non è ancora autorizzata e bisogna visualizzare la pagina intermedia; restituisce un percorso interno al sito (che inizia con /) come collegamento per sapere dove disattivare l'accesso rapido; se restituisce una stringa vuota non viene mostrato alcun collegamento (sono accettati solo percorsi interni al sito; gli indirizzi esterni vengono ignorati)
- Punti di attivazione:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Tipo: filter
- Parametri: scopes
- Quando: Durante la lettura della tabella degli scope OAuth concedibili (pagina di autorizzazione, registrazione delle applicazioni, documento di discovery OIDC); i plugin aggiungono le proprie voci come «scope => descrizione», e i dati corrispondenti devono essere aggiunti da loro stessi in `userinfo.claims` / `oidc.claims`
- Punti di attivazione:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Tipo: run
- Parametri: userId, clientId, scopes, grantType
- Quando: Dopo l'emissione dell'access token (`authorization_code` / `refresh_token`)
- Punti di attivazione:
  - `controllers/OAuthController.php` (run, 2 punti)

### oauth.token.revoked

- Tipo: run
- Parametri: tokenTypeHint
- Quando: Dopo che l'endpoint di revoca ha terminato l'elaborazione
- Punti di attivazione:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Tipo: filter
- Parametri: claims, user, scopes
- Quando: Dopo l'assemblaggio dei claims dell'id_token; `/api/userinfo` non passa da questo hook
- Punti di attivazione:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Tipo: filter
- Parametri: claims, user, scopes
- Quando: Dopo che `/api/userinfo` ha assemblato i claims
- Punti di attivazione:
  - `controllers/ApiController.php` (filter)
