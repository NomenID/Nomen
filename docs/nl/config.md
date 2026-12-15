<h1>Configuratieoverzicht</h1>

De configuratie kent drie lagen, van hoogste prioriteit naar laagste:

```
.env  →  config/installed.php  →  letterlijke waarden in config/*.php
```

Bestanden zoals `config/app.php` lezen eerst `.env`, daarna `installed.php`, en gebruiken alleen de in het bestand geschreven standaardwaarden als geen van beide bestaat. Wat de pagina 'Instellingen' in het beheerpaneel verandert, gaat naar de tabel `site_settings` in de database, met **hoger** prioriteit dan de drie lagen hierboven (het is een runtime-override).

## Wat elk van de drie plekken beheert

| Plek | Wie verandert het | Gaat in git |
| --- | --- | --- |
| `.env` | beheer (ops), handmatig | niet (geblokkeerd door `.gitignore`) |
| `config/installed.php` | gegenereerd door de installatie, daarna handmatig bewerkt | niet (uitgesloten bij implementatie) |
| `config/*.php` | ontwikkelaars / sitebeheerders bewerken standaardwaarden | wel |
| `config/autoupdate.php` | sitebeheerder configureert updatesource / back-ups / planning | het sjabloon wel; de door de site gewijzigde versie blijft bij upgrade behouden |
| `config/passwords.php` | wachtwoord-hashalgoritme / parameters / upgradebeleid | het sjabloon wel; de door de site gewijzigde versie blijft bij upgrade behouden |
| 'Instellingen' in het beheerpaneel | sitebeheerder | in de database |

**Sluit `config/installed.php` en `.env` uit bij upgrade**, anders is het een herinstallatie; sites die `config/autoupdate.php` hebben gewijzigd, moeten het ook uitsluiten (automatische updates overschrijven het zelf niet).

