<h1>Plugins</h1>

Een plugin is een map `plugins/<slug>/` plus een `plugin.json`. Een plugin installeren wijzigt geen kerncode: de map wordt in `plugins/` geplaatst, en de naam wordt in `enabled` van `config/plugins.php` geschreven.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Drie statussen

| Status | Betekenis |
| --- | --- |
| Ingeschakeld | Wordt normaal geladen |
| Niet ingeschakeld | Staat in `plugins/` maar niet in `enabled` |
| Ingeschakeld maar laden mislukt | Staat in `enabled` maar wordt overgeslagen; de regel hierboven vermeldt de reden (versie niet gehaald / PHP-extensie ontbreekt / klasse niet aanroepbaar) |

Een laadfout** laat de site niet in foutmodus gaan**; er wordt alleen een regel in `error_log` geschreven. Als een plugin „plotseling niet meer reageert", check dan eerst deze status.

## Gebundeld en zelfstandig

- Zes zijn gebundeld: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` en `api-code` zijn na installatie standaard uitgeschakeld).
- Niet gebundeld: `quick-central-login`, `site-notice` – zelf clonen.
- Elk is een eigen repository, Apache-2.0, en volgt het release-tempo van de kern niet.

De lijst staat in [officiële plugins](plugins/index.nomen).

## De kern blijft generiek

De Nomen-kern bevat alleen wat elke site nodig heeft. Sitespecifieke flows, pagina's, inlogmethoden en verificatiecomponenten moeten als plugin worden gebouwd, niet door de kern te wijzigen – anders moet die site bij elke upgrade een fork onderhouden. Ook first-party-sites houden zich hieraan: de kern is een upstream-afhankelijkheid, en sitespecifieke aanpassingen leven in `plugins/`. De front-end-extensiepunten voor de inlog-, registratie- en tweestapsverificatiepagina's vind je in [front-end-slots](plugin-dev/ui-slots.nomen).

## Waar het configuratiebestand komt

De pluginconfiguratie staat in `config/plugins/<slug>.json`, niet in de pluginmap. Een plugin upgraden overschrijft de instellingen van de sitebeheerder niet.

```json
{"base_path": "/w"}
```

Bij het lezen wordt ze over de standaardwaarden gelegd; bestaat het bestand niet, dan gelden de standaardwaarden. Dit is het bestand dat de vermelding „toegangspunt" in het beheerpaneel schrijft wanneer het pad wordt gewijzigd.

## Zelf schrijven

Begint met het skelet: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Onderwerp | Documentatie |
| --- | --- |
| Map, manifest, eerste wijziging | [Een plugin schrijven](plugin-dev/index.nomen) |
| Elk manifest-veld | [Manifest-velden](plugin-dev/manifest.nomen) |
| Hooks | [Hooks](plugin-dev/hooks.nomen) |
| Pagina's en routes | [Pagina's en routes](plugin-dev/pages-and-routes.nomen) |
| Beheerpagina's | [Beheerpagina's](plugin-dev/admin-pages.nomen) |
| Sjablonen en resources | [Sjablonen en resources](plugin-dev/templates-and-assets.nomen) |
| Tabellen en opdrachten | [Migraties en opdrachten](plugin-dev/migrations.nomen) |
| Site-API | [Site-API](plugin-dev/api.nomen) |
| Meertalig | [Meertalig](plugin-dev/i18n.nomen) |
| Publiceren | [Een plugin publiceren](plugin-dev/release.nomen) |

De volledige lijst van hooks staat in [de hooks-referentie](hooks/index.nomen) (die wordt gegenereerd; de CI geeft een fout als een hook uit de code wordt verwijderd zonder dat de documentatie wordt aangepast).

## Wat je niet moet doen

- **Gebruik geen ALTER op kerntabellen**. De structuur van kerntabellen is geen plugin-API en verandert bij upgrades.
- **Stop `vendor/` niet in de pluginmap**. Afhankelijkheden installeer je in de projectroot.
- **Schrijf geen sleutels of tokens in het activiteitenlogboek of in de inhoud van meldingen**.
- **Plugins draaien met PHP met volledige rechten**. Installeer alleen wat je vertrouwt.
