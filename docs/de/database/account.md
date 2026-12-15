# Datenbanktabellen: Konten und Identität

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `database/schema.sql` und `docs-internal/docmeta/tables.json`

## Konten und Identität

### users

Haupttabelle der Konten. Eine Zeile pro Konto; Passwort-Hash, Status, Rolle und TOTP-Schalter stehen alle hier.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `unid` | CHAR(26) | Nein | — | Öffentliche Kennung (26-stellige ULID; nur diese wird in der UI gezeigt) |
| `oauth_id` | VARCHAR(100) | Ja | NULL | Externe ID aus früherem Third-Party-Login; spätere Integrationen laufen über `user_identities` |
| `username` | VARCHAR(32) | Nein | — | Login-Name, eindeutig; die UI zeigt bevorzugt `display_name` |
| `email` | VARCHAR(255) | Ja | NULL | Primäre E-Mail (alte Spalte; die eigentlichen Multi-E-Mail-Daten liegen in `user_emails`) |
| `country` | CHAR(2) | Ja | NULL | Länder-/Regionscode; wird nur erhoben, wenn die optionale Funktion `country` aktiviert ist |
| `birth_date` | DATE | Ja | NULL | Geburtsdatum; fließt in die Prüfung des Einwilligungsalters ein |
| `gender` | VARCHAR(30) | Ja | NULL | Geschlecht; die zulässigen Werte sind in `config/genders.php` festgelegt |
| `locale` | VARCHAR(16) | Ja | NULL | Sprachpräferenz des Kontos; hat Vorrang vor der Browsersprache |
| `skin` | VARCHAR(32) | Ja | NULL | Vom Konto gewähltes Skin; nicht eingeloggte Geräte verwenden das Site-Standard-Skin |
| `timezone` | VARCHAR(64) | Ja | NULL | Persönliche Zeitzone (IANA-Name); wenn leer, folgt sie der Site-Zeitzone aus `config/time.php` |
| `dashboard_order` | TEXT | Ja | — | — |
| `admin_columns` | TEXT | Ja | — | Spaltenpräferenz für die Benutzerliste im Adminbereich (JSON-Array); wird nur im Adminbereich gelesen, ohne Auswirkung auf das Frontend |
| `password_hash` | VARCHAR(255) | Nein | '' | Passwort-Hash (mit dem Pepper aus `config/app.php` gesalzen) |
| `display_name` | VARCHAR(64) | Ja | NULL | Anzeigename; wenn leer, fällt die UI auf den Benutzernamen zurück |
| `avatar` | VARCHAR(512) | Ja | NULL | Avatar-URL; hochgeladene liegen unter `public/assets/avatars/` |
| `bio` | TEXT | Ja | — | Profil-Bio |
| `email_verified` | TINYINT(1) | Nein | 0 | Ob die primäre E-Mail verifiziert ist; unverifizierte Konten werden bei `/activate` gestoppt |
| `email_send_disabled` | TINYINT(1) | Nein | 0 | — |
| `email_verify_token` | VARCHAR(64) | Ja | NULL | Registrierungs-Aktivierungstoken (einmalig) |
| `email_verify_token_expires_at` | DATETIME | Ja | NULL | Ablaufzeit des Aktivierungstokens |
| `email_verify_last_sent_at` | DATETIME | Ja | NULL | Zeitpunkt des letzten erneuten Sendens der Aktivierungsmail; dient der Drosselung |
| `pending_email` | VARCHAR(255) | Ja | NULL | Die neue Adresse, die beim E-Mail-Wechsel zwischengespeichert wird; erst nach Verifizierung in `user_emails` geschrieben |
| `pending_email_token` | VARCHAR(64) | Ja | NULL | Bestätigungstoken für den E-Mail-Wechsel |
| `pending_email_token_expires_at` | DATETIME | Ja | NULL | Ablaufzeit des Tokens für den E-Mail-Wechsel |
| `status` | TINYINT(1) | Nein | 1 | 1 aktiviert, 0 deaktiviert; deaktivierte Konten werden beim Login immer abgelehnt |
| `role` | ENUM('USER','ADMIN') | Nein | user | `user` oder `admin` |
| `created_by` | INT | Ja | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Nein | new_device | Zwei-Faktor-Richtlinie: `every_login` verlangt sie bei jedem Login, `new_device` nur auf neuen Geräten |
| `two_factor_disabled` | TINYINT(1) | Nein | 0 | — |
| `last_login_at` | DATETIME | Ja | NULL | Zeitpunkt des letzten Logins; wird nur bei erfolgreichem Login geschrieben |
| `last_login_ip` | VARCHAR(45) | Ja | NULL | IP des letzten Logins |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellt am |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zuletzt geändert |
| `password_reset_code` | VARCHAR(6) | Ja | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Ja | NULL | Zeit |

