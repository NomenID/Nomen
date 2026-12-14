# Referensi Templat

Templat inti berada di `templates/`; skin dapat menimpa file dengan nama yang sama (`skins/<slug>/templates/`). Kolom variabel hanya menghitung titik panggilan `Response::view('<templat>', [...])` dalam **kode inti**: saat plugin memanggil templat yang sama, ia mengirimkan variabelnya sendiri, yang tidak dihitung. Jika satu kunci kurang dalam daftar, halaman akan merendernya sebagai undefined.

| Grup | Templat |
|---|---|
| Masuk dan pendaftaran | [login](auth.md) |
| Masuk dan pendaftaran | [register](auth.md) |
| Masuk dan pendaftaran | [register-verify](auth.md) |
| Masuk dan pendaftaran | [activate](auth.md) |
| Masuk dan pendaftaran | [2fa-verify](auth.md) |
| Masuk dan pendaftaran | [authorize](auth.md) |
| Masuk dan pendaftaran | [fast-pass](auth.md) |
| Pemulihan akun | [recovery](recovery.md) |
| Pemulihan akun | [recovery-family](recovery.md) |
| Pemulihan akun | [recovery-secure](recovery.md) |
| Pemulihan akun | [recovery-sent](recovery.md) |
| Kerangka halaman | [app-shell](shell.md) |
| Kerangka halaman | [admin-shell](shell.md) |
| Kerangka halaman | [special](shell.md) |
| Beranda | [home](home.md) |
| Beranda | [home-page](home.md) |
| Beranda | [home-custom](home.md) |
| Bagian bersama | [_email_list](partial.md) |
| Bagian bersama | [_lang_picker](partial.md) |
| Bagian bersama | [_mobile_menu](partial.md) |
| Bagian bersama | [_site_sky](partial.md) |
