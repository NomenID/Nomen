<h1>Site Notice: bilah pemberitahuan halaman masuk</h1>

Menggantungkan satu baris pemberitahuan di bawah kepala halaman masuk dan halaman pendaftaran. Situs demo resmi memakainya untuk menjelaskan bahwa «akun di situs ini hanya milik situs ini, bukan CaelLabID».

**Tidak didistribusikan dengan paket rilis**. Teks ditulis di dalam kode dan untuk situs demo; situs lain tinggal mengganti teksnya atau menulis sendiri.

## Memasang

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Membutuhkan inti **≥ 1.5.0**.

## Apa yang dilakukannya

Memasang ke `auth.notice`: mengeluarkan potongan HTML di bawah kepala halaman masuk / pendaftaran. Jika seseorang sudah menulis konten, tidak akan ditimpa (nilai asli dikembalikan).

Juga mendaftarkan hook `homepage.notice`, tetapi **inti saat ini tidak mengirim peristiwa ini**, artinya tidur — pemberitahuan beranda lewat jalan lain (item pengaturan «Beranda» di area admin), jangan berharap plugin ini menampilkan sesuatu di beranda.

## Mengganti teks

Teks ada di `src/Plugin.php`, berupa kunci `t()`:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Menggantinya berarti harus mengganti juga 25 entri di bawah `i18n/` (kuncinya persis kalimat Inggris itu). Setelah diganti, jalankan:

```bash
php docs-internal/i18n/extract.php --check
```

## Gaya

`assets/notice.css`, mengambil warna dari variabel situs, mengikuti mode terang dan gelap. Untuk mengubah tampilan, ubah file ini; untuk tampilan berbeda di tiap halaman, kelas yang diberikan adalah `site-notice` dan `site-notice--plain`.

## Jebakan

- **Jangan dipakai sebagai sistem pengumuman sungguhan**. Ia hanya muncul di halaman masuk / pendaftaran, tidak punya tombol «tutup», dan tidak melacak «sudah dibaca». Untuk pengumuman, tulis sendiri hook `auth.notice`, atau pakai item pengaturan beranda di area admin.
- **Begitu plugin dinonaktifkan, pemberitahuan langsung hilang**, tanpa perlu membersihkan cache.
- **Domain dalam teks** (`id.caellab.com`) ditulis keras; jika situs ganti domain harus diubah.

## Memakainya sebagai templat

Ingin menulis plugin pemberitahuan sendiri: plugin ini contoh lengkap terkecil — satu hook + satu CSS + 25 entri, tanpa rute, tanpa tabel. Menyalinnya lalu mengganti teks lebih cepat daripada mulai dari kerangka.
