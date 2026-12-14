# config/time.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — edit manual akan tertimpa.
>
> Sumber: `config/time.php`

Waktu dan zona waktu: zona situs (nama IANA atau offset tetap), apakah pengguna boleh memilih zona waktunya sendiri, zona sumber yang dipakai untuk mengonversi data lama ke UTC, serta callback `resolver` untuk aturan khusus. Basis data selalu menyimpan UTC.

Total 4 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Default | Deskripsi |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Saat peningkatan, data lama dikonversi ke UTC sekali dengan zona ini. Atur sebelum meningkatkan situs yang ada ke zona yang benar-benar dipakai data lama; instalasi baru tidak perlu perhatian. Kosong = pakai `timezone` dulu; jika masih UTC default, zona default sebelum PHP dimulai dipakai sebagai cadangan. Jika zona server MySQL dan PHP berbeda, harus ditulis secara eksplisit. Sebelum konversi, basis data otomatis dicadangkan dan penanda dicatat di `app_meta`; hanya berjalan sekali. |
| `resolver` | — | null | Aturan zona waktu kustom: mengambil momen UTC saat ini dan mengembalikan `DateTimeZone` atau nama zona / string offset. Cocok untuk logika berdasarkan tanggal historis atau DST yang tidak biasa; saat mengembalikan null / nilai tidak valid, jatuh kembali ke `timezone`. |

