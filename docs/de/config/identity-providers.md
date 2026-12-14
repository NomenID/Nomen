# config/identity-providers.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen einfach neu generieren – manuelle Änderungen werden überschrieben.
>
> Quelle: `config/identity-providers.php`

Voreinstellungen für die Anmeldung über Drittanbieter. Jedes Feld kann im Adminbereich im Abschnitt „Anmeldemethoden“ überschrieben werden; diese Tabelle enthält nur die Anfangswerte beim Anlegen eines neuen Anbieters. Die Feldnamen entsprechen den JSON-Schlüsseln, die das userinfo des jeweiligen Anbieters zurückgibt.

Insgesamt 56 Einträge.

## github

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | Icon-URL auf dem Button; bei leerem Wert wird der erste Buchstabe verwendet |
| `github.name` | — | GitHub | Anzeigename |
| `github.type` | — | oauth2 | Protokolltyp; derzeit nur `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL der Autorisierungsseite; dorthin wird der Browser umgeleitet |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL zum Austauschen des Tokens |
| `github.userinfo_url` | — | https://api.github.com/user | URL zum Abrufen der Nutzerdaten |
| `github.emails_url` | — | https://api.github.com/user/emails | URL zum Abrufen der E-Mail-Liste; bei leerem Wert wird nicht abgefragt |
| `github.scopes` | — | read:user user:email | Angeforderte Scopes, durch Leerzeichen getrennt |
| `github.subject_field` | — | id | Feld in den Nutzerdaten, das als eindeutige ID verwendet wird |
| `github.email_field` | — | email | E-Mail-Feld |
| `github.name_field` | — | name | Feld für den Anzeigenamen |
| `github.avatar_field` | — | avatar_url | Avatar-Feld |
| `github.email_verified_field` | — | '' | Feld für „E-Mail verifiziert?“; bei leerem Wert wird die vom Anbieter zurückgegebene E-Mail als vertrauenswürdig behandelt |
| `github.token_auth` | — | post | Wo die Anmeldedaten beim Token-Austausch platziert werden: `post` im Formular, `basic` im Authorization-Header |

## google

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | Icon-URL auf dem Button; bei leerem Wert wird der erste Buchstabe verwendet |
| `google.name` | — | Google | Anzeigename |
| `google.type` | — | oidc | Protokolltyp; derzeit nur `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL der Autorisierungsseite; dorthin wird der Browser umgeleitet |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL zum Austauschen des Tokens |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL zum Abrufen der Nutzerdaten |
| `google.emails_url` | — | '' | URL zum Abrufen der E-Mail-Liste; bei leerem Wert wird nicht abgefragt |
| `google.scopes` | — | openid profile email | Angeforderte Scopes, durch Leerzeichen getrennt |
| `google.subject_field` | — | sub | Feld in den Nutzerdaten, das als eindeutige ID verwendet wird |
| `google.email_field` | — | email | E-Mail-Feld |
| `google.name_field` | — | name | Feld für den Anzeigenamen |
| `google.avatar_field` | — | picture | Avatar-Feld |
| `google.email_verified_field` | — | email_verified | Feld für „E-Mail verifiziert?“; bei leerem Wert wird die vom Anbieter zurückgegebene E-Mail als vertrauenswürdig behandelt |
| `google.token_auth` | — | post | Wo die Anmeldedaten beim Token-Austausch platziert werden: `post` im Formular, `basic` im Authorization-Header |

## microsoft

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | Icon-URL auf dem Button; bei leerem Wert wird der erste Buchstabe verwendet |
| `microsoft.name` | — | Microsoft | Anzeigename |
| `microsoft.type` | — | oidc | Protokolltyp; derzeit nur `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL der Autorisierungsseite; dorthin wird der Browser umgeleitet |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL zum Austauschen des Tokens |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL zum Abrufen der Nutzerdaten |
| `microsoft.emails_url` | — | '' | URL zum Abrufen der E-Mail-Liste; bei leerem Wert wird nicht abgefragt |
| `microsoft.scopes` | — | openid profile email | Angeforderte Scopes, durch Leerzeichen getrennt |
| `microsoft.subject_field` | — | sub | Feld in den Nutzerdaten, das als eindeutige ID verwendet wird |
| `microsoft.email_field` | — | email | E-Mail-Feld |
| `microsoft.name_field` | — | name | Feld für den Anzeigenamen |
| `microsoft.avatar_field` | — | picture | Avatar-Feld |
| `microsoft.email_verified_field` | — | '' | Feld für „E-Mail verifiziert?“; bei leerem Wert wird die vom Anbieter zurückgegebene E-Mail als vertrauenswürdig behandelt |
| `microsoft.token_auth` | — | post | Wo die Anmeldedaten beim Token-Austausch platziert werden: `post` im Formular, `basic` im Authorization-Header |

## caellabid

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | Icon-URL auf dem Button; bei leerem Wert wird der erste Buchstabe verwendet |
| `caellabid.name` | — | CaelLabID | Anzeigename |
| `caellabid.type` | — | oidc | Protokolltyp; derzeit nur `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL der Autorisierungsseite; dorthin wird der Browser umgeleitet |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL zum Austauschen des Tokens |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL zum Abrufen der Nutzerdaten |
| `caellabid.emails_url` | — | '' | URL zum Abrufen der E-Mail-Liste; bei leerem Wert wird nicht abgefragt |
| `caellabid.scopes` | — | openid profile | Angeforderte Scopes, durch Leerzeichen getrennt |
| `caellabid.subject_field` | — | sub | Feld in den Nutzerdaten, das als eindeutige ID verwendet wird |
| `caellabid.email_field` | — | email | E-Mail-Feld |
| `caellabid.name_field` | — | display_name | Feld für den Anzeigenamen |
| `caellabid.avatar_field` | — | avatar | Avatar-Feld |
| `caellabid.email_verified_field` | — | '' | Feld für „E-Mail verifiziert?“; bei leerem Wert wird die vom Anbieter zurückgegebene E-Mail als vertrauenswürdig behandelt |
| `caellabid.token_auth` | — | post | Wo die Anmeldedaten beim Token-Austausch platziert werden: `post` im Formular, `basic` im Authorization-Header |
