<h1>Site-pagina&#39;s (Pages)</h1>

Schrijf Markdown-pagina's binnen de site zelf, zonder een aparte documentatiesite op te zetten. Standaard bereikbaar op `/w`.

## Activeren

Wordt meegeleverd met het pakket en is standaard ingeschakeld. Koppelpunt:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Het koppelpunt kan worden gewijzigd in het beheerpaneel. `history` is `public`, `editors` of `admin`; bij `admin` kunnen alleen beheerders de paginageschiedenis bekijken, gewone bezoekers (ook wie kan bewerken) krijgen een 404 bij het openen van het geschiedenisadres. `html` staat standaard aan; HTML in de paginainhoud wordt gefilterd via een whitelist; bij `false` wordt alles als tekst geëscaped. `sitemap` staat standaard aan, en `sitemap_interval` is het interval voor opnieuw genereren (seconden, 60–86400, standaard 3600); zodra een pagina verandert, verandert de cachesleutel en genereert het volgende verzoek onmiddellijk opnieuw.

## Pagina's maken

Beheerpaneel → 'Inhoud' → Nieuw, of importeer een map:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Pagina's kun je in Markdown of NomenCode schrijven; Pages bepaalt het formaat aan de hand van de inhoud: `@nomencode` alleen op een regel is een declaratie en de hele pagina wordt met NomenCode weergegeven. Zonder declaratie beslist het eerste kenmerk — Markdown zoals `#`-kop, lijst of link, of NomenCode zoals `::`-kop of inline-tag; ontbreekt beide, dan wordt Markdown gebruikt. Koppen en de inhoudsopgave rechts worden gewoon gegenereerd.
- In de inhoud kan direct HTML worden geschreven: blokelementen (`<div>`, `<table>`, `<details>`, enz.) eindigen bij een lege regel, en inline-tags (`<b>`, `<span>`, `<a>`, enz.) staan zoals gewoonlijk door de tekst heen. Tags en attributen gaan door een whitelist; scripts, gebeurtenisattributen en `javascript:`-adressen worden verwijderd.
- `@nomencode`-pagina's en `templates/`-sjablonen kunnen ook HTML gebruiken; na het uitvouwen van sjabloonparameters loopt de inhoud opnieuw door de filter.
- `--prefix` bepaalt het pad binnen de site (`local-docs/install`).
- `--update` overschrijft bestaande pagina's; zonder de optie worden alleen ontbrekende toegevoegd.
- De map wordt **recursief** gelezen; zet geen interne notities in de geïmporteerde map.
- Relatieve `.md`-links worden herschreven naar interne adressen; verwijzingen tussen mappen vereisen absolute adressen.

Voeg `?view=nomenpagesraw` toe aan het pagina-adres om de niet-gerenderde inhoud te bekijken; de uitvoer is `text/plain`. Concepten zijn alleen beschikbaar voor wie kan bewerken.

## Geschiedenis

Elke opslag laat een versie achter; met 'Geschiedenis' rechtsboven op de pagina kun je vergelijken en herstellen. Beheerders kunnen op de geschiedenispagina afzonderlijke versies verwijderen en ook de hele paginageschiedenis wissen; de paginainhoud blijft onaangetast. Het verwijderen van versies wordt in het activiteitenlogboek vastgelegd.

## Zijbalk

`page_menus` heeft twee modi:

- `manual`: handmatig geschreven items in het beheerpaneel (standaard bij oudere sites).
- `auto`: gegenereerd uit de slug-boom; submappen vormen een groep, en de groep van de huidige pagina wordt uitgevouwen. Nieuwe pagina's verschijnen automatisch.

## Gegevens

Twee tabellen die de plugin zelf aanmaakt (`CREATE TABLE IF NOT EXISTS`, geen migratie nodig): `pages`, `page_menus`. Na een upgrade vult een oudere site bij het eerste bezoek automatisch de nieuwe kolommen van `page_menus` aan.

## Gedetailleerde toelichting

De adreslijst, importdetails, de grens tussen sjablonen en skins en de beperkingen van de Markdown-mogelijkheden: zie [Officiële plugin / Pages](plugins/pages.nomen).
