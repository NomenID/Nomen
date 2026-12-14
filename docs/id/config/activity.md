# config/activity.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan tertimpa.
>
> Sumber: `config/activity.php`

Pelacakan aktif terakhir dan daftar online: pembatasan penulisan, sakelar kartu «Pengguna Online» di panel admin, dan jendela penentuan online (detik). Tabel `user_activity` hanya menyimpan waktu aktif terakhir dan IP; tidak mengubah stempel waktu pada profil pengguna.

Total 3 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Nilai default | Deskripsi |
|---|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Detik antara penulisan aktif terakhir untuk pengguna yang masuk. 0 = setiap permintaan; default 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Tampilkan kartu «Pengguna Online» di dasbor admin. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Detik di mana detak jantung dihitung online; default 900 = 15 menit. |
