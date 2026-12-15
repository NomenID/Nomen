<h1>GeoIP</h1>

Zoekt land en locatie op basis van het IP-adres, gebruikt op twee plaatsen: het land vooraf invullen op de registratiepagina (vereist de functie `country`) en de aanmeldlocatie tonen in het activiteitenlogboek.

**De afhankelijkheid en de database zitten niet in het releasepakket** — je moet ze zelf installeren. Zonder deze degradeert de functie stil; de pagina's werken gewoon.

## Drie stappen

```bash
composer require geoip2/geoip2:^3.4

curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

```

De plugin staat standaard in `enabled`. Zet de mmdb in `data/`, **niet in `public/`**.

## Degradatiegedrag

| Situatie | Gedrag |
| --- | --- |
| Plugin niet ingeschakeld | geen vooraf invullen; het logboek toont «onbekende locatie» |
| `geoip2` niet geïnstalleerd | idem; `/special/geoip` toont de ontbrekende bibliotheek |
| mmdb ontbreekt / beschadigd | idem; er staat `[GeoIP]` in het logboek |
| Intranet / lokaal IP | «lokaal» of «onbekende locatie» |

**Registratie en aanmelden worden niet beïnvloed**; het is gewoon één gemaksfunctie minder.

## Details

Afhankelijkheidsversies, mmdb-updates, echte IP's achter een CDN, privacyopmerkingen: zie [officiële plugin / GeoIP](plugins/geoip.nomen).
