# config/report.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — perubahan manual akan ditimpa.
>
> Sumber: `config/report.php`

Pelaporan keluar. Sekali selepas pemasangan selesai dan sekali selepas setiap naik taraf, nama hos laman, versi Nomen, dan jenis peristiwa (`install` / `upgrade`) dilaporkan; alamat localhost, peribadi, dan simpanan tidak dihantar. `enabled` aktif apabila ditinggalkan dan tidak aktif apabila `false`; `endpoint` kosong juga mematikannya.

Sebanyak 1 item.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Penerangan |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | Alamat yang menerima laporan. Kosong atau alamat tidak sah = tidak dihantar; lalai ialah `/official-api/install` laman rasmi. |
