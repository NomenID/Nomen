# config/profile.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan tertimpa.
>
> Sumber: `config/profile.php`

Cakupan edit bidang profil: apakah pengguna biasa dapat mengubah jenis kelamin / tanggal lahir sendiri. Admin tidak dibatasi; dalam keluarga, orang tua mengelola kedua bidang ini untuk anak-anak.

Total 2 item.

## editable

| Kunci | Variabel lingkungan | Nilai default | Deskripsi |
|---|---|---|---|---|
| `editable.gender` | — | true | Apakah pengguna biasa boleh mengubah jenis kelaminnya sendiri. Admin melewati ini; orang tua mengelola anak dalam keluarga. |
| `editable.birth_date` | — | true | Apakah pengguna biasa boleh mengubah tanggal lahirnya sendiri. Admin melewati ini; orang tua mengelola anak dalam keluarga. |
