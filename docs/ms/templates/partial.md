# Templat: fragmen umum

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas menukar kod. Suntingan manual akan ditimpa.
>
> Sumber: titik panggilan `Response::view()` dalam kod dan `docs-internal/docmeta/templates.json`

### _email_list

Fragmen senarai e-mel akaun. Diberikan dalam butiran pengguna di panel admin, memaparkan status pengesahan setiap e-mel dan penanda e-mel utama.

- Fail: `templates/_email_list.php`
- Pemboleh ubah: `emails`, `maxEmails`, `recoveryMode`
- Nota: diberikan dengan `Response::viewPartial` menjadi rentetan yang disisipkan ke dalam JSON; tidak dipaparkan sebagai halaman berasingan.

### _lang_picker

Pemilih bahasa. Tanpa JS ia merupakan satu set pautan biasa yang menunjuk ke `/special/lang`; dengan JS skrip meningkatkannya menjadi menu lungsur.

- Fail: `templates/_lang_picker.php`
- Pemboleh ubah: tiada (disertakan terus dengan `include`, atau diserahkan sepenuhnya oleh pemberi render melalui `$props` atau seumpamanya)
- Nota: disertakan oleh susun atur kulit dengan `require`; pemboleh ubah datang daripada skop susun atur.

### _mobile_menu

Menu laci untuk peranti mudah alih. Pintu masuk bahasa hanya mempunyai satu laluan melalui `/special/lang`; halaman utama tidak membawa parameter `rt`.

- Fail: `templates/_mobile_menu.php`
- Pemboleh ubah: tiada (disertakan terus dengan `include`, atau diserahkan sepenuhnya oleh pemberi render melalui `$props` atau seumpamanya)
- Nota: diberikan oleh susun atur kulit dengan `viewPartial`.

### _site_sky

Latar belakang langit berbintang. Kulit lalai menggunakannya sebagai lapisan bawah halaman; kulit tanpa langit berbintang tidak menyertakan fail ini.

- Fail: `templates/_site_sky.php`
- Pemboleh ubah: tiada (disertakan terus dengan `include`, atau diserahkan sepenuhnya oleh pemberi render melalui `$props` atau seumpamanya)
- Nota: disertakan oleh susun atur kulit dengan `require`; ia sendiri tidak menerima pemboleh ubah.

