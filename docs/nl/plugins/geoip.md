<h1>GeoIP: locatie opzoeken op basis van IP</h1>

De registratiepagina vult het land vooraf in op basis van het IP en het activiteitenlogboek toont de aanmeldlocatie. Er wordt gebruikgemaakt van de GeoLite2-database van MaxMind; **zowel de database als de PHP-afhankelijkheid moet je zelf installeren** — ze zitten niet in het releasepakket.

## Installeren

Wordt meegeleverd met het pakket en is standaard ingeschakeld, maar **zonder de afhankelijkheid draait het op niets uit**:

- `class_exists(\GeoIp2\Database\Reader::class)` is false → er wordt alleen „database niet geïnstalleerd" getoond, geen fout.
- Het mmdb-bestand ontbreekt → zelfde als hierboven.

Dus „geïnstalleerd maar er gebeurt niets" is normaal gedrag, geen defect.

## De afhankelijkheid installeren

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **Installeer geen 2.x**: bij 2.x wordt er een `TypeError` gegooid wanneer `names` null is, en het eindigt direct fatal.
- Met een lokale mirror gaat het veel sneller: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Sites zonder composer**: download de drie pakketten `geoip2/geoip2`, `maxmind-db/reader` en `maxmind/web-service-common` van GitHub en zet ze handmatig in `vendor/`, of installeer dit plugin gewoon niet — het is niet verplicht.

Download daarna de database (een MaxMind-account is vereist; GeoLite2 is gratis):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Zet het in `data/`** (dat is de standaardlocatie), niet in `public/` — dat zijn betaalde gegevens die niet openbaar downloadbaar zouden moeten zijn.

## Status bekijken

Beheerders gaan naar `/special/geoip`: het toont of de PHP-bibliotheek aanwezig is, het mmdb-pad, de bestandsgrootte, de databaseversie en de copyrightdatum.

## Wat het concreet verandert

| Gedrag | Beschrijving |
| --- | --- |
| Land vooraf invullen bij registratie | Betreft alleen sites met de optionele functie `country` (`features.country`) |
| Locatie tonen in het activiteitenlogboek | Voegt een kolom land / stad toe aan aanmeldgegevens |
| Blokkeert aanmelden niet | Een mislukte zoekopdracht is gewoon leeg; een kapotte database sluit niemand buiten |

**Het wijzigt het landveld van het account niet** — gebruikers kunnen het nog steeds handmatig wijzigen; het vooraf invullen is alleen gemak.

## Valkuilen

- **Houd de database actueel**. GeoLite2 wordt wekelijks geüpdatet; als je het laat liggen, gaat stadsniveau-locatiebepaling na een half jaar afdrijven. Zet een cron op die het maandelijks binnenhaalt.
- **Achter een CDN zijn alle IP's die van de CDN**. Als er Cloudflare voor staat, moet je `real_ip_header CF-Connecting-IP` instellen, anders verschijnen alle bezoekers op de locatie van het datacenter van Cloudflare.
- **IPv6**: de mmdb ondersteunt het, maar de kolom `ip_address` in de logtabel is `varchar(45)` — verander het niet naar 15.
- **Privacy**: IP-gebaseerde locatiebepaling geldt in sommige rechtsgebieden als persoonsgegevens; vermeld het in het privacybeleid.

## Checklist

- [ ] `composer require geoip2/geoip2:^3.4` uitgevoerd
- [ ] `data/GeoLite2-City.mmdb` bestaat en is niet 0 bytes
- [ ] `/special/geoip` toont „Gereed"
- [ ] De CDN geeft het echte IP door
- [ ] Er is een manier om de database regelmatig te updaten
