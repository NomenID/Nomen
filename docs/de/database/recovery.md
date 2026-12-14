# Datenbanktabellen: Kontowiederherstellung und Familie

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach einer Codeänderung einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `database/schema.sql` und `docs-internal/docmeta/tables.json`

## Kontowiederherstellung und Familie

### account_recovery_requests

Ticket für die Kontowiederherstellung. Die vom Benutzer ausgefüllten Angaben, die hochgeladenen Nachweise, das Prüfergebnis des Administrators und das einmalige Wiederherstellungstoken befinden sich alle hier.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `unid` | CHAR(26) | Nein | — | Öffentliche Kennung (26-stellige ULID; nur diese wird in der Oberfläche angezeigt) |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `username` | VARCHAR(64) | Nein | — | — |
| `account_email` | VARCHAR(255) | Ja | NULL | — |
| `birth_date_input` | DATE | Ja | NULL | — |
| `gender_input` | VARCHAR(32) | Ja | NULL | — |
| `birth_date_match` | TINYINT(1) | Ja | NULL | — |
| `gender_match` | TINYINT(1) | Ja | NULL | — |
| `description` | TEXT | Ja | — | — |
| `contact_email` | VARCHAR(255) | Nein | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | Nein | pending | Statuskennzeichen |
| `admin_note` | TEXT | Ja | — | — |
| `skip_extra_methods` | TINYINT(1) | Nein | 0 | — |
| `reviewed_by` | INT | Ja | NULL | — |
| `reviewed_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `recovery_token_hash` | CHAR(128) | Ja | NULL | — |
| `recovery_token_expires_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `recovery_token_used_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `completed_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `admin_email_notify_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `ip_address` | VARCHAR(45) | Ja | NULL | Client-IP |
| `user_agent` | VARCHAR(500) | Ja | NULL | Client-User-Agent |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellt am |

Indizes: eindeutig `uk_unid` (unid); Primärschlüssel `PRIMARY` (id); normal `idx_user` (user_id); normal `idx_status_created` (status, created_at); normal `idx_token` (recovery_token_hash)

### family_groups

Familiengruppen. Wird nur verwendet, wenn die optionale Funktion `guardians` aktiviert ist; ein minderjähriges Konto gehört zu genau einer Familiengruppe.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `unid` | CHAR(26) | Nein | — | Öffentliche Kennung (26-stellige ULID; nur diese wird in der Oberfläche angezeigt) |
| `status` | VARCHAR(16) | Nein | unclaimed | Statuskennzeichen |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellt am |
| `claimed_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zuletzt geändert am |

Indizes: eindeutig `uk_unid` (unid); Primärschlüssel `PRIMARY` (id)

### family_members

Familienmitglieder und Vormundschaftsverhältnisse. Erfasst, wer wessen Vormund ist, ob eine Einladung angenommen wurde und ob das Verhältnis beendet wurde.

| Spalte | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `group_id` | INT | Nein | — | — |
| `kind` | VARCHAR(8) | Nein | — | — |
| `user_id` | INT | Ja | NULL | Zugehöriges Konto (`users.id`) |
| `email` | VARCHAR(255) | Ja | NULL | — |
| `relationship` | VARCHAR(16) | Ja | NULL | — |
| `status` | VARCHAR(16) | Nein | — | Statuskennzeichen |
| `consent_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `release_requested_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `independent_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `independent_reason` | VARCHAR(16) | Ja | NULL | — |
| `left_at` | DATETIME | Ja | NULL | Zeitpunkt |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellt am |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zuletzt geändert am |

Indizes: Primärschlüssel `PRIMARY` (id); normal `idx_group` (group_id); normal `idx_user_kind` (user_id, kind); normal `idx_guardian_email` (email)
