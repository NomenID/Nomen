<h1>GeoIP</h1>

Mencari negara dan lokasi mengikut IP, digunakan di dua tempat: pra-isi negara di halaman pendaftaran (perlu mengaktifkan ciri `country`) dan memaparkan lokasi log masuk dalam log aktiviti.

**Kebergantungan dan pangkalan data tiada dalam pakej keluaran** — anda perlu memasangnya sendiri. Tanpa keduanya, ciri ini merosot secara senyap; halaman berfungsi seperti biasa.

## Tiga langkah

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

Plugin aktif dalam `enabled` secara lalai. Letakkan mmdb dalam `data/`, **bukan dalam `public/`**.

## Perilaku kemerosotan

| Situasi | Perilaku |
| --- | --- |
| Plugin tidak diaktifkan | tiada pra-isi; log menunjukkan «lokasi tidak diketahui» |
| `geoip2` tidak dipasang | sama; `/special/geoip` menunjukkan pustaka hilang |
| mmdb tiada / rosak | sama; terdapat `[GeoIP]` dalam log |
| Intranet / IP setempat | «setempat» atau «lokasi tidak diketahui» |

**Pendaftaran dan log masuk tidak terjejas**; cuma satu ciri kemudahan yang kurang.

## Butiran

Versi kebergantungan, kemas kini mmdb, IP sebenar di belakang CDN, nota privasi: lihat [plugin rasmi / GeoIP](plugins/geoip.nomen).
