# Datenbanktabellen: Sites und Inhalt

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `database/schema.sql` und `docs-internal/docmeta/tables.json`

## Sites und Inhalt

### site_settings

Site-Einstellungen, die auf der Seite „Einstellungen" im Admin-Bereich geändert werden können. Sie werden als Schlüssel-Wert-Paare gespeichert und überschreiben gleichnamige Standardwerte in `config/`.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Nein | — | — |
| `v` | TEXT | Nein | — | — |

Indizes: Primärschlüssel `PRIMARY` (k)

### app_meta

Metadaten der Site. Sie speichern die installierte Version und den Upgrade-Status; `php bin/nomen upgrade` nutzt sie, um zu ermitteln, ob Migrationen ausstehen.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Nein | — | — |
| `v` | TEXT | Nein | — | — |

Indizes: Primärschlüssel `PRIMARY` (k)

### activity_logs

Aktivitätsprotokoll. Anmeldungen, Passwortänderungen und Admin-Aktionen werden hier aufgezeichnet; die Anzeige im Admin erfolgt nach UNID, geschrieben wird von Plugins über `ActivityLog::record`.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | BIGINT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `unid` | CHAR(26) | Nein | — | öffentliche Kennung (26-stellige ULID; nur diese wird in der Oberfläche angezeigt) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Nein | user | — |
| `actor_id` | INT | Ja | NULL | — |
| `actor_username` | VARCHAR(64) | Ja | NULL | — |
| `action` | VARCHAR(64) | Nein | — | — |
| `category` | VARCHAR(32) | Nein | — | — |
| `level` | VARCHAR(16) | Nein | blue | — |
| `target_type` | VARCHAR(32) | Ja | NULL | — |
| `target_id` | VARCHAR(64) | Ja | NULL | — |
| `target_name` | VARCHAR(255) | Ja | NULL | — |
| `summary` | VARCHAR(255) | Ja | NULL | — |
| `changes` | MEDIUMTEXT | Ja | — | — |
| `ip_address` | VARCHAR(45) | Ja | NULL | Client-IP |
| `user_agent` | VARCHAR(500) | Ja | NULL | Client-UA |
| `device_name` | VARCHAR(100) | Ja | NULL | — |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeit |

Indizes: eindeutig `uk_unid` (unid); Primärschlüssel `PRIMARY` (id); normal `idx_actor` (actor_type, actor_id, created_at); normal `idx_action` (action, created_at); normal `idx_category` (category, created_at); normal `idx_level` (level, created_at); normal `idx_created` (created_at)

### notifications

In-Site-Benachrichtigungen. `notification.created` wird erst nach dem Einfügen eines Datensatzes ausgelöst; ob eine E-Mail gesendet wird, entscheiden die Kategorie-Schalter des Benutzers.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | BIGINT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `user_id` | INT | Nein | — | zugehöriges Konto (`users.id`) |
| `category` | VARCHAR(20) | Nein | — | — |
| `title` | VARCHAR(190) | Nein | — | — |
| `body` | TEXT | Nein | — | — |
| `link` | VARCHAR(500) | Ja | NULL | — |
| `link_text` | VARCHAR(50) | Ja | NULL | — |
| `dedupe_key` | VARCHAR(64) | Ja | NULL | — |
| `email_sent_at` | DATETIME | Ja | NULL | Zeit |
| `read_at` | DATETIME | Ja | NULL | Zeit |
| `created_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Erstellungszeit |

Indizes: Primärschlüssel `PRIMARY` (id); eindeutig `uk_user_dedupe` (user_id, dedupe_key); normal `idx_user_read` (user_id, read_at)

### user_notification_settings

Schalter für Benachrichtigungskategorien. Kein Datensatz bedeutet: alles läuft über die Standardwerte; nur die vom Benutzer geänderten Kategorien werden als Zeilen gespeichert.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `user_id` | INT | Nein | — | zugehöriges Konto (`users.id`) |
| `notify_system_important` | TINYINT | Nein | 1 | — |
| `notify_system_general` | TINYINT | Nein | 0 | — |
| `notify_system_interact` | TINYINT | Nein | 0 | — |
| `updated_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zeitpunkt der letzten Änderung |

Indizes: Primärschlüssel `PRIMARY` (user_id)

### cache_items

Tabelle des Datenbank-Cache-Treibers. Ohne Redis-Konfiguration landet der Cache hier; pro Schlüssel werden Ablaufzeit und serialisierter Wert gespeichert.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Nein | — | — |
| `v` | MEDIUMTEXT | Nein | — | — |
| `expires_at` | INT | Nein | — | Zeit |

