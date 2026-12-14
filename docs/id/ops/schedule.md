<h1>Tugas terjadwal</h1>

Satu baris crontab di server memanggil inti setiap menit; apa yang benar-benar berjalan ditentukan oleh interval yang dideklarasikan sendiri oleh setiap tugas.

## Pengaturan

Tambahkan satu baris ke crontab, ganti path-nya dengan root situs:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

Panel BT: Tugas terjadwal → Skrip Shell → sekali setiap menit, perintah `php /www/wwwroot/.../bin/nomen schedule run`. Versi PHP yang dipilih di panel harus sama dengan versi situs; jika perintah `php` tidak ada di PATH, tulis path lengkapnya (`/www/server/php/83/bin/php`).

Setelah mengatur, tunggu satu menit — di panel admin, «Pengaturan → Tugas terjadwal», waktu heartbeat terlihat; jika belum berjalan, akan ditampilkan kapan heartbeat terakhir.

## Apa yang terjadi tanpa pengaturan

Situs tetap bekerja normal. Tanpa cron, tugas tidak berjalan sesuai jadwal: sitemap Pages kembali dihitung saat diminta, dan tugas yang didaftarkan plugin membutuhkan pemilik situs mengeklik «Jalankan sekarang» di panel admin. Fitur tidak hilang tanpa cron — hanya menjadi basi.

## Dari mana tugas berasal

- Inti: `core.tick`, sekali setiap menit, tidak melakukan apa-apa sendiri — `last_run_at`-nya adalah sinyal kesehatan cron.
- Inti: `update.check` dipanggil setiap jam, tetapi apakah benar-benar memeriksa ditentukan oleh `config/autoupdate.php` (`interval` / `check_at`) di [Pembaruan otomatis](auto-update.nomen); saat sakelar admin mati, ia hanya memeriksa, tidak menginstal.
- Plugin: mendaftarkan hook `schedule.tasks`; lihat [Referensi hook](../hooks/index.nomen).

Id tugas mengandung titik (`pages.sitemap`); untuk id yang sama, yang didaftarkan lebih dulu yang berlaku, dan tugas inti tidak bisa disingkirkan oleh plugin.

## Melihat status / menjalankan manual

```bash
php bin/nomen schedule list
```

Ini mencantumkan interval setiap tugas, waktu terakhir / berikutnya, jumlah kegagalan, dan baris crontab yang perlu ditambahkan. Panel admin «Pengaturan → Tugas terjadwal» menampilkan data yang sama; «Jalankan sekarang» hanya mengantrekan tugas untuk heartbeat berikutnya — tidak menjalankannya di dalam permintaan web.

## Perilaku

- Sebelum berjalan, ia mengambil baris kunci di `scheduled_tasks`, dipegang paling lama 10 menit; jika dua proses mulai di menit yang sama, hanya satu yang berjalan.
- Satu `schedule run` berjalan paling lama 45 detik; tugas yang tersisa menunggu menit berikutnya (`NOMEN_SCHEDULE_BUDGET` dapat diubah).
- Tugas yang gagal hanya mencatat `last_error` dan jumlah kegagalan — tidak dinonaktifkan otomatis dan tidak membuat situs menampilkan kesalahan.
- Tugas yang terlewat tidak dikejar: setelah layanan mati satu hari lalu hidup lagi, tugas berjalan sekali lalu menghitung ulang waktunya sesuai intervalnya sendiri.
- `daily_at` dihitung dalam zona waktu PHP (`date_default_timezone_get()`), bukan UTC.

## Tabel

`scheduled_tasks`, dibuat oleh `php bin/nomen upgrade`. Kolom waktu adalah stempel waktu Unix. Untuk menghentikan sementara sebuah tugas, atur `next_run_at`-nya jauh ke masa depan (misalnya setahun) — heartbeat hanya mengisi baris yang hilang, tidak mengubah nilai ini; menghapus seluruh baris membuat heartbeat berikutnya membuatnya lagi, diperlakukan sebagai «jatuh tempo sekarang».

## Hubungan dengan antrean email

Percobaan ulang email notifikasi tetap lewat proses residen `scripts/mail-drain.php` (lihat bagian «Email» di [dokumentasi instalasi](../install.nomen)), bukan di penjadwal ini.
