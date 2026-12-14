# config/report.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan ditimpa.
>
> Sumber: `config/report.php`

Pelaporan keluar. Sekali setelah pemasangan selesai dan sekali setelah setiap peningkatan, nama host situs, versi Nomen, dan jenis peristiwa (`install` / `upgrade`) dilaporkan; alamat localhost, privat, dan cadangan tidak dikirim. `enabled` aktif saat dihilangkan dan nonaktif saat `false`; `endpoint` kosong juga menonaktifkannya.

Total 1 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Nilai default | Deskripsi |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | Alamat yang menerima laporan. Kosong atau alamat tidak valid = tidak dikirim; default adalah `/official-api/install` situs resmi. |
