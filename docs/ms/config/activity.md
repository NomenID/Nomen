# config/activity.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; janakan semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `config/activity.php`

Penjejakan aktif terakhir dan senarai dalam talian: pengehadan penulisan, suis kad «Pengguna Dalam Talian» dalam panel pentadbir dan tetingkap penentuan dalam talian (saat). Jadual `user_activity` hanya menyimpan masa aktif terakhir dan IP; ia tidak mengubah cap masa pada profil pengguna.

Jumlah 3 item.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Penerangan |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Saat antara penulisan aktif terakhir untuk pengguna yang log masuk. 0 = setiap permintaan; lalai 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Paparkan kad «Pengguna Dalam Talian» pada papan pemuka pentadbir. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Saat di mana degupan jantung dikira dalam talian; lalai 900 = 15 minit. |
