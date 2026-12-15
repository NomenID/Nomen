<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Een vrij sterrenstelsel van accounts.

Nomen is vrije software waarmee je het accountsysteem voor je websites regelt: registratie, aanmelding en autorisatie — het verzorgt het allemaal. Installeer je één exemplaar, dan kunnen meerdere van je sites dezelfde accounts delen; gebruikers houden één identiteit aan en hoeven zich niet op elke site opnieuw te registreren.

Accountgegevens staan op je eigen server en passeren geen derde partij. De code wordt onder GPL-3.0-only uitgebracht; je kunt hem zelf implementeren, aanpassen en verder verspreiden.

De technologiestack is PHP + MySQL / MariaDB / SQLite.

## Officiële instanties

- [nomenid.org](https://nomenid.org/): de officiële site, met documentatie op de site zelf (`/w`), downloads en versie-informatie
- [id.caellab.com](https://id.caellab.com/)

Beide instanties draaien dezelfde kern.

## Hoe het werkt

Nomen regelt alleen accounts en identiteit; elke aangesloten site draait zijn eigen zaken. Klikt een gebruiker bij site A op aanmelden, dan wordt hij doorgestuurd naar Nomen om de authenticatie te voltooien en keert hij met het resultaat terug naar site A; bij site B werkt de identiteit waarmee hij al is aangemeld direct.

Sites koppelen met Nomen via OAuth 2.0. Een standaard OIDC-client kan ook direct aansluiten door het discovery-document (`/.well-known/openid-configuration`) te lezen.

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Of een site Nomen gebruikt en of hij accounts met andere sites deelt, bepaalt de beheerder van die site zelf.

## Snel aan de slag

1. Download de bijpassende versie uit het [releasepakket](https://dl.caellab.com/file/nomen/) en pak het uit in je sitedirectory
1. Richt de webroot op `public/`
1. Bezoek de site en doorloop de installatiewizard

Je kunt ook vanaf de opdrachtregel installeren: `php bin/nomen install`.

Na de installatie en na elke upgrade wordt de hostnaam van de site, het versienummer en het gebeurtenistype (installatie / upgrade) één keer aan nomenid.org gemeld; sites die op een lokale machine of in een privénetwerk staan, melden niet. Wil je liever niets melden, zet dan `enabled` in `config/report.php` op `false` — dat kan vóór de installatie of vóór een upgrade, beide werken.

Nginx heeft een extra rewrite-regel nodig; zie [Implementatie](#implementatie) hieronder voor de serveromgeving, geplande taken en upgrades. De overige details staan in [INSTALL.nomen](INSTALL.nomen).

## Functies

**Accounts**

- Aan één gebruikersnaam kunnen maximaal 5 e-mailadressen worden gekoppeld, waarvan er één als voorkeursadres wordt ingesteld
- Zes aanmeldmethoden: wachtwoord, e-mailverificatiecode, tijdelijke sleutel, Passkey (WebAuthn), aanmelding via derden en aanmelding met QR-code
- Aanmelding via derden ondersteunt GitHub, Google, Microsoft en CaelLabID en kan ook op elke standaard OAuth 2.0-provider aansluiten
- Een aanmeldsessie blijft standaard 30 dagen actief, wordt bij elk gebruik verlengd en duurt maximaal 90 dagen. Staat „Dit is een openbaar apparaat” aangevinkt, dan geldt de sessie alleen zolang de browsersessie duurt
- Bekijk actieve apparaten en meld één afzonderlijke sessie af
- Avatar, taal- en skinvoorkeuren, e-mailbeheer, wachtwoord wijzigen en account verwijderen

**Beveiliging**

- Wachtwoordloos aanmelden met Passkey; voor tweestapsverificatie kun je TOTP, een e-mailverificatiecode, het accountwachtwoord of een ingeschakelde aanmelding via derden gebruiken, en herstelcodes zijn altijd beschikbaar
- Aanmeldmethoden en tweestapsverificatiemethoden kunnen in het beheerpaneel stuk voor stuk worden in- en uitgeschakeld; je kunt ook een standaard aanmeldmethode voor de site instellen, en plugins kunnen nieuwe methoden registreren
- Zijn je inloggegevens kwijtgeraakt, dan is er een herstelverzoekprocedure: de gebruiker dient een verzoek in, een beheerder beoordeelt het, en na goedkeuring wordt een eenmalige herstellink gestuurd
- Rekenkundige CAPTCHA, snelheidsbeperking bij aanmelding en API's, en beveiligingsresponsheaders zoals CSP

**Identiteit en API's voor externe partijen**

- OAuth 2.0-autorisatiecodestroom, met PKCE beperkt tot S256
- OpenID Connect: `/oidc/jwks.json`, met een nonce in de id\_token
- `/api/userinfo` geeft op basis van de verleende scope `sub`, gebruikersnaam, weergavenaam, avatar en e-mailadres terug
- Ontwikkelaars kunnen op het open platform zelf applicaties aanmaken en callback-URL's en scopes configureren
- Read-only site-API: `/nomen-api`
- Bot-sleutels (optioneel): verleen beperkte sleutels aan scripts, CI en aangesloten sites, geautoriseerd per platform en scope, met optionele site-whitelists en vervaldata, op elk moment in te trekken

**Gezin en bescherming van minderjarigen (optioneel)**

- Een mechanisme voor ouderlijke toestemming waarvoor het e-mailadres van een ouder vereist is
- Ouders kunnen het wachtwoord van een kind resetten en het account tijdelijk vergrendelen, maar kunnen de overige persoonlijke gegevens van het kind niet zien
- De regels voor de leeftijd van toestemming worden toegepast volgens het land of de regio die bij de registratie is gekozen

**Documentatie en zoeken**

- Ingebouwde documentatiepagina's: de inhoud kan in Markdown of NomenCode worden geschreven; met een inhoudsopgave, een zijbalk met de paginaboom en vorige/volgende-navigatie; elke wijziging bewaart een snapshot met regel-voor-regelvergelijking. Documenten kunnen worden geïmporteerd en er wordt automatisch een sitemap gegenereerd
- Zoeken binnen de site raadpleegt standaard de database en kan worden omgeschakeld naar Meilisearch, OpenSearch of Elasticsearch
- Meldingen binnen de site

**Beheer en onderhoud**

- Een beheerpaneel als Vue single-page applicatie: pagina's voor gebruikers, applicaties, endpoints, herstelverzoeken, machtigingen, logs, terminal, site-instellingen en plugins
- Beheerdersmachtigingen worden per groep toegewezen: geef een groep mogelijkheden op de pagina „Machtigingen” en vink groepen aan in de gebruikersgegevens; menu's en API's gaan dan samen in werking
- De mogelijkheden om updates te installeren, geplande taken uit te voeren, logs te wissen, elk account te verwijderen en de terminal te openen kunnen niet met de `*`-wildcard worden gegeven — ze moeten per groep apart worden aangevinkt; de groep `superadmin` heeft ze allemaal, en de beheerder die tijdens de installatie wordt aangemaakt is er lid van
- Beheerders met terminalmachtiging kunnen op de pagina „Terminal” in het beheerpaneel `sudo` typen om de Nomen Sudo Mode binnen te gaan: open de verificatielink en verifieer met Passkey, TOTP, een e-mailverificatiecode of een wachtwoord. `php bin/nomen sudo` op de server betreedt dezelfde reeks opdrachten
- Het beheerpaneel kan accounts aanmaken, wachtwoorden resetten en de tweestapsverificatie van een account uitschakelen; accounts die je zelf hebt aangemaakt en minder dan 3 dagen oud zijn, kunnen worden verwijderd; al het overige wordt in de Nomen Sudo Mode verwijderd
- Het activiteitenlogboek is verdeeld over vier ernstniveaus en kan worden gefilterd op niveau, type, uitvoerder en doelwit, met voor/na-vergelijking van veldwaarden en CSV-export
- Controles voor sitegezondheid: PHP en extensies, database, directorymachtigingen, cron, e-mail, cache, updates, schijf en meer; plugins kunnen eigen controles toevoegen
- De activiteiten-/nieuwskaarten op het dashboard kunnen op en neer worden herschikt en worden per beheerder opgeslagen
- Geplande taken hebben maar één cron-regel nodig. Geen cron configureren heeft geen invloed op het normale gebruik — geplande taken worden alleen niet op tijd uitgevoerd
- Automatische updates in het beheerpaneel: standaard ingeschakeld en er worden alleen patchversies automatisch geïnstalleerd; vóór een update worden database en bestanden geback-upt, mislukkingen worden automatisch teruggedraaid en officiële releasepakketten worden op hun handtekening gecontroleerd
- Caching ondersteunt Redis, bestanden en de database en degradeert automatisch wanneer Redis onbereikbaar is
- De titel, knoppen en templates van de startpagina kunnen allemaal in het beheerpaneel worden bewerkt en elke sitepagina kan als startpagina worden aangewezen

**Interface en uitbreidingen**

- 25 interfacetalen; de standaardtaal en of gebruikers mogen wisselen, bepaalt de site-eigenaar
- Skins zijn vervangbaar — er worden er twee bij het pakket meegeleverd en je kunt er zelf schrijven; gebruikers kunnen in hun instellingen kiezen welke ze gebruiken
- Functionaliteit wordt uitgebreid via plugins
- Site-naam, pictogram, copyright, voettekst en juridische links zijn allemaal configureerbaar

Sommige functies staan standaard uit; je kunt ze tijdens de installatie selecteren of `config/installed.php` na de installatie bewerken.

---

## Implementatie

### Omgeving

| Onderdeel | Vereiste |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Database | MySQL 8+, MariaDB 10.6+ of SQLite 3.35+ — kies er één |
| Composer | Alleen nodig bij implementatie vanuit de broncode; het releasepakket bevat `vendor/` al |
| Redis | Optioneel, voor snelheidsbeperking, caching en het afmelden van sessies op andere apparaten |
| Node.js | 20.19+ of 22.12+, alleen nodig als je aan de frontend werkt |

### Nginx

Er is een rewrite-regel nodig:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Zonder die regel gaat meestal alleen de startpagina open. Kan de server geen rewrites aan, dan kun je in de installatiewizard „korte URL's” uitschakelen en adressen van de vorm `index.php?page=…` gebruiken.

Databasevoorbereiding, directorymachtigingen, e-mail, GeoIP en probleemoplossing staan in [INSTALL.nomen](INSTALL.nomen).

### Geplande taken

Nomen werkt ook zonder cron, maar de sitemap-voorgeneratie van Pages, geplande taken van plugins en de controle op automatische updates zijn er allemaal van afhankelijk. Eén regel is genoeg:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

In het BaoTa-paneel voeg je het toe onder „Geplande taken → Shell-script” en kies je een periode van elke minuut.

Zonder cron wordt de sitemap bij een aanvraag ter plekke berekend en kunnen plugin-taken handmatig in het beheerpaneel worden uitgevoerd.

### Upgrades

Sinds 1.9.1 wordt aangeraden een lokaal pakket te installeren met `bin/nomen deploy`: het draait eerst een dry-run en maakt na bevestiging automatisch een back-up, slaat site-privébestanden over en voert migraties uit.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Handmatig overschrijven kan ook — zorg dat je deze zaken bewaart:

- `config/installed.php`
- `.env`
- `data/`
- De uploadmap

Bij implementatie via Git volstaat `git pull`. Voer na het bijwerken van de code het volgende uit:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Een implementatie vanuit de broncode vereist daarnaast dat `composer install --no-dev` een keer wordt uitgevoerd. `upgrade` voert de databasemigraties van de kern en plugins uit; de back-upvereisten vóór een upgrade staan in de [upgradedocumentatie](INSTALL.nomen#upgrades).

Op sites met automatische updates ingeschakeld doet het beheerpaneel deze stappen zelf.

### Versieondersteuning

Vanaf 1.20 heeft elke minorversie (x.y) een vaste ondersteuningsperiode, gerekend vanaf de dag dat x.y.0 uitkomt:

| Fase | Wat het ontvangt | Duur |
| --- | --- | --- |
| Functionele ondersteuning | Fixes, kleine functies, beveiligingsfixes | 1 maand |
| Beveiligingsondersteuning | Alleen beveiligingsfixes | Tot 6 maanden na de release |

De data worden bij de release vastgelegd en kunnen alleen worden opgeschoven, nooit worden vervroegd. Minorversies verschijnen ongeveer één keer per maand.

De functionele ondersteuning voor 1.11 tot en met 1.17 is beëindigd; hun beveiligingsondersteuning duurt tot 6 maanden na elke release. Versies vóór 1.11 hebben het einde van hun levensduur bereikt. De data voor elke lijn staan in de [versielevenscyclus](docs/ops/version-lifecycle.nomen).

Blijf je op een versie die niet meer wordt ondersteund, dan ontvang je geen beveiligingsfixes meer. Het onderdeel „Nomen-ondersteuning” onder „Site-gezondheid” in het beheerpaneel toont de status van je huidige versie.

---

## Operaties

`bin/nomen` is de opdrachtregel-ingang en is niet afhankelijk van een webomgeving. De volledige referentie staat in [docs/cli.nomen](docs/cli.nomen); hieronder staan de veelgebruikte opdrachten:

| Opdracht | Doel |
| --- | --- |
| `install` | Interactieve installatie: database aanmaken, tabellen importeren, beheerder aanmaken, `config/installed.php` schrijven |
| `upgrade` | Uitvoeren nadat je bestanden met een nieuwe versie hebt overschreven: kernmigraties + plug-inmigraties |
| `plugins enable <插件>` | Een plugin inschakelen: migraties uitvoeren, installatie-callbacks uitvoeren, `config/plugins.php` schrijven |
| `deploy <包.zip> [--dry-run]` | Een lokaal releasepakket installeren: dry-run, back-up, site-privébestanden overslaan, migraties uitvoeren |
| `doctor` | Zelfcontrole: extensies, beschrijfbare directories, configuratie, databaseverbinding, uitstaande migraties |
| `backup [目录]` | De database back-uppen, standaard in `data/backups/` |
| `restore <文件>` | Vanuit een back-up herstellen; vóór het herstellen wordt de huidige database nog één keer geback-upt |
| `user:passwd <账号>` | Direct een wachtwoord wijzigen en daarbij de tokens van die gebruiker intrekken |
| `auth:reset` | Wanneer alle aanmeldmethoden zijn uitgeschakeld en je het beheerpaneel niet kunt bereiken, gebruik dit om de standaardwaarden te herstellen |
| `sudo [--as <账号>]` | De opdrachtregel-terminal van de Nomen Sudo Mode openen; deelt één reeks opdrachten met de beheerterminal |
| `schedule run` / `schedule list` | Taken uitvoeren die aan de beurt zijn / taken en hun volgende uitvoeringstijden tonen |
| `hooks [事件]` | Zien wie er op een hook is geabonneerd en welke hooks een plugin declareert |
| `update status` / `check` / `run` / `reset` | Automatische updates: status opvragen, controleren op nieuwe versies, nu installeren, mislukkingsregistraties wissen |

Er zijn ook `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` en meer; zie de opdrachtregeldocumentatie.

Exporteer de database met `php bin/nomen backup`; bestanden back-up je door de sitedirectory rechtstreeks te kopiëren, en cache- en tijdelijke bestanden kun je uitsluiten; de volledige procedure staat in [back-up en herstel](docs/integrate/backup-restore.nomen).

Gezondheidscontroles staan op de pagina „Site-gezondheid” in het beheerpaneel en kunnen ook worden opgevraagd via `GET /api/admin/site-health`. De loglocaties en probe-adressen staan in [dagelijks onderhoud](docs/ops/maintenance.nomen) en [logs en monitoring](docs/ops/logs.nomen).

---

## Ontwikkeling en uitbreidingen

Functies voeg je toe met plugins, de interface pas je aan met skins — geen van beide vereist dat je de kerncode aanraakt.

### Plugins

Plugins bevinden zich in `plugins/<slug>/` en worden beschreven door `plugin.json`. Na het plaatsen van de directory voer je `php bin/nomen plugins enable <slug>` uit; het voert migraties uit, voert installatie-callbacks uit en schrijft naar `config/plugins.php`. `plugins list`, `plugins disable` en `plugins uninstall` werken op dezelfde manier.

Plugins koppelen via hooks aan de kern; het manifest kan machtigingen, instellingen, statische assets, geplande taken en levenscyclus-callbacks declareren; `php bin/nomen hooks` toont de huidige abonnementen.

Het releasepakket bundelt er zeven:

| Plugin | Standaard geselecteerd bij installatie | Doel |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Ja | Documentatie binnen de site |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Ja | Open platform voor ontwikkelaars |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Ja | Aanmelding met QR-code: gebruik het account dat al op je telefoon is aangemeld om de QR-code op je computer te scannen |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Ja, behalve bij opdrachtregel-installatie | Tweestapsverificatie-QR-codes lokaal genereren |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Nee | Land en locatie opzoeken op basis van IP (vereist dat je zelf geoip2 en een mmdb installeert) |
| [`search`](https://github.com/NomenID/plugin-search) | Nee | Zoeken binnen de site |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Nee | Identificatiebinding; aanmelding met een code via een HTTP-API |

Nog drie worden niet met het pakket meegeleverd en installeer je zelf wanneer nodig: `attribution` (registreert de registratiebron), `quick-central-login` (bevestigingsvrije aanmelding voor first-party applicaties) en `site-notice` (meldingsbalk op de aanmeld-/registratiepagina's).

Ontwikkeldocumentatie: [pluginontwikkeling](docs/plugin-dev/index.nomen)

### Skins

Skins bevinden zich in `skins/<slug>/` en worden beschreven door `skin.json`; ze kunnen elke template overschrijven, zodat de hele uitstraling van het accountsysteem kan worden aangepast. Officiële skins worden apart uitgebracht en het releasepakket bevat er twee:

| Skin | Omschrijving |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Standaardskin (meegeleverd) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Meegeleverd en direct na installatie in de instellingen te kiezen; licht / donker volgt het systeem, met een sterrenhemelachtergrond |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Lichtgewicht skin (vereist handmatige installatie) |

Ontwikkeldocumentatie: [skinontwikkeling](docs/skin-dev/index.nomen)

### Frontend en testen

De frontend gebruikt Vue 3 + Vite; de broncode staat in `frontend/` en de build-uitvoer gaat naar `public/assets/dist/`. Bij implementatie vanuit een releasepakket hoef je zelf niets te bouwen.

```bash
cd frontend
npm install
npm run build
```

Testen vereisen geen geïnstalleerde Composer-afhankelijkheden en dekken kernlogica zoals TOTP, UNID, verificatiecodes en OIDC:

```bash
php tests/run.php
```

### Directorystructuur

| Pad | Inhoud |
| --- | --- |
| `src/` | Kernklassen: routing, sessies, database, e-mail, i18n, caching, activiteitenlogboek |
| `controllers/` `templates/` | Aanvraagafhandeling en PHP-templates |
| `frontend/` | Vue + Vite-frontendbroncode |
| `public/` | Webroot-directory |
| `bin/nomen` | Opdrachtregel-tool |
| `database/` | Tabelschema's, migraties, seeddata |
| `config/` | Configuratie voor applicatie, branding, e-mail, open platform en meer |
| `locales/` | De 25 taalbestanden van de kern (berichten van plugins en skins leven in hun eigen `i18n/`-directories) |
| `plugins/` `skins/` | Plugins en skins |
| `docs/` | Meegeleverde documentatie |
| `tests/` | Testen |
| `code-scripts/` | Build- en documentatiegeneratiescripts (worden niet met het releasepakket meegeleverd) |
| `scripts/` | Achtergrondscripts: wachtrij voor meldings-e-mails, backfill van de sessie-index |

---

## Documentatie

- [Documentatie binnen de site](https://nomenid.org/w): installatie, configuratie, extensieontwikkeling en onderhoud
- [docs/README.nomen](docs/README.nomen): index en leesvolgorde van de meegeleverde documentatie
- [INSTALL.nomen](INSTALL.nomen): installatie, implementatie en upgrades
- [Bot-sleutels](docs/ops/bot-keys.nomen): beperkte sleutels verlenen aan scripts en externe sites
- De [changelog](https://nomenid.org/w/changelog) en [GitHub Releases](https://github.com/NomenID/Nomen/releases): wat er in elke versie is veranderd, en downloads
- [SECURITY.nomen](SECURITY.nomen): beveiligingsproblemen melden

De documentatiebronbestanden zijn in NomenCode geschreven (`README.nomen` en `docs/**/*.nomen`); de `.md`-bestanden in de repository worden gegenereerd door `php code-scripts/docs-build.php`.

## Feedback en meedoen

Voor vragen, suggesties en correcties in de documentatie kun je direct een Issue indienen, of neem contact met ons op via [deze pagina](https://caellab.org/who-we-are/contact/).

Gaat het om een beveiligingsprobleem, lees dan eerst [SECURITY.nomen](SECURITY.nomen) en publiceer het niet.

---

## Licentie

| Reikwijdte | Licentie |
| --- | --- |
| Code, templates, configuratie en taalberichten (kernrepository en releasepakketten) | [GPL-3.0-only](LICENSE) |
| Documentatie en helptekst (`docs/`, `README.md`, `INSTALL.md` enzovoort) | [CZS v1](LICENSES/CZS-v1.txt) |
| Pagina-inhoud van de officiële site [nomenid.org](https://nomenid.org/) (tenzij anders vermeld) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

De software is gelicenseerd onder GPL-3.0-only — alleen versie 3, zonder de clausule „of een latere versie”. Documentatie en helptekst zijn gelicenseerd onder de CaelLab Zero Subject License, Version 1 (CZS v1), en ook de documentatie binnen de site van de officiële site (`/w`) valt eronder.

De code, plugins, skins, documentatie en taalberichten zijn het gezamenlijke werk van het NomenID Team en andere bijdragers. De copyrightregel vermeldt de rechthebbende, niet de volledige lijst van auteurs.

### Over NOTICE

[NOTICE](NOTICE) is geen licentie en voegt geen voorwaarden toe — het is slechts een reeks suggesties:

- Behoud de copyrightmelding, de licentiemelding en de auteursnaamsvermelding. GPLv3 vereist dit al bij distributie; als je voor jezelf implementeert is het slechts een suggestie.
- Behoud de `/special/version`-versiepagina, die de naamsvermelding van het programma, PHP, de database, de afhankelijke bibliotheken, plugins en skins weergeeft. De eigen licenties van plugins en skins kunnen vereisen dat meldingen worden getoond; dat moet je zelf nagaan.
- Een ongemodificeerde Nomen kan de naam Nomen blijven voeren; voor een fork die de code wijzigt, wordt aangeraden een andere naam te kiezen. De naam en het logo vallen niet onder de toekenning van GPLv3 — dit is een verzoek, geen handelsmerklicentie.
- Zodra je distributeert, gaan alle GPLv3-vereisten opnieuw in: de broncode aanbieden, de copyright- en licentiemeldingen behouden en je wijzigingen markeren. Hernoemen is geen distributie en ontslaat je niet van deze verplichtingen.

De melding „Powered by Nomen” op pagina's kan in `config/brand.php` worden uitgezet — het is aan jou.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
