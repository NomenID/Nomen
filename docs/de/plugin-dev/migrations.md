<h1>Migrationen und Befehle</h1>

Wenn ein Plugin Daten speichern will, legt es **eigene Tabellen** an. Die Tabellenstruktur des Kerns ist keine Plugin-API – sie ändert sich mit jeder Version, und Plugins dürfen sie nicht anfassen.

## Migrationsdateien

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Namensregel: `<datum>_<was>.sql`; wenn zwischen Datenbanken unterschieden werden muss, verwende das Suffix `.mysql.sql` / `.sqlite.sql`.

| Suffix | Wann es läuft |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` wird wie `mysql` behandelt) |
| `.sqlite.sql` | SQLite |
| `.sql` | Läuft auf beiden (das SQL muss in einer Form geschrieben sein, die beide verstehen) |

Ausgeführt wird in **lexikografischer Reihenfolge des Dateinamens**, daher muss das Datumspräfix ein Format fester Länge wie `YYYYMMDD` sein – schreibe nicht `2026-1-3`.

Ausführen:

```bash
php bin/nomen plugins migrate            # alle aktivierten Plugins
php bin/nomen plugins migrate example    # nur dieses eine
```

Bereits ausgeführte Dateien werden in der Tabelle `plugin_migrations` festgehalten (Primärschlüssel `plugin` + `filename`). **Ändere keine** bereits veröffentlichten Migrationsdateien – sie laufen nicht erneut, und eine Änderung hat für Websites, die sie bereits ausgeführt haben, keinerlei Wirkung; sie macht nur die Tabellenstruktur neuer Websites anders als die der alten. Für Änderungen füge eine neue hinzu.

## Hinweise zum Schreiben von Migrationen

```sql
-- MySQL
CREATE TABLE `bookmarks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `unid` char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int unsigned NOT NULL,
  `url` varchar(2048) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_unid` (`unid`),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

```sql
-- SQLite
CREATE TABLE bookmarks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL UNIQUE,
  user_id INTEGER NOT NULL,
  url TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_bookmarks_user ON bookmarks (user_id);
```

Ein paar Erfahrungen:

- Tabellennamen ohne Präfix (der Kern nutzt ebenfalls nackte Tabellennamen).
- Willst du eine Nummer nach außen geben, füge `unid` hinzu, erzeugt mit `\Nomen\Src\Unid::generate()`; gib die Auto-Increment-ID nicht an Benutzer weiter.
- `user_id` darf auf `users.id` des Kerns verweisen (eine Referenz, keine Änderung), aber **füge keine Fremdschlüssel-Constraints hinzu**: Der Kern will beim Löschen von Benutzern nicht von Plugins blockiert werden, das Plugin räumt nach dem Löschen des Benutzers selbst auf oder lässt verwaiste Zeilen stehen.
- Für Zeitangaben einheitlich `datetime` verwenden, nicht `timestamp` (Zeitzonen- und 2038-Probleme bei MySQL).
- Indizes nach den Abfragen anlegen; solche wie `user_id` braucht man fast immer.

## Befehle

Plugins können CLI-Befehle registrieren, um Daten nachzutragen, Indizes neu aufzubauen oder einmalige Reparaturen auszuführen:

```php
public static function boot(): void
{
    Plugins::command('example:prune', [Commands::class, 'prune'], 'Lesezeichen älter als drei Tage löschen');
}
```

```php
final class Commands
{
    public static function prune(): int
    {
        $db = \Nomen\Src\Database::getInstance();
        $stmt = $db->prepare('DELETE FROM bookmarks WHERE created_at < :cut');
        $stmt->execute([':cut' => gmdate('Y-m-d H:i:s', time() - 3 * 86400)]);

        return $stmt->rowCount();       // Eine Ganzzahl zurückgeben lässt „Fertig (N)“ ausgeben
    }
}
```

Rückgabewert-Konvention:

| Rückgabe | Ausgabe |
| --- | --- |
| Zeichenkette | Wird unverändert ausgegeben |
| Ganzzahl | `Fertig (N)` |
| `null` | Es wird nichts ausgegeben |

```bash
php bin/nomen plugins list              # Plugins und Befehle zusammen auflisten
php bin/nomen plugins example:prune
```

Befehlsnamen folgen der Konvention `<slug>:<aktion>`. Die Argumentbehandlung liegt bei dir: `$argv` enthält die gesamte Befehlszeile; für eine Schreibweise wie `php bin/nomen plugins example:sync --dry-run` musst du `$GLOBALS['argv']` selbst in deiner Funktion auswerten.

## Unterschiede zu Kern-Migrationen

|  | Kern | Plugin |
| --- | --- | --- |
| Verzeichnis | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Befehl | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Registriertabelle | Version wird in `app_meta` festgehalten | `plugin_migrations` |
| Zuständig | Kern-Wartungsteam | Plugin-Autoren |

`upgrade` erledigt außerdem die Versionsnummer-Erfassung und das Nachfüllen von Daten (z. B. UNID-Nummern ergänzen); Plugins müssen sich darum nicht kümmern.

## Sicherungen

Sichere die Datenbank vor der Migration – das ist gesunder Menschenverstand, gehört aber trotzdem ins README des Plugins:

```bash
mysqldump --single-transaction -u<Benutzer> -p <Datenbankname> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Lege Sicherungen nicht ins Web-Root**; `.sql`-Dateien können direkt heruntergeladen werden.

## Checkliste

- [ ] Sowohl `.mysql.sql` als auch `.sqlite.sql` geschrieben und beide lokal ausgeführt
- [ ] Dateiname beginnt mit `YYYYMMDD_`
- [ ] Kein ALTER auf Kern-Tabellen
- [ ] Keine Fremdschlüssel, die auf Kern-Tabellen zeigen
- [ ] Der Befehl gibt am Ende eine verständliche Ausgabe (eine Zahl oder einen Satz)
