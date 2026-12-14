<h1>Merk en uiterlijk</h1>

Sitenaam, logo, copyright, juridische links, footer en startpagina komen allemaal uit twee plaatsen: de standaardwaarden in `config/brand.php` en de werkelijke waarden in "Instellingen" in het beheergedeelte. **Zet deze dingen niet vast in layouts en templates** — anders moet je een hoop bestanden aanpassen als de sitenaam verandert.

## Alle brand.php-sleutels

| Sleutel | Omgevingsvariabele | Beschrijving |
| --- | --- | --- |
| `name` | `BRAND_NAME` | sitenaam; gebruikt voor de titel, kop, footer en het e-mailonderwerpprefix |
| `base_url` | `APP_URL` | absoluut adres (`https://example.com`, zonder schuine streep aan het eind) |
| `support_email` | `SUPPORT_EMAIL` | openbaar ondersteuningsadres, getoond op pagina's |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | ontvanger voor beheerticketmeldingen, gescheiden van bovenstaande |
| `session_name` | `SESSION_NAME` | de naam van het sessiecookie |
| `logo` | `BRAND_LOGO` | sitelogo, gebruikt door kop / favicon / footer; leeg valt terug op het bijgeleverde icoon |
| `copyright` | `BRAND_COPYRIGHT` | copyrightregel in de footer; leeg toont niets |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | hun eigen omgevingsvariabelen | beleidspagina's; leeg toont ze niet |
| `policies` | — | maximaal drie beleidsregels; `role` is `privacy` / `terms` / `other` |
| `additional_terms` | — | extra voorwaarden, onbeperkt aantal, als eigen groep getoond |
| `legal_links` | — | de lijst met juridische-verklaringlinks op de authenticatiepagina's |
| `support_name` | `BRAND_SUPPORT_NAME` | naam van het ondersteuningsteam; leeg schrijft "ondersteuningsteam" |
| `footer_links` | — | array met footerlinks |
| `powered_by` | — | `Powered by Nomen` in de footer; `false` zet het uit |

## De copyrightregel kan een link bevatten

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[tekst](link)` wordt gerenderd als `<a>`; de rest wordt geëscaped. Alleen deze ene syntax wordt ondersteund — plak er geen HTML in.

## Het verschil tussen de drie soorten juridische links

| Sleutel | Waar verschijnt het | Aantal |
| --- | --- | --- |
| `policies` | het aanvinkvakje op de registratiepagina, de footer | maximaal 3, `role` bepaalt het doel |
| `additional_terms` | als eigen groep | onbeperkt |
| `legal_links` | onderaan de aanmeld- / tijdelijke-sleutelpagina's | onbeperkt; leeg valt terug op de drie van `privacy_url` |

Als het `label` van een `policies`-item leeg is, gebruiken `privacy` / `terms` woordenboek-sleutels (die vertaald worden) en moet `other` een eigen label krijgen.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Wat in het beheergedeelte is gewijzigd, wint**; `brand.php` bevat alleen standaardwaarden.

## Logo

Twee manieren:

1. Upload het in "Instellingen" in het beheergedeelte (135×135, limiet 2 MB, komt terecht in `public/assets/develops/`).
1. Geef direct een adres: `BRAND_LOGO=/assets/brand/icon.svg`.

Als de server GD mist of de map niet beschrijfbaar is, vervalt het uploaden automatisch tot "een link invullen". **De favicon gebruikt ditzelfde bestand**, dus het kan het beste een vierkant SVG- of PNG-bestand zijn.

## De drie startpaginamodi

Te kiezen in "Startpagina" in het beheergedeelte:

| Modus | Rendering | Wanneer gebruiken |
| --- | --- | --- |
| Standaard | `templates/home.php` | de meeste sites |
| Een opgegeven Pages-pagina | `templates/home-page.php` | wanneer de startpagina één document is |
| Eigen template | `templates/home-custom.php` + `config/home-*.php` | voor een volledig eigen layout |

Voorbeeld van een eigen template (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一段话说明这是干什么的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

In de array die het templatebestand teruggeeft, is `sections` een array van HTML-fragmenten. **Deze HTML wordt niet geëscaped**, dus schrijf alleen strings waar jij controle over hebt.

## Titel / ondertitel / knoppen van de startpagina

Deze onderdelen van de standaard startpagina worden uit het beheergedeelte gelezen; als ze leeg zijn vallen ze terug op de standaardwaarden uit het woordenboek:

| Instelling | Bij leeg |
| --- | --- |
| Titel | de sitenaam |
| Ondertitel | "Een sterrenstelsel van vrije accounts" (per taal vertaald) |
| Primaire knop | "Downloaden", verwijzend naar `/w/download` |
| Secundaire knop | "Demo", verwijzend naar `/login` |

De onderste linkrij (documentatie / versie-info / GitHub) kan per onderdeel verborgen worden en er kunnen eigen links worden toegevoegd.

## Footer

Alles gaat via `Footer::render()`: die zoekt eerst `config/footer.php` en valt anders terug op `partials/footer.php` van de huidige skin.

```bash
cp config/footer.example.php config/footer.php
```

Het fragment kan `$brand` / `$links` / `$layout` gebruiken. Plugins voegen links toe met `footer.links` en veranderen de uiteindelijke HTML met `footer.html`.

`config/footer.php` **gaat niet in git** (er staat site-specifieks in) en wordt ook niet overschreven bij upgrades.

## Andere plekken die het merk gebruiken

De waarden van `Brand` worden ook gebruikt door:

- het e-mailonderwerpprefix (`EmailTemplate::subjectPrefix()`)
- de TOTP-issuer (de naam die in authenticator-apps wordt getoond)
- de WebAuthn RP-name (de naam in de biometrische prompt)
- het titelprefix van meldingen binnen de site

Na een naamsverandering van de site veranderen al deze dingen mee; je hoeft ze niet stuk voor stuk aan te passen.

## Valkuilen

- **`base_url` met een schuine streep aan het eind**: samengestelde links worden `//login` en OAuth-callbacks matchen ook niet meer.
- **Sitenaam veranderd in het beheergedeelte maar e-mails tonen nog de oude naam**: het e-mailprefix leest dezelfde merkconfiguratie — controleer `app.name` in `installed.php`.
- **HTML in de copyrightregel**: alleen `[tekst](link)` wordt ondersteund; dingen als `<br>` worden letterlijk als tekst getoond.
- **Nadat `powered_by` is uitgezet**: de footer heeft geen ingang naar de versiepagina meer, dus puur HTML heeft geen link naar `/special/version`.

## Controlelijst

- [ ] Sitenaam, `base_url` en ondersteuningsadres zijn allemaal ingevuld
- [ ] Het logo is vierkant en de favicon wordt goed weergegeven
- [ ] De juridische links openen allemaal echte pagina's
- [ ] Alle drie startpaginamodi zijn elk een keer bekeken
- [ ] De copyrightregel en links in de footer kloppen
- [ ] Geopend op een telefoon
