# Hooks: OAuth en OIDC

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; regenereer na het wijzigen van code; handmatige wijzigingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de aanroepspunten `Hooks::filter` / `Hooks::emit` in de code

## Hooks in deze groep

| Hook | Type | Parameters | Moment |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Na het uitgeven van de autorisatiecode; `silent` betekent dat deze keer de bevestigingspagina niet is doorlopen (al geautoriseerd, `prompt=none` of de plugin heeft het snelle pad goedgekeurd) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Fase van het beoordelen van de autorisatieaanvraag; een niet-lege string retourneren = de aanvraag krijgt direct een code zonder bevestiging, met `spicallogin=<返回值>` in de callback (bij `null` wordt het normale bevestigingsproces gevolgd). Al geautoriseerde apps worden direct omgeleid; niet geautoriseerde apps doorlopen een tussenpagina (vinkje-animatie + automatische verzending). Dit is een productstrategie-hook; of de bevestiging wordt overgeslagen, bepaalt de plugin zelf |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Wordt getriggerd wanneer de plugin snelle login heeft goedgekeurd, maar de app nog niet is geautoriseerd en de tussenpagina moet worden gerenderd; retourneer een pad binnen de site (beginnend met /) als link naar «waar snelle login kan worden uitgeschakeld»; bij een lege string wordt geen link getoond (alleen paden binnen de site worden geaccepteerd; externe adressen worden geïgnoreerd) |
| `oauth.scopes` | filter | scopes | Bij het lezen van de tabel met verleenbare OAuth-scopes (autorisatiepagina, app-registratie, OIDC-discoverydocument); de plugin voegt eigen items toe in de vorm «scope => beschrijving», en de bijbehorende gegevens moeten zelf in `userinfo.claims` / `oidc.claims` worden toegevoegd |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Na het uitgeven van een access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Nadat het intrekken-endpoint klaar is met verwerken |
| `oidc.claims` | filter | claims, user, scopes | Nadat de claims van het id_token zijn samengesteld; `/api/userinfo` gebruikt deze hook niet |
| `userinfo.claims` | filter | claims, user, scopes | Nadat `/api/userinfo` de claims heeft samengesteld |

## Triggerpunten

### oauth.authorize.approved

- Type: run
- Parameters: userId, clientId, scope, silent
- Moment: Na het uitgeven van de autorisatiecode; `silent` betekent dat deze keer de bevestigingspagina niet is doorlopen (al geautoriseerd, `prompt=none` of de plugin heeft het snelle pad goedgekeurd)
- Triggerpunten:
  - `controllers/OAuthController.php` (run, 2 plaatsen)

### oauth.authorize.quick

- Type: filter
- Parameters: null, userId, client, scopes
- Moment: Fase van het beoordelen van de autorisatieaanvraag; een niet-lege string retourneren = de aanvraag krijgt direct een code zonder bevestiging, met `spicallogin=<返回值>` in de callback (bij `null` wordt het normale bevestigingsproces gevolgd). Al geautoriseerde apps worden direct omgeleid; niet geautoriseerde apps doorlopen een tussenpagina (vinkje-animatie + automatische verzending). Dit is een productstrategie-hook; of de bevestiging wordt overgeslagen, bepaalt de plugin zelf
- Triggerpunten:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Type: filter
- Parameters: '', userId, client
- Moment: Wordt getriggerd wanneer de plugin snelle login heeft goedgekeurd, maar de app nog niet is geautoriseerd en de tussenpagina moet worden gerenderd; retourneer een pad binnen de site (beginnend met /) als link naar «waar snelle login kan worden uitgeschakeld»; bij een lege string wordt geen link getoond (alleen paden binnen de site worden geaccepteerd; externe adressen worden geïgnoreerd)
- Triggerpunten:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Type: filter
- Parameters: scopes
- Moment: Bij het lezen van de tabel met verleenbare OAuth-scopes (autorisatiepagina, app-registratie, OIDC-discoverydocument); de plugin voegt eigen items toe in de vorm «scope => beschrijving», en de bijbehorende gegevens moeten zelf in `userinfo.claims` / `oidc.claims` worden toegevoegd
- Triggerpunten:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Type: run
- Parameters: userId, clientId, scopes, grantType
- Moment: Na het uitgeven van een access token (`authorization_code` / `refresh_token`)
- Triggerpunten:
  - `controllers/OAuthController.php` (run, 2 plaatsen)

### oauth.token.revoked

- Type: run
- Parameters: tokenTypeHint
- Moment: Nadat het intrekken-endpoint klaar is met verwerken
- Triggerpunten:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Type: filter
- Parameters: claims, user, scopes
- Moment: Nadat de claims van het id_token zijn samengesteld; `/api/userinfo` gebruikt deze hook niet
- Triggerpunten:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Type: filter
- Parameters: claims, user, scopes
- Moment: Nadat `/api/userinfo` de claims heeft samengesteld
- Triggerpunten:
  - `controllers/ApiController.php` (filter)
