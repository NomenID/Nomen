# Datentabelle: Bot-Schlüssel

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Änderungen am Code einfach neu generieren – manuelle Änderungen werden überschrieben.
>
> Quelle: `database/schema.sql` und `docs-internal/docmeta/tables.json`

## Bot-Schlüssel

### bot_keys

Die Haupttabelle von BotKey. Sie speichert nur den SHA-256-Hash des ursprünglichen Schlüssels; Plattform, Scopes, Ressourcen-Whitelist und Ablaufzeit stehen alle hier. Ein einzelner Schlüssel kann mehrere Plattformen gleichzeitig abdecken.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `key_uid` | CHAR(26) | Nein | — | Öffentliche Kennung (26-stellige ULID), die in Adressen und Logs verwendet wird; gibt den Hash nie preis |
| `token_hash` | VARCHAR(128) | Nein | — | SHA-256-Hash des ursprünglichen Schlüssels; der Klartext wird nur einmal bei der Erstellung zurückgegeben |
| `token_prefix` | VARCHAR(16) | Nein | — | Schlüsselpräfix zum Identifizieren des Schlüssels auf Seiten; nicht Teil der Validierung |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `name` | VARCHAR(80) | Nein | — | — |
| `audience` | VARCHAR(32) | Nein | — | Hauptplattform (bei mehreren wird die erste genommen); die vollständige Liste siehe die Schlüssel von scopes |
| `scopes` | TEXT | Nein | — | JSON-Zuordnung Plattform → Scope-Liste, z. B. `{"local":["site.apps.read","own"]}`; alte Daten sind ein Scope-Array, das beim Lesen anhand von audience umgerechnet wird |
| `resources` | TEXT | Ja | NULL | Nach Plattform gruppierte Ressourcen-Whitelist (JSON, z. B. `{"space":{"sites":["my-site"]}}`); alte Daten sind `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Nein | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Ja | NULL | Von welcher OAuth-Anwendung ausgestellt; wenn nicht leer, kann dieser Schlüssel nur auf dieser Plattform bleiben |
| `expires_at` | DATETIME | Nein | — | Zeit |
| `last_used_at` | DATETIME | Ja | NULL | Zeit |
| `last_ip` | VARCHAR(45) | Ja | NULL | — |
| `revoked_at` | DATETIME | Ja | NULL | Zeit |
| `revoked_reason` | VARCHAR(16) | Ja | NULL | `manual` = manuell widerrufen, `expired` = bei Ablauf automatisch widerrufen |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeit |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zeitpunkt der letzten Änderung |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uk_bot_keys_uid` (key_uid); eindeutig `uk_bot_keys_hash` (token_hash); normal `idx_bot_keys_user` (user_id); normal `idx_bot_keys_expires` (expires_at)

### bot_approvals

Approval-Ereignisse von BotKey dieser Site. Payload und Hash werden bei der Erstellung festgelegt; nach der Freigabe wird genau dieser Stand ausgeführt.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | INT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `approval_uid` | CHAR(26) | Nein | — | — |
| `key_id` | INT | Nein | — | — |
| `key_uid` | CHAR(26) | Nein | — | — |
| `user_id` | INT | Nein | — | Zugehöriges Konto (`users.id`) |
| `audience` | VARCHAR(32) | Nein | — | — |
| `scope` | VARCHAR(96) | Nein | — | — |
| `action` | VARCHAR(64) | Nein | — | — |
| `summary` | TEXT | Nein | — | — |
| `payload` | TEXT | Nein | — | — |
| `payload_hash` | CHAR(64) | Nein | — | SHA-256 aus Aktion plus Eingabeinhalt; sowohl Freigabe als auch Ausführung berufen sich darauf |
| `status` | VARCHAR(16) | Nein | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Ja | NULL | — |
| `user_agent` | VARCHAR(255) | Ja | NULL | Client-UA |
| `expires_at` | DATETIME | Nein | — | Zeit |
| `decided_at` | DATETIME | Ja | NULL | Zeit |
| `decided_ip` | VARCHAR(45) | Ja | NULL | — |
| `executed_at` | DATETIME | Ja | NULL | Zeit |
| `result` | MEDIUMTEXT | Ja | NULL | — |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeit |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uk_bot_approvals_uid` (approval_uid); normal `idx_bot_approvals_key` (key_id); normal `idx_bot_approvals_user_status` (user_id, status); normal `idx_bot_approvals_hash` (payload_hash); normal `idx_bot_approvals_expires` (expires_at)

### bot_events

Leichtgewichtiges Ereignislog von BotKey. Zeichnet Schlüsselaufrufe, Approvals, Ausführungsergebnisse und Quell-IPs auf; der ursprüngliche Schlüssel wird nie in der Datenbank gespeichert.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | BIGINT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `key_id` | INT | Ja | NULL | — |
| `key_uid` | CHAR(26) | Ja | NULL | — |
| `user_id` | INT | Ja | NULL | Zugehöriges Konto (`users.id`) |
| `audience` | VARCHAR(32) | Nein | '' | — |
| `scope` | VARCHAR(96) | Nein | '' | — |
| `action` | VARCHAR(64) | Nein | '' | — |
| `status` | VARCHAR(16) | Nein | '' | Statusmarker |
| `detail` | TEXT | Ja | NULL | — |
| `ip` | VARCHAR(45) | Ja | NULL | — |
| `user_agent` | VARCHAR(255) | Ja | NULL | Client-UA |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeit |

Indizes: Primärschlüssel `PRIMARY` (id); normal `idx_bot_events_user` (user_id); normal `idx_bot_events_key` (key_id); normal `idx_bot_events_created` (created_at)
