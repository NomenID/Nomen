<h1>Installatie</h1>

Er zijn twee manieren om te installeren: de webwizard (aanbevolen) en de opdrachtregel. Na de installatie moet je een aantal dingen doen; sla je ze over, dan blijven er risico's bestaan.

## Systeemvereisten

| Onderdeel | Vereiste | Controleopdracht |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Extensies | `openssl`, `mbstring`, `pdo_mysql` of `pdo_sqlite` | `php -m` |
| Optionele extensies | `gd`, `fileinfo`, `curl`, `redis` | Zelfde als hierboven |
| Database | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Webserver | nginx (Apache kan ook; de voorbeelden zijn voor nginx) | — |

Als een optionele extensie ontbreekt, wordt de functionaliteit **gedegradeerd** zonder foutmelding: zonder `gd` wordt het uploaden van avatars vervangen door het invoeren van een link, zonder `fileinfo` wordt er op de bestandsextensie beoordeeld en zonder `redis` vallen sessies en cache terug op bestanden. `php bin/nomen doctor` geeft de huidige mogelijkheden weer.

Argon2 is ook optioneel: als PHP zonder Argon2 is gecompileerd, schakelen wachtwoorden automatisch over op bcrypt en verschijnt er een regel in het logboek: `[SECURITY] 密码哈希配置已降级`. Op hosts met weinig geheugen kun je in `config/passwords.php` de `memory_cost` aanpassen naar 19456 (19 MiB) en Argon2id blijven gebruiken.

## 1. Bestanden plaatsen

```bash
cd /www/wwwroot
unzip nomen-<版本>.zip -d nomenid
```

**De webroot moet naar `public/` wijzen, niet naar de projectroot.** Wijs je het verkeerd aan, dan zijn `config/` en `data/` allemaal te downloaden.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Zonder `try_files` werkt alleen de startpagina; zonder `/plugin-assets/` zijn alle pluginstijlen weg; zonder `/.well-known/` geeft het OIDC-discoverydocument een 404.

## 2. Rechten

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Bestanden die uit het releasepakket worden uitgepakt, hebben vaak 666 als rechten; **die moeten naar 644 worden gezet**, anders kunnen het paneel en scripts ze niet wijzigen en kunnen ze ook als uitvoerbaar bestand worden behandeld.

## 3. De installatiewizard uitvoeren

Open de site-root in de browser; er wordt een 302-omleiding naar `/nomen-install/` gemaakt. Stappen:

1. **Omgevingscontrole**: extensies, schrijfrechten op mappen, PHP-versie. Los eerst op wat rood is gemarkeerd.
1. **Database**: vul host, databasenaam, gebruikersnaam en wachtwoord in. **Gebruik een dedicated account voor deze database, niet root**.
1. **Sitegegevens**: sitenaam, adres (begint met `https://`, geen slash aan het einde), standaardtaal en of het wisselen van taal is toegestaan. Er is hier ook een schakelaar voor „korte adressen" — zet die uit als de server geen pseudo-statische regels heeft.
1. **Beheerder**: gebruikersnaam, e-mailadres, wachtwoord.
1. **Extensies**: vink de plugins aan die je wilt inschakelen.
1. **E-mail**: SMTP. Mag leeg blijven; je kunt het later in het beheerpaneel invullen.
1. **Bevestiging**: controleer alles en klik op installeren.

Verwijder of hernoem `public/nomen-install/` na de installatie (optioneel, maar bij publieke sites wordt verwijderen aanbevolen).

## 4. Verplicht na de installatie

### 1. Stel pepper in

```env
APP_PEPPER=<64 位随机字符串>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Zodra er gebruikers zijn, mag pepper nooit meer worden gewijzigd**: het is betrokken bij alle wachtwoord-hashes; wijzig je het, dan kan niemand meer inloggen en is er geen terugdraaien mogelijk. De installatiewizard genereert er een, maar **bij een oude site die vanaf een ander programma is gemigreerd, moet je de instelling controleren**. Als het niet is ingesteld, staat er in het foutenlogboek: `[SECURITY] APP_PEPPER 未配置`.

### 2. Debug uitschakelen

```env
APP_DEBUG=0
```

### 3. SMTP configureren

Het werkt ook zonder configuratie, alleen worden er geen e-mails verzonden (registratie-activering, wachtwoordherstel en meldingen worden stil overgeslagen).

### 4. Controleer alles

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://你的站点/api/version
```

