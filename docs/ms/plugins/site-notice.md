<h1>Site Notice: bar notis halaman log masuk</h1>

Menggantungkan satu bar notis di bawah pengepala halaman log masuk dan halaman pendaftaran. Situs demo rasmi menggunakannya untuk menjelaskan bahawa «akaun di situs ini hanya milik situs ini, bukan CaelLabID».

**Tidak diedarkan dengan pakej keluaran**. Teks ditulis dalam kod dan untuk situs demo; situs lain hendaklah menukar teks atau menulis sendiri.

## Memasang

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Memerlukan teras **≥ 1.5.0**.

## Apa yang dilakukannya

Memasang pada `auth.notice`: mengeluarkan serpihan HTML di bawah pengepala halaman log masuk / pendaftaran. Jika seseorang sudah menulis kandungan, ia tidak ditimpa (nilai asal dipulangkan).

Ia juga mendaftarkan cangkuk `homepage.notice`, tetapi **teras kini tidak menghantar peristiwa ini**, iaitu tidur — notis halaman utama melalui jalan lain (item tetapan «Halaman utama» di kawasan pentadbiran); jangan harap pemalam ini memaparkan apa-apa di halaman utama.

## Menukar teks

Teks berada dalam `src/Plugin.php`, sebagai kunci `t()`:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Untuk menukarnya, 25 entri di bawah `i18n/` juga perlu ditukar bersama (kuncinya ialah ayat Inggeris itu). Selepas menukar, jalankan:

```bash
php docs-internal/i18n/extract.php --check
```

## Gaya

`assets/notice.css`, mengambil warna daripada pemboleh ubah situs, mengikut mod terang dan gelap. Untuk mengubah rupa, ubah fail ini; untuk rupa berbeza bagi halaman berbeza, kelas yang dihantar ialah `site-notice` dan `site-notice--plain`.

## Perangkap

- **Jangan gunakannya sebagai sistem pengumuman sebenar**. Ia hanya muncul di halaman log masuk / pendaftaran, tiada butang «tutup», dan tidak menjejak «sudah dibaca». Untuk pengumuman, tulis sendiri cangkuk `auth.notice`, atau gunakan item tetapan halaman utama di kawasan pentadbiran.
- **Selepas pemalam dinyahtifkan, notis hilang serta-merta**, tanpa perlu membersihkan cache.
- **Domain dalam teks** (`id.caellab.com`) ditulis tetap; jika situs menukar domain, ia perlu diubah.

## Menggunakannya sebagai templat

Jika ingin menulis pemalam notis sendiri, pemalam ini ialah contoh lengkap terkecil: satu cangkuk + satu CSS + 25 entri, tiada laluan, tiada jadual. Menyalinnya dan menukar teks lebih cepat daripada bermula daripada rangka.
