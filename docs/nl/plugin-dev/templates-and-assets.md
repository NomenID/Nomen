<h1>Sjablonen en assets</h1>

De HTML van een plugin heeft maar twee uitwegen: een PHP-bestand in `templates/`, of direct strings samenstellen in de afhandelfunctie. **HTML van meer dan twintig regels stel je niet zelf samen**: zet het in een sjabloon, dan kan een skin het ook overschrijven.

## Sjablonen

```
plugins/example/
├── templates/
│   ├── status.php        inhoud van het paneel
│   └── list.php          lijstpagina
├── layouts/
│   └── wide.php          eigen layout van de plugin (optioneel)
└── assets/
    └── example.css
```

Renderen:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // pas de standaardlayout van de site toe
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // pas de eigen layout van de plugin toe
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // alleen het fragment, zonder layout
```

Na `@` komt de slug van de plugin. De variabelen die je in het sjabloon kunt gebruiken, zijn de sleutels van de array in het tweede argument (door `extract()` gehaald), dus:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

Het `@var`-commentaar bovenin het bestand is voor mensen, niet verplicht, maar PHP-editors gebruiken het voor aanvulling; het is het waard om te schrijven.

**Alle uitvoer moet worden geëscaped.** Een sjabloon is puur PHP, zonder automatische escape-laag; `<?= $row['title'] ?>` is XSS.

### Skin kan overschrijven

Zoekvolgorde (`Skins::template()`):

1. Huidige skin `skins/<skin>/templates/@example/list.php`
1. Standaardskin `skins/<skin>/templates/@example/list.php`
1. De plugin zelf `plugins/example/templates/list.php`

Voor de eigen layout van de plugin geldt hetzelfde: de skin plaatst hem in `skins/<skin>/layouts/@example/wide.php`. De plugin beheert dus de inhoud, de skin de vormgeving; als de beheerder van skin wisselt, veranderen de pluginpagina's mee.

### Kopieer gedeelde fragmenten niet zelf

Voor fragmenten die al in de site bestaan, gebruik je die van de core in plaats van er zelf een exemplaar in de plugin te kopiëren:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // taalkiezer
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // mobiel navigatiepaneel
```

`Skins::template()` geeft een pad terug; doe er `require` op en de variabelen komen uit de huidige scope. Ook deze fragmenten kan een skin overschrijven.

## Statische assets

Zet ze in `plugins/example/assets/`; ze worden geserveerd via `/plugin-assets/<slug>/<pad>`, dat de core al heeft geregistreerd.

Geef de voorkeur aan declareren in het manifest; de layout voert ze automatisch uit, en je kunt afhankelijkheden en op welke pagina's ze worden geladen duidelijk aangeven:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` is een pad-wildcard; leeg betekent de hele site. Zie [manifestvelden](manifest.md#assets) voor de velddetails.

Moet je op basis van runtime-waarden bepalen wat er wordt geladen, registreer het dan in `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

De twee manieren worden samengevoegd en ontdubbeld; wat in het manifest staat, komt eerst.

Het adres van een asset ophalen (voor als je `<img>` zelf in het sjabloon schrijft):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` genereert `/plugin-assets/example/icon.svg?v=<eerste 8 tekens van de inhoudshash>` — verander je het bestand, verandert het adres mee; geen handmatige `?v=` nodig.

### Wat kan er worden geserveerd

| Type | Extensie |
| --- | --- |
| Stijl | css |
| Script | js |
| Afbeeldingen | svg png jpg jpeg gif webp ico |
| Lettertypen | woff woff2 ttf |
| Gegevens | json |

Alle andere typen geven altijd 404. `.php`, `.sql`, `.env` en dergelijke worden nooit geserveerd, en het pad kan `assets/` niet verlaten.

De asset-reactie bevat `Cache-Control: public, max-age=604800` (7 dagen). **Als je het bestand wijzigt maar het versienummer niet**, kunnen CDN en browser nog de oude versie pakken; het mtime-versienummer van `assetUrl()` lost dit op — schrijf je het adres zelf, voeg dan `?v=<8 willekeurige tekens>` toe.

### CSS gebruikt de variabelen van de site

De pluginstijl moet de licht/donker-modus van de site volgen; schrijf geen vaste kleuren:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

De tweede parameter van `var()` is de terugvalwaarde, gebruikt wanneer de skin die variabele niet definieert. Zie [statische assets van skins](../skin-dev/assets.nomen) voor de volledige variabelentabel. De merkkleur alleen als accent, niet als groot vlak.

## Componenten van anderen uitbreiden

Er is één geval waarin een plugin geen pagina uitvoert, maar een component van de core een mogelijkheid toevoegt. De afspraak is **globale objecten + mogelijkheidsdetectie**; kan de core het niet krijgen, dan degradeert hij:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // de core tekent met deze twee velden de <svg>
    }
};
```

Aan de kant van de core:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // gebruik de mogelijkheid die de plugin biedt
} else {
    // degradeer: toon tekst zodat de gebruiker het handmatig invoert
}
```

Het bestaande voorbeeld is de plugin `totp-qr`: hij tekent in de browser de QR-code voor verificatie in twee stappen; het geheim verlaat de site niet; zonder deze plugin toont de instellingenpagina alleen de geheim-tekst. Onthoud bij het schrijven van zulke plugins: **de core moet kunnen draaien zonder te weten dat je bestaat**; laat het scherm niet wit worden alleen omdat de plugin ontbreekt.

## Checklist

- [ ] Elk `<?=` in het sjabloon heeft `htmlspecialchars()`
- [ ] `@<slug>` komt overeen met de mapnaam
- [ ] Alle assets zijn geregistreerd via `Plugins::style()` / `script()`; geen handmatig `<link>` in sjablonen
- [ ] Kleuren gebruiken CSS-variabelen; zowel licht als donker getest
- [ ] Op de telefoon geopend (lijstpagina's van plugins lopen het makkelijkst horizontaal over)
