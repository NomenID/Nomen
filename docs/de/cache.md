<h1>Cache</h1>

Der Cache ist eine Beschleunigungsschicht, kein Datenspeicher. **Wenn der Cache ausfällt, sollten Seiten keinen Fehler melden — sie werden nur langsamer.**

## Die vier Backends

Verwaltung "Einstellungen" → "Cache":

| Wert | Beschreibung |
| --- | --- |
| `auto` (Standard) | Redis, wenn verfügbar, sonst Dateien |
| `redis` | erzwingt Redis; fällt auf Dateien zurück, wenn nicht verfügbar |
| `file` | Dateien, in `data/cache/` |
| `db` | die Datenbanktabelle `cache_items` |

Die Redis-Datenbanknummer kommt aus `redis.db` in `config/app.php`; `REDIS_DB` in `.env` überschreibt sie. Wenn mehrere Programme ein Redis teilen, **weist jedem Standort eine eigene Datenbank zu**: Bei derselben Datenbanknummer verhindert selbst ein Key-Präfix nur versehentliches Löschen — es hält `SCAN` / `DBSIZE` nicht davon ab, die Keys des jeweils anderen zu sehen.

Plugins können eigene Treiber registrieren:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Ein Treiber implementiert `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; ein Fehlschlag gibt `null` zurück). Um das einmalige Leeren aus der Verwaltung zu unterstützen, implementieren Sie zusätzlich `flush()` aus `Nomen\Src\Cache\Flushable` — **und löschen Sie nur Ihre eigenen Keys**.

## Fallback-Kette

```
gewähltes Backend → file → none
```

Jeder Fallback schreibt eine Zeile `[cache] ... nicht verfügbar` ins Fehlerprotokoll. `none` ist kein Fehlerzustand: Alles funktioniert normal, es wird nur jedes Mal wirklich nachgeschlagen.

**Warum auf Dateien zurückfallen statt aufzugeben**: Der Datei-Cache hat keine externen Abhängigkeiten und fällt fast nie aus. Wenn Redis ausfällt, sollte der Standort nicht mit ausfallen.

## Was gerade gecacht wird

| Inhalt | Key | TTL |
| --- | --- | --- |
| Versionsseite `/special/version` | `special:version:<locale>` | 60 Sekunden |
| Prüfung der "neuesten stabilen Version" | `update_check.latest` | 30 Minuten |
| Seitenliste von Pages | `pages:v<Generation>:all:<public\\|drafts>` | 10 Minuten |
| Inhalts-HTML von Pages + Inhaltsverzeichnis | `pages:md:v<Version>:<Inhalts-Hash>` | 7 Tage |
| Suchergebnisse (mit installiertem search-Plugin) | `search:<sha1>` | `cache_ttl`, standardmäßig 300 Sekunden |

Die Versionsseite muss die Manifeste von Plugins / Skins und Lizenzdateien lesen; 60 Sekunden Caching reichen, um wiederholtes Scannen zu verhindern. **Der Key trägt die locale**: Früher fehlte sie, und beim Sprachwechsel wurde die ganze Seite englisch (in 1.3.5 behoben).

Der Inhalts-Cache von Pages ist über den **Inhalts-Hash** indiziert: Ein geänderter Buchstabe ergibt einen neuen Key, und der alte Eintrag läuft von selbst ab.

## Invalidierung bei Inhaltsänderungen

Jedes Erstellen, Bearbeiten, Löschen, Importieren und jede Änderung des Verzeichnismenüs von Pages ruft `Cache::bump('pages')` auf: Die Generationsnummer erhöht sich um eins, und alle alten Keys, die auf `pages:v<Generation>:*` passen, treffen sofort nicht mehr zu — kein Suchen einzeln nötig. Die TTL ist nur ein Sicherheitsnetz.

Plugins, die "eine Datengruppe, die bei einer Änderung komplett verfällt" cachen, sollten genauso vorgehen:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// Nach der Datenänderung
Cache::bump('bookmarks');
```

## Cache leeren

Verwaltung "Einstellungen" → "Cache" → "Cache leeren". Es werden nur Keys unter **dem Präfix dieses Standorts** gelöscht:

- Dateien: `data/cache/*.cache` löschen
- Datenbank: `cache_items` leeren
- Redis: `SCAN` nach `nomen:cache:<Standort-Hash>:*` und löschen — **nicht `FLUSHDB`**, in derselben Datenbank können auch andere Programme liegen

Wenn das Backend eines Plugin-Treibers `Flushable` nicht implementiert, weist die Verwaltung darauf hin, dass es nicht unterstützt wird, statt zu behaupten, es hätte geleert.

Gleichwertige Befehlszeilen-Vorgänge:

