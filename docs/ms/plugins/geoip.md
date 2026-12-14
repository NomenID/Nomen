<h1>GeoIP: semak lokasi mengikut IP</h1>

Halaman pendaftaran mengisi negara secara automatik berdasarkan IP, dan log aktiviti menunjukkan lokasi log masuk. Ia menggunakan pangkalan data GeoLite2 daripada MaxMind; **pangkalan data dan kebergantungan PHP kedua-duanya perlu dipasang sendiri** — kedua-duanya tidak masuk dalam pakej keluaran.

## Pemasangan

Disertakan dengan pakej dan diaktifkan secara lalai, tetapi **tanpa kebergantungan ia berputar tanpa hasil**:

- `class_exists(\GeoIp2\Database\Reader::class)` bernilai false → hanya papar «pangkalan data tidak dipasang», tiada ralat.
- Fail mmdb tidak wujud → sama seperti di atas.

Jadi «dipasang tetapi tiada apa-apa berlaku» ialah tingkah laku biasa, bukan kerosakan.

## Memasang kebergantungan

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **Jangan pasang 2.x**: dalam 2.x, apabila `names` bernilai null, ia melontar `TypeError` dan terus fatal.
- Dengan cermin tempatan ia jauh lebih pantas: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Laman tanpa composer**: muat turun tiga pakej `geoip2/geoip2`, `maxmind-db/reader` dan `maxmind/web-service-common` daripada GitHub dan letakkan secara manual dalam `vendor/`, atau terus jangan pasang plugin ini — ia tidak wajib.

Kemudian muat turun pangkalan data (perlu akaun MaxMind; GeoLite2 percuma):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Letakkan dalam `data/`** (itulah lokasi lalai), jangan dalam `public/` — itu data berbayar, tidak sepatutnya boleh dimuat turun secara awam.

## Melihat status

Pentadbir melawat `/special/geoip`: ia menyenaraikan sama ada pustaka PHP wujud, laluan mmdb, saiz fail, versi pangkalan data dan tarikh hak cipta.

## Apa yang sebenarnya diubahnya

| Tingkah laku | Keterangan |
| --- | --- |
| Mengisi negara pada pendaftaran | Hanya mempengaruhi laman dengan ciri pilihan `country` (`features.country`) |
| Papar lokasi dalam log aktiviti | Menambah lajur negara / bandar pada rekod log masuk |
| Tidak menghalang log masuk | Jika carian gagal, kekal kosong; pangkalan data rosak pun tidak mengunci sesiapa |

**Ia tidak mengubah medan negara akaun** — pengguna masih boleh menukarnya secara manual; praisi hanyalah kemudahan.

## Perangkap

- **Kemas kini pangkalan data secara berkala**. GeoLite2 dikemas kini setiap minggu; jika dibiarkan, penentuan lokasi peringkat bandar mula tersasar selepas enam bulan. Tulis cron untuk menariknya setiap bulan.
- **Apabila IP melalui CDN, semua alamat ialah alamat CDN**. Jika Cloudflare berada di hadapan, anda mesti tetapkan `real_ip_header CF-Connecting-IP`, jika tidak semua pelawat akan dipaparkan di lokasi pusat data Cloudflare.
- **IPv6**: mmdb menyokongnya, tetapi lajur `ip_address` dalam jadual log ialah `varchar(45)` — jangan tukar kepada 15.
- **Privasi**: penentuan lokasi mengikut IP dianggap data peribadi di sesetengah bidang kuasa; sebutkan dalam dasar privasi.

## Senarai semak

- [ ] `composer require geoip2/geoip2:^3.4` telah dijalankan
- [ ] `data/GeoLite2-City.mmdb` wujud dan bukan 0 bait
- [ ] `/special/geoip` memaparkan «Sedia»
- [ ] CDN menghantar IP sebenar
- [ ] Ada cara untuk mengemas kini pangkalan data secara berkala
