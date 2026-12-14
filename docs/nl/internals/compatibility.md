<h1>Compatibiliteit en upgrades</h1>

## Waar staat het versienummer

Er is maar één plek: `version` in `config/app.php`. `build-dist.php` haalt daar de pakketnaam vandaan, `/special/version` toont hem en `/api/version` meldt hem.

`/api/version` **meldt alleen de versie die deze site werkelijk draait** (het `+qb`-achtervoegsel van quickbuild wordt ook ongewijzigd teruggegeven); er is geen tweedeling meer in “nieuwste officiële versie / versie van deze site”.

Of er een nieuwe versie is, zie je aan de release-feed: op de officiële site biedt de `official`-plug-in `/official-api/releases/latest` aan (leest `data/releases.json`), gewone sites hebben dit eindpunt standaard niet; alleen als `feed` in `config/autoupdate.php` naar het officiële adres wijst. De release-feed bevat het downloadadres, de SHA-256, de prioriteit en de minimaal ondersteunde versie.

## Upgrade-procedure

De meest zekere manier is om het programma het zelf te laten installeren — het kent de site-private bestanden, maakt zelf een back-up en draait zelf de migraties:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` en automatische updates gebruiken dezelfde `UpdatePackage`: dezelfde regels, dezelfde proefrun, dezelfde bestandsback-up. De “overgeslagen”-lijst die `--dry-run` afdrukt, is de eigen inhoud van de site — geen byte ervan wordt aangeraakt.

`upgrade` doet vier dingen: kernmigraties draaien, UNID aanvullen (in batches van 500 rijen), de versieregistratie bijwerken en tijdelijke caches opruimen. **Het verandert** niets in `config/` en raakt ook geen plug-ins aan.

Plug-ins draai je apart:

```bash
php bin/nomen plugins migrate
```

### Bij het handmatig vervangen van bestanden

De uitsluitingslijst niet met de hand overtypen, maar met een opdracht genereren:

```bash
php bin/nomen deploy:exclude
```

Er komt één kant-en-klare regel rsync-argumenten uit; de regels komen uit dezelfde bron als de logica van de pakketinstallatie.

## Bestanden vallen in drie categorieën

Bij het installeren van een pakket wordt elk bestand volgens een van drie categorieën behandeld; de regels staan op maar één plek, in `src/PackageRules.php`:

| Categorie | Voorbeeld | Bij installatie |
| --- | --- | --- |
| Site-privaat | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, uploadmap, `public/.user.ini` | Niet overschrijven, niet verwijderen |
| Bestaand behouden | `vendor/`, `composer.json`, `composer.lock`, de overige bestanden in `config/` behalve `app.php`, `public/assets/brand/` | Ontbrekende aanvullen, bestaande laten staan |
| Programmabestanden | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`… | Overschrijven; wat de nieuwe versie niet meer nodig heeft, wordt volgens de lijst verwijderd |

`config/app.php` is de enige uitzondering: het volgt de nieuwe versie; het versienummer en de nieuwe configuratiesleutels worden er via uitgedeeld.

Als de site bestanden heeft die het programma niet kent (een zelfgemaakte startpagina-template, met de hand geïnstalleerde afhankelijkheden), zet ze in `protect` van `config/autoupdate.php`, ook die worden bij installatie niet aangeraakt.

**Waarom dit in code staat in plaats van in documentatie**: vroeger hadden het pakkeerscript, de deploy-opdracht en de operationele documentatie elk een eigen uitsluitingslijst; voor één site-privaat bestand erbij moest je drie plekken aanpassen. Mis je er één, dan wordt het bestand bij de volgende deployment verwijderd — niet dat er geen registratie was: er stond drie keer een registratie, en daarna zijn ze uit elkaar gedrift.

## Wat geldt als een brekende wijziging

