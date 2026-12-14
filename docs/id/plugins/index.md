<h1>Plugin Resmi</h1>

Enam plugin ikut dalam paket rilis: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` dan `api-code`. Dua lainnya (`quick-central-login` dan `site-notice`) tidak ada di paket; pasang sendiri sesuai kebutuhan.

Setiap plugin adalah **repositori sendiri, Apache-2.0**, dengan irama rilis sendiri yang independen dari inti. Mengaktifkannya sama untuk semua: taruh direktori ke `plugins/`, lalu tambahkan nama ke `enabled` di `config/plugins.php`.

| Plugin | Aktif secara bawaan | Fungsinya | Kebutuhan tambahan |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Ya | Dokumentasi dalam situs: menulis halaman Markdown di dalam situs | Tidak ada |
| [open-platform](open-platform.nomen) | Ya | Portal pengembang: membiarkan orang lain membuat aplikasi OAuth sendiri | Tidak ada |
| [geoip](geoip.nomen) | Ya | Mencari negara / lokasi berdasarkan IP | **Harus memasang geoip2 dan mmdb sendiri** |
| [totp-qr](totp-qr.nomen) | Ya | Menggambar kode QR verifikasi dua langkah di peramban | Tidak ada |
| [search](search.nomen) | **Tidak** | Pencarian dalam situs | Mesin eksternal opsional |
| [api-code](../api-code.nomen) | **Tidak** | Pengikatan identifikator + masuk dengan kode via endpoint HTTP | Endpoint HTTP yang bisa mengirim kode |
| [quick-central-login](quick-central-login.nomen) | Tidak di paket | Masuk tanpa persetujuan untuk aplikasi pihak pertama | Inti ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Tidak di paket | Baris pemberitahuan di halaman masuk | Inti ≥ 1.5.0 |

## Memasang plugin yang tidak ada di paket

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Lalu tambahkan ke `enabled` dan jalankan:

```bash
php bin/nomen plugins list      # pastikan «aktif», bukan «aktif tetapi gagal dimuat»
```

## Tiga langkah umum pemecahan masalah

1. `php bin/nomen plugins list` — apakah dimuat, dan kondisi apa yang melewatinya (versi / ekstensi PHP).
1. Lihat `error_log`; pemuatan plugin yang gagal menulis satu baris berisi alasannya.
1. Lihat halaman plugin ini: jalur `mounts` dan slug `specialPages` di manifesnya.

Alasan paling umum dilewati adalah `requires.Nomen` tidak terpenuhi. Jika sebuah plugin tiba-tiba «tidak merespons» setelah peningkatan inti, periksa ini dulu.