Indizes: eindeutig `uk_unid` (unid); Primärschlüssel `PRIMARY` (id); eindeutig `username` (username); eindeutig `email` (email); eindeutig `uk_oauth_id` (oauth_id); normal `idx_email` (email); normal `idx_username` (username); normal `idx_email_verify_token` (email_verify_token); normal `idx_pending_email_token` (pending_email_token); normal `idx_created_by` (created_by)

### user_activity

Letzte Aktivitätszeit und IP. Wird von eingeloggten Anfragen im Drosselungsintervall aus `config/activity.php` geschrieben; auch die Online-Liste im Adminbereich liest diese Tabelle und ändert `users.updated_at` nicht.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `last_active_at` | DATETIME | Nein | — | Zeit |
| `last_active_ip` | VARCHAR(45) | Ja | NULL | IP bei letzter Aktivität; wird nur auf der Admin-Detailseite gezeigt |

Indizes: Primärschlüssel `PRIMARY` (user_id); normal `idx_last_active` (last_active_at)

### user_emails

E-Mails eines Kontos. Ein Konto kann mehrere E-Mails haben, davon eine primäre; Login, Benachrichtigungen und Recovery prüfen alle den Verifizierungsstatus hier.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `email` | VARCHAR(255) | Nein | — | — |
| `is_primary` | TINYINT(1) | Nein | 0 | — |
| `verified` | TINYINT(1) | Nein | 0 | — |
| `verify_token` | VARCHAR(64) | Ja | NULL | — |
| `verify_token_expires_at` | DATETIME | Ja | NULL | Zeit |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellt am |
| `verified_at` | DATETIME | Ja | NULL | Zeit |
| `secondary_email` | VARCHAR(255) | Ja | — | — |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uniq_user_email` (user_id, email); eindeutig `uniq_secondary_email` (secondary_email); normal `idx_email` (email)

### pending_registrations

Registrierungen, die auf Aktivierung warten. Werden hier zwischengespeichert, nachdem das Registrierungsformular ausgefüllt, aber der Aktivierungslink noch nicht angeklickt wurde; nach Aktivierung oder Ablauf gelöscht.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | BIGINT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `email` | VARCHAR(255) | Nein | — | — |
| `username` | VARCHAR(32) | Nein | — | — |
| `password_hash` | VARCHAR(255) | Nein | — | Passwort-Hash (mit dem Pepper aus `config/app.php` gesalzen) |
| `country` | CHAR(2) | Ja | NULL | — |
| `birth_date` | DATE | Ja | NULL | — |
| `gender` | VARCHAR(30) | Ja | NULL | — |
| `is_under_16` | TINYINT(1) | Nein | 0 | — |
| `code_hash` | CHAR(128) | Nein | — | — |
| `attempts` | TINYINT | Nein | 0 | — |
| `last_sent_at` | DATETIME | Ja | NULL | Zeit |
| `expires_at` | DATETIME | Nein | — | Zeit |
| `ip_address` | VARCHAR(45) | Ja | NULL | Client-IP |
| `user_agent` | VARCHAR(500) | Ja | NULL | Client-User-Agent |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellt am |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zuletzt geändert |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uk_email` (email); normal `idx_expires` (expires_at)

### user_devices

Eingeloggte Geräte. Unterscheidung über `device_id`; IP und UA werden gespeichert, und ein nicht leeres `trusted_at` bedeutet, dass der Site-Admin oder der Benutzer diesem Gerät vertraut hat.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `device_id` | VARCHAR(64) | Nein | — | — |
| `device_name` | VARCHAR(200) | Nein | '' | — |
| `ip_address` | VARCHAR(45) | Nein | '' | Client-IP |
| `user_agent` | TEXT | Ja | — | Client-User-Agent |
| `first_seen_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Zeit |
| `last_seen_at` | TIMESTAMP | Ja | NULL | Zeit |
| `trusted_at` | TIMESTAMP | Ja | NULL | Zeit |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uk_device` (user_id, device_id)

### user_biometrics

WebAuthn-/Biometrie-Anmeldedaten. Der öffentliche Schlüssel wird hier gespeichert, der private Schlüssel bleibt auf dem Gerät des Benutzers; der Login führt eine Signaturprüfung durch.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | BIGINT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `credential_id` | TEXT | Nein | — | — |
| `public_key` | TEXT | Nein | — | — |
| `sign_count` | INT | Ja | 0 | — |
| `transports` | TEXT | Ja | — | — |
| `device_type` | VARCHAR(50) | Ja | NULL | — |
| `revoked` | TINYINT | Ja | 0 | — |
| `created_at` | DATETIME | Ja | CURRENT_TIMESTAMP | Erstellt am |

