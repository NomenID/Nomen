<h1>Template-overrides</h1>

De manier waarop een skin de opmaak verandert, is **een bestand met dezelfde naam plaatsen**. Wanneer de core `login` rendert, zoekt hij eerst in de skinmap; als hij het daar vindt, gebruikt hij die van jou, anders die van de core.

## Zoekvolgorde

`Response::view('login', $data)`:

1. `skins/<skin>/templates/login.php` van de huidige skin
1. `skins/<default>/templates/login.php` van de standaardskin
1. `templates/login.php` van de core

Plugintemplates (`@<slug>/<name>`) kennen een extra laag:

1. Huidige skin `skins/<skin>/templates/@example/list.php`
1. Standaardskin `skins/<default>/templates/@example/list.php`
1. Eigen template van de plugin `plugins/example/templates/list.php`

Daarom **kunnen plugintemplates ook door de skin een uniforme uitstraling krijgen** — dit is de sleutel waardoor plugins en skins apart onderhouden kunnen worden.

## Wat moet je overriden

| Wat te veranderen | Override | Uitleg |
| --- | --- | --- |
| Opmaak van de inlogpagina | `templates/login.php` | De veldnamen van het formulier en `action` mogen niet veranderd worden; als je ze verandert, werkt inloggen niet meer |
| Registratiepagina | `templates/register.php` | Zelfde als hierboven |
| Startpagina | `templates/home.php` | Gaat het alleen om de opmaak, dan kun je titel en knoppen beter aanpassen via "Startpagina" in het beheerpaneel |
| Omhulsel van speciale pagina's | `templates/special.php` | Versiepagina's en licentiepagina's gebruiken dit allebei |
| De vier pagina's voor accountherstel | `templates/recovery*.php` | De vier horen bij elkaar; verander je er één, verander ze dan allemaal |

Welke variabelen elk template kan gebruiken, zie je in [Template-referentie](../templates/index.nomen) — dat document wordt gegenereerd vanuit alle `Response::view()`-aanroepen en is betrouwbaarder dan een handgeschreven lijst.

## Variabelen komen van de aanroeper

De variabelen in een template komen uit de array in `Response::view('login', [...])`; een skin kan niet zomaar een extra variabele eisen. Om een template een extra variabele te geven, moet je de code van de core aanpassen — dus **gebruik bij het overriden van een template de oorspronkelijke variabelen** en voeg er zelf geen toe.

Een concreet voorbeeld (de variabelen van `templates/login.php`):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Bij het aanpassen van de opmaak behoud je al deze variabelen en raak je alleen de HTML-structuur en classes aan.

## Pagina-omhulsel en inhoudsniveaus

Layouts (`layouts/`) verzorgen het omhulsel; templates (`templates/`) verzorgen de inhoud. Die twee zijn gescheiden:

- Alleen koptekst/voettekst veranderen → pas het layout aan
- Alleen de binnenkant van een pagina veranderen → pas het template aan
- Kleuren veranderen → pas CSS-variabelen aan (zie [Statische bronnen](assets.nomen))

Alle HTML van de pagina in het template kopiëren en het layout alleen `$content` laten bevatten werkt ook, maar dan loop je achter wanneer de core het layout bijwerkt (bijvoorbeeld met een nieuwe meta-tag). **Kun je alleen het layout aanpassen, kopieer het template dan niet.**

## De drie modi van de startpagina

De startpagina is geen vast template; het hangt af van hoe "Startpagina" in het beheerpaneel is geconfigureerd:

| Modus | Rendering |
| --- | --- |
| Standaard | `templates/home.php` |
| Een Pages-pagina aanwijzen | `templates/home-page.php` (inhoud komt uit de pagina-inhoud) |
| `config/home-*.php` | `templates/home-custom.php` (omhulsel; inhoud wordt door dat bestand teruggegeven) |

Het overriden van `home.php` beïnvloedt alleen de eerste modus. Wisselt de sitebeheerder van modus, dan heeft jouw override geen effect meer — dat is verwacht gedrag, geen bug.

## Eigen fragmenten van de skin

Een skin kan een eigen `partials/` hebben, direct `require`d in het layout:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Fragmenten die niet bedoeld zijn om te worden overriden, kun je gerust zo schrijven**; wil je ook dit fragment vervangbaar maken door een andere skin in plaats van de 'huidige skin' (bijvoorbeeld omdat je een skinfamilie hebt gemaakt), zet het dan in `templates/` en haal het op met `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

De twee publieke fragmenten van de core (`_lang_picker`, `_mobile_menu`) werken precies zo; skins kunnen ze overriden en plugins kunnen ze hergebruiken.

## Verander geen corebestanden

`templates/` en `public/css/` zijn van de core; als een skin ze verandert, worden de wijzigingen bij de volgende upgrade overschreven. Doe alle wijzigingen in de skinmap:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Controlelijst

- [ ] Geen van de variabelen in het overriden template ontbreekt
- [ ] `method` / `action` / veldnamen / CSRF-veld van het formulier zijn niet aangeraakt
- [ ] De drie modi van de startpagina elk één keer gewisseld en bekeken
- [ ] Terug naar de standaardskin gewisseld en de site werkt nog steeds (dat bewijst dat de override de core niet vervuilt)
