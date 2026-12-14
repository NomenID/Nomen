<h1>Pages: Documentatie in de site</h1>

Schrijf Markdown-pagina's binnen de site, zonder een aparte documentatiesite op te zetten. Standaard hangt het aan `/w`.

## Installeren

Wordt meegeleverd met het pakket en standaard ingeschakeld:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Configureren

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` is het mountpunt. Het is ook aan te passen via de pagina "Ingangspunten" in het beheerpaneel (het wijzigt hetzelfde bestand). De plug-in valt `/` en lege waarden terug op `/w`, dus reken er niet op dat je hiermee documentatie op het rootpad kunt zetten — dat botst met de startpagina.

## Welke adressen zijn er

| Adres | Toegang | Functie |
| --- | --- | --- |
| `GET /w` | Openbaar | Directory-startpagina, toont pagina's gegroepeerd per directory |
| `GET /w/{slug}` | Openbaar | Enkele pagina; slug ondersteunt hiërarchie (`local-docs/install`) |
| `GET /w/{slug}/edit` | Beheerder | Markdown-editor (oude directe formulier; beheerpaneel is nu SPA) |
| `POST /w/{slug}/edit` | Beheerder | Opslaan |
| `POST /w/{slug}/delete` | Beheerder | Verwijderen |
| `POST /w/-/nav` | Beheerder | Zijbalk opslaan |
| `GET /w/sitemap` | Openbaar | Sitemap van de documentatie (automatisch gegenereerd; `/w/sitemap.xml` is synoniem) |
| `GET /w/assets/pages` | Openbaar | Stylesheet van de documentatie |

In het beheerpaneel, onder "Inhoud": drie tabbladen "Alles / Gepubliceerd / Concept", plus een pagina "Directory" voor het beheren van de zijbalk en directoryrecords.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) wordt gegenereerd uit de gepubliceerde pagina's in de database; na het aanmaken, wijzigen of verwijderen van pagina's hoef je het niet handmatig bij te werken. Concepten verschijnen niet; de `index`-pagina van een directory wordt geleverd op het directoryadres (`/w/local-docs`), en `/w/local-docs/index` blijft alleen behouden als de directory zelf ook een pagina met dezelfde naam heeft. Pagina-items dragen `lastmod`, en de respons draagt `ETag` en `Cache-Control: public, max-age=...` (maximaal 3600 seconden).

`sitemap` staat standaard aan; `sitemap_interval` is het interval voor hergeneratie (seconden, 60–86400, standaard 3600). Na het aanmaken, wijzigen, verwijderen of importeren van pagina's wisselt de cachesleutel mee, zodat de volgende aanvraag opnieuw genereert en de oude sitemap niet langer wordt gebruikt.

Als de site [geplande taken](../ops/schedule.nomen) configureert, wordt `pages.sitemap` vooraf gegenereerd volgens `sitemap_interval`; sites zonder cron berekenen het bij de aanvraag, met dezelfde cacheduur. Zodra `sitemap` op `false` is gezet, geeft `/w/sitemap` een 404 terug en levert de core-`/sitemap.xml` ook een lege `urlset` op.

`/sitemap.xml` aan de sitewortel wordt door de core geleverd en is een index die naar deze documentatiesitemap wijst; `/robots.txt` wijst er ook al naar.

## Cache

De paginalijst wordt 10 minuten gecachet, de HTML van de inhoud en de inhoudsopgave van deze pagina worden 7 dagen gecachet op basis van de inhoudshash, en de sitemap wordt gecachet gedurende `sitemap_interval` (standaard 1 uur, ververst door geplande taken; als een aanvraag er geen vindt, wordt het ter plekke berekend en voor dezelfde duur gecachet). Het aanmaken, bewerken, verwijderen of importeren van pagina's, of het wijzigen van het directorymenu, verhoogt het generatienummer met +1, waardoor oude sleutels meteen niet meer matchen; één gewijzigd teken in de inhoud betekent al een nieuwe hash. Het kan volledig worden gewist via "Instellingen → Cache → Cache legen" in het beheerpaneel.

## Gegevens

Twee tabellen, door de plug-in zelf aangemaakt (`CREATE TABLE IF NOT EXISTS`; er hoeft geen migratie te draaien):

| Tabel | Inhoud |
| --- | --- |
| `pages` | Pagina's: slug, titel, inhoud (Markdown), status, volgorde, samenvatting, updatedatum |
| `page_menus` | Directoryrecords: pad, titel, samenvatting, volgorde, `mode` (`auto` / `manual`) |

De kolommen van `page_menus` worden **automatisch aangevuld**: bij het eerste bezoek nadat een bestaande site naar 1.2.0 is geüpgraded, voegt de plug-in zelf via `ALTER TABLE` `title` / `summary` / `sort_order` / `mode` toe; er hoeft geen handmatige migratie te draaien.

## Twee modi voor de zijbalk

- `manual`: je schrijft handmatig een lijst met items in het beheerpaneel; dit is de standaard voor bestaande sites en het gedrag is ongewijzigd.
- `auto`: ter plekke gegenereerd op basis van de slug-boom. Subdirectories vormen een groep; **alleen de keten waarin de huidige pagina zit wordt uitgeklapt**, de rest blijft ingeklapt. Bladeren worden gesorteerd op `sort_order`, daarna op titel. Een groepstitel is een link naar het eerste document in de groep (bij voorkeur `index`) — zonder JS springt hij direct door, met JS klapt een klik alleen uit of in, en Ctrl / middelste klik opent gewoon een nieuw tabblad.

Nadat je naar auto bent overgeschakeld, verschijnen nieuw toegevoegde pagina's automatisch in de zijbalk, zonder telkens handmatig een item toe te voegen.

## Leesnavigatie

- **Inhoudsopgave van deze pagina**: de h2 / h3 van de inhoud genereren een inhoudsopgave; op brede schermen zit hij rechts, op smalle schermen klapt hij samen tot een inklapbaar blok "Inhoudsopgave van deze pagina" boven de inhoud; pagina's zonder h2 / h3 tonen hem niet. Alle titels hebben ankers (`## 安装` → `#安装`), dus je kunt direct naar een bepaalde sectie linken.
- **Breadcrumb**: een regel boven de inhoud: `文档 / 目录 / 子目录 / 当前页`. De directorynaam komt uit de titel in de directoryrecord; als die er niet is, gebruik je de titel van de `index`-pagina van die directory; als die er ook niet is, vervang je de koppeltekens van de slug door spaties.
- **Vorige / Volgende**: gesorteerd volgens de volgorde van de huidige zijbalk (auto en het handgeschreven menu zijn gelijk); pagina's die niet in de zijbalk hangen, worden gesorteerd op `sort_order` binnen dezelfde directory.
- **Zijbalk inklappen**: op brede schermen hebben de linkerzijbalk en de rechter inhoudsopgave elk een "Verbergen"; na het inklappen blijft er een klein knopje boven de inhoud om hem weer uit te klappen. De ingeklapte toestand staat in een cookie (`nomen_docs_panes`) en blijft behouden bij paginawisselingen en herladen. Onder 1080px worden deze twee knoppen niet getoond.