Indizes: Primärschlüssel `PRIMARY` (id); normal `idx_user_id` (user_id)

### user_totp_secrets

Schlüssel und Aktivierungsstatus der Zwei-Faktor-Verifizierung (TOTP). Die Schlüssel liegen in einer eigenen Tabelle; eine Zeile zu löschen entspricht dem Abstellen der Zwei-Faktor-Verifizierung dieses Kontos.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `secret` | VARCHAR(64) | Nein | — | — |
| `verified` | TINYINT(1) | Nein | 0 | — |
| `created_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Erstellt am |
| `updated_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Zuletzt geändert |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uk_user` (user_id)

### user_recovery_codes

Reserve-Wiederherstellungscodes. Jeder Code ist nur einmal nutzbar; nach der Nutzung wird die Zeit markiert, und wenn alle aufgebraucht sind, müssen neue generiert werden.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `code_hash` | VARCHAR(255) | Nein | — | — |
| `batch_id` | VARCHAR(32) | Nein | — | — |
| `used_at` | TIMESTAMP | Ja | NULL | Zeit |
| `created_at` | TIMESTAMP | Ja | CURRENT_TIMESTAMP | Erstellt am |

Indizes: Primärschlüssel `PRIMARY` (id); normal `idx_user` (user_id); normal `idx_user_used` (user_id, used_at); normal `idx_batch` (batch_id)

### user_temp_keys

Temporäre Schlüssel. Einmalige Anmeldedaten für Situationen, in denen die Passworteingabe unpraktisch ist; sie laufen ab und verlieren ihre Gültigkeit.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `key_hash` | VARCHAR(255) | Nein | — | — |
| `label` | VARCHAR(50) | Ja | NULL | — |
| `expires_at` | DATETIME | Nein | — | Zeit |
| `last_used_at` | DATETIME | Ja | NULL | Zeit |
| `created_at` | DATETIME | Ja | CURRENT_TIMESTAMP | Erstellt am |

Indizes: Primärschlüssel `PRIMARY` (id); normal `idx_user_temp_keys_user` (user_id); normal `idx_user_temp_keys_expires` (expires_at)

### user_groups

Zugehörigkeit von Benutzern zu Berechtigungsgruppen. Ein Benutzer kann gleichzeitig in mehreren Gruppen sein, Fähigkeiten werden vereinigt; implizite Gruppen (`*` / `user`) werden hier nicht eingetragen.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `user_id` | INT | Nein | — | Konto-ID, entspricht `users.id` |
| `grp` | VARCHAR(64) | Nein | — | Gruppenname. Gruppen und ihre Standard-Grants sind in `config/permissions.php` definiert |
| `granted_by` | INT | Nein | 0 | ID des Kontos, das den Grant vergeben hat; 0 bedeutet vom Installer oder der CLI geschrieben |
| `granted_at` | TIMESTAMP | Nein | CURRENT_TIMESTAMP | Vergabezeit |

Indizes: Primärschlüssel `PRIMARY` (user_id, grp); normal `idx_user_groups_grp` (grp)

### group_rules

Override-Regeln von der „Berechtigungen“-Seite im Adminbereich; sie haben Vorrang vor den Standardwerten in `config/permissions.php`, und das Löschen einer Zeile fällt auf die Konfiguration zurück.

> `allowed` = 0 ist eine explizite Ablehnung und schlägt die Erlaubnis jeder anderen Gruppe.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Nein | — | Gruppenname |
| `ability` | VARCHAR(128) | Nein | — | Fähigkeitsname, z. B. `users.manage`; Wildcards `*` und `users.*` werden ebenfalls unterstützt |
| `allowed` | TINYINT | Nein | 1 | 1 erlaubt, 0 abgelehnt |
| `updated_at` | TIMESTAMP | Nein | CURRENT_TIMESTAMP | Zuletzt geändert |

Indizes: Primärschlüssel `PRIMARY` (grp, ability)

### permission_groups

Im Admin-Bereich unter „Berechtigungen“ neu erstellte benutzerdefinierte Berechtigungsgruppen; eingebaute Gruppen werden weiterhin in `config/permissions.php` definiert.

> Mitgliedszuordnungen stehen in `user_groups`, Fähigkeitsregeln in `group_rules`; nur leere Gruppen können gelöscht werden.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Nein | — | Gruppenname, eindeutig; Kleinbuchstaben, Ziffern und Bindestriche |
| `label` | VARCHAR(191) | Nein | — | Im Admin-Bereich angezeigter Gruppenname |
| `created_by` | INT | Nein | 0 | Konto-ID des Erstellers |
| `created_at` | TIMESTAMP | Nein | CURRENT_TIMESTAMP | Erstellungszeitpunkt |

Indizes: Primärschlüssel `PRIMARY` (name)
