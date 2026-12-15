<h1>Leistung und Kapazität</h1>

Die Kosten einer Anfrage entstehen hauptsächlich an vier Stellen: PHP-Start und Framework-Laden, Datenbankabfragen, Vorlagen und Hooks sowie externe Dienste (Redis / Suche / SMTP). Optimieren Sie in dieser Reihenfolge; der Nutzen nimmt von oben nach unten ab.

## Zuerst messen

```bash
# Dauer einer einzelnen Anfrage (ohne Netzwerk)
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# Datenbank: welche Abfragen am langsamsten sind
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Langsame-Abfragen-Log der Datenbank (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP muss bei jeder Anfrage alle Dateien parsen. Mit opcache bleibt das Kompilierungsergebnis im Speicher — **das ist der Punkt mit dem besten Preis-Leistungs-Verhältnis**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` bedeutet, dass Änderungen an Dateien nach höchstens 2 Sekunden wirksam werden — **beim Bereitstellen ist kein reload nötig**. Wenn Sie es ausschalten (`=0`), ist die Leistung etwas besser, aber nach jeder Code-Änderung muss PHP-FPM neu geladen werden — vergisst man das, heißt es „geändert, aber keine Wirkung".

```bash
php -i | grep opcache
```

## Redis

Sessions und Cache können beide in Redis liegen. Fällt Redis aus, wird auf Dateien zurückgegriffen, aber parallele Schreibvorgänge in den Datei-Cache warten gegenseitig auf Sperren; bei hoher Parallelität ist der Unterschied deutlich.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Liegt die Trefferquote dauerhaft unter 80 %, deutet das auf ein Problem beim Design der Cache-Schlüssel hin (TTL zu kurz, Schlüssel zu fein zerstückelt); mehr Cache hilft dann nicht.

Wenn Sie sich eine Redis-Instanz teilen, setzen Sie `maxmemory-policy` auf `volatile-lru`. `noeviction` verweigert bei vollem Speicher schlicht das Schreiben: Kann der Cache nicht schreiben, ist das nur ein Fehlschlag; **kann die Session nicht schreiben, ist der Benutzer abgemeldet**. Jede Site verwendet eine eigene `REDIS_DB`; drängen Sie sich nicht alle in dieselbe Datenbank.

## Datenbank

| Problem | Erscheinung | Behandlung |
| --- | --- | --- |
| Fehlender Index | Listen-Seiten werden nach hinten immer langsamer | Index nach `WHERE` / `ORDER BY` anlegen |
| `LIKE '%Wort%'` | Suche langsam (Standard-Engine des Such-Plugins) | Ab etwa 10.000 Seiten auf Meilisearch umstellen |
| `COUNT(*)` auf großen Tabellen | Gesamtzahl der Seitenzählung langsam | Gesamtzahl cachen oder auf „es gibt mehr" umstellen |
| N+1-Abfragen | Hunderte Abfragen auf Listen-Seiten | Alles mit einem `IN (...)` auf einmal holen |

Prüfen, ob ein Index wirklich benutzt wird:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

Ist `type` gleich `ALL`, handelt es sich um einen vollständigen Tabellenscan.

## Disk: Zufälliges Lesen und sequenzielles Lesen/Schreiben sind zweierlei

Zwei Platten auf derselben Maschine: Sequenzielles Schreiben kann auf beiden schnell sein, **beim zufälligen Lesen kann der Unterschied das Zehnfache oder mehr betragen**:

| Szenario | Wohin damit |
| --- | --- |
| Logs, Backups, Archive | Langsame Platte ist egal (sequenzielles Schreiben) |
| Datenbank, Suchindex | Muss auf die schnelle Platte (intensives zufälliges Lesen) |

Gemessene Daten: Der Meilisearch-Index lag auf der langsamen Platte — dieselbe Abfrage ging von **60ms auf 9645ms**; zurück auf der schnellen Platte sofort wieder 46ms.

Die wahre Geschwindigkeit einer Platte messen (**`iflag=direct` ist Pflicht**, sonst liest man den Seiten-Cache und beide Platten wirken blitzschnell):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Trauen Sie `/sys/block/*/queue/rotational` nicht: In virtuellen Maschinen ist dieser Wert oft genau verkehrt.

## Speicher

**Urteilen Sie nicht anhand des `used` von `free` oder der RSS-Summe aus `ps`**: gemeinsame Bibliotheken und opcache werden doppelt gezählt — der Wert liegt zwei- bis dreimal zu hoch.

```bash
# Tatsächlicher Verbrauch: Pss jedes Prozesses summiert
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# Last: avg300 ansehen, nicht den Momentanwert
cat /proc/pressure/memory
```

`full avg300` über 10 ist erst wirklich angespannt. Hohe Swap-Nutzung bei `so` gleich 0 in `vmstat` bedeutet nur kalte Seiten vom historischen Peak, **reinigen Sie sie nicht mit `swapoff -a`** — wenn der verfügbare Speicher diese Seiten nicht fasst, kommt es direkt zum OOM.

## Nebenläufigkeit

`pm.max_children` von PHP-FPM bestimmt das Nebenläufigkeitslimit. Erfahrungswert:

```
max_children ≈ verfügbarer RAM (MB) / tatsächlicher Verbrauch pro Prozess (MB) - Reserve
```

Die tatsächliche Nutzung pro Prozess zählt nach Pss (nicht RSS). Zu groß → Speicher aufgebraucht; zu klein → Anfragen warten in der Warteschlange (502 / 504).

## Frontend-Artefakte

`public/assets/dist/` enthält das fertig gebaute JS/CSS. Das Release-Paket bringt es mit; vor Ort muss nichts gebaut werden.

- Wer den Quellcode von `frontend/` ändert, muss `npm run build` ausführen.
- Statische Ressourcen tragen `?v=`; bei Änderungen die Versionsnummer wechseln.
- Nehmen Sie `dist/` nicht mit der Begründung „kann neu gebaut werden, also egal" aus dem Backup — auf dem Server ist kein node installiert, neu bauen ist nicht möglich.

## Kapazitätsreferenz

| Umfang | Empfehlung |
| --- | --- |
| Einige hundert Benutzer, einige tausend Seiten | Eine Maschine 2C4G + SQLite oder MySQL, Datei-Cache reicht |
| Zehntausende Benutzer, hunderttausend Seiten | 4C8G + MySQL + Redis, Meilisearch für die Suche (auf der schnellen Platte) |
| Darüber hinaus | Datenbank und Suche auf getrennte Maschinen, davor ein CDN |

**Erst messen, dann erweitern**. Mehr Speicher und eine schnellere Platte sind oft wirksamer als ein Architekturwechsel, und „Mikroservices" bringen auf dieser Größenordnung keinen Nutzen.
