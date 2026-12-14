<h1>Een plugin uitbrengen</h1>

Het versienummer, de README, de licentie en het releaseproces van een plugin staan los van de kern. Een kernupgrade mag niet gedwongen worden om de plugin mee te laten upgraden, en een plugin moet ook niet aannemen dat hij altijd gelijktijdig met de kern wordt uitgebracht.

## Versienummer

`major.minor.patch`, geschreven in `version` van `plugin.json`:

| Deel | Wanneer aanpassen |
| --- | --- |
| `patch` | Alleen bugfixes, tekstwijzigingen of licentievervanging |
| `minor` | Er is functionaliteit toegevoegd (nieuwe hooks, nieuwe pagina's, nieuwe commando's) |
| `major` | Incompatibele wijzigingen: configuratiesleutels verwijderd, tablestructuur gewijzigd, nieuwere kern vereist |

`requires.Nomen` gaat mee: als je een interface gebruikt die alleen in een nieuwere kern bestaat, verhoog dan de ondergrens. **Een lagere ondergrens kan geen kwaad**; een te hoge ondergrens betekent dat je oude sites die nog prima werken buiten de deur houdt.

## Vóór het uitbrengen

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

Punt 4 wordt makkelijk overgeslagen: hoe correct `.mysql.sql` ook is geschreven, de SQLite-versie kan een syntaxverschil hebben; als je het niet lokaal test, moet je wachten tot een gebruiker het meldt.

## Wat er in het pakket moet zitten

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

De eerste alinea van `LICENSE` is je eigen verklaring als auteur, gevolgd door de volledige licentietekst na een lege regel; `license` in `plugin.json` krijgt de SPDX-identificatie, en beide moeten overeenkomen. De kop van bronbestanden volgt dezelfde opzet (de gewoonte in deze repository is zeven regels: copyright, licentie, verwijzing naar LICENSE, Source, Project).

## Wat de README moet verduidelijken

- Wat de plugin doet en waar hij wordt geïnstalleerd (`enabled` in `config/plugins.php`)
- Welke adressen er zijn geopend: speciale pagina's, mountpunten, beheerpagina's, routes
- Of er tabellen zijn aangemaakt en welke migraties zijn uitgevoerd
- Welke commando's zijn geregistreerd
- Welke PHP-extensies nodig zijn en welke kernversie wordt vereist
- De licentie

**Laat de volgende onderhouder niet raden.** Dit is het enige deel van het plugingedrag dat niet automatisch gecontroleerd kan worden, maar wel de grootste invloed heeft op onderhoud op de lange termijn.

## Uitbrengen

```bash
git tag v1.2.0
git push origin main --tags
```

Schrijf in de GitHub Release wat er in deze versie is veranderd (veranderingen die gebruikers kunnen voelen, geen commit-titels) en hang de zip of het bronpakket eraan. Een plugin heeft meestal geen aparte downloadsite nodig: `git clone` is de installatiemethode.

## Distributie met het kernpakket

Als een plugin samen met het kernreleasepakket wordt uitgebracht (momenteel zes: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), moet je drie dingen doen:

1. Voeg de slug toe aan `$bundledPlugins` in `code-scripts/build-dist.php` van de kernrepository;
1. De standaardlijst van `enabled` in `config/plugins.php` bepaalt of een site na installatie standaard wordt ingeschakeld—**wees voorzichtig**, standaard inschakelen betekent dat elke nieuwe site een extra aanvalsoppervlak en onderhoudslast krijgt; `search` is het voorbeeld dat wel wordt meegeleverd maar standaard uitstaat;
1. Voeg een rij toe aan de officiële plugintabel in `docs/plugins/index.md`.

Het verpakkingsscript clonet deze plugins eerst naar `plugins/` en pakt ze dan in; ontbreekt er één, dan faalt het script meteen met een foutmelding.

## Distributie zonder meegeleverd pakket

Een plugin kan nog steeds alleen in de eigen repository worden uitgebracht; gebruikers clonen naar `plugins/<slug>` en schakelen hem dan in. Zo wordt het kernpakket niet groter door plugins. Het officiële `quick-central-login` is hier een voorbeeld van.

## Verlies geen gebruikersgegevens bij een upgrade

- Migraties voegen alleen toe; al uitgebrachte bestanden worden niet gewijzigd.
- Bij het hernoemen van een configuratiesleutel moet je de oude sleutel ook blijven lezen (`Plugins::config()` voegt het bestand samen bovenop de standaardwaarden, dus zolang de oude sleutel er nog is, kan hij worden gelezen), en pas in de volgende major-versie verwijderen.
- Een plugin deïnstalleren is**niet hetzelfde als** een tabel verwijderen. Het is goed als de gegevens in de database blijven nadat de gebruiker de directory heeft verwijderd; als er echt moet worden opgeruimd, bied dan een `example:uninstall`-commando aan zodat de gebruiker zelf kan beslissen.