Indizes: Primärschlüssel `PRIMARY` (k); normal `idx_expires_at` (expires_at)

### scheduled_tasks

Laufzeitstatus geplanter Aufgaben. Eine Zeile pro Aufgabe, die Intervall, nächste Ausführungszeit, gehaltene Sperre und letztes Ergebnis festhält; die Zeitspalten sind Unix-Zeitstempel.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Nein | — | Aufgaben-ID; der Kern verwendet `core.tick`, Plugins verwenden `slug.name` |
| `interval_seconds` | INT | Nein | 300 | von der Aufgabe deklariertes Intervall, nur zur Anzeige im Admin; die tatsächliche Fälligkeit ergibt sich aus `next_run_at` |
| `next_run_at` | BIGINT | Nein | 0 | nächste Fälligkeitszeit; 0 bedeutet: Ausführung beim nächsten Heartbeat |
| `running_until` | BIGINT | Nein | 0 | Ablaufzeit der gehaltenen Sperre; 0 bedeutet: frei |
| `last_run_at` | BIGINT | Nein | 0 | Zeitpunkt des letzten Ausführungsstarts |
| `last_finished_at` | BIGINT | Nein | 0 | Zeitpunkt des letzten Abschlusses |
| `last_status` | VARCHAR(16) | Nein | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Nein | '' | Fehlermeldung des letzten Fehlschlags; wird bei Erfolg geleert |
| `failures` | INT | Nein | 0 | Anzahl aufeinanderfolgender Fehlschläge; nach einem Erfolg auf null |

Indizes: Primärschlüssel `PRIMARY` (name)

### scheduled_queue

Warteschlange für Einmalaufgaben. `Schedule::soon()` schreibt Aufgaben-ID, Payload und Fälligkeitszeit hierher; ausgeführt wird beim nächsten Heartbeat. Callbacks sind in `schedule.handlers` registriert; Closures werden nicht gespeichert.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | BIGINT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `task` | VARCHAR(64) | Nein | — | ID der Warteschlangen-Aufgabe, die dem in `schedule.handlers` registrierten Callback entspricht |
| `payload` | MEDIUMTEXT | Nein | — | JSON-String, die Daten, die der Callback erhält |
| `due_at` | BIGINT | Nein | 0 | Fälligkeitszeit, Unix-Zeitstempel |
| `created_at` | BIGINT | Nein | 0 | Zeitpunkt des Einreihens |
| `claimed_until` | BIGINT | Nein | 0 | Ablaufzeit der Ausführungs-Sperre; 0 bedeutet: frei |
| `status` | VARCHAR(16) | Nein | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Nein | '' | Fehlermeldung des letzten Fehlschlags |
| `finished_at` | BIGINT | Nein | 0 | Abschlusszeit; 0 bedeutet: noch nicht beendet |

Indizes: Primärschlüssel `PRIMARY` (id); normal `idx_scheduled_queue_due` (status, due_at); normal `idx_scheduled_queue_task` (task)

### scheduled_runs

Was der Scheduler zuletzt ausgeführt hat. Reguläre und Warteschlangen-Aufgaben erhalten je eine Zeile; `Schedule::recentRuns()` und `Schedule::running()` lesen diese Tabelle, und Einträge älter als 7 Tage werden vom Heartbeat bereinigt.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `id` | BIGINT | Nein | — | Auto-Inkrement-Primärschlüssel |
| `task` | VARCHAR(64) | Nein | — | Aufgaben-ID |
| `kind` | VARCHAR(16) | Nein | task | `task` (reguläre Aufgabe) / `queue` (einmalige Warteschlangen-Aufgabe) |
| `started_at` | BIGINT | Nein | 0 | Startzeit |
| `finished_at` | BIGINT | Nein | 0 | Abschlusszeit; 0 bedeutet: läuft noch |
| `status` | VARCHAR(16) | Nein | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Nein | '' | Fehlermeldung plus Dauer; bei Erfolg nur die Dauer |

Indizes: Primärschlüssel `PRIMARY` (id); normal `idx_scheduled_runs_started` (started_at); normal `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Ausführungsprotokolle von Plugin-Migrationen. `php bin/nomen plugins migrate` ermittelt anhand von Tabelle und Dateiname, welche bereits gelaufen sind.

| Feld | Typ | Nullbar | Standard | Beschreibung |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Nein | — | — |
| `filename` | VARCHAR(191) | Nein | — | — |
| `applied_at` | DATETIME | Nein | CURRENT_TIMESTAMP | Zeit |

Indizes: Primärschlüssel `PRIMARY` (plugin, filename)