| Wijziging | Brekend | Waarom |
| --- | --- | --- |
| Tabel / kolom toevoegen (nullable) | Nee | Oude data hoeft niet te veranderen |
| Hook / parameter toevoegen (achteraan toegevoegd) | Nee | Oude callbacks negeren de extra parameters |
| Volgorde van hookparameters wijzigen / hook verwijderen | Ja | Plugin-callbacks krijgen verschoven data |
| Structuur van kerntabellen wijzigen (kolom verwijderen, type wijzigen) | Ja | Een plug-in kan die kolom lezen |
| Verplichte velden van `plugin.json` wijzigen | Ja | Oude plug-ins laden niet meer |
| Naam van templatevariabelen wijzigen | Ja | Door skins overschreven templates krijgen undefined |
| Templatevariabele toevoegen | Nee (maar skins gebruiken hem niet) | Oude templates negeren de nieuwe variabele |
| Naam van `config/`-sleutels wijzigen | Ja | De configuratie van oude sites werkt niet meer en valt stil terug op de standaardwaarden |

Brekende wijzigingen moeten in de `major`-positie terechtkomen, en in de upgrade-documentatie moet duidelijk staan hoe je migreert.

## Stille verschillen bij het upgraden van oude sites

Lastiger dan een crash is “geen foutmelding, maar ander gedrag”:

- Een nieuwe sleutel die in `config/installed.php` ontbreekt, gebruikt de standaardwaarde. Meestal geen probleem, maar let op sleutels als `pretty_urls`, waar **niet schrijven gelijk is aan true**; dat is er zo een om in de gaten te houden.
- Een plug-in waarvan `requires.Nomen` niet voldoet, wordt **stil overgeslagen**; er wordt maar één regel in `error_log` geschreven. Draai na de upgrade altijd `php bin/nomen plugins list` en kijk of er `未启用` tussen zit.
- Een skin zonder de benodigde layout valt terug op de standaardskin; dat oogt als “vreemde styling” in plaats van een foutmelding.
- `data/build.json` is de markering van een quickbuild-versie; officiële pakketten bevatten hem niet. Bij de overstap van quickbuild naar een officieel pakket moet je hem verwijderen, anders blijft de versiepagina bouwinformatie tonen.

## Modus zonder pretty URLs

`app.pretty_urls` in `config/installed.php`:

| Waarde | Gedrag |
| --- | --- |
| `true` / niet geschreven | Normale paden (`/login`) |
| `false` | Query-stringmodus (`index.php?page=login`) |

Op sites zonder pretty URLs haalt `Router` het pad uit `$_GET['page']`; `Response::redirect()` en de interne links in templates worden door `Url::filterHtml()` herschreven. **Plug-ins en skins hoeven hier geen code voor aan te passen**, maar met de hand geschreven absolute adressen moeten door `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

Een zelfgeschreven `<a href="/example">` wordt in de query-stringmodus door `filterHtml()` veranderd (alleen adressen zonder bestaand echt bestand onder `public/`), dus meestal hoef je je daar geen zorgen over te maken; maar met JS samengestelde adressen kunnen niet worden veranderd — die moet je zelf via `window.Nomen.url()` opbouwen.

## Runtime-omgeving

| Onderdeel | Vereiste |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (CI draait alle drie) |
| Extensies | `openssl`, `pdo_mysql` of `pdo_sqlite`; optioneel `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Zonder `openssl` stuurt OIDC alleen gewone OAuth (geen id\_token); zonder `gd` valt het uploaden van een avatar terug op het invullen van een link; zonder `fileinfo` gaat uploaden via de bestandsextensie; zonder `redis` vallen sessie en cache terug op bestanden / database.

**Deze terugvallen zijn allemaal stil**; `php bin/nomen doctor` zet de mogelijkheden van de huidige omgeving op een rij.

## Compatibele schrijfwijze voor migraties

Schrijf een migratie vanuit de aanname dat “de versie van deze site misschien heel oud is”:

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Onomkeerbare wijzigingen (kolom verwijderen, type wijzigen) horen in een aparte versie; laat eerst alle code die de kolom leest ermee stoppen, en verwijder hem dan pas.

## Checklist

- [ ] Voor de upgrade een back-up van database en bestanden gemaakt; de back-up staat niet in de web root
- [ ] Zowel `upgrade` als `plugins migrate` gedraaid
- [ ] In `plugins list` geen stilletjes overgeslagen plug-ins
- [ ] `/api/version` toont het nieuwe nummer
- [ ] Op de versiepagina geen restant van `data/build.json`
- [ ] Op een site zonder pretty URLs steekproefsgewijs de interne links gecontroleerd
