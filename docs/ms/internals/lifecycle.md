<h1>Laluan yang dilalui sesuatu permintaan</h1>

Dari pengunjung mengklik pautan hingga pelayar menerima HTML, terdapat lebih kurang sepuluh langkah tetap di antaranya. Semasa menyiasat "mengapa ini tidak berkesan" atau "mengapa dialihkan ke halaman lain", semak mengikut urutan ini — lebih cepat daripada menabur `var_dump` di merata tempat.

## Tahap

| # | Di mana | Apa yang dilakukan |
| --- | --- | --- |
| 1 | nginx | Fail statik dihantar terus; `try_files` menyerahkan permintaan lain kepada `public/index.php` |
| 2 | `public/index.php` | Menentukan sama ada sudah dipasang; jika belum, 302 ke `/nomen-install/` |
| 3 | Sama seperti di atas | Memuatkan `src/I18n.php`; fungsi `t()` global ditakrifkan di sini |
| 4 | Sama seperti di atas | Mengeluarkan header respons keselamatan (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Membaca kuki, memulihkan sesi, memutuskan sama ada perlu diperbaharui mengikut `login_ttl` / `login_max_ttl` |
| 6 | `I18n::init()` | Menentukan bahasa: `?lang` \> keutamaan akaun \> kuki \> pelayar \> lalai tapak |
| 7 | `Plugins::boot()` | Membaca `config/plugins.php`, mengesahkan `requires`, mendaftarkan autoload / hook / halaman khas / halaman admin / titik pelekap, kemudian memanggil `boot` setiap plugin |
| 8 | `Nav::add()` teras, dsb. | Mendaftarkan navigasi teras dan menu admin |
| 9 | Dua pintu | E-mel belum disahkan → `/activate`; mod pemulihan → `/recovery/secure` |
| 10 | `new Router()` | Laluan plugin dimuat dahulu, laluan teras kemudian (teras dengan nama sama menimpa); laluan halaman admin plugin mendahului teras |
| 11 | `Router::dispatch()` | Padanan tepat → padanan dengan parameter → jika tiada yang padan, 404 |
| 12 | Pengawal | Menyoal pangkalan data, mengesahkan CSRF, menyediakan data |
| 13 | `Response::view()` | `Skins::template()` mencari templat → dirender menjadi `$content` → `Skins::layoutFile()` mencari reka letak → output |
| 14 | `Url::filterHtml()` | Menulis semula pautan dalam tapak dalam mod tanpa penulisan semula URL, kemudian menyerahkannya kepada pelayar |

## Dua pintu (langkah 9)

Kedua-dua bahagian ini dijalankan **sebelum** penghalaan, jadi halaman plugin juga berada di bawah bidang kuasanya.

**Pintu pengesahan e-mel**: akaun yang telah log masuk tetapi belum mengesahkan satu pun alamat penerima akan sentiasa diarahkan 302 ke `/activate`, kecuali halaman aliran pengaktifan itu sendiri. Senarai putih ialah `/activate*`, `/logout`, `/settings/emails/verify*`.

Dua pengecualian tidak disekat:

- `/nomen-api*`: API tapak menentukan kebenaran sendiri berdasarkan token; jika dialihkan ke halaman pengaktifan, akses secara program tidak akan berfungsi.
- `/.well-known/openid-configuration` dan `/oidc/*`: dokumen discovery dan kunci awam OIDC mesti boleh dicapai tanpa nama.

**Pintu mod pemulihan**: apabila akaun memasuki aliran pembaikan keselamatan, semua **GET berbentuk halaman** ditarik semula ke `/recovery/secure`, hanya yang dibenarkan `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`. POST / AJAX tidak disekat — tindakan pembaikan itu sendiri ialah POST; jika disekat, antara muka itu menjadi tidak berguna.

Untuk menentukan kedua-dua keadaan ini sendiri dalam plugin anda:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Urutan laluan

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Laluan plugin didaftarkan dahulu, tetapi laluan teras yang didaftarkan kemudian akan menimpanya dengan **laluan tepat yang sama nama**. Maka:

- plugin tidak boleh menimpa pintu masuk teras seperti `/login`, `/oauth/*` — ini disengajakan;
- sebaliknya, plugin boleh memintas banyak alamat dengan satu laluan wildcard yang sangat luas — jangan buat begitu.

## Rendering

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: kulit semasa → kulit lalai → `templates/` teras.
1. Selepas `extract($data)`, `require` templat dan bufferkannya menjadi `$content`.
1. `Skins::layoutFile('default')`: kulit semasa → **kulit lalai** (tiada sandaran teras, jadi kulit mesti membawa tiga reka letak).
1. Buffer reka letak dan output; keseluruhannya melalui `Url::filterHtml()` — hanya mengubah pautan dalam tapak dalam mod tanpa penulisan semula URL.

`Response::viewPartial()` melalui langkah pertama dan kedua sahaja, tanpa membalut reka letak, dan terus memulangkan rentetan. Gunakan ini apabila plugin menyusun serpihan untuk dirinya sendiri.

## Hook berada di langkah mana

| Hook | Masa |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | Dalam pengawal, sebelum/selepas perubahan sesi |
| `nav.items` | Apabila reka letak memanggil `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | Semasa reka letak dirender (dipanggil oleh kulit) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | Rendering halaman utama |
| `admin.*` | Sebelum `/api/admin/*` memulangkan data |
| `meta.tags` | Selepas meta dalam head selesai dipasang |

Senarai lengkap lihat [rujukan hook](../hooks/index.nomen).

## Urutan untuk menyiasat masalah

Apabila berlaku masalah, tentukan dahulu di langkah mana:

| Gejala | Kira-kira di langkah mana |
| --- | --- |
| Sentiasa 302 ke `/activate` | Langkah 9, pintu e-mel |
| Sentiasa 302 ke `/recovery/secure` | Langkah 9, mod pemulihan |
| 404 tetapi alamatnya betul | Langkah 11 tidak padan (laluan plugin tidak didaftarkan? penulisan semula URL tidak dikonfigurasi?) |
| 500 dan halaman hanya teks kosong | Sandaran `ErrorPage`, lihat log ralat |
| Gaya tidak dimuatkan | Langkah 1 (nginx menyekat `/plugin-assets/`) atau langkah 13 (sumber tidak didaftarkan) |
| Semua pautan dalam tapak menjadi `?page=` | Mod tanpa penulisan semula URL dihidupkan, itu normal |
