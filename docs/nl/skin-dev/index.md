<h1>Een skin schrijven</h1>

Een skin bepaalt hoe een site eruitziet; hij raakt de routes en de gegevens niet aan. Een skin is een map `skins/<slug>/` met daarin `skin.json`.

Dit artikel begint bij het skelet. De volgende artikelen behandelen achtereenvolgens indelingen, sjabloonoverschrijvingen, statische assets en releases.

## 1. Het skelet opzetten

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

Het skelet bevat alle drie de indelingen, plus het footer-fragment en de twee taalbestanden:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Inschakelen:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Om dit de standaardweergave van een nieuwe site te maken, zet je `default` ook op `example`. De persoonlijke keuze van gebruikers staat in `users.skin`, bezoekers die niet zijn ingelogd krijgen `default`.

## 2. Alle drie de indelingen zijn verplicht

| Indeling | Gebruikt door |
| --- | --- |
| `default` | Alle direct gerenderde pagina's: startpagina, inloggen, registreren, documentatie, speciale pagina's en plug-inpagina's |
| `app` | Het toepassingsgedeelte na het inloggen (dashboard, instellingen, berichten); de inhoud is het montagepunt van de Vue single-page-app |
| `admin-app` | De admin-app, ook een Vue single-page-app |

**Als er een indeling ontbreekt, wordt er niet teruggevallen op de core** (die heeft geen indelingen), maar alleen op de gelijknamige indeling van de **standaardskin**. Als deze skin zelf de standaardskin is, geeft die pagina direct een 500. Schrijf dus alle drie, ook al zijn `app` / `admin-app` alleen maar uit het skelet gekopieerd.

## 3. Waar een skin aan mag zitten

| Kan | Kan niet |
| --- | --- |
| Indelingen, kleuren en typografie aanpassen | Routes en POST-verwerkingslogica wijzigen |
| Elke core-sjabloon overschrijven | CSRF omzeilen |
| Plug-in-sjablonen overschrijven zodat plug-ins de sitehuisstijl volgen | Ervan uitgaan dat een plug-in zeker is geïnstalleerd |
| Eigen CSS / JS toevoegen | Bedrijfsgegevens in sjablonen verwerken |

Skinsjablonen zijn PHP die direct via `require` worden geladen — **dat komt overeen met rechten op de sitecode**. Wees bij het installeren van een skin van derden net zo voorzichtig als bij een plug-in van derden.

## 4. Eerste wijziging

Wijzig de `<header>`-sectie in `layouts/default.php` en je ziet het effect meteen; opslaan en verversen is genoeg, je hoeft de cache niet te wissen.

Kleuren regel je via CSS-variabelen, niet door elke kleur apart aan te passen:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

De variabelenamen volgen die van de core in `public/css/style.css` (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary` enz.; de volledige lijst staat in [Statische assets](assets.nomen)). **Pas de CSS-bestanden van de core niet aan** — die worden door alle skins gebruikt.

## 5. Verifiëren

- Open elk van deze pagina's een keer: de startpagina, `/login`, `/register`, `/w/*` (alleen als Pages is geïnstalleerd) en `/special/version`.
- Ga na het inloggen naar `/dashboard` en `/settings` — die gebruiken de `app`-indeling.
- Ga naar `/admin` — die gebruikt de `admin-app`-indeling.
- Open de site een keer op een mobiele telefoon; navigatie en tabellen breken daar het snelst.
- Schakel een keer naar het Arabisch en controleer of RTL niet iets verkeerd spiegelt.

## 6. Lees eerst deze drie artikelen

| Wat je zoekt | Waar |
| --- | --- |
| Welke hooks je in een indeling moet aanroepen en welke variabelen er zijn | [Indelingen](layouts.nomen) |
| De zoekvolgorde voor het overschrijven van sjablonen | [Sjablonen overschrijven](templates.nomen) |
| Waar CSS / JS moeten staan en hoe asset-URL's worden gegenereerd | [Statische assets](assets.nomen) |
| De regels voor publiceren en inschakelen | [Publiceren](release.nomen) |