```bash
# Datei-Cache
rm -rf data/cache/*

# Redis: nur der Präfix dieses Standorts (die Datenbanknummer steht in REDIS_DB in .env)
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<Standort-Hash>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Wann muss geleert werden:

- Nach einem Upgrade zeigt die Versionsseite noch die alte Nummer (auch 60 Sekunden warten geht).
- Die Manifeste von Plugins / Skins wurden geändert, aber die Versionsseite nicht.
- Das Cache-Backend wurde gewechselt; der alte Datei-Cache wird nicht mehr gelesen (man kann `data/cache/` manuell löschen).

## Größe und Rückgewinnung

Der Cache darf den Standort nicht wegen "Vollaufen" zu Fall bringen. Jede Schicht hat ihr eigenes Limit:

| Backend | Rückgewinnung |
| --- | --- |
| `file` | Jeder Schreibvorgang hat eine Chance von 1/50 aufzuräumen: zuerst abgelaufene Dateien löschen; über `file_max_mb` nach Alter löschen, älteste zuerst, bis 80 % |
| `db` | Abgelaufene Zeilen werden beim Schreiben gelöscht; einzelne Einträge über 8 MB werden nicht gecacht |
| `redis` | Jeder Eintrag hat eine TTL und Redis lässt sie ablaufen; einzelne Einträge über 8 MB werden nicht gecacht |

**Die `maxmemory-policy` von Redis ist ein Parameter auf Instanzebene: Sie sieht weder Präfixe noch Datenbanken.** Wenn die Instanz auf `noeviction` gesetzt ist, schlagen alle Schreibvorgänge fehl, sobald der Speicher voll ist (ein fehlgeschlagener Cache-Schreibvorgang ist ein Fehlschlag; ein fehlgeschlagener Session-Schreibvorgang bedeutet Abmeldung). Der Präfix garantiert "beim Leeren löschen wir nur unsere eigenen", aber nicht "wenn voll, werden nur unsere verdrängt". Bei einer gemeinsam genutzten Instanz die Richtlinie auf `volatile-lru` setzen (nur Keys mit TTL verdrängen) oder für diesen Standort eine eigene Redis-Instanz starten.

## Konfiguration

| Eintrag | Ort |
| --- | --- |
| Backend-Auswahl | `site_settings.cache.backend`, Verwaltung "Einstellungen" |
| Datei-Cache-Limit | `cache.file_max_mb` in `config/app.php` (Standard 64), oder die Umgebungsvariable `CACHE_FILE_MAX_MB` |
| Redis-Verbindung | der `redis`-Abschnitt von `config/app.php`, `REDIS_*` in `.env` |
| Datei-Cache-Verzeichnis | `data/cache/` |

Wenn die Redis-Verbindung fehlschlägt, fallen auch Sessions zurück (`[Session] Redis nicht verfügbar, Rückfall auf Dateispeicher`); diese beiden werden unabhängig beurteilt.

## Verwendung in Plugins

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Vier Regeln:

- **Keys mit genügend Präfix und Dimension versehen** (`bookmarks:top`, nicht `top`). Mehrere Plugins teilen sich einen Cache-Bereich.
- **Die TTL danach festlegen, "wie alt die Daten sein dürfen"**, nicht "je länger, desto besser".
- **Nichts in den Cache legen, das in Echtzeit sein muss**: Guthaben, Berechtigungsprüfungen und Rate-Limit-Zähler sollten nicht über den Cache laufen.
- **Wenn eine Gruppe zusammen verfällt, `generation` / `bump` verwenden**, nicht beim Speichern einzeln `forget` aufrufen — eines zu vergessen bedeutet dauerhaft schmutzige Daten.

## Fallstricke

- **Locale im Key vergessen**: Mehrsprachige Standorte bekommen Fehler dieser Klasse, "ganze Seite englisch", und sie sind schwer zu reproduzieren (man muss die Sprache wechseln, um sie zu sehen).
- **Redis und Dateien mischen**: Nach einem Backend-Wechsel werden alte Keys nicht mehr gelesen; rechne nicht damit, dass "zurückwechseln wieder trifft".
- **Cache als Speicher behandeln**: Was ein einmaliges Leeren wegwischt, nicht als Datenquelle verwenden.
- **Zwei Caches schreiben je eine Kopie**: Dieselben Daten nicht einmal im Kern und einmal im Plugin cachen — die Invalidierungslogik driftet sonst auseinander.

## Checkliste

- [ ] Die Produktionsumgebung verwendet Redis oder `auto`
- [ ] Jedes Programm auf einem Redis verwendet eine andere Datenbank
- [ ] Die Richtlinie einer gemeinsam genutzten Redis-Instanz ist nicht `noeviction`
- [ ] Beim Leeren wird nur der Präfix dieses Standorts gelöscht
- [ ] Alle von Plugins geschriebenen Keys haben Präfix und TTL
- [ ] Das Cache-Verzeichnis wird überwacht (der Datei-Cache hat ein Limit, aber der Datenträger selbst braucht auch Beobachtung)
