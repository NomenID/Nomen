<h1>Statische assets</h1>

De CSS / JS van een skin staan in de eigen `assets/`-map van de skin en worden bediend via de `/skin-assets/<slug>/`-route van de core, met contenthash en 7 dagen cache. Kopieer geen bestanden meer naar `public/assets/skins/`.

De CSS van de core staat in `public/css/` en wordt door alle skins gebruikt. **Skins mogen geen corebestanden wijzigen**; die worden bij een upgrade overschreven.

## Als bestanden

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

In de layout genereer je de URL met `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` zijn de eerste 8 tekens van de md5 van de bestandsinhoud; ze veranderen automatisch als je het bestand wijzigt, je hoeft ze niet met de hand te schrijven. Assets worden alleen bediend als de skin is geïnstalleerd (`skins/<slug>/skin.json` bestaat); path traversal en extensies die niet op de whitelist staan worden geweigerd. Deze functie vereist Nomen 1.14.3+.

Kleine aanpassingen van enkele tientallen regels kunnen ook direct inline in de layout, maar die worden niet gecachet en elke wijziging maakt de hele pagina groter; gebruik voor echte skins de `assets/` hierboven.

## CSS-variabelen

Om de kleuren van een skin aan te passen overschrijf je deze variabelen; verander geen kleuren in de selectors. De core definieert een set in `public/css/style.css` (donker is de standaard, onder `[data-theme="light"]` staan de lichte kleuren); een skin hoeft alleen `:root` en `[data-theme="light"]` te overschrijven:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

Voor het lichte thema schrijf je `[data-theme="light"] { --color-bg: #ffffff; ... }`; **beide sets zijn nodig**, anders zie je bij het wisselen van thema dat de helft van de kleuren niet meegaat.

Gebruik in componenten:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Een fallback-waarde toevoegen `var(--color-bg-secondary, #161b22)` is robuuster: als de skin zelf een definitie mist, wordt het niet transparant.

## Donker / licht

- Maar één set kleuren schrijven = maar één thema ondersteunen. Schrijf beide sets, of doe alles via variabelen.
- De eindwaarde van het thema wordt door de layout in `<html data-theme>` gezet: zonder gebruikersvoorkeur volgt hij het systeem, en de gebruiker kan ook licht / donker vastzetten. Component-CSS kent alleen `[data-theme="light"]`; luister niet zelf naar `prefers-color-scheme`, anders botst dat met de lokale voorkeur van de site.
- Flits bij eerste weergave voorkomen: zet in de layout met een inline script `data-theme` vóór de CSS (dit snippet zit in de skeleton).

## RTL

Arabisch, Hebreeuws en Farsi moeten gespiegeld worden. De core heeft `public/css/rtl.css`, dat bij RTL-talen wordt geladen:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Schrijf in de eigen CSS van de skin geen directionele eigenschappen zoals `margin-left` / `padding-right`; gebruik `margin-inline-start`, `padding-inline-end`,`text-align: start`. Als je directionele eigenschappen schrijft, moet je ze in `rtl.css` opnieuw spiegelen; dat wordt makkelijk vergeten.

`<html dir="...">` wordt door de layout uitgevoerd (`I18n::dir()`); hardcode niet `ltr`.

## Lettertypen

`--font` bevat al een Chinese fallback (`Noto Sans SC`). Wil de skin andere lettertypen:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Eigen lettertypebestanden zet je in `assets/fonts/`; gebruik in CSS een relatief pad `url("fonts/foo.woff2")` — de CSS wordt bediend vanuit `/skin-assets/<slug>/skin.css`, dus het relatieve pad valt in de eigen `assets/` van de skin. `.woff2` heeft voorrang, `.woff` is de fallback. **Verwijs niet naar externe font-CDN's**; in sommige regio's laden ze gewoon niet en flitst de pagina.

## Afbeeldingen

- Voor iconen die de skin gebruikt heeft SVG voorrang; zet ze in `assets/`.
- Gebruik in CSS een relatief pad `url("images/foo.svg")`, of genereer in PHP het absolute adres met `Skins::assetUrl($self, 'images/foo.svg')`.
- Decoratieve afbeeldingen krijgen `alt=""`; voor afbeeldingen met informatie schrijf je een duidelijke `alt`.

## Checklist

- [ ] Assets worden gegenereerd met `Skins::assetUrl()`, geen handgeschreven `/assets/skins/`-paden
- [ ] Bekeken in het lichte thema (niet alleen donker getest)
- [ ] Bekeken in een RTL-taal
- [ ] Geopend op een telefoon, geen horizontale scrollbalk
- [ ] Geen enkel bestand in `public/css/` aangepast
