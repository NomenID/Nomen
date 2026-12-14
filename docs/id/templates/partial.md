# Template: fragmen umum

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode. Suntingan manual akan ditimpa.
>
> Sumber: titik panggilan `Response::view()` di kode dan `docs-internal/docmeta/templates.json`

### _email_list

Fragmen daftar email akun. Dirender di detail pengguna di panel admin, menampilkan status verifikasi setiap email dan penanda email utama.

- File: `templates/_email_list.php`
- Variabel: `emails`, `maxEmails`, `recoveryMode`
- Catatan: dirender dengan `Response::viewPartial` menjadi string yang disisipkan ke JSON; tidak ditampilkan sebagai halaman tersendiri.

### _lang_picker

Pemilih bahasa. Tanpa JS berupa sekumpulan tautan biasa yang menuju ke `/special/lang`; dengan JS skrip meningkatkannya menjadi menu tarik-turun.

- File: `templates/_lang_picker.php`
- Variabel: tidak ada (disertakan langsung dengan `include`, atau dilewatkan utuh oleh perender melalui `$props` atau sejenisnya)
- Catatan: disertakan oleh tata letak skin dengan `require`; variabel berasal dari lingkup tata letak.

### _mobile_menu

Menu laci untuk perangkat seluler. Pintu masuk bahasa hanya punya satu jalan melalui `/special/lang`; beranda tidak membawa parameter `rt`.

- File: `templates/_mobile_menu.php`
- Variabel: tidak ada (disertakan langsung dengan `include`, atau dilewatkan utuh oleh perender melalui `$props` atau sejenisnya)
- Catatan: dirender oleh tata letak skin dengan `viewPartial`.

### _site_sky

Latar langit berbintang. Skin bawaan menggunakannya sebagai lapisan bawah halaman; skin tanpa langit berbintang tidak menyertakan file ini.

- File: `templates/_site_sky.php`
- Variabel: tidak ada (disertakan langsung dengan `include`, atau dilewatkan utuh oleh perender melalui `$props` atau sejenisnya)
- Catatan: disertakan oleh tata letak skin dengan `require`; ia sendiri tidak menerima variabel.

