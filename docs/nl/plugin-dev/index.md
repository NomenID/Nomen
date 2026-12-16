<h1>Een plugin schrijven</h1>

Een plugin is een map `plugins/<slug>/` met daarin een `plugin.json`. Een plugin installeren vereist geen wijzigingen aan de kerncode: zet hem in `plugins/` en activeer hem met `php bin/nomen plugins enable <slug>` (dat schrijft de mapnaam in de `enabled` van `config/plugins.php`).

Deze pagina begint bij de skelet-repository en bouwt die stap voor stap om tot een werkende plugin. De volgende pagina's behandelen achtereenvolgens het manifest, hooks, pagina's, beheerpagina's, templates, front-end-slots, migraties, de API en meertalige ondersteuning.

## 1. Het skelet ophalen

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Of kopieer de map gewoon. Het skelet bevat al één speciale pagina, één hook en één stylesheet:

```
example/
├── plugin.json            清單
├── src/Plugin.php         boot + 鉤子處理函數
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Activeer hem:

```bash
php bin/nomen plugins enable example
```

Deze stap voert de eigen migraties van de plugin uit, roept de `install` / `enable` callbacks uit het manifest aan en schrijft daarna `config/plugins.php`. Je kunt ook direct de `enabled`-array in dat bestand aanpassen — zelfde effect, alleen worden de callbacks overgeslagen.

Bezoek `/special/example` en je ziet het kleine tabelletje dat het skelet meelevert; boven aan de aanmeldpagina verschijnt een extra meldingsregel.

```bash
php bin/nomen plugins list
```

toont alle plugins met hun drie toestanden: `ingeschakeld` / `niet ingeschakeld` / `ingeschakeld maar laden mislukt`. Boven een regel die niet laadt staat meestal nog een regel met de reden, bijvoorbeeld `vereist Nomen >=1.5.0, huidige 1.3.10`.

## 2. Wat gebeurt er als een verzoek binnenkomt

1. `public/index.php` roept `Plugins::boot()` aan.
1. Leest `enabled` uit `config/plugins.php`, sorteert de volgorde op `requires.plugins` en leest daarna elk `plugins/<slug>/plugin.json`.
1. Controleert `requires` (de Nomen-versie, PHP-extensies, afhankelijke plugins). Is er iets niet voldaan, dan wordt de plugin overgeslagen, komt er een regel in `error_log` en verschijnt er niets op de pagina.
1. Registreert het PSR-4-voorvoegsel van `autoload`, koppelt `hooks`, `provides`, `permissions`, `settings`, pagina's, koppelpunten, `assets`, `schedule` en roept als laatste `boot` aan.
1. Kernenroutes worden ná pluginroutes geregistreerd, dus plugins kunnen ingangen als `/login` of `/oauth/*` niet overschrijven.

`boot` draait slechts één keer en is geschikt voor het registreren van routes, beheerpagina's en CLI-opdrachten. **Doe geen** databasequery's, verstuur geen e-mail en schrijf geen logs in `boot` — hij draait bij elk verzoek.

## 3. Eerste wijziging: de slug hernoemen

De slug van het skelet is `example`; hem hernoemen naar je eigen naam (bijvoorbeeld `bookmarks`) raakt vier plekken:

| Plek | Wat te wijzigen |
| --- | --- |
| De mapnaam | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, het `autoload`-voorvoegsel en de klassennamen in `boot` en hooks |
| `src/Plugin.php` | De regel `namespace Nomen\Plugin\Bookmarks;` |
| De `Assets`-registratie | `Plugins::style('bookmarks', 'bookmarks.css')`, plus de naam van het assetbestand |

Het gebruikelijke namespace-voorvoegsel is `Nomen\Plugin\<slug met een hoofdletter>`, met als map `src/`. Klassenaam en bestandsnaam moeten overeenkomen, anders kan PSR-4 ze niet vinden.

## 4. Deze pagina wijzigen

`renderStatus()` van `src/Plugin.php` geeft een HTML-string terug en de kern plaatst die in de schil van de speciale pagina:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<template>', $data)` rendert `templates/status.php` en geeft het resultaat als string terug. De data wordt als associatieve array meegegeven en in de template direct als variabele gebruikt (via `extract()`).

Alle uitvoer in templates moet geëscaped worden — dat is een harde eis:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Tekst wijzigen betekent het woordenboek wijzigen

De sleutels van `t()` zijn **Engelse brontaalzinnen**, geen korte id's. `t('Bookmarks')` wordt op een Engelse site ongewijzigd weergegeven; op een Chinese site zoekt hij de vertaling voor `"Bookmarks"` op in `i18n/zh-hans.json`; is die er niet, dan valt hij terug op de Engelse zin.

Een nieuwe tekst toevoegen betekent dus twee dingen: schrijf in de code `t('English sentence.')` en voeg de zin daarna toe aan `i18n/en.json` (sleutel = waarde) en `i18n/zh-hans.json` (sleutel = Chinese vertaling). Ontbrekende talen vallen gewoon terug op het Engels, zonder foutmelding.

## 6. Debuggen

- **Wit scherm / 500**: bekijk het PHP-foutenlogboek (`/www/wwwlogs/<domein>.error.log`; lokaal de uitvoer van `php -S`). Een plugin die niet laadt is niet per se een fatale fout; `plugins list` markeert hem.
- **Wijzigingen hebben geen effect**: als opcache aanstaat en tijdscontrole uit is, herlaad je PHP-FPM; gewone PHP-bestanden werken meestal meteen na opslaan en verversen.
- **Route geeft 404**: `Plugins::route()` werkt alleen binnen `boot`; zelfs als het koppelpunt in `plugin.json` staat, moet je de routes zelf registreren.
- **Hooks draaien niet**: controleer eerst met `php bin/nomen plugins list` dat de plugin `ingeschakeld` is en kijk dan of de klasse- en methodenamen in `hooks` van het manifest correct gespeld zijn.

## 7. Wat je niet moet doen

- **Alter geen kerntabellen.** De structuur van kerntabellen is geen plugin-API en verandert bij upgrades. Wil je gegevens opslaan, gebruik dan je eigen tabellen (zie [Migraties en opdrachten](migrations.nomen)).
- **Stop `vendor/` niet in de pluginmap.** Installeer afhankelijkheden in de projectroot; de plugin gebruikt gewoon de autoloader.
- **Schrijf geheimen, tokens of wachtwoorden niet in `ActivityLog` of in meldingsteksten.** Zowel de beheeromgeving als CSV-export voert ze uit.
- **Plugins draaien PHP met volledige rechten**, gelijk aan sitecode. Installeer alleen plugins die je vertrouwt.

## Verder

| Wat wil je zien | Waar naartoe |
| --- | --- |
| Elk veld van `plugin.json` | [Manifestvelden](manifest.nomen) |
| Beschrijvingen schrijven, syntaxis registreren | [NomenCode](../nomencode.nomen) |
| Hooks koppelen om gedrag te wijzigen | [Hooks](hooks.nomen) |
| Pagina's, routes en publieke ingangen toevoegen | [Pagina's en routes](pages-and-routes.nomen) |
| Beheerpagina's toevoegen | [Beheerpagina's](admin-pages.nomen) |
| UI aan front-endpagina's koppelen | [Front-end-slots](ui-slots.nomen) |
| Templates en statische assets | [Templates en assets](templates-and-assets.nomen) |
| Tabellen maken, migraties draaien, opdrachten registreren | [Migraties en opdrachten](migrations.nomen) |
| Inschakelen, uitschakelen, verwijderen, upgraden | [Levenscyclus](lifecycle.nomen) |
| Modules toevoegen aan `/nomen-api` | [Site-API](api.nomen) |
| Meertaligheid | [Meertaligheid](i18n.nomen) |
| Mobiele status pollen | [Mobiele status en bevestiging op de telefoon](mobile-status.nomen) |
| Uitbrengen | [Release](release.nomen) |
