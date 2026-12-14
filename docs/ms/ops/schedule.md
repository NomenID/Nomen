<h1>Tugas berjadual</h1>

Satu baris crontab pada pelayan memanggil teras setiap minit; apa yang sebenarnya dijalankan ditentukan oleh selang yang diisytiharkan oleh setiap tugas untuk dirinya sendiri.

## Persediaan

Tambahkan satu baris pada crontab, gantikan laluan dengan akar laman:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

Panel BT: Tugas berjadual → Skrip Shell → sekali setiap minit, arahan `php /www/wwwroot/.../bin/nomen schedule run`. Versi PHP yang dipilih dalam panel mesti sepadan dengan laman; apabila arahan `php` tiada dalam PATH, tulis laluan penuh (`/www/server/php/83/bin/php`).

Selepas persediaan, tunggu satu minit — dalam panel pentadbir, «Tetapan → Tugas berjadual», masa denyutan dapat dilihat; jika tidak berjalan, ia menunjukkan bila denyutan terakhir berlaku.

## Apa yang berlaku tanpa persediaan

Laman terus berfungsi seperti biasa. Tanpa cron, tugas tidak berjalan mengikut masa: sitemap Pages kembali dikira semasa permintaan, dan tugas yang didaftarkan oleh pemalam memerlukan pemilik laman mengklik «Jalankan sekarang» dalam panel pentadbir. Fungsi tidak hilang tanpa cron — hanya menjadi basi.

## Dari mana tugas datang

- Teras: `core.tick`, sekali setiap minit, tidak melakukan apa-apa sendiri — `last_run_at`nya ialah isyarat kesihatan cron.
- Teras: `update.check` dipanggil setiap jam, tetapi sama ada ia benar-benar menyemak ditentukan oleh `config/autoupdate.php` (`interval` / `check_at`) dalam [Kemas kini automatik](auto-update.nomen); apabila suis pentadbir dimatikan, ia hanya menyemak, tidak memasang.
- Pemalam: mendaftarkan hook `schedule.tasks`; lihat [Rujukan hook](../hooks/index.nomen).

Id tugas mengandungi titik (`pages.sitemap`); untuk id yang sama, yang didaftarkan dahulu yang berkuat kuasa, dan tugas teras tidak boleh diganti oleh pemalam.

## Melihat status / menjalankan secara manual

```bash
php bin/nomen schedule list
```

Ia menyenaraikan selang setiap tugas, masa terakhir / masa seterusnya, bilangan kegagalan, dan baris crontab yang perlu ditambah. Panel pentadbir «Tetapan → Tugas berjadual» memaparkan data yang sama; «Jalankan sekarang» hanya meletakkan tugas dalam baris gilir untuk denyutan seterusnya — tidak menjalankannya dalam permintaan web.

## Kelakuan

- Sebelum berjalan, ia mengambil satu baris kunci dalam `scheduled_tasks`, dipegang paling lama 10 minit; jika dua proses bermula pada minit yang sama, hanya satu yang berjalan.
- Satu `schedule run` berjalan paling lama 45 saat; tugas yang tinggal menunggu minit seterusnya (`NOMEN_SCHEDULE_BUDGET` boleh diubah).
- Tugas yang gagal hanya merekod `last_error` dan bilangan kegagalan — tidak dinyahaktifkan secara automatik dan tidak membuat laman memaparkan ralat.
- Tugas yang terlepas tidak dikejar: selepas perkhidmatan berhenti sehari lalu hidup semula, tugas berjalan sekali dan kemudian mengira semula masa mengikut selangnya sendiri.
- `daily_at` dikira dalam zon waktu PHP (`date_default_timezone_get()`), bukan UTC.

## Jadual

`scheduled_tasks`, dicipta oleh `php bin/nomen upgrade`. Lajur masa ialah cap masa Unix. Untuk menghentikan sementara sesuatu tugas, tetapkan `next_run_at`nya jauh ke masa hadapan (katakan setahun) — denyutan hanya mengisi baris yang hilang, ia tidak mengubah nilai ini; memadam keseluruhan baris membuat denyutan seterusnya mencipta semula, dianggap «genap masa sekarang».

## Hubungan dengan baris gilir e-mel

Percubaan semula e-mel pemberitahuan masih melalui proses bermastautin `scripts/mail-drain.php` (lihat bahagian «E-mel» dalam [dokumentasi pemasangan](../install.nomen)), bukan dalam penjadual ini.