## Markdown importeren

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` is het padprefix voor de import in de site en bepaalt de slug (`local-docs/install`).
- Voor de titel wordt eerst `title` uit de frontmatter bekeken; als die er niet is, wordt de eerste H1 van de inhoud genomen (en die regel uit de inhoud verwijderd); als beide ontbreken, wordt de bestandsnaam gebruikt.
- `--update` overschrijft bestaande pagina's; zonder deze vlag worden alleen ontbrekende aangevuld en wordt in de site bewerkte inhoud niet overschreven. Als het bestand geen `sort:` bevat, blijft de in de site ingedeelde volgorde behouden.
- Directories zijn **recursief**: leg geen directory die je niet wilt importeren binnen een directory die je wel importeert (bijvoorbeeld interne notities onder `docs/`).
- Relatieve `.md`-links worden automatisch herschreven naar `/w/<前缀>/xxx`; verwijzingen die de directory uitgaan, moeten een absoluut adres krijgen, anders zijn het dode links.

## Templates en skins

De inhoudtemplates (`templates/page.php`, `templates/index.php`) zitten in de eigen directory van de plug-in en worden **rechtstreeks met `require` ingeladen, dus een skin kan ze niet overschrijven**. De buitenste laag gebruikt de core-`templates/special.php`, die een skin wel kan overschrijven, waardoor kop- en voettekst overeenkomen met de site.

Wil je de opmaak van documentatiepagina's aanpassen:

- Stylesheet aanpassen: de CSS die `GET /w/assets/pages` serveert (meegeleverd met de plug-in), of overschrijvingsregels in je eigen skin toevoegen.
- Omhulsel aanpassen: de core-template `special` overschrijven; let op dat deze drie variabelen meebrengt: `hideTitle` / `pageClass` / `extraCss`.

## Valkuilen

- **`README` in een slug**: de `/w/*` van Pages heeft een nginx-whitelist (`pages-mount.conf`), dus een gevoelig woord als slug geeft geen 404; maar probeer geen pad-traversal zoals `..`.
- **Na het wijzigen van `base_path` worden oude adressen niet omgeleid**: oude links geven direct 404, links in de site worden herschreven en externe moet je zelf regelen.
- **De inhoud bestaat alleen in de database**: pagina's als `/w/readme` en `/w/download` worden in het beheerpaneel bewerkt en staan niet in de repository; de `docs/` in de repository is alleen een importbron.
- **Markdown ondersteunt geen kale HTML**: eerst gaat het door `htmlspecialchars` en daarna wordt gerenderd; een `<div>` wordt dus letterlijk als tekst getoond.

## Checklist

- [ ] `base_path` botst niet met andere routes
- [ ] De import gebruikt de juiste `--prefix`
- [ ] De zijbalkmodus is goed gekozen (voor nieuwe sites wordt auto aangeraden)
- [ ] De links in de site zijn allemaal aangeklikt; er is geen `/w/../` of iets dergelijks