`doctor` rapporteert de databaseverbinding, maprechten, pepper en optionele extensies.

Plugins als GeoIP en zoeken vereisen extra afhankelijkheden (geoip2 / mmdb, externe zoekmachine); zonder installatie werken ze wel, maar doen ze niets; hoe je ze installeert, staat in [Officiële plugins](plugins/index.nomen).

## 5. Installatie via opdrachtregel

Als je de webwizard niet wilt gebruiken:

```bash
php bin/nomen install
```

Interactief worden dezelfde vragen gesteld. Geschikt voor scriptmatige implementatie; na de installatie geldt nog steeds hetzelfde: de vier dingen hierboven.

## 6. Upgraden

Vanaf 1.9.1 wordt `bin/nomen deploy` aanbevolen; het gebruikt dezelfde regels als automatische updates: eerst een proefrun, na bevestiging automatische back-up, site-privébestanden overslaan en migraties uitvoeren.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Bij handmatig overschrijven:

```bash
# 1. 备份
mysqldump --single-transaction -u<用户> -p <库> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. 替换文件，排除这些
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini（被 chattr +i 锁着）
#    config/autoupdate.php（改过更新源 / 备份 / 计划的话）
#
#    plugins.php 和 skins.php 里的 enabled 列表是站点配置，不是发行包模板——
#    被包覆盖会把你启用的插件 / 皮肤重置回默认。

# 3. 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 验证
curl -s https://你的站点/api/version
```

Je kunt de site ook zelf [automatische updates](ops/auto-update.nomen) laten uitvoeren; die maakt eerst een back-up van de database en bestanden en overschrijft, migreert en keert daarna terug.

Upgradedetails en „wat geldt als een destructieve wijziging" staan in [Compatibiliteit en upgrades](internals/compatibility.nomen).

## 7. Lokaal draaien

Je kunt het ook zonder nginx draaien; de ingebouwde PHP-server is genoeg:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` simuleert de `try_files` van nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP 内置服务器对带扩展名的地址会把 SCRIPT_NAME 设成请求路径本身，
// 真实 nginx 下是 /index.php。不修正的话 /plugin-assets/*.css、/sitemap.xml 会 404。
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Probleemoplossing

| Symptoom | Oorzaak |
| --- | --- |
| Alle pagina's geven 404, alleen de startpagina opent | Er ontbreekt een `try_files` |
| Mapadressen (`/w/`) geven 404 | In `try_files` ontbreekt `$uri/` |
| Pluginstijlen zijn allemaal weg, pagina's openen wel | In de vhost staat een `location ~ .*\.(js\|css)?$` die aanvragen vóór PHP afvangt; voeg `^~ /plugin-assets/` toe |
| 500 en in het logboek staat `[nomen] [xxxxxxxx]` | Grep met dit nummer door het foutenlogboek |
| Blijft 302 omleiden naar `/nomen-install/` | `config/installed.php` is niet gegenereerd; de installatie is niet afgerond |
| Niemand kan inloggen | Pepper is gewijzigd, of database en `installed.php` horen niet bij elkaar |
| Chinese tekens worden vraagtekens | De databaseverbinding gebruikt geen utf8mb4 |

## Checklist

- [ ] root wijst naar `public/`
- [ ] `try_files` bevat `$uri/`; `/plugin-assets/` en `/.well-known/` worden doorgelaten
- [ ] Bestandseigenaar `www:www`, 644; beschrijfbare mappen 775
- [ ] `APP_PEPPER` is een random waarde en op een veilige plek bewaard
- [ ] `APP_DEBUG` staat uit
- [ ] SMTP is geconfigureerd (of je hebt bewust besloten geen e-mail te versturen)
- [ ] `/api/version` geeft een antwoord
- [ ] Het back-upscript is ingepland
