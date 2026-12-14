<h1>Prestaties en capaciteit</h1>

De kosten van een aanvraag gaan vooral naar vier dingen: PHP-opstarten en het laden van het framework, databasequery's, templates en hooks, en externe services (Redis / zoeken / SMTP). Optimaliseer in deze volgorde: de opbrengst neemt af van hoog naar laag.

## Eerst meten

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Logboek voor langzame databasequery's (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP moet bij elke aanvraag alle bestanden parseren. opcache houdt het compilatieresultaat in het geheugen — **dit is het onderdeel met de beste prijs-kwaliteitverhouding**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` betekent dat een wijziging van een bestand binnen maximaal 2 seconden effect heeft; **je hoeft bij een deployment niet te reloaden**. Als je het uitzet (`=0`) zijn de prestaties iets beter, maar dan moet je bij elke codewijziging PHP-FPM reloaden — vergis je erin, dan krijg je „gewijzigd maar geen reactie".

```bash
php -i | grep opcache
```

## Redis

Sessies en cache kunnen beide in Redis. Als Redis uitvalt, val je terug op bestanden, maar bij een bestandscache moeten gelijktijdige schrijfbewerkingen op elkaar wachten voor locks; bij hoge concurrency is het verschil duidelijk.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Blijft de hitrate lang onder 80%, dan is het ontwerp van de cachesleutels verkeerd (TTL te kort, sleutels te versnipperd); meer cache helpt niet.

Als je een Redis-instantie deelt, zet `maxmemory-policy` dan op `volatile-lru`. Met `noeviction` worden schrijfbewerkingen direct geweigerd zodra het geheugen vol is: cache die niet wegschrijft is alleen een miss, **maar een sessie die niet wegschrijft betekent uitloggen**. Gebruik per site een andere `REDIS_DB`; stop ze niet allemaal in dezelfde database.

## Database

| Probleem | Verschijnsel | Aanpak |
| --- | --- | --- |
| Ontbrekende indexen | Lijstpagina's worden steeds trager naarmate je verder bladert | Maak indexen aan op basis van `WHERE` / `ORDER BY` |
| `LIKE '%woord%'` | Zoeken is traag (standaardengine van de zoekplugin) | Stap boven de tienduizend pagina's over op Meilisearch |
| `COUNT(*)` op grote tabellen | Totaalaantal bij paginering is traag | Cache het totaal, of schakel over op „er is meer" |
| N+1-query's | Honderden query's op lijstpagina's | Haal alles in één keer op met één `IN (...)` |

Controleer of de indexen echt worden gebruikt:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

Als `type` `ALL` is, is het een volledige tabelscan.

## Schijf: random lezen en sequentieel lezen/schrijven zijn twee verschillende dingen

Op twee schijven in dezelfde machine kan sequentieel schrijven op beide snel zijn, **maar random lezen kan tientallen keren verschillen**:

| Scenario | Waar plaatsen |
| --- | --- |
| Logs, backups, archieven | Een trage schijf is prima (sequentieel schrijven) |
| Database, zoekindexen | Moet een snelle schijf zijn (intensief random lezen) |

Gemeten data: toen de Meilisearch-index op een trage schijf stond, ging dezelfde query van **60 ms naar 9645 ms**; terug op de snelle schijf was hij direct weer 46 ms.

Om de werkelijke snelheid van een schijf te meten (**`iflag=direct` is verplicht**; anders lees je alleen de pagecache en lijken beide schijven razendsnel):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Geloof `/sys/block/*/queue/rotational` niet: op virtuele machines is deze waarde vaak omgekeerd.

## Geheugen

**Oordeel niet op basis van `used` van `free` of de som van de RSS-waarden van `ps`**: shared libraries en opcache worden dan dubbel geteld en het resultaat ligt twee tot drie keer te hoog.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

Pas als `full avg300` boven 10 komt, is er echt druk. Is de swap-occupatie hoog maar `so` van `vmstat` 0, dan zijn dat alleen koude pagina's die van een historische piek zijn achtergebleven; **gebruik `swapoff -a` niet om ze op te ruimen** — als het beschikbare geheugen die pagina's niet kan bevatten, krijg je direct een OOM.

## Concurrency

`pm.max_children` van PHP-FPM bepaalt de concurrencylimiet. Ervaringswaarde:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

De werkelijke bezetting per proces wordt op basis van Pss berekend (niet RSS). Te groot → geheugen uitgeput; te klein → aanvragen wachten in de rij (502 / 504).

## Frontend-artefacten

`public/assets/dist/` bevat de gebouwde JS/CSS. Het releasepakket heeft ze al aan boord; je hoeft ze niet op locatie te bouwen.

- Als je de broncode in `frontend/` wijzigt, moet je `npm run build` draaien.
- Statische assets hebben `?v=`; wijzig je ze, dan moet je het versienummer aanpassen.
- Sluit `dist/` niet uit van de backup met de gedachte „het kan opnieuw gebouwd worden, dus geen zorg" — op de server is node niet geïnstalleerd en kun je niet opnieuw bouwen.

## Capaciteitsreferentie

| Omvang | Advies |
| --- | --- |
| Enkele honderden gebruikers, duizenden pagina's | Eén machine 2C4G + SQLite of MySQL, bestandscache is genoeg |
| Tienduizenden gebruikers, honderdduizend pagina's | 4C8G + MySQL + Redis, zoeken op Meilisearch (snelle schijf) |
| Daarboven | Database en zoeken op aparte machines, CDN ervoor |

**Eerst meten, dan opschalen**. Meer geheugen en een snellere schijf zijn vaak effectiever dan een andere architectuur, en „overstappen op microservices" levert op deze schaal niets op.
