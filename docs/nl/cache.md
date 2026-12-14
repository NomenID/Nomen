<h1>Cache</h1>

Cache is een versnellingslaag, geen gegevensopslag. **Als de cache uitvalt, mag de pagina niet in fout gaan — hij wordt alleen maar langzamer.**

## De vier backends

Beheer "Instellingen" → "Cache":

| Waarde | Toelichting |
| --- | --- |
| `auto` (standaard) | Redis indien beschikbaar, anders bestanden |
| `redis` | Dwingt Redis af; valt terug op bestanden als Redis niet beschikbaar is |
| `file` | Bestanden, in `data/cache/` |
| `db` | Databasetabel `cache_items` |

Het databasenummer van Redis komt uit `redis.db` in `config/app.php`; `REDIS_DB` in `.env` kan dit overschrijven. Als er meerdere programma's op dezelfde Redis draaien, **geef elke site dan een eigen databasenummer**: bij hetzelfde databasenummer kan een sleutelvoorvoegsel alleen maar voorkomen dat er bij vergissingen wordt verwijderd — het voorkomt niet dat bewerkingen als `SCAN` en `DBSIZE` elkaars sleutels zien.

Plugins kunnen hun eigen driver registreren:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

De driver implementeert `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; bij een miss wordt `null` teruggegeven). Om het eenmalig wissen vanuit de backend te ondersteunen, implementeer je ook `flush()` van `Nomen\Src\Cache\Flushable` — **verwijder alleen je eigen sleutels**.

## Fallback-keten

```
geselecteerde backend → file → none
```

Bij elke fallback wordt een regel `[cache] ... niet beschikbaar` naar het foutenlogboek geschreven. `none` is geen foutstatus: alles werkt gewoon, het wordt alleen elke keer echt opgevraagd.

**Waarom terugvallen op bestanden in plaats van direct opgeven**: de bestandscache heeft geen externe afhankelijkheden en gaat bijna nooit uit. Als Redis uitvalt, mag de site niet meteen mee uitvallen.

## Wat er nu in de cache zit

| Inhoud | Sleutel | TTL |
| --- | --- | --- |
| Versiepagina `/special/version` | `special:version:<locale>` | 60 seconden |
| "Nieuwste stabiele versie"-controle | `update_check.latest` | 30 minuten |
| Pages-paginastructuur | `pages:v<generatie>:all:<public\\|drafts>` | 10 minuten |
| Pages-inhoud HTML + inhoudsopgave | `pages:md:v<versie>:<inhouds-hash>` | 7 dagen |
| Zoekresultaten (met de search-plugin) | `search:<sha1>` | `cache_ttl`, standaard 300 seconden |

De versiepagina moet de manifesten en licentiebepalingen van plugins en skins lezen; een cache van 60 seconden is genoeg om herhaalde scans te voorkomen. **De sleutel bevat de locale**: vroeger ontbrak die, en dan stond de hele pagina in het Engels bij het schakelen van taal (gefixt in 1.3.5).

De inhoudscache van Pages gebruikt de **inhouds-hash** als sleutel: één letter anders is al een nieuwe sleutel, en oude items vervallen vanzelf.

## Hoe invalidatie werkt bij het wijzigen van inhoud

Bij nieuw aanmaken, bewerken, verwijderen, importeren en het wijzigen van het menu van Pages wordt `Cache::bump('pages')` aangeroepen: het generatienummer gaat +1 omhoog, en alle oude sleutels van `pages:v<generatie>:*` worden meteen niet meer geraakt — je hoeft ze niet een voor een te zoeken. TTL is alleen een vangnet.

Wil een plugin een set gegevens cachen die bij één wijziging allemaal vervalt, doe dan hetzelfde:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// na een gegevenswijziging
Cache::bump('bookmarks');
```

## Cache wissen

Beheer "Instellingen" → "Cache" → "Cache wissen". Er worden alleen sleutels onder de **prefix van deze site** gewist:

- Bestanden: verwijder `data/cache/*.cache`
- Database: leeg `cache_items`
- Redis: zoek via `SCAN` de sleutels `nomen:cache:<site hash>:*` op en verwijder ze — **niet `FLUSHDB`**: in dezelfde database kunnen nog andere programma's staan

Als de backend van een plugin-driver `Flushable` niet implementeert, meldt het beheer dat dit niet wordt ondersteund — er wordt niet gedaan alsof er gewist is.

