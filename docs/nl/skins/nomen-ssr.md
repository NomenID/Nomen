<h1>nomen-ssr (lichtgewicht skin)</h1>

Geen sterrenhemel, geen gestapelde kaarten — tekst eerst, lezen in een smalle kolom. De startpagina en de documentatie worden beide rechtstreeks door PHP gegenereerd.

> **Sinds 2026-11-25 wordt het niet meer meegeleverd met het releasepakket.** Installeer het handmatig wanneer nodig: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, voeg daarna `nomen-ssr` toe aan `enabled` in `config/skins.php`. Als de site is geüpgraded vanuit een ouder pakket, verwijdert de upgrade de oude kopie die bij het pakket zat; als je het nog wilt gebruiken, installeer het dan eerst en voeg `skins/nomen-ssr` toe aan `protect` in `config/autoupdate.php`.

## Directory

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Kenmerken

- **`templates/home.php`** overschrijft de standaardstartpagina van de kern: een titel, een alinea beschrijving en een paar links — geen mogelijkhedenkaarten of knoppengroepen.
- **Geen sterrenhemel**: het doet geen `require` van `_site_sky`, dus de achtergrond van de pagina is gewoon `--color-bg`.
- **Smalle kolom**: `max-width` wordt versmald en de regelafstand ruimer, geschikt voor lange tekst.
- **Gebruikt nog steeds de kern-CSS**: het schrijft geen apart stylesheet; ernaar overschakelen verandert alleen de lay-out en de vormgeving van de startpagina.

## Wanneer kiezen

- De site is vooral bedoeld om documentatie te schrijven (samen met de Pages-plugin) en bezoekers komen om te lezen.
- De server is zwak en je wilt minder laden (de lay-out bevat geen overbodige versiering).
- Je houdt niet van de donkere sterrenhemel.

## Verschillen met het standaardskin

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Sterrenhemel-achtergrond | Ja | Nee |
| Startpagina | Standaardstartpagina van de kern (titel + knoppen + secties) | Overschreven met een tekstgerichte lay-out |
| Authenticatiepagina's | Gecentreerde kaarten | Zelfde kern-stijlen, smalle kolom |
| Voettekst | Copyright + links + Powered by | Dezelfde drie, soberder |
| Front-end artefacten | Nodig | **Nodig** (het app-gebied en de admin zijn Vue; dat deel kan niet worden bespaard) |

**Het is geen skin “zonder JS”**: `/dashboard`, `/settings` en `/admin` zijn nog steeds Vue single-page-apps. Wat het bespaart is de decoratie van het eerste scherm, niet het front-endframework.

## Valkuilen

- **Het overschrijft `home.php`**: wanneer de beheerder de startpagina in het admin-gebied omzet naar een “Pages-pagina” of “aangepaste template”, werkt deze overschrijving niet meer.
- **Smalle kolom + brede tabellen**: grote tabellen in de documentatie lopen horizontaal over; de stijlen van Pages regelen dat al, maar houd rekening met `overflow-x: auto` bij het schrijven van eigen templates.
- **Verwijder `app.php` niet**: iemand dacht dat “een SSR-skin geen Vue nodig heeft” en verwijderde het, waarna `/dashboard` direct 500 gaf.

## Bron

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
