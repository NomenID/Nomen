<h1>nomen-2026 (standaardskin)</h1>

Sterrenhemelachtergrond + kaartstijl-authenticatiepagina's. Het is de standaardskin; een vers geïnstalleerde site heeft dit direct meegeleverd.

## Inhoudsopgave

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Kenmerken

- **Sterrenhemelachtergrond**: `require Skins::template('_site_sky')` neemt het kerndeelelement (partial) op en legt het onderaan de pagina. Wil je het niet, overschrijf `_site_sky` dan met een leeg bestand — dit is ook het voorbeeld dat "een skin gedeelde partials kan overschrijven".
- **Licht/donker**: `data-theme` hangt aan de `<html>`-tag, met twee sets variabelen in `style.css`. Een inline script bij het eerste scherm voorkomt flikkeren.
- **Kaartstijl-authenticatiepagina's**: inloggen / registreren / verificatie in twee stappen zijn allemaal gecentreerde kaarten; de stijlen komen uit de kern-CSS en de skin zorgt alleen voor de layout.
- **Mobiele lade**: de partial `_mobile_menu`, na het inloggen met een meldingsbadge.

## Wat gebruikers zien

- Startpagina: titel + ondertitel + twee knoppen + inhoudsblokken (de blokken komen uit de hook `homepage.sections`).
- Kop: logo, navigatie (`Nav::items()`), taalselector (wanneer wisselen is toegestaan), themaomschakelaar, meldingspictogram.
- Voettekst: copyrightregel (ondersteunt `[tekst](link)`), beleidslinks, `Powered by Nomen`.

## Aanpassingssuggesties

| Wat aanpassen | Waar |
| --- | --- |
| Kleuren | Overschrijf de CSS-variabelen op beide plekken `:root` en `[data-theme="light"]` |
| Startpaginatekst / knoppen | Beheer "Startpagina", de skin hoeft niet aangeraakt te worden |
| Sterrenhemel verwijderen | Overschrijf het template `_site_sky` |
| Voettekst | Kopieer `config/footer.example.php` naar `config/footer.php` |
| Navigatie-items in de kop | De hook `nav.items`, verander de layout niet |

## Valkuilen

- **Verwar `landing.php` en `home.php` niet**: eerstgenoemde is het eigen landingspagina-template van deze skin, laatstgenoemde de standaard startpagina van de kern. Wanneer het beheer de startpagina op "standaardmodus" zet, wordt `home.php` gebruikt.
- **Voeg geen PHP-header toe aan `app.php` / `admin-app.php`**: de Vue-componenten tekenen hun eigen navigatie; een extra header stapelt twee lagen.
- **Denk er na CSS-wijzigingen aan `?v=` te wijzigen**: het versienummer van `style.css` staat vast in de layout; als je het bestand wijzigt zonder de versie te wijzigen, leveren browser en CDN nog steeds de oude op.

## Broncode

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
