<h1>Automatische updates</h1>

Automatische updates zijn standaard ingeschakeld: de feed wijst naar de officiële releasebron, de hoofdschakelaar in het beheerpaneel staat aan, en zodra de scheduler draait, controleert de site elke 12 uur. Standaard wordt alleen het laatste onderdeel (patch) automatisch geïnstalleerd; bij een wijziging van het tweede / eerste onderdeel komt alleen een melding. `config/autoupdate.php` hoort bij de site zelf — noch automatische updates, noch upgradepakketten overschrijven een bestaande kopie.

> ⚠️ **Zet automatische updates eerst uit als je speciale wensen hebt.** Bijvoorbeeld een site met aangepaste mappen, een niet-standaard database, extra uploadmappen of speciale back-upvereisten: zet eerst de hoofdschakelaar in het beheerpaneel uit, pas `config/autoupdate.php` aan, draai `php bin/nomen update check` om te bevestigen dat de feed bereikbaar is, en beslis dan pas of je hem weer aanzet of het updateproces wijzigt. Bewerk de configuratie niet terwijl automatische updates draaien.

## Updatefeed

Laat `feed` leeg om de officiële releasebron te gebruiken; zet hem alleen op `'off'` als je helemaal wilt stoppen met controleren op updates:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Oudere sites die met `'feed' => ''` in het bestand zijn geüpgraded, controleren na de upgrade ook tegen de officiële bron — handmatig aanpassen is niet nodig.

Omgevingsvariabelen kunnen het ook overschrijven:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` meldt alleen de versie die deze site daadwerkelijk draait. De officiële release-informatie wordt aangeboden door de `official`-plugin op de officiële site onder `/official-api/releases/latest`, die de `data/releases.json` van de officiële site leest. Een gewone site heeft dit eindpunt standaard niet — wijs `feed` gewoon naar het officiële adres (of naar elke statische JSON in hetzelfde formaat). De officiële site heeft de `official`-plugin geïnstalleerd en ingeschakeld nodig; gewone sites niet. Deze plugin **wordt niet met het kernreleasepakket meegeleverd**; het eindpunt en het bestand dat het teruggeeft, worden met de hand geschreven in `config/plugins/official.json` van de officiële site zelf:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Bij een release bewerk je alleen `data/releases.json`; de plugin zelf blijft ongemoeid.

## Wat automatische updates mogen doen

`scope` staat standaard op `patch`: **alleen het laatste onderdeel mag veranderen** (`1.7.0 → 1.7.1`).

| Waarde | Mag automatisch worden geïnstalleerd |
| --- | --- |
| `patch` (standaard) | Alleen `x.y.z → x.y.z+1` |
| `minor` | Tweede onderdeel ook (`1.7 → 1.8`) |
| `major` | Eerste onderdeel ook (`1.x → 2.0`) |

Wijzigingen van het tweede / eerste onderdeel worden alleen aangekondigd, niet automatisch geïnstalleerd; om ze toe te staan, zet je `scope` expliciet in de configuratie, of stel je de omgevingsvariabele `NOMEN_UPDATE_SCOPE` in. Dit is hetzelfde idee als WordPress — beveiligings- / minorversies standaard automatisch, majors opt-in — alleen hier standaard conservatiever.

## Prioriteit

De feed draagt voor elke release een `priority` mee:

| Prioriteit | Betekenis | Gedrag |
| --- | --- | --- |
| `security` | Beveiligingsfix | Omzeilt het onderhoudsvenster, direct geïnstalleerd |
| `critical` | Kritiek probleem | Omzeilt het onderhoudsvenster, direct geïnstalleerd |
| `normal` (standaard) | Gewone fix | Geïnstalleerd binnen het onderhoudsvenster |
| `feature` | Feature-update | Standaard alleen melding; alleen automatisch geïnstalleerd als `min_priority` op `feature` staat |

`min_priority` staat standaard op `normal`, dus `feature`-releases worden nooit automatisch geïnstalleerd.

## Schema per site

Het staat allemaal in `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

Als `window` leeg is, beperkt geen van beide modi de installatietijd (standaard kan er op elk moment worden geïnstalleerd). `window_mode` staat standaard op `allow`; om het om te keren schrijf je `deny` — bijvoorbeeld `window => '09:00-18:00', window_mode => 'deny'` betekent: geen installs tijdens kantooruren.

