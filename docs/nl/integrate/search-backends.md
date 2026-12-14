<h1>Zoekback-ends</h1>

De zoekplug-in (`search`) doorzoekt standaard rechtstreeks de database en is na installatie direct bruikbaar. Wanneer er veel pagina's zijn, kun je overstappen naar Meilisearch, OpenSearch of Elasticsearch.

**Bevestig eerst dat je het echt nodig hebt voordat je van engine wisselt**: de database-engine werkt nog op een schaal van tienduizenden pagina's (`LIKE`-query's + indexen); overstappen naar een externe engine betekent een extra dienst die je moet onderhouden, waarvan je een back-up moet maken en die kan uitvallen.

## Configuratie

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<zoeksleutel>",
        "index": "nomen_pages"
    }
}
```

| Sleutel | Beschrijving |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Resultaten per pagina, 1–50, standaard 10 |
| `cache_ttl` | Seconden resultaatcache, standaard 300; `0` schakelt cache uit |
| `<engine>` | Verbindingsparameters voor de betreffende engine |

Parameters per engine:

| Engine | Sleutels |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` mag zonder slash aan het einde; de code handelt dat af. `index` standaard `nomen_pages`.

**Als de engine verkeerd is ingevuld of niet bereikbaar is, valt het automatisch terug op de database**; de zoekpagina geeft geen fout, alleen is hij trager. Dus als je «Meili hebt geconfigureerd maar het lijkt niet te werken», kijk dan eerst in het foutenlogboek.

## Index bouwen

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Zonder `--fresh`: voegt alleen nieuwe documenten toe (overschrijft op basis van slug).
- Met `--fresh`: **maakt eerst alle documenten in de index met dezelfde naam leeg**, en duwt dan alles opnieuw.

Als `engine` `db` is, doet dit commando niets en vertelt het je gewoon dat er geen index hoeft te worden gebouwd.

## Venster voor volledige herbouw

`--fresh` is «op zijn plaats leegmaken en opnieuw vullen»: tussen het leegmaken en het vullen is de zoekopdracht leeg. Een paar seconden bij slechts een paar honderd pagina's; misschien tientallen seconden bij tienduizenden.

**Als je site groot is en je geen onderbreking wilt**, gebruik dan geen `--fresh`; doe het in plaats daarvan in twee stappen:

1. Maak handmatig een nieuwe indexnaam aan in Meilisearch (bijvoorbeeld `nomen_pages_new`), wijs `index` in `config/plugins/search.json` ernaar toe, voer `search:reindex` één keer uit zonder `--fresh` (de nieuwe index is toch leeg).
1. Zet na het duwen `index` terug naar de officiële naam, wissel atomisch met Meilisearch's `POST /swap-indexes`, en verwijder daarna de oude index.

**Voor sites waar de schijf geen twee kopieën «oud + nieuw» kan bevatten, moet je deze afweging zelf maken**: `--fresh` heeft een leeg venster, swap heeft één kopie ruimte extra nodig.

## Waar Meilisearch installeren

Als de machine een mechanische schijf heeft, **moet de index op een snelle schijf**. In tests veranderde de zoeklatentie van 60 ms in 9,6 seconden toen de LMDB-index van Meilisearch op een langzame schijf stond. Logs en back-ups met sequentieel lezen/schrijven kunnen prima op een langzame schijf; gegevens met veel willekeurig lezen niet.

```bash
# bevestig de gegevensdirectory
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

Geef Meilisearch in productie ten minste een eigen proces en een `master_key`; gebruik een alleen-lezen zoeksleutel als `api_key` en zet de admin key niet in de plug-inconfiguratie, de plug-in hoeft alleen documenten te schrijven en te zoeken.

## Wat er in de index komt

De plug-in duwt **gepubliceerde Pages-pagina's**: titel, samenvatting, platte tekst van de inhoud, slug, updatetijd. Als de zoekpagina na `--fresh` helemaal niets vindt, controleer dan in deze volgorde:

1. Is de pagina `published` (concepten komen niet in de index).
1. Komt het aantal uitvoerregels van `search:reindex` overeen met het aantal pagina's in het beheerpaneel.
1. Komt de `index`-naam in de engine overeen met de configuratie (hoofdlettergevoeligheid, of er extra spaties zijn).

## Zoekpagina

Het mountpunt is standaard `/search`; je kunt het wijzigen in het beheerpaneel onder «Toegangspunten». De querystring is `?q=`; het paginanummer is `?page=`.

Je kunt ook de site-API gebruiken:

```
GET /nomen-api?action=query&list=search&srsearch=<zoekwoord>
```

Het resultaat bevat een `engine`-veld, waaraan je kunt zien welke engine deze keer heeft geantwoord, handig bij het oplossen van problemen.

## Cache

`cache_ttl` standaard 300 seconden. Zoekresultaten worden gecachet per «engine + zoekwoord + paginanummer + resultaten per pagina», dus:

- Na het wijzigen van pagina-inhoud duurt het maximaal 5 minuten voordat de zoekopdracht het weergeeft; voor onmiddellijke werking, leeg de cache.
- De cache-backend is die van de site zelf (Redis / bestand / database); zonder Redis-configuratie valt het terug op bestanden.

## Checklist

- [ ] `engine` correct gespeld
- [ ] `host` bereikbaar vanaf deze site (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` is een zoeksleutel, geen master key
- [ ] `search:reindex` uitgevoerd, aantal klopt
- [ ] Bij grote sites: schijfruimte en acceptabel leeg venster bevestigd vóór herbouw
- [ ] Cachetijd afgesteld op de «updatefrequentie van content»
