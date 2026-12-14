<h1>GeoIP</h1>

Mencari negara dan lokasi berdasarkan IP, digunakan di dua tempat: mengisi otomatis negara di halaman pendaftaran (perlu mengaktifkan fitur `country`) dan menampilkan lokasi masuk di log aktivitas.

**Dependensi dan basis data tidak ada dalam paket rilis** — Anda harus menginstalnya sendiri. Tanpa keduanya, fitur menurun kualitasnya secara senyap; halaman tetap berfungsi normal.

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

Plugin aktif di `enabled` secara bawaan. Letakkan mmdb di `data/`, **bukan di `public/`**.

## Perilaku penurunan kualitas

| Situasi | Perilaku |
| --- | --- |
| Plugin tidak diaktifkan | tanpa isi otomatis; log menampilkan «lokasi tidak diketahui» |
| `geoip2` tidak terpasang | sama; `/special/geoip` menampilkan pustaka yang hilang |
| mmdb hilang / rusak | sama; ada `[GeoIP]` di log |
| Jaringan internal / IP lokal | «lokal» atau «lokasi tidak diketahui» |

**Pendaftaran dan masuk tidak terpengaruh**; hanya satu fitur kenyamanan yang hilang.

## Detail

Versi dependensi, pembaruan mmdb, IP asli di balik CDN, catatan privasi: lihat [plugin resmi / GeoIP](plugins/geoip.nomen).