De tijden worden berekend in de PHP-tijdzone (`date_default_timezone_get()`). `security` / `critical`-releases worden niet door het venster beperkt.

De scheduler zelf roept `update.check` één keer per uur aan, en die taak beslist of er deze keer echt gecontroleerd moet worden; zonder cron draait er niets automatisch en toont het beheerpaneel een melding.

## Back-up: geen update als de back-up mislukt

Vóór een update worden twee back-ups gemaakt; mislukt een van beide, dan stopt de update meteen en blijven de sitebestanden onaangeraakt:

- **Database**: gebruikt dezelfde logica als `php bin/nomen backup` (`VACUUM INTO` voor SQLite, `mysqldump` voor MySQL); het bestand komt in `data/backups/` terecht met rechten `0600`. Een time-out (standaard 300 seconden) breekt ook af.
- **Bestanden**: `data/updates/backup-<oude versie>-<tijdstempel>.zip`, met ten minste:
  - programmabestanden die zouden worden overschreven / verwijderd;
  - de hele `config/`-map (inclusief `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - avatars / bewijsstukken / ontwikkelaarspictogrammen (uit te schakelen met `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json`, enz.
- Het back-uparchief wordt opnieuw geopend voor een integriteitscontrole — zowel het aantal items als de bestandslijst moeten kloppen; overschrijdt de omvang `backup.max_mb` (standaard 512 MB), dan breekt de update af om te voorkomen dat de schijf vol raakt.
- Gebruik `backup.extra` om extra bestanden van de site toe te voegen, en `backup.exclude` om ze buiten te laten.

### De eigen bestanden van de site beschermen: `protect`

Updates kennen maar twee soorten bestanden: **programmabestanden** volgen de versie, en **site-privébestanden** worden nooit aangeraakt. De laatste zijn gedefinieerd in `src/PackageRules.php` en omvatten `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, de uploadmappen en `public/.user.ini`. Automatische updates en `bin/nomen deploy` gebruiken dezelfde regels.

Daarbuiten: als je dingen op de site zet waar het programma niets van weet — een aangepaste home-sjabloon `config/home-<slug>.php`, handmatig geïnstalleerde PHP-afhankelijkheden, eigen statische pagina's — **zet ze in `protect` in `config/autoupdate.php`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Een map in de lijst beschermt de hele subtree. Paden in `protect` worden tijdens een update niet overschreven en niet verwijderd.

`vendor/`, `composer.json`, `composer.lock`, de andere bestanden onder `config/` en `public/assets/brand/` zijn "bewaren als aanwezig" — ontbrekende worden alleen aangevuld — dus handmatig geïnstalleerde afhankelijkheden verdwijnen niet door een update. Het enige bestand dat de nieuwe versie volgt is `config/app.php` (zo worden het versienummer en nieuwe configuratiesleutels afgeleverd).

**Deze regels gelden voor de pakketinstallatielogica.** Omzeil je `bin/nomen deploy` en gebruik je in plaats daarvan `rsync --delete`, dan kent dat `protect` niet en worden de site-privébestanden alsnog verwijderd. Gebruik `bin/nomen deploy`, of laat `php bin/nomen deploy:exclude` de rsync-argumenten genereren.

**Een rollback herstelt alleen programmabestanden.** Databasemigraties zijn incrementeel en worden niet automatisch teruggedraaid; mislukt een migratie, herstel dan de databaseback-up van vóór de update uit `data/backups/`. Back-ups kunnen wachtwoord-hashes en sleutels bevatten — houd ze buiten de web root en deel ze niet. Databaseback-ups worden niet automatisch opgeruimd; ruim `data/backups/` van tijd tot tijd handmatig op.

## Wat één update doet

1. Lees `config/autoupdate.php` en de feed; vergelijk versie, scope en prioriteit.
1. Haal de updatepolicy één keer op (`policy_url`, standaard de officiële site) om te bepalen of deze versie ondertekend moet zijn en welke openbare sleutels worden vertrouwd.
1. Download het releasepakket naar `data/updates/` en verifieer de SHA-256; weiger als er geen bruikbare hash beschikbaar is. Moet er een handtekening zijn, haal dan de `.sig` uit dezelfde map op en verifieer die; mislukt dat, stop dan bij deze stap.
1. Pak veilig uit (wijs `..`, absolute paden, backslashes, symbolische links en overmaatse pakketten af); controleer de versie in het pakket.
1. Maak de bestandsback-up en exporteer de database; stop hier als een van beide mislukt.
1. Ga in onderhoudsmodus — bezoekers zien 503; overschrijf bestanden, draai kern- en pluginmigraties, wis caches.
1. Verlaat de onderhoudsmodus en bezoek `/api/version` opnieuw om te bevestigen dat de nieuwe versie live is.
1. Bij succes: schrijf het updatemanifest, log in het activiteitenlogboek, stuur een succesmail. Bij mislukking: rol bestanden automatisch terug, stuur een faalmail.

Overschrijven slaat de eigen dingen van de site over. De volledige lijst staat in `src/PackageRules.php`; hier alleen een overzicht — het in de docs dupliceren levert alleen een plek op die kan verouderen:

- **Nooit overschreven of verwijderd**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, de mappen met avatars / bewijsstukken / ontwikkelaarspictogrammen
- **Bewaren als aanwezig**: `vendor/`, `composer.json`, `composer.lock`, bestanden onder `config/` anders dan `app.php`, `public/assets/brand/`
- **Volgen de nieuwe versie**: `config/app.php` plus de overige programmabestanden die hierboven niet worden gedekt

## Handtekeningen van het releasepakket

Naast het releasepakket kan een `<pakketnaam>.sig`-bestand liggen met een Ed25519-handtekening:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

De handtekening dekt de SHA-256-digest van het pakket, niet de hele zip. Openbare sleutels komen uit twee bronnen: de officiële sleutel die in de kern is ingebouwd, en `trusted_keys` in `config/autoupdate.php` (32-byte openbare sleutels als `key_id => base64`).

Er zijn twee sleutels ingebouwd: `nomen-2026` (primair, vingerafdruk `9e806c401ddbb82a`) en `nomen-2027` (back-up, vingerafdruk `a03b4a1b6818728c`); de vingerafdruk is de eerste 16 hex-tekens van de SHA-256 van de openbare sleutel. De back-upsleutel wordt in normaal gebruik niet gebruikt; lekt de primaire sleutel, volg dan "Sleutelwissel / intrekking" in de volgende sectie.

- Zonder enige geconfigureerde openbare sleutel wordt de handtekeningcontrole overgeslagen en wordt een logregel geschreven — eigen feeds worden niet geblokkeerd.
- Zijn er sleutels geconfigureerd maar geeft de feed geen `.sig`, of mislukt de verificatie, dan breekt deze update af zonder sitebestanden aan te raken.
- Helemaal uitzetten: zet `verify_signature` op `false` (of de omgevingsvariabele `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Uitgeschakeld telt alleen SHA-256 nog — het vertrouwen gaat volledig naar de feed.
- Welke versies ondertekend moeten zijn en welke sleutels meetellen, kan ook worden aangepast door de "updatepolicy" in de volgende sectie (de policy is ook ondertekend — wat niet veranderd kan worden, kan niet veranderd worden).

De uitgever ondertekent op twee manieren:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Krijgt `build-dist.php` geen `NOMEN_SIGNING_KEY`, dan print het "unsigned" en blijft het inpakken; zo'n pakket wordt, eenmaal gepubliceerd, geweigerd door sites die openbare sleutels hebben geconfigureerd.

De privésleutel komt uit het bestand waar `NOMEN_SIGNING_KEY` naar wijst (een base64 64-byte privésleutel); houd hem buiten de repository en CI. Een nieuw paar genereren:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

Zet de openbare sleutel in `trusted_keys` (of laat hem in de kern inbouwen) en bewaar de privésleutel in het bestand waar `NOMEN_SIGNING_KEY` naar wijst.

## Updatepolicy: wel of niet ondertekenen, welke sleutels te vertrouwen

Sommige dingen zouden niet hoeven wachten tot een gebruiker upgradet: een versie die je wilt versoepelen naar "handtekening niet vereist", of een gelekte privésleutel die direct moet worden uitgeschakeld. Daarom wordt vóór elke update een kleine — **ook ondertekende** — policy opgehaald:

```
GET https://nomenid.org/api/update-policy
```

Wat terugkomt is het ondertekende bestand zelf, met `Cache-Control: public, max-age=1800` en een ETag; sites die nooit een policy hebben ondertekend krijgen een 404 en vallen terug op de lokale standaard. Het adres wijzig je via `policy_url` in `config/autoupdate.php` (leeg of `off` = niet ophalen).

### Wat zit er in de policy

`php bin/nomen policy:sign` leest `data/update-policy.source.json` en schrijft `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Veld | Doel |
| --- | --- |
| `signed_from` | Deze versie en later moeten een `.sig` dragen; oudere lagere versies worden niet achtervolgd |
| `unsigned` | Uitzonderingen: versies die expliciet zonder handtekening mogen (bijv. snapshot-builds die niet op tijd zijn ondertekend) |
| `revoked_keys` | Ingetrokken `key_id`s — pakketten en policies die ermee zijn ondertekend worden niet meer geaccepteerd |
| `add_keys` | Extra openbare sleutels `key_id => base64`, bruikbaar zonder een nieuwe versie uit te geven |
| `expires_at` | Verlooptijd; weggelaten standaard één jaar; na verloop geldt de lokale standaard |

De handtekening dekt `payload` (een canonieke JSON-blob in base64), gewikkeld in `{"payload": "...", "sig": {...}}`. Verificatie gebruikt alleen **de ingebouwde sleutels plus `trusted_keys`**, nooit sleutels die de policy zelf toevoegt — vertrouwen kan zichzelf geen vertrouwen geven.

### Hoe de site het gebruikt

- Opgehaald, geverifieerd, niet verlopen: bepaal uit `signed_from` / `unsigned` of deze versie ondertekend moet zijn, en pas de sleutelset aan met `add_keys` / `revoked_keys`.
- Onbereikbaar, niet te verifiëren of verlopen: terugvallen op de lokale standaard (met geconfigureerde sleutels is een handtekening vereist), met een regel in het log. **Verificatie wordt nooit uitgeschakeld alleen omdat het eindpunt ligt.**
- Lokaal 6 uur gecachet (`data/updates/policy.json`); niet elke controle raakt de officiële site.

### Sleutelwissel / intrekking

1. Genereer een nieuwe sleutel (zie de vorige sectie), voeg de nieuwe openbare sleutel toe aan `add_keys` en onderteken een nieuwe policy met **de oude sleutel die nog niet is ingetrokken**.
1. Zodra sites hem ophalen, komt de nieuwe sleutel op de vertrouwenslijst; het volgende pakket kan met de nieuwe sleutel worden ondertekend.
1. Lekt de oude sleutel, onderteken dan nog een policy met de nieuwe sleutel en zet de oude `key_id` in `revoked_keys`. Pakketten en policies die met de oude sleutel zijn ondertekend, worden vanaf dan afgewezen.

De volgorde kan niet worden omgedraaid: voeg eerst de nieuwe sleutel toe, publiceer daarna pakketten die ermee zijn ondertekend en trek de oude sleutel als laatste in. Anders kunnen sites die nog de oude policy vasthouden de nieuwe pakketten niet verifiëren.

### Eigen feeds

Een zelf gehoste mirror die officiële pakketten gebruikt, verifieert met de ingebouwde sleutels — niets te wijzigen. Pak en publiceer je alles zelf, dan zijn er twee opties:

- Onderteken je eigen policy: wijs `policy_url` naar je eigen site, zet je openbare sleutel in `trusted_keys` en onderteken met `php bin/nomen policy:sign`;
- Of sla het helemaal over: zet `policy_url` op `off` en val terug op de lokale regel "een handtekening is vereist als er sleutels zijn geconfigureerd".

## Logs en status

Alles onder `data/updates/`:

| Bestand | Inhoud |
| --- | --- |
| `state.json` | Laatste controle, wachtende versie, mislukkingsrecords, melding einde ondersteuning, laatste 10 resultaten |
| `update.log` | Eén JSON-regel per stap; boven 2 MB geroteerd naar `.1` |
| `manifest.json` | Welke bestanden de laatste automatische update heeft geïnstalleerd (gebruikt om de volgende keer oude bestanden op te ruimen) |
| `backup-*.zip` | Bestandsback-ups; standaard worden de laatste 5 bewaard |
| `update.lock` | Slechts één updateproces tegelijk |

De "Instellingen → Updatelog" van het beheerpaneel is een aparte kaart: filter op ERROR / WARNING / INFO (de labels tonen tellingen), zoek op trefwoord (zowel op stappenamen als op inhoud), 100 rijen per pagina, nieuwste eerst; "Download" geeft de ruwe `update.log` terug (inclusief de geroteerde `.1`), handig om te greppen als de filteropties op de pagina niet volstaan. Het paneel ververst automatisch terwijl een update draait en stopt zodra het log twee minuten niet meer is beschreven — geen nutteloos gespin.

Vanaf de CLI toont `php bin/nomen update status` de laatste 10 items.

## Meldingen einde ondersteuning

De feed kan `min_supported` (de globale ondergrens), `support` (per branch) en `active_until` / `security_until` (einddatums van de functionele en beveiligingsondersteuning) meedragen. Zit de huidige versie onder `min_supported`, of heeft de branch `eol` bereikt, dan tonen zowel de instellingenkaart in het beheerpaneel als Site Health een melding. Een branch in de beveiligingsondersteuningsperiode toont geel in het item "Nomen-ondersteuning" van Site Health, met de einddatum; functionele ondersteuning is groen; "niet te bepalen" (niet rood) wordt getoond als de feed onbereikbaar is, de versie zelf is gebouwd of de beheerder de feed heeft uitgezet.

Branches met einde ondersteuning worden niet direct naar de nieuwste versie geduwd:

- De huidige branch heeft nog een hogere versie (meestal de laatste patch) → installeer die eerst; pas de controle daarna stelt overstappen tussen branches voor.
- Upgrades tussen branches worden **nooit automatisch geïnstalleerd**; het beheerpaneel toont een voorgesteld pad, bijv. `1.7.3 → 1.8.5`, en de beheerder klikt op "Nu bijwerken" of draait `php bin/nomen update run`.

## Mislukkingen en nieuwe pogingen

- **Download mislukt, hash-mismatch, uitpakken mislukt, schijf vol**: tijdelijke mislukkingen — de eerste keer geen e-mail, automatisch opnieuw geprobeerd na een uur; een faalmail gaat er pas uit na twee mislukkingen op rij.
- **Back-up mislukt / back-up te groot / database-export mislukt**: meteen afbreken, bestanden onaangeraakt.
- **Overschrijven mislukt, migratie mislukt, of het terugbezoek laat zien dat de site niet terugkwam**: automatisch de back-up uitpakken en terugrollen, een faalmail sturen.
- **Ook de rollback mislukt**: een urgente e-mail sturen; het beheerpaneel bewaart het mislukkingsrecord en pauzeert automatische nieuwe pogingen van dezelfde versie.
- Daarna kun je in het beheerpaneel op "Mislukte pogingen wissen" klikken, of `php bin/nomen update reset` draaien.

## Handmatige handelingen

Zodra de "Instellingen → Automatische updates" van het beheerpaneel een nieuwe versie vindt, toont het "Nu bijwerken naar x.y.z". Klikken zet de taak alleen **in de wachtrij** — de scheduler voert hem in de volgende minuut uit (kern-taak `update.manual`) en de pagina pollt de voortgang. Een handmatige installatie omzeilt de hoofdschakelaar, `scope`, `min_priority` en het onderhoudsvenster, maar gaat nog steeds door de preflight, bestands-/databaseback-ups en het mislukkingsgeheugen; een versie die de vorige keer faalde, vereist eerst "Mislukte pogingen wissen". Een verzoek in de wachtrij dat de scheduler binnen 10 minuten niet oppikt, wordt weggegooid.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP zonder CA / de server kan de feed niet bereiken

Sommige PHP-omgevingen leveren geen CA-certificaten mee, dus falen de eigen verzoeken van de server aan de feed (`update.log` toont `feed onbereikbaar`). "Controleren in de browser" bij "Instellingen → Automatische updates" van het beheerpaneel laat de browser de feed direct lezen: er wordt één GET verstuurd en het versienummer wordt op de pagina getoond. **Het resultaat leeft alleen in het geheugen van de pagina — er wordt niets naar deze site teruggeschreven en "Nu bijwerken" wordt niet ingeschakeld** — installeren vereist nog steeds dat de server de feed kan bereiken. Los het goed op door de CA-installatie van PHP te repareren: werk de `ca-certificates` van het systeem bij, of zet `openssl.cafile` / `curl.cainfo` in `php.ini`.

De feed (de `official`-plugin van de officiële site) antwoordt op deze GET met `Access-Control-Allow-Origin: *`; ook externe feeds moeten cross-origin-verzoeken toestaan, anders kan de browser ze niet lezen.

## Feedformaat

Beide vormen worden geaccepteerd; de client bepaalt aan de hand van de aanwezigheid van `support` welke regels hij gebruikt.

**Enkele vermelding** (oud formaat, net één "nieuwste versie"):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Per-branch-lijst** (bij het tegelijk onderhouden van meerdere branches):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` heeft maar drie waarden: `active` (releases gaan normaal door), `maintenance` (alleen beveiligingsfixes) en `eol` (niet langer ondersteund; mag `last` dragen dat naar de laatste versie wijst). Sinds 1.18 kan een branch worden beschreven met alleen `active_until` / `security_until` (`YYYY-MM-DD`); de client berekent de fase uit de datums: na de beveiligingsdatum is het `eol`, na de functionele datum `maintenance`, en de vervaldag zelf telt nog als ondersteund. Een expliciet `status: eol` beëindigt de ondersteuning vroeg; `status` wordt alleen gebruikt als er geen datums zijn. `until` is gelijk aan `security_until`, bewaard voor oudere clients. Niet vermelde branches worden als `eol` behandeld.

Hoe kiest de client:

| Huidige toestand | Wat wordt geïnstalleerd | Automatisch? |
| --- | --- | --- |
| De huidige branch heeft een hogere versie | De hoogste in de huidige branch | Bepaald door `scope` (standaard alleen het laatste onderdeel) |
| Branch `active` / `maintenance` zonder hogere versie | Niets | — |
| Branch `eol` of niet in `support` | De dichtstbijzijnde ondersteunde branch op het volgende niveau, met een upgradepad | **Nee** — alleen melding |
| Geen `support`-tabel (oud formaat) | De wereldwijd hoogste versie | Bepaald door `scope` |

Gebruik bij een release `build-dist.php --feed=<bestaande releases.json>`: het voegt deze vermelding samen in `releases`, houdt `support` en stempelt elke release met `min_supported`. Zijn de datums voorbij, dan bewerk je het bestand niet — de client degradeert op datum; om een branch vroeg te beëindigen, schrijf je met de hand `status: eol`.

Oudere clients (1.9.0 en eerder) lezen de lijst en nemen alleen de vermelding met de hoogste versie, precies zoals bij het enkelvoudige formaat — het nieuwe formaat breekt ze niet.

## Twee valkuilen van de omgeving

- **cron als root draaien is prima**: bestanden die door het overschrijven worden geschreven, worden automatisch teruggezet naar de eigenaar van `public/index.php` — ze eindigen niet als eigendom van root.
- **Als opcache tijdstempelvalidatie uit heeft** (`opcache.validate_timestamps=0`), draait FPM na de bestandsupdate nog de oude code, en het terugbezoek ziet de oude versie en triggert een rollback. Zet tijdstempelvalidatie aan (aanbevolen), of herlaad PHP-FPM handmatig na een update.

## Problemen oplossen

- **Het beheerpaneel zegt dat updatecontroles uit staan**: `feed` in `config/autoupdate.php` staat op `'off'`, of het adres is geen http(s)-adres. Zet hem terug naar het officiële adres (of verwijder de `feed`-vermelding).
- **Altijd "al up-to-date" terwijl de officiële site heeft uitgebracht**: controleer of de feed bereikbaar is, of draai `update check` om de exacte fout te zien.
- **De server meldt "feed onbereikbaar" maar de browser opent hem prima**: PHP mist CA-certificaten — repareer eerst de CA-installatie; tijdelijk kan "Controleren in de browser" in het beheerpaneel de versie tonen, maar het kan alleen melden, niet installeren.
- **Er komt geen e-mail binnen**: de mailstatus in "Instellingen" van het beheerpaneel toont of het is geconfigureerd; `update.log` heeft ook een `email`-stap.
- **De site geeft 503 na een update**: controleer eerst of `data/maintenance.json` nog bestaat (een normale update verwijdert het; het vervalt vanzelf na maximaal 15 minuten); kijk daarna naar het PHP-foutlog en `data/updates/update.log`.
- **Helemaal uitzetten**: zet de hoofdschakelaar in het beheerpaneel uit, of zet `feed` op `'off'`; al geïnstalleerde versies worden niet teruggerold.
