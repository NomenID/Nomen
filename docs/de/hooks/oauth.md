# Hook: OAuth und OIDC

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach einer Änderung am Code einfach neu generieren – manuelle Änderungen werden überschrieben.
>
> Quelle: `docs-internal/docmeta/hooks.json` und die `Hooks::filter` / `Hooks::emit`-Aufrufstellen im Code

## Hooks dieser Gruppe

| Hook | Typ | Parameter | Zeitpunkt |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Nach der Ausstellung des Autorisierungscodes; `silent` bedeutet, dass diesmal keine Bestätigungsseite durchlaufen wurde (bereits autorisiert, `prompt=none` oder ein Plugin hat den Schnellweg freigegeben) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | In der Entscheidungsphase der Autorisierungsanfrage; ein nicht-leerer Rückgabewert = die Anfrage erhält den Code direkt ohne Bestätigung, der Callback enthält `spicallogin=<Rückgabewert>` (Rückgabe von `null` durchläuft den normalen Bestätigungsprozess). Bereits autorisierte Anwendungen werden direkt umgeleitet; noch nicht autorisierte durchlaufen eine Zwischenseite (Häkchen-Animation + automatische Übermittlung). Dies ist ein Produktstrategie-Hook; ob die Bestätigung übersprungen wird, entscheidet das Plugin selbst |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Wird ausgelöst, wenn ein Plugin die Schnellanmeldung freigegeben hat, die Anwendung aber noch nicht autorisiert ist und die Zwischenseite gerendert werden soll; gibt einen Pfad innerhalb der Site (beginnend mit /) als Link dafür zurück, wo die Schnellanmeldung deaktiviert werden kann; bei leerer Rückgabe wird kein Link angezeigt (nur Pfade innerhalb der Site werden akzeptiert, externe Adressen werden ignoriert) |
| `oauth.scopes` | filter | scopes | Beim Lesen der Tabelle der gewährbaren OAuth-Scopes (Autorisierungsseite, Anwendungsregistrierung, OIDC-Discovery-Dokument); Plugins ergänzen ihre eigenen Einträge als "scope => Beschreibung"; die zugehörigen Daten müssen selbst in `userinfo.claims` / `oidc.claims` ergänzt werden |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Nach der Ausstellung des Access Tokens (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Nachdem der Widerrufs-Endpunkt fertig verarbeitet hat |
| `oidc.claims` | filter | claims, user, scopes | Nachdem die Claims des id_token zusammengestellt sind; `/api/userinfo` nutzt diesen Hook nicht |
| `userinfo.claims` | filter | claims, user, scopes | Nachdem `/api/userinfo` die Claims zusammengestellt hat |

## Auslösepunkte

### oauth.authorize.approved

- Typ: run
- Parameter: userId, clientId, scope, silent
- Zeitpunkt: Nach der Ausstellung des Autorisierungscodes; `silent` bedeutet, dass diesmal keine Bestätigungsseite durchlaufen wurde (bereits autorisiert, `prompt=none` oder ein Plugin hat den Schnellweg freigegeben)
- Auslösepunkte:
  - `controllers/OAuthController.php` (run, 2 Stellen)

### oauth.authorize.quick

- Typ: filter
- Parameter: null, userId, client, scopes
- Zeitpunkt: In der Entscheidungsphase der Autorisierungsanfrage; ein nicht-leerer Rückgabewert = die Anfrage erhält den Code direkt ohne Bestätigung, der Callback enthält `spicallogin=<Rückgabewert>` (Rückgabe von `null` durchläuft den normalen Bestätigungsprozess). Bereits autorisierte Anwendungen werden direkt umgeleitet; noch nicht autorisierte durchlaufen eine Zwischenseite (Häkchen-Animation + automatische Übermittlung). Dies ist ein Produktstrategie-Hook; ob die Bestätigung übersprungen wird, entscheidet das Plugin selbst
- Auslösepunkte:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Typ: filter
- Parameter: '', userId, client
- Zeitpunkt: Wird ausgelöst, wenn ein Plugin die Schnellanmeldung freigegeben hat, die Anwendung aber noch nicht autorisiert ist und die Zwischenseite gerendert werden soll; gibt einen Pfad innerhalb der Site (beginnend mit /) als Link dafür zurück, wo die Schnellanmeldung deaktiviert werden kann; bei leerer Rückgabe wird kein Link angezeigt (nur Pfade innerhalb der Site werden akzeptiert, externe Adressen werden ignoriert)
- Auslösepunkte:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Typ: filter
- Parameter: scopes
- Zeitpunkt: Beim Lesen der Tabelle der gewährbaren OAuth-Scopes (Autorisierungsseite, Anwendungsregistrierung, OIDC-Discovery-Dokument); Plugins ergänzen ihre eigenen Einträge als "scope => Beschreibung"; die zugehörigen Daten müssen selbst in `userinfo.claims` / `oidc.claims` ergänzt werden
- Auslösepunkte:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Typ: run
- Parameter: userId, clientId, scopes, grantType
- Zeitpunkt: Nach der Ausstellung des Access Tokens (`authorization_code` / `refresh_token`)
- Auslösepunkte:
  - `controllers/OAuthController.php` (run, 2 Stellen)

### oauth.token.revoked

- Typ: run
- Parameter: tokenTypeHint
- Zeitpunkt: Nachdem der Widerrufs-Endpunkt fertig verarbeitet hat
- Auslösepunkte:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Typ: filter
- Parameter: claims, user, scopes
- Zeitpunkt: Nachdem die Claims des id_token zusammengestellt sind; `/api/userinfo` nutzt diesen Hook nicht
- Auslösepunkte:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Typ: filter
- Parameter: claims, user, scopes
- Zeitpunkt: Nachdem `/api/userinfo` die Claims zusammengestellt hat
- Auslösepunkte:
  - `controllers/ApiController.php` (filter)
