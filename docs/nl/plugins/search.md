<h1>Search：zoeken op de site</h1>

Zoekt gepubliceerde documentatiepagina's op trefwoord. Standaard bevraagt het de database en werkt het direct na installatie; als er veel pagina's zijn, kun je Meilisearch / OpenSearch / Elasticsearch aansluiten.

**Wordt meegeleverd maar is standaard uitgeschakeld** — niet elke site heeft een zoekvak op de startpagina nodig.

## Installeren

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Zonder de Pages-plugin vindt het niks (het zoekt in de tabel `pages`).

## Configuratie

`config/plugins/search.json` (zonder dit bestand wordt de database-engine gebruikt):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

De volledige configuratie voor het overstappen op een externe engine staat in [zoekbackends](../integrate/search-backends.nomen).

## Routes die het opent

| Route | Functie |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Zoekpagina |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | API-vorm |

Het mount-punt is standaard `/search`; het beheer kan het wijzigen via « Toegangspunten ».

## Commando's

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Bij de `db`-engine doet dit commando niks (de database heeft geen index nodig).

## Hoe het zoekt

| Engine | Gedrag |
| --- | --- |
| `db` | Zoekt in titels en inhoud van `pages` met `LIKE '%词%'`, met indexen en paginering |
| `meilisearch` | Duwt documenten erin en sorteert op relevantie van Meilisearch |
| `opensearch` / `elasticsearch` | Idem, via hun eigen HTTP-API's |

**Als een externe engine niet bereikbaar is, valt het automatisch terug op de database**; de zoekpagina geeft geen fout, alleen resultaten en snelheid zijn op database-niveau. Dus als je « Meili geconfigureerd hebt maar het lijkt niet te werken », kijk dan eerst naar het foutenlogboek.

## Cache

Resultaten worden voor `cache_ttl` seconden gecached op basis van « engine + trefwoord + paginanummer + aantal per pagina » (standaard 300). Na het bewerken van paginacontent duurt het maximaal 5 minuten voordat de zoekopdracht dit reflecteert. `0` zetten schakelt de cache uit.

## Valkuilen

- **Concepten komen niet in de index**. Er worden alleen `published` pagina's ingevoerd, dus het is normaal dat net geschreven content niet gevonden wordt.
- **Chinese woordsegmentatie**: de database-engine is `LIKE` en matcht Chinees letterlijk, zonder dat segmentatie nodig is; bij Meilisearch moet je voor Chinees de juiste tokenizer kiezen, anders wordt het resultaat juist slechter.
- **`--fresh` heeft een gat**: eerst wordt geleegd, dan gevuld; in die periode is de zoekopdracht leeg. Grote sites die nul onderbreking willen, moeten `--fresh` niet gebruiken; zie de index-omwisselingsmethode in [zoekbackends](../integrate/search-backends.nomen).
- **De zoekpagina moet je zelf in de navigatie zetten**. De plugin voegt geen vermelding toe aan de hoofdnavigatie; voeg er een toe met de `nav.items`-hook, of laat hem gewoon weg uit het beheermenu.

## Checklist

- [ ] Toegevoegd aan `enabled`
- [ ] De Pages-plugin is ook ingeschakeld
- [ ] `/search?q=测试` geeft resultaten
- [ ] De externe engine heeft `search:reindex` gedraaid en het aantal komt overeen
- [ ] De navigatie bevat een vermelding (indien gewenst)