De equivalente commando's:

```bash
# bestandscache
rm -rf data/cache/*

# Redis: alleen de prefix van deze site wissen (db-nummer in REDIS_DB in .env)
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<site hash>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Wanneer moet je wissen:

- Na een upgrade staat de versiepagina nog op het oude nummer (60 seconden wachten kan ook).
- De manifesten van plugins/skins zijn gewijzigd, maar de versiepagina is niet veranderd.
- De cache-backend is gewijzigd en de oude bestandscache wordt niet meer gelezen (je kunt `data/cache/` handmatig verwijderen).

## Capaciteit en opruiming

De cache mag de site niet platleggen omdat hij "vol" is. Elk van de drie lagen heeft een eigen limiet:

| Backend | Opruimmethode |
| --- | --- |
| `file` | Bij elke schrijfactie is er 1/50 kans op opschonen: eerst vervallen bestanden verwijderen; boven `file_max_mb` oudste eerst verwijderen tot 80% |
| `db` | Vervallen rijen worden bij het schrijven opgeruimd; items groter dan 8 MB worden niet gecachet |
| `redis` | Elk item heeft een TTL en vervalt via Redis zelf; items groter dan 8 MB worden niet gecachet |

**De `maxmemory-policy` van Redis is een parameter op instantieniveau; hij kijkt niet naar prefix of database.** Als de instantie op `noeviction` staat, mislukken alle schrijfacties wanneer het geheugen vol is (cache-schrijffouten zijn alleen missen, maar sessie-schrijffouten betekenen dat je uitgelogd raakt). De prefix garandeert dat "we bij het wissen alleen de onze verwijderen", maar niet dat "bij volheid alleen de onze worden verwijderd". Zet bij een gedeelde instantie de policy op `volatile-lru` (verwijder alleen sleutels met TTL), of start een aparte Redis-instantie voor deze site.

## Configuratie-items

| Item | Locatie |
| --- | --- |
| Backendkeuze | `site_settings.cache.backend`, beheer "Instellingen" |
| Maximale bestandscache | `cache.file_max_mb` in `config/app.php` (standaard 64), of omgevingsvariabele `CACHE_FILE_MAX_MB` |
| Redis-verbinding | de `redis`-sectie in `config/app.php`, `REDIS_*` in `.env` |
| Map van de bestandscache | `data/cache/` |

Als de Redis-verbinding mislukt, valt ook de sessie terug (`[Session] Redis niet beschikbaar, terugval naar bestandsopslag`); dit zijn twee onafhankelijke beslissingen.

## Gebruik in plugins

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Vier regels:

- **Geef sleutels genoeg prefix en dimensie** (`bookmarks:top` in plaats van `top`). Meerdere plugins delen één cacheruimte.
- **Bepaal de TTL op basis van "hoe lang oude gegevens nog acceptabel zijn"**, niet "hoe langer hoe beter".
- **Zet niets dat "real-time moet zijn" in de cache**: saldo, rechtencontroles en rate-limit-tellers horen niet in de cache.
- **Gebruik `generation` / `bump` als een hele set tegelijk vervalt**; doe niet bij het opslaan per item `forget` — één overslaan betekent blijvend verouderde gegevens.

## Valkuilen

- **Locale weggelaten in de sleutel**: op meertalige sites verschijnt "de hele pagina in het Engels" — zo'n bug is moeilijk te reproduceren (je moet eerst van taal schakelen).
- **Redis en bestanden door elkaar**: na een backendwijziging worden oude sleutels niet meer gelezen; reken niet op "als ik terugschakel raak ik ze weer".
- **Cache als opslag gebruiken**: wat na één keer wissen weg is, moet geen gegevensbron zijn.
- **Dezelfde gegevens twee keer cachen**: cache dezelfde data niet één keer in de core en één keer in de plugin — de invalidatielogica raakt vroeg of laat uit de pas.

## Checklist

- [ ] Productie gebruikt Redis of `auto`
- [ ] Elk programma op dezelfde Redis gebruikt een eigen database
- [ ] De policy is bij een gedeelde Redis-instantie niet `noeviction`
- [ ] Bij het wissen van de cache wordt alleen de prefix van deze site gewist
- [ ] Plugin-sleutels hebben allemaal een prefix en TTL
- [ ] De cachemap wordt gemonitord (de bestandscache heeft een limiet, maar de schijf zelf moet je ook in de gaten houden)
