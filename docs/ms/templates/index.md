# Rujukan Templat

Templat teras berada dalam `templates/`; kulit (skin) boleh menimpa fail dengan nama yang sama (`skins/<slug>/templates/`). Lajur pemboleh ubah hanya mengira titik panggilan `Response::view('<templat>', [...])` dalam **kod teras**: apabila plugin memanggil templat yang sama, ia menghantar pemboleh ubahnya sendiri, yang tidak dikira. Jika satu kunci tiada dalam senarai, halaman akan merendernya sebagai undefined.

| Kumpulan | Templat |
|---|---|
| Log masuk dan pendaftaran | [login](auth.md) |
| Log masuk dan pendaftaran | [register](auth.md) |
| Log masuk dan pendaftaran | [register-verify](auth.md) |
| Log masuk dan pendaftaran | [activate](auth.md) |
| Log masuk dan pendaftaran | [2fa-verify](auth.md) |
| Log masuk dan pendaftaran | [authorize](auth.md) |
| Log masuk dan pendaftaran | [fast-pass](auth.md) |
| Pemulihan akaun | [recovery](recovery.md) |
| Pemulihan akaun | [recovery-family](recovery.md) |
| Pemulihan akaun | [recovery-secure](recovery.md) |
| Pemulihan akaun | [recovery-sent](recovery.md) |
| Cangkerang halaman | [app-shell](shell.md) |
| Cangkerang halaman | [admin-shell](shell.md) |
| Cangkerang halaman | [special](shell.md) |
| Halaman utama | [home](home.md) |
| Halaman utama | [home-page](home.md) |
| Halaman utama | [home-custom](home.md) |
| Pecahan kongsi | [_email_list](partial.md) |
| Pecahan kongsi | [_lang_picker](partial.md) |
| Pecahan kongsi | [_mobile_menu](partial.md) |
| Pecahan kongsi | [_site_sky](partial.md) |
