# config/assets.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan tertimpa.
>
> Sumber: `config/assets.php`

Awalan URL untuk aset unggahan (avatar, ikon aplikasi, ikon masuk, lampiran pemulihan akun). Secara bawaan mengembalikan jalur relatif situs /assets/...; dengan domain eksternal dikonfigurasi, hanya tautan yang dihasilkan Nomen yang berubah — berkas tetap di public/assets/ situs ini dan pemilik situs harus menyinkronkan atau mem-proxy-nya ke domain tersebut. Jenis dalam `buckets` menyimpan unggahan baru di subdirektori hash dua karakter (saat ini avatars); file yang sudah ada tetap di tempatnya.

Total 3 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Nilai default | Deskripsi |
|---|---|---|---|---|
| `base_url` | — | '' | URL dasar untuk semua jenis unggahan, mempertahankan jalur /assets/<type>/. Contoh: https://static.example.com -> https://static.example.com/assets/avatars/a.png Kosong = URL relatif di situs ini. |
| `types` | — | array kosong | Awalan URL per jenis; mengganti /assets/<type>/ untuk jenis itu. Contoh: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Jenis unggahan yang disimpan di subdirektori hash dua karakter (saat ini avatars). Contoh: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Kosong = direktori /assets/<type>/ datar; file yang sudah ada tidak dipindahkan. |