Optionele configuratiebestanden (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **gebruiken bij afwezigheid ingebouwde standaardwaarden** zonder foutmelding; `config/app.php` (inclusief de databaseverbinding) en `installed.php` blijven verplicht.

## Site-lokale wijzigingen: `config/NomenModification.php`

Wanneer je voor een kleine wijziging geen plugin wilt schrijven, zet de code dan in dit bestand. Het draait na het laden van de plugins en kan direct `Nomen\Src\Hooks::add()` en `Nomen\Src\Nav::add()` gebruiken — hooks en navigatie werken precies zoals in plugins. Upgrades overschrijven het niet (net als bij andere `config/*.php`-bestanden blijft de siteversie behouden).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Navigatie-items worden geregistreerd vóór de kernnavigatie; items met dezelfde naam als kernitems worden overgenomen door de kern. Om label / zichtbaarheid van een kernnavigatie-item te wijzigen, gebruik je de `nav.items`-hook. Dit bestand draait vroeg in de request; zet er geen output, zwaar werk of logica in die afhangt van de aanmeldstatus.

## Extern domein voor uploadbestanden

Avatars, app- en inlogpictogrammen en bijlagen bij accountherstel gebruiken standaard `/assets/...` van deze site. Wil je dat browsers deze bestanden van een ander domein laden, configureer dat dan in `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` vervangt alleen het domein en behoudt het pad `/assets/<type>/...`; `types` vervangt de volledige prefix voor één type (anders wordt `base_url` gebruikt). Nomen wijzigt alleen de gegenereerde links; **de bestanden blijven op deze site staan**: spiegel, proxy of synchroniseer de bijbehorende mappen onder `public/assets/` zelf naar dat domein, ook nieuwe uploads, anders krijg je 404. Voor het externe domein wordt HTTPS aanbevolen: de standaard CSP `img-src` staat alleen `https:` toe, dus een http-domein wordt geblokkeerd zodra je op enforce staat. Avatars die al een `http(s)://`-link zijn blijven ongewijzigd en gebruiken het externe domein niet. Plugins kunnen URL's overschrijven met de `asset.*`-hooks; zie de hookreferentie.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 willekeurige tekens>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<wachtwoord>
# Gebruik deze regel voor SQLite, met driver ingesteld op sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<wachtwoord>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**Een `.env` met CRLF is prima** (wordt getrimd bij het parsen), maar zet geen spaties in waarden buiten de aanhalingstekens.

## installed.php

Wat de installatie schrijft, ongeveer:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 willekeurige tekens>',
    'secret' => '<willekeurig>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Een paar sleutels die snel over het hoofd worden gezien:

| Sleutel | Beschrijving |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` van OAuth en e-maillinks gebruiken het allemaal — **bij een domeinwissel moet dit hier worden gewijzigd** |
| `app.pretty_urls` | `false` gebruikt `index.php?page=`; zet dit aan wanneer geen nette URL's zijn geconfigureerd |
| `app.features` | de optionele functies `guardians` / `country`, standaard uit |
| `pepper` | doet mee aan wachtwoord-hashing; **nooit wijzigen zodra er gebruikers zijn** |
| `redis.db` | wanneer meerdere programma's één Redis delen, geef elke site een eigen database |

## config/\*.php

De sleutel-voor-sleutel uitleg van elk bestand heeft eigen pagina's in [configuratiereferentie](config/index.nomen). Hier alleen hoe je ze wijzigt:

```php
// config/brand.php: standaardwaarden bewerken
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

De letterlijke waarden hier bewerken heeft alleen effect op het geval 'geen van beide eerste twee lagen bestaat'. Waarden die al in het beheerpaneel zijn ingesteld, worden niet terug overschreven.

## Beheerinstellingen

Beheer → pagina 'Instellingen', geschreven in `site_settings`:

| Sleutel | Beschrijving |
| --- | --- |
| `security.login_2fa` | sitebreed beleid voor verificatie in twee stappen |
| `cache.backend` | cache-backend |
| `api.nomen_api` | hoofdschakelaar van de site-API |
| `homepage.*` | modus van de homepagina, titel, knoppen, links |
| `login.method_*` | schakelaars voor de vijf aanmeldmethoden |
| `security.2fa_method_*` | schakelaars voor verificatiemethoden in twee stappen (`oauth_<slug>` komt overeen met externe providers) |

Beheerwijzigingen werken **meteen** (de volgende request leest de database); geen PHP-reload nodig.

## Wanneer wijzigingen werken

| Wat gewijzigd | Hoe het werkt |
| --- | --- |
| `.env` / `config/*.php` | volgende request. Bij actief opcache en uitgeschakelde tijdstempelcontrole PHP-FPM herladen |
| Beheerinstellingen | volgende request |
| Frontend `frontend/` | herbouwen (`npm run build`); niets nodig bij implementatie vanuit een releasepakket |
| Skin / plugin | volgende request |
| nginx | eerst `nginx -t`, daarna `reload` |

## Controleren dat de configuratie werkt

```bash
# De versie die op deze site daadwerkelijk draait
curl -s https://your-site.example/api/version

# De officiële releasebron (official-plugin; alleen de officiële site heeft hem)
curl -s https://nomenid.org/official-api/releases/latest

# De versiepagina toont de sitenaam, skin en taal
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Wanneer een verkeerde configuratie de site verhindert te starten, zet `APP_DEBUG=1` tijdelijk aan (**direct weer uit na de controle**) om precies te zien welk bestand en welke regel.

## Valkuilen

- **`config/app.php` gewijzigd maar geen effect**: er staat een sleutel met dezelfde naam in `.env` of `installed.php` (hogere prioriteit).
- **Domein alleen in nginx gewijzigd**: `base_url` ongemoeid, dus aanmeld-callbacks en e-maillinks wijzen allemaal naar het oude domein.
- **`config('app.pepper')` levert niets op**: de configuratiebestanden worden integraal met `require` ingeladen; lees sleutels met `$config['pepper']`.
- **`installed.php` overschreven door een upgradepakket**: dat is een herinstallatie — de database verbindt niet en de `pepper` is veranderd.

## Checklist

- [ ] `.env` en `installed.php` staan beide in de back-ups
- [ ] `base_url` komt overeen met het echte adres (inclusief https)
- [ ] `APP_PEPPER` op een veilige plek bewaard
- [ ] `APP_DEBUG` uit in productie
- [ ] Na configuratiewijzigingen gecontroleerd met `/api/version`
