# Hooks: Anmeldung und Konten

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Bearbeitungen werden überschrieben.
>
> Quelle: `docs-internal/docmeta/hooks.json` und die `Hooks::filter`- / `Hooks::emit`-Aufrufstellen im Code

## Hooks in dieser Gruppe

| Hook | Typ | Argumente | Zeitpunkt |
|---|---|---|---|
| `auth.human_check` | filter | check, context | Mensch-Verifizierung beim Rendern und Übermitteln der Anmelde- / Registrierungsseite; `check` ist `required` (ob ein CAPTCHA benötigt wird) / `verified` (ob es bereits bestanden wurde), `context` hat page (login / register), stage (render / verify), identifier, ip, user_agent. Plugins können das zentrale Rechen-CAPTCHA durch Verfahren wie PoW ersetzen: bei `verified=true` ist kein CAPTCHA mehr nötig, und bei `required=false` wird nicht einmal das Eingabefeld gezeigt |
| `auth.login.accounts` | filter | accounts, identifier | Nachdem die Anmeldung Kandidatenkonten ermittelt hat und vor der Prüfung von Passwort / CAPTCHA / temporärem Schlüssel; `accounts` enthält nur öffentliche Felder (id / username / display_name / email / avatar / status / role / E-Mail-Verifizierungs- und 2FA-Status / locale / skin / as_primary, password_hash wird absichtlich nicht geliefert). Plugins können Kandidaten anhand der ID entfernen oder neu anordnen; unbekannte IDs und doppelte IDs werden ignoriert, der Kern füllt die ursprünglichen Zeilen wieder auf |
| `auth.login.addresses` | filter | options, userId, context | Wenn bei der Anmeldung mit Benutzername der Benutzer aus mehreren gebundenen E-Mail-Adressen die Empfangsadresse wählen muss; `options` enthält nur id / maskierte Adresse / is_primary, `context` enthält is_ajax. Rückgabe eines Arrays ersetzt die Kandidatenliste |
| `auth.login.candidates` | filter | options, accounts, context | Wenn eine E-Mail mehrere Konten trifft und die Kandidaten für „Bitte Konto wählen“ gerendert werden; `options` sind die an das Frontend übergebenen id / username / display_name / avatar / as_primary, `accounts` sind die ursprünglichen Kandidaten (ohne Hashes), `context` enthält identifier / is_ajax. Rückgabe eines Arrays ersetzt die Kandidatenliste |
| `auth.login.failed` | run | message, userId, context | der vereinheitlichte Ausgang für fehlgeschlagene Anmeldungen (nachdem der Aktivitätslog-Eintrag geschrieben wurde); `context` trägt method, identifier, ip, is_ajax und zusätzlich decision, wenn eine Risikoprüfung den Versuch ablehnt |
| `auth.login.pre` | filter | screen, context | Credential-basierte Anmelde-Einstiegspunkte vor der Prüfung der Zugangsdaten / dem Aufbau der Sitzung (Passwort, E-Mail-Code, Drittanbieter-Anmeldung). `screen` ist `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` hat method, identifier, accounts (nur id / username / email), ip, user_agent, is_ajax. `challenge` lässt den nächsten Versuch ein Bild-CAPTCHA verlangen; Plugins sehen das Passwort nie und können den Nutzer nicht ohne Verifizierung durchlassen |
| `auth.notice` | filter | html | unterhalb des Kopfbereichs der Anmelde- / Registrierungsseite; der Rückgabewert wird unverändert ausgegeben und gilt für beide Render-Pfade, PHP und Vue |
| `auth.page` | run | page, context | bevor die Anmelde- / Registrierungs- / Temporärschlüssel-Seite rendert; `page` ist `login` / `register` / `fast-pass`, Plugins können in diesem Schritt Geräte-Cookies setzen oder den Challenge-Zustand voreinstellen |
| `auth.register.pre` | filter | screen, context | bevor die zentrale Registrierungsseite und die Drittanbieter-Kontoerstellung in die Datenbank schreiben; `screen` hat dieselbe Form wie `auth.login.pre`, `context` hat username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | nachdem das Profilbild geändert und in die Datenbank geschrieben wurde; keiner der beiden Dateinamen trägt das Präfix `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Vor dem Schreiben des Aktivitätsprotokolls und dem Löschen der Daten bei der Kontolöschung (Admin-Löschung, sudo `user delete`, Selbstlöschung nicht aktivierter Konten laufen alle hier durch); `screen` hat dieselbe Form wie die Sicherheits-Hooks für Passwort / Wiederherstellung (allow / block / degraded, bei block dient message als Fehlergrund), `context` enthält user_id, username, email, actor_id, actor_username, source (admin / self). block bricht die Löschung ab |
| `user.deleted` | run | userId, username, email | bevor ein unverifiziertes Konto aus der Datenbank gelöscht wird; erhält die vor dem Löschen aufgenommene Momentaufnahme |
| `user.email.changed` | run | userId, oldEmail, newEmail | nachdem die Umstellung der primären E-Mail erfolgreich war |
| `user.login.succeeded` | run | userId, username | nachdem die Sitzung aufgebaut wurde |
| `user.logout` | run | userId, username | bevor die Sitzung gelöscht wird |
| `user.password.change.pre` | filter | screen, context | bevor der neue Passwort-Hash geschrieben wird (Änderung über die Einstellungsseite, Änderung im Recovery-Ablauf, E-Mail-Code-Reset, Admin-Reset). `screen` ist `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` hat user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (das neue Passwort im Klartext), ip, user_agent, plus admin_id / admin_username bei einem Admin-Reset. block bricht das Schreiben ab und gibt eine Fehlerantwort zurück |
| `user.password.changed` | run | userId, source | nachdem der neue Passwort-Hash geschrieben wurde; `source` ist `settings` (Änderung über die Einstellungsseite) / `recovery` (Recovery-Ablauf) / `email_code` (E-Mail-Code-Reset) |
| `user.profile.changed` | run | userId, profile, before | nachdem das Profil (Anzeigename / Bio) gespeichert wurde; `profile` ist der neue Wert, `before` der alte |
| `user.registered` | run | userId, username, email (kann null sein) | nach einer erfolgreichen Registrierung und der Synchronisierung des E-Mail-Datensatzes |

## Aufrufstellen

### auth.human_check

- Typ: filter
- Argumente: check, context
- Zeitpunkt: Mensch-Verifizierung beim Rendern und Übermitteln der Anmelde- / Registrierungsseite; `check` ist `required` (ob ein CAPTCHA benötigt wird) / `verified` (ob es bereits bestanden wurde), `context` hat page (login / register), stage (render / verify), identifier, ip, user_agent. Plugins können das zentrale Rechen-CAPTCHA durch Verfahren wie PoW ersetzen: bei `verified=true` ist kein CAPTCHA mehr nötig, und bei `required=false` wird nicht einmal das Eingabefeld gezeigt
- Aufrufstellen:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Typ: filter
- Argumente: accounts, identifier
- Zeitpunkt: Nachdem die Anmeldung Kandidatenkonten ermittelt hat und vor der Prüfung von Passwort / CAPTCHA / temporärem Schlüssel; `accounts` enthält nur öffentliche Felder (id / username / display_name / email / avatar / status / role / E-Mail-Verifizierungs- und 2FA-Status / locale / skin / as_primary, password_hash wird absichtlich nicht geliefert). Plugins können Kandidaten anhand der ID entfernen oder neu anordnen; unbekannte IDs und doppelte IDs werden ignoriert, der Kern füllt die ursprünglichen Zeilen wieder auf
- Aufrufstellen:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Typ: filter
- Argumente: options, userId, context
- Zeitpunkt: Wenn bei der Anmeldung mit Benutzername der Benutzer aus mehreren gebundenen E-Mail-Adressen die Empfangsadresse wählen muss; `options` enthält nur id / maskierte Adresse / is_primary, `context` enthält is_ajax. Rückgabe eines Arrays ersetzt die Kandidatenliste
- Aufrufstellen:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Typ: filter
- Argumente: options, accounts, context
- Zeitpunkt: Wenn eine E-Mail mehrere Konten trifft und die Kandidaten für „Bitte Konto wählen“ gerendert werden; `options` sind die an das Frontend übergebenen id / username / display_name / avatar / as_primary, `accounts` sind die ursprünglichen Kandidaten (ohne Hashes), `context` enthält identifier / is_ajax. Rückgabe eines Arrays ersetzt die Kandidatenliste
- Aufrufstellen:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Typ: run
- Argumente: message, userId, context
- Zeitpunkt: der vereinheitlichte Ausgang für fehlgeschlagene Anmeldungen (nachdem der Aktivitätslog-Eintrag geschrieben wurde); `context` trägt method, identifier, ip, is_ajax und zusätzlich decision, wenn eine Risikoprüfung den Versuch ablehnt
- Aufrufstellen:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Typ: filter
- Argumente: screen, context
- Zeitpunkt: Credential-basierte Anmelde-Einstiegspunkte vor der Prüfung der Zugangsdaten / dem Aufbau der Sitzung (Passwort, E-Mail-Code, Drittanbieter-Anmeldung). `screen` ist `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` hat method, identifier, accounts (nur id / username / email), ip, user_agent, is_ajax. `challenge` lässt den nächsten Versuch ein Bild-CAPTCHA verlangen; Plugins sehen das Passwort nie und können den Nutzer nicht ohne Verifizierung durchlassen
- Aufrufstellen:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Typ: filter
- Argumente: html
- Zeitpunkt: unterhalb des Kopfbereichs der Anmelde- / Registrierungsseite; der Rückgabewert wird unverändert ausgegeben und gilt für beide Render-Pfade, PHP und Vue
- Aufrufstellen:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Typ: run
- Argumente: page, context
- Zeitpunkt: bevor die Anmelde- / Registrierungs- / Temporärschlüssel-Seite rendert; `page` ist `login` / `register` / `fast-pass`, Plugins können in diesem Schritt Geräte-Cookies setzen oder den Challenge-Zustand voreinstellen
- Aufrufstellen:
  - `controllers/AuthController.php` (run, 3 Stellen)

### auth.register.pre

- Typ: filter
- Argumente: screen, context
- Zeitpunkt: bevor die zentrale Registrierungsseite und die Drittanbieter-Kontoerstellung in die Datenbank schreiben; `screen` hat dieselbe Form wie `auth.login.pre`, `context` hat username, email, ip, user_agent, data
- Aufrufstellen:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Typ: run
- Argumente: userId, oldAvatar, newAvatar
- Zeitpunkt: nachdem das Profilbild geändert und in die Datenbank geschrieben wurde; keiner der beiden Dateinamen trägt das Präfix `/assets/avatars/`
- Aufrufstellen:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Typ: filter
- Argumente: screen, context
- Zeitpunkt: Vor dem Schreiben des Aktivitätsprotokolls und dem Löschen der Daten bei der Kontolöschung (Admin-Löschung, sudo `user delete`, Selbstlöschung nicht aktivierter Konten laufen alle hier durch); `screen` hat dieselbe Form wie die Sicherheits-Hooks für Passwort / Wiederherstellung (allow / block / degraded, bei block dient message als Fehlergrund), `context` enthält user_id, username, email, actor_id, actor_username, source (admin / self). block bricht die Löschung ab
- Aufrufstellen:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Typ: run
- Argumente: userId, username, email
- Zeitpunkt: bevor ein unverifiziertes Konto aus der Datenbank gelöscht wird; erhält die vor dem Löschen aufgenommene Momentaufnahme
- Aufrufstellen:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Typ: run
- Argumente: userId, oldEmail, newEmail
- Zeitpunkt: nachdem die Umstellung der primären E-Mail erfolgreich war
- Aufrufstellen:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Typ: run
- Argumente: userId, username
- Zeitpunkt: nachdem die Sitzung aufgebaut wurde
- Aufrufstellen:
  - `controllers/AuthController.php` (run)

### user.logout

- Typ: run
- Argumente: userId, username
- Zeitpunkt: bevor die Sitzung gelöscht wird
- Aufrufstellen:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Typ: filter
- Argumente: screen, context
- Zeitpunkt: bevor der neue Passwort-Hash geschrieben wird (Änderung über die Einstellungsseite, Änderung im Recovery-Ablauf, E-Mail-Code-Reset, Admin-Reset). `screen` ist `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` hat user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (das neue Passwort im Klartext), ip, user_agent, plus admin_id / admin_username bei einem Admin-Reset. block bricht das Schreiben ab und gibt eine Fehlerantwort zurück
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 Stellen)

### user.password.changed

- Typ: run
- Argumente: userId, source
- Zeitpunkt: nachdem der neue Passwort-Hash geschrieben wurde; `source` ist `settings` (Änderung über die Einstellungsseite) / `recovery` (Recovery-Ablauf) / `email_code` (E-Mail-Code-Reset)
- Aufrufstellen:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 Stellen)

### user.profile.changed

- Typ: run
- Argumente: userId, profile, before
- Zeitpunkt: nachdem das Profil (Anzeigename / Bio) gespeichert wurde; `profile` ist der neue Wert, `before` der alte
- Aufrufstellen:
  - `controllers/DashboardController.php` (run)

### user.registered

- Typ: run
- Argumente: userId, username, email (kann null sein)
- Zeitpunkt: nach einer erfolgreichen Registrierung und der Synchronisierung des E-Mail-Datensatzes
- Aufrufstellen:
  - `controllers/AuthController.php` (run, 2 Stellen)
  - `controllers/IdentityController.php` (run)
