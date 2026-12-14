<h1>GeoIP: cari lokasi berdasarkan IP</h1>

Halaman pendaftaran mengisi negara secara otomatis dari IP, dan log aktivitas menampilkan lokasi masuk. Ini menggunakan basis data GeoLite2 dari MaxMind; **baik basis data maupun dependensi PHP harus dipasang sendiri** — keduanya tidak masuk ke paket rilis.

## Memasang

Sudah disertakan dalam paket dan aktif secara bawaan, tetapi **tanpa dependensi ia berputar tanpa hasil**:

- `class_exists(\GeoIp2\Database\Reader::class)` bernilai false → hanya menampilkan «basis data belum terpasang», tidak ada error.
- File mmdb tidak ada → sama seperti di atas.

Jadi «sudah dipasang tapi tidak terjadi apa-apa» adalah perilaku normal, bukan kerusakan.

## Memasang dependensi

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **Jangan pasang 2.x**: pada 2.x, saat `names` bernilai null, ia melempar `TypeError` dan langsung fatal.
- Dengan mirror lokal jauh lebih cepat: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Situs tanpa composer**: unduh tiga paket `geoip2/geoip2`, `maxmind-db/reader`, dan `maxmind/web-service-common` dari GitHub lalu taruh manual di `vendor/`, atau lewati saja plugin ini — ia tidak wajib.

Lalu unduh basis datanya (perlu akun MaxMind; GeoLite2 gratis):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Taruh di `data/`** (itu lokasi bawaannya), jangan di `public/` — itu data berbayar, tidak seharusnya bisa diunduh publik.

## Melihat status

Admin membuka `/special/geoip`: di sana terdaftar apakah pustaka PHP ada, jalur mmdb, ukuran file, versi basis data, dan tanggal hak cipta.

## Yang sebenarnya diubahnya

| Perilaku | Keterangan |
| --- | --- |
| Mengisi negara di halaman pendaftaran | Hanya memengaruhi situs dengan fitur opsional `country` (`features.country`) |
| Menampilkan lokasi di log aktivitas | Menambah kolom negara / kota pada catatan masuk |
| Tidak memblokir masuk | Jika gagal dicari hasilnya kosong; basis data rusak pun tidak mengunci siapa pun |

**Ia tidak mengubah kolom negara akun** — pengguna tetap bisa mengubahnya manual; pengisian otomatis hanya mempermudah.

## Jebakan

- **Perbarui basis data secara berkala**. GeoLite2 diperbarui tiap minggu; jika dibiarkan, lokasi tingkat kota mulai meleset setelah enam bulan. Buat cron untuk menariknya tiap bulan.
- **Jika IP lewat CDN, semua alamat jadi milik CDN**. Jika ada Cloudflare di depan, wajib set `real_ip_header CF-Connecting-IP`, kalau tidak semua pengunjung akan tampak di lokasi pusat data Cloudflare.
- **IPv6**: mmdb mendukungnya, tetapi kolom `ip_address` di tabel log adalah `varchar(45)` — jangan diubah menjadi 15.
- **Privasi**: penentuan lokasi berdasarkan IP dianggap data pribadi di sebagian yurisdiksi; sebutkan di kebijakan privasi.

## Daftar periksa

- [ ] `composer require geoip2/geoip2:^3.4` sudah dijalankan
- [ ] `data/GeoLite2-City.mmdb` ada dan bukan 0 byte
- [ ] `/special/geoip` menampilkan «Siap»
- [ ] CDN meneruskan IP asli
- [ ] Ada cara memperbarui basis data secara berkala
