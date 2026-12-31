# config/csp.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — suntingan manual akan tertimpa.
>
> Sumber: `config/csp.php`

Kebijakan keamanan konten: secara bawaan hanya melaporkan (Content-Security-Policy-Report-Only); alihkan ke enforce setelah administrator situs memeriksa log `/csp-report`. enforce memblokir skrip inline dan atribut `onclick` tanpa nonce di skin / plugin.

Total 4 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Bawaan | Deskripsi |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL laporan pelanggaran. Kosong = tanpa report-uri. |
| `script_src` | — | larik kosong | Sumber tambahan yang ditambahkan ke `script-src`, mis. `['https://verify.example.com']`. Kosong = hanya situs ini dan skrip inline dengan nonce permintaan. |
| `connect_src` | — | larik kosong | Sumber tambahan yang ditambahkan ke `connect-src`, mis. `['https://api.example.com']`. Kosong = hanya permintaan same-origin. |
