<h1>Anmeldung über Drittanbieter</h1>

Benutzer können sich mit GitHub, Google, Microsoft, CaelLabID oder einem beliebigen Anbieter anmelden, der mit OAuth2 / OIDC kompatibel ist.

Anbieter werden in der Datenbank `identity_providers` gespeichert; `config/identity-providers.php` ist nur eine „Voreinstellung beim Anlegen“.

## Einen neuen anlegen

Admin-Bereich → „Anmeldemethoden“ → Hinzufügen:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

Die Bedeutung der Felder siehe [Einbindung eines externen Identitätsanbieters](integrate/oauth-provider.nomen).

**Die Callback-URL ist fest**: `https://deine-site/auth/<slug>/callback` – sie wird im Admin-Formular live angezeigt und mit einer Kopier-Schaltfläche versehen. Beim Eintragen in das Admin-Panel des Anbieters muss sie byteweise identisch sein.

## Protokolldetails

- Autorisierungs-Code-Verfahren, `state` gegen CSRF, **PKCE S256** (aktiviert, wenn der Anbieter es unterstützt).
- Ratenbegrenzung pro Anfragen-IP: `/auth/<slug>/redirect` 120-mal pro Minute.
- `type` ist `oauth2` oder `oidc`; `oidc` bezieht die Endpunkte aus dem Discovery-Dokument (falls vorhanden).
- `token_auth` ist `post` oder `basic` und bestimmt, wo die Zugangsdaten beim Token-Austausch abgelegt werden.

## Regeln für die Kontoverknüpfung

| Situation | Verhalten |
| --- | --- |
| Der Anbieter liefert eine **verifizierte** E-Mail und auf der Site existiert bereits ein Konto mit derselben E-Mail | Automatisch mit diesem Konto verknüpfen |
| E-Mail nicht verifiziert / keine E-Mail angegeben | Neues Konto erstellen (bei Namenskonflikten wird automatisch ein Suffix angehängt) |
| Dasselbe externe Konto meldet sich erneut an | Vorhandene Verknüpfung verwenden |

**`email_verified_field` leer zu lassen bedeutet, der vom Anbieter gelieferten E-Mail zu vertrauen**. Das ist ein Sicherheits-Kompromiss: Bei leerem Feld kann auch eine unverifizierte E-Mail mit einem bestehenden Konto zusammengeführt werden, was Identitätsdiebstahl ermöglichen könnte. Wenn der Anbieter ein Verifizierungskennzeichen liefert, sollte das Feld unbedingt ausgefüllt werden.

## Voreinstellungen

| Kennung | Typ | Standard-scope | Hinweise |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | Die E-Mail in den Nutzerdaten kann leer sein; dann wird zusätzlich `/user/emails` abgefragt |
| `google` | oidc | `openid profile email` | Prüft `email_verified` |
| `microsoft` | oidc | `openid profile email` | Verwendet `sub` als ID, nicht `id` |
| `caellabid` | oidc | `openid profile` | `avatar` ist ein site-relativer Pfad; der E-Mail-scope ist standardmäßig nicht aktiviert |

## Zusammenhang mit dem Hauptschalter der Anmeldemethoden

- „Anmeldung über Drittanbieter“ auf der Seite „Anmeldemethoden“ im Admin-Bereich ist der **Hauptschalter**; ist er ausgeschaltet, liefern alle `/auth/*` den Status 404.
- „Aktivieren“ bei einem einzelnen Anbieter steuert nur, ob der Button angezeigt wird und ob eine Autorisierung gestartet werden kann.
- Bei ausgeschaltetem Hauptschalter zählt die Verfügbarkeitsprüfung die Drittanbieter-Anmeldung nicht als verfügbare Methode.

## Fehlerbehebung

| Symptom | Ursache |
| --- | --- |
| 400 `invalid_client` | client\_id / secret falsch oder `token_auth` falsch ausgefüllt |
| Callback-Seite 500 | Feldzuordnung falsch oder Token-Austausch fehlgeschlagen; Logs prüfen |
| Nach der Anmeldung nicht mit bestehendem Konto zusammengeführt | Die E-Mail des Anbieters ist nicht verifiziert |
| Button wird nicht angezeigt | Anbieter nicht aktiviert oder Hauptschalter aus |
| Es wird ständig zur Anmeldeseite zurückgeleitet | `state` stimmt nicht überein (Cookies gelöscht? Cross-Domain?) |

## Checkliste

- [ ] Callback-URL byteweise in das Admin-Panel des Anbieters eingetragen
- [ ] `subject_field` ist ein stabiles Feld
- [ ] `email_verified_field` ausgefüllt (falls der Anbieter es liefert)
- [ ] E-Mail im scope angefordert
- [ ] Einmal vollständig mit einem neuen Konto angemeldet
