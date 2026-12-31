# config/csp.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `config/csp.php`

Dasar keselamatan kandungan: secara lalai hanya melaporkan (Content-Security-Policy-Report-Only); tukar ke enforce selepas pentadbir tapak menyemak log `/csp-report`. enforce menyekat skrip sebaris dan atribut `onclick` tanpa nonce dalam kulit / pemalam.

Jumlah 4 item.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Lalai | Penerangan |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL laporan pelanggaran. Kosong = tiada report-uri. |
| `script_src` | — | tatasusunan kosong | Sumber tambahan ditambah ke `script-src`, contoh `['https://verify.example.com']`. Kosong = hanya laman ini dan skrip inline dengan nonce permintaan. |
| `connect_src` | — | tatasusunan kosong | Sumber tambahan ditambah ke `connect-src`, contoh `['https://api.example.com']`. Kosong = hanya permintaan same-origin. |
