<h1>GeoIP</h1>

IP'ye göre ülkeyi ve konumu arar; iki yerde kullanılır: kayıt sayfasında ülkeyi önceden doldurma (`country` özelliğini açmak gerekir) ve etkinlik günlüğünde oturum açma konumunu gösterme.

**Bağımlılık ve veritabanı sürüm paketinde yoktur** — kendiniz kurmanız gerekir. Kurulmadığında özellik sessizce geriler; sayfalar normal çalışır.

## Üç adım

```bash
composer require geoip2/geoip2:^3.4

curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

```

Eklenti varsayılan olarak `enabled` içindedir. mmdb'yi `data/` içine koyun, **`public/` içine değil**.

## Gerileme davranışı

| Durum | Davranış |
| --- | --- |
| Eklenti etkin değil | ön doldurma yok; günlük «bilinmeyen konum» gösterir |
| `geoip2` kurulu değil | aynı; `/special/geoip` eksik kitaplığı gösterir |
| mmdb eksik / bozuk | aynı; günlükte `[GeoIP]` vardır |
| İntranet / yerel IP | «yerel» veya «bilinmeyen konum» |

**Kayıt ve oturum açmayı etkilemez**; sadece bir kolaylık özelliği eksik.

## Ayrıntılar

Bağımlılık sürümleri, mmdb güncellemeleri, CDN arkasındaki gerçek IP'ler, gizlilik notları: bkz. [resmî eklenti / GeoIP](plugins/geoip.nomen).
