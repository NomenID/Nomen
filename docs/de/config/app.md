# config/app.php

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach einer Codeänderung einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/app.php`

Hauptkonfiguration des Frameworks: Versionsnummer, Sicherheitsparameter, Sitzungslebensdauer, Ratenlimit-Schwellenwerte, Schalter für optionale Funktionen sowie Datenbank- und Redis-Verbindungen. Die meisten Schlüssel können durch `.env` oder die vom Installer erzeugte `config/installed.php` überschrieben werden; der „Standardwert“ in der Tabelle ist der Fallback, der verwendet wird, wenn keiner von beiden gesetzt ist.

Insgesamt 59 Einträge.

## Basics

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `name` | — | ← brand.name | Aus `name` in `config/brand.php` |
| `version` | — | 1.17.3 | Versionsnummer; der einzige Ort im gesamten Repository. Bei der Veröffentlichung hier ändern; das Paketierungsskript nimmt den Paketnamen daraus |
| `base_url` | — | ← brand.base_url | Aus `base_url` in `config/brand.php` |

## Security

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | WARNUNG: Der Pepper ist Teil jedes Passwort-Hashes. Nach dem Livegang darf er nie mehr geändert werden; eine Änderung macht jedes vorhandene Passwort unüberprüfbar, ohne Rollback. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Derzeit ungenutzt; für die zukünftige Verwendung vorgesehen. |
| `csrf_enabled` | — | true | Ob CSRF-Token geprüft werden. Normalerweise nicht ausschalten; ausgeschaltet haben alle Formulare keinen Cross-Site-Schutz |

## Session

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Cookie-Lebensdauer für abgemeldete Besucher: 2 Stunden |
| `session_name` | — | ← brand.session_name | Aus `session_name` in `config/brand.php` |
| `login_ttl` | — | 2592000 | Standardlebensdauer nach dem Anmelden: nach 30 Tagen Inaktivität erneut anmelden; jeder Besuch verlängert sie. |
| `login_max_ttl` | — | 7776000 | Harte Obergrenze ab dem Moment der Anmeldung: 90 Tage, danach ist eine neue Anmeldung erforderlich. |
| `login_captcha_threshold` | — | 5 | Login-Schutz: Login-Versuche pro IP pro Minute, ab denen ein Captcha verlangt wird |
| `login_ip_hard_limit` | — | 20 | Harte Obergrenze für Login-Versuche pro IP pro Minute; darüber wird abgelehnt |
| `two_factor_pending_ttl` | — | 600 | Lebensdauer einer ausstehenden Zweitfaktor-Sitzung (Sekunden) |
| `login_failed_method_ttl` | — | 900 | Wie lange die Anmeldeseite sich merkt, dass „diese Methode bereits versucht“ wurde (Sekunden); danach wird der Hinweis verworfen, sodass die Rückkehr am nächsten Tag nicht verwirrt. |
| `support_email` | — | ← brand.support_email | Öffentliche Kontaktadresse, die den Nutzern gezeigt wird; hier keine persönliche Admin-Mailbox verwenden. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Empfänger für „Neues Ticket“-Adminbenachrichtigungen: die eigene Mailbox des Admins, getrennt von support_email. Benachrichtigungen werden gemäß admin_notify_window unten gesammelt; nicht eine Mail pro Ticket. |
| `recovery_ctx_ttl` | — | 7200 | Lebensdauer des Kontokontexts der Kontowiederherstellung auf der Beschwerdeseite (Sekunden) |
| `recovery_submit_limit` | — | 5 | Beschwerde-Einsendungen pro IP |
| `recovery_submit_window` | — | 3600 | Fenster für die obige Begrenzung (Sekunden) |
| `recovery_token_ttl` | — | 604800 | Lebensdauer des Wiederherstellungs-Anmeldelinks (Sekunden) |
| `recovery_attach_max_bytes` | — | 1048576 | Limit pro Bildnachweis (1 MB; größere Dateien werden abgelehnt) |
| `recovery_attach_max_count` | — | 5 | Maximale Bildanzahl pro Beschwerde |
| `recovery_attach_tmp_ttl` | — | 7200 | Wie lange hochgeladene, noch nicht eingereichte Bilder aufbewahrt werden (Sekunden) |
| `recovery_upload_limit` | — | 40 | Uploads pro IP pro Stunde |
| `recovery_upload_window` | — | 3600 | Statistikfenster für das obige Upload-Limit (Sekunden) |
| `admin_notify_window` | — | 86400 | Drosselungsfenster für „Neues Ticket“-Adminbenachrichtigungen (Sekunden). Ein Fenster wird standortweit geteilt: Das erste Ticket in einem Fenster sendet sofort eine Zusammenfassungsmail; spätere Tickets im selben Fenster werden ohne Mail gespeichert und in das nächste Fenster aufgenommen. 86400 = höchstens eine Mail pro Tag (der gewünschte Standard); für schnellere Benachrichtigungen verkleinern. |

## OAuth

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Lebensdauer des Autorisierungscodes: 10 Minuten |
| `access_token_ttl` | — | 3600 | Lebensdauer des Zugriffstokens: 1 Stunde |
| `refresh_token_ttl` | — | 15552000 | Lebensdauer des Aktualisierungstokens: 180 Tage |
| `token_hash_algorithm` | — | sha512 | Hash-Algorithmus für Token (hält alte SHA-256-Einträge überprüfbar) |

## features

Optionale Funktionen: alle standardmäßig ausgeschaltet, sodass Sites nur das aktivieren, was sie brauchen. guardians — Familie und Minderjährigen-Beaufsichtigung (elterliche Zustimmung, Elternteil-E-Mail, Familienseite); country — bei der Registrierung nach Land/Region fragen (mit IP-Vorausfüllung). Der Schritt „Erweiterungen“ des Installers kann sie aktivieren; danach den Abschnitt features in config/installed.php bearbeiten oder die Umgebungsvariablen verwenden.

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `features.guardians` | — | aus (mit FEATURE_* oder `installed.php` aktivieren) | Familie und Minderjährigen-Beaufsichtigung: elterliche Zustimmung, Elternteil-E-Mail, Familienseite |
| `features.country` | — | aus (mit FEATURE_* oder `installed.php` aktivieren) | Bei der Registrierung Land / Region angeben lassen (mit IP-Vorausfüllung) |
| `features.botkeys` | — | aus (mit FEATURE_* oder `installed.php` aktivieren) | — |

## Sonstiges

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Sprach-Fallback, wenn abgemeldet und die Browsersprache zu nichts passt; der Schritt „Site“ des Installers setzt sie. |
| `language_allow_switch` | — | true | Wenn aus, verwendet die Site immer die Standardsprache: Sprachauswahl, ?lang= und die Einstellung pro Konto funktionieren nicht mehr. |

## Database

Der Treiber ist mysql / mariadb / sqlite; SQLite verwendet path, relativ zum Projektstamm; die anderen Felder werden ignoriert.

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; bei `sqlite` wird nur `path` beachtet |
| `db.host` | `DB_HOST` | 127.0.0.1 | MySQL-Hostname oder IP |
| `db.port` | `DB_PORT` | 3306 | MySQL-Port |
| `db.name` | `DB_NAME` | nomen | Datenbankname |
| `db.user` | `DB_USER` | nomen | Datenbankkonto. Jede Datenbank mit einem eigenen dedizierten Konto, nicht root verwenden |
| `db.pass` | `DB_PASS` | '' | Datenbankpasswort |
| `db.path` | `DB_PATH` | database/nomen.sqlite | SQLite-Dateipfad; relative Pfade werden ab dem Projektstamm berechnet |

## Redis

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Redis-Hostname oder IP |
| `redis.port` | `REDIS_PORT` | 6379 | Redis-Port |
| `redis.db` | `REDIS_DB` | 0 | Redis-Datenbanknummer; versetzen, wenn die Instanz mit anderen Programmen geteilt wird |
| `redis.password` | `REDIS_PASSWORD` | '' | Redis-Passwort; leer lassen, wenn kein Passwort gesetzt ist |

## Cache

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Limit des Dateicache-Verzeichnisses; älteste Einträge werden zuerst entfernt. 0 = unbegrenzt. |

## OAuth scopes

Verfügbare OAuth-Scopes

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `scopes.openid` | — | Basisprofil | Gibt nur `sub`, die Identitätskennung |
| `scopes.profile` | — | Benutzername, Anzeigename, Avatar | Anzeigename und Avatar |
| `scopes.email` | — | Verifizierte E-Mail | Verifizierte E-Mail |
| `scopes.gender` | — | Geschlecht | — |
| `scopes.birthdate` | — | Geburtsdatum | — |
| `scopes.bot.keys` | — | Bot-Schlüssel für dich erstellen und verwalten | — |

## scope_risks

Risikostufen der Autorisierungsseite (low / medium / high). Nicht aufgeführte Werte verwenden die Kern-Standardwerte (siehe OAuthClients): Identität niedrig, Kontakt- und Profildaten mittel, Aktionen im Namen des Nutzers hoch. Von Plugins ergänzte Scopes sind standardmäßig high.

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Sonstiges

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | Die RP-ID von WebAuthn; muss mit der Site in der Browser-Adressleiste übereinstimmen |
| `webauthn_rp_name` | — | ← brand.name | Site-Name, der im WebAuthn-Dialog angezeigt wird |
