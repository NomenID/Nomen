# config/assets.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; janakan semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `config/assets.php`

Awalan URL untuk aset muat naik (avatar, ikon aplikasi, ikon log masuk, lampiran pemulihan akaun). Secara lalai mengembalikan laluan relatif laman /assets/...; dengan domain luaran dikonfigurasi, hanya pautan yang dikeluarkan Nomen berubah — fail kekal di public/assets/ laman ini dan pemilik laman perlu menyegerakkan atau mem-proxy-kannya ke domain tersebut.

Jumlah 2 item.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Penerangan |
|---|---|---|---|
| `base_url` | — | '' | URL asas untuk semua jenis muat naik, mengekalkan laluan /assets/<type>/. Contoh: https://static.example.com -> https://static.example.com/assets/avatars/a.png Kosong = URL relatif di laman ini. |
| `types` | — | tatasusunan kosong | Awalan URL bagi setiap jenis; menggantikan /assets/<type>/ untuk jenis itu. Contoh: 'avatars' => 'https://avatars.example.com/u' |
