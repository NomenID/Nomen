# config/time.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `config/time.php`

Masa dan zon waktu: zon tapak (nama IANA atau offset tetap), sama ada pengguna dibenarkan memilih zon waktu sendiri, zon sumber yang digunakan untuk menukar data lama kepada UTC, serta panggilan balik `resolver` untuk peraturan khas. Pangkalan data sentiasa menyimpan UTC.

4 item kesemuanya.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Lalai | Penerangan |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Semasa naik taraf, data lama ditukar kepada UTC sekali menggunakan zon ini. Tetapkan sebelum menaik taraf tapak sedia ada kepada zon yang sebenarnya digunakan oleh data lama; pemasangan baharu tidak perlu diberi perhatian. Kosong = gunakan `timezone` dahulu; jika itu masih UTC lalai, zon lalai sebelum PHP dimulakan digunakan sebagai sandaran. Apabila zon pelayan MySQL dan PHP berbeza, ia mesti ditulis secara eksplisit. Sebelum penukaran, pangkalan data disandarkan secara automatik dan penanda direkodkan dalam `app_meta`; ia hanya berjalan sekali. |
| `resolver` | — | null | Peraturan zon waktu tersuai: mengambil saat UTC semasa dan memulangkan `DateTimeZone` atau nama zon / rentetan offset. Sesuai untuk logik berdasarkan tarikh sejarah atau DST yang luar biasa; apabila memulangkan null / nilai tidak sah, ia jatuh kembali kepada `timezone`. |

