# config/nomencode.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula sahaja selepas menukar kod; suntingan manual akan ditimpa.
>
> Sumber: `config/nomencode.php`

Tetapan penghurai NomenCode: menggunakan PHP atau daemon bermastautin / boleh laksana C yang dipasang secara setempat, sama ada perlu mengembangkan templat fail, suis senarai putih HTML, serta nilai lalai yang digunakan apabila `@redirect` tidak menyatakan kod status.

Jumlah 9 item.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Penerangan |
|---|---|---|---|
| `engine` | — | php | Penghurai: `php` menggunakan pelaksanaan terbina dalam teras (lalai), `c` menggunakan daemon bermastautin atau boleh laksana NomenCode yang ditunjuk oleh `binary`, dan `auto` menggunakan C jika salah satunya tersedia. |
| `socket` | — | '' | Laluan soket Unix bagi `nomencode daemon --socket`, contohnya `/run/nomencode/render.sock`. Jika ditetapkan, proses bermastautin digunakan dahulu; satu rendering hanya memerlukan satu perjalanan pergi balik tempatan; jika tidak dapat bersambung, secara automatik kembali kepada `binary` dan PHP. |
| `endpoint` | — | '' | `host:port` daemon, untuk Windows atau mesin lain; `socket` diutamakan. |
| `binary` | — | '' | Laluan mutlak penghurai C; digunakan untuk memulakan subproses apabila tiada daemon. Membiarkannya kosong bermakna tidak menggunakan C. Pada hos BaoTa, direktori ini perlu ditambahkan ke `open_basedir`. |
| `templates` | — | true | Sama ada mengembangkan `{{Name\|arg}}` melalui cangkuk `nomencode.template`. Teras tidak membaca fail sendiri; templat disediakan oleh Pages. |
| `template_depth` | — | 16 | Kedalaman sarang maksimum templat; jika melebihi, teks asal dikekalkan dan log ditulis. |
| `html` | — | true | Sama ada membenarkan HTML mentah dan blok `::html`. Apabila dimatikan, kedua-dua bentuk dipaparkan sebagai kod dan semua kandungan diloloskan. |
| `timeout` | — | 1 | Berapa saat maksimum satu rendering C (daemon atau subproses) boleh menunggu; jika melebihi, rendering itu kembali kepada PHP. |
| `redirect_status` | — | 301 | Kod status yang digunakan apabila `@redirect` tidak menyatakan `code=` / `status=` / `permanent` / `temporary`; hanya 301 atau 302 dibenarkan. Pages lalai kepada 301; tulis 302 untuk sejajar dengan versi C baris arahan. |
