# config/sudo.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; selepas mengubah kod, jana semula sahaja — perubahan manual akan ditimpa.
>
> Sumber: `config/sudo.php`

Mod sudo: tempoh sah sesi semasa melahu, had kadar percubaan pengesahan, dan berapa kali amaran klasik dipaparkan. Terminal Web mengesahkan semula melalui pautan pengesahan (TOTP atau kata laluan); CLI masih menerima kata laluan.

Jumlah 4 item.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `ttl` | — | 900 | Selepas berapa lama melahu sesi sudo luput (saat), lalai 900 = 15 minit. Setiap arahan sudo menolak tetingkap ke hadapan; antara muka tidak memaparkan kiraan undur. |
| `max_attempts` | — | 5 | Bilangan percubaan kata laluan / kod yang gagal yang dibenarkan dalam `window` saat, lalai 5. |
| `window` | — | 600 | Tetingkap had kadar (saat), lalai 600. |
| `lecture` | — | until_success | Berapa kali amaran klasik sudo dipaparkan: `until_success` memaparkannya setiap kali sebelum pengesahan pertama yang berjaya (lalai), `once` hanya kali pertama setiap akaun menjalankan sudo, `always` setiap kali, `off` tidak pernah. |
