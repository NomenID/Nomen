<h1>Jalur yang dilalui sebuah permintaan</h1>

Mulai dari pengunjung mengeklik tautan hingga browser menerima HTML, ada belasan langkah tetap di antaranya. Saat menyelidiki "mengapa ini tidak berlaku di sini" atau "mengapa diarahkan ke halaman lain", memeriksa sesuai urutan ini lebih cepat daripada menebar `var_dump` ke mana-mana.

## Tahapan

| # | Di mana | Apa yang dilakukan |
| --- | --- | --- |
| 1 | nginx | File statis langsung dikirim; `try_files` menyerahkan permintaan lain ke `public/index.php` |
| 2 | `public/index.php` | Memeriksa apakah sudah terinstal; jika belum, 302 ke `/nomen-install/` |
| 3 | Sama seperti di atas | Memuat `src/I18n.php`; `t()` global didefinisikan di sini |
| 4 | Sama seperti di atas | Mengeluarkan header respons keamanan (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Membaca cookie, memulihkan sesi, memutuskan apakah akan memperpanjang berdasarkan `login_ttl` / `login_max_ttl` |
| 6 | `I18n::init()` | Menentukan bahasa: `?lang` \> preferensi akun \> cookie \> browser \> default situs |
| 7 | `Plugins::boot()` | Membaca `config/plugins.php`, memvalidasi `requires`, mendaftarkan autoload / hook / halaman khusus / halaman admin / titik pemasangan, lalu memanggil `boot` setiap plugin |
| 8 | `Nav::add()` inti, dll. | Mendaftarkan navigasi inti dan menu admin |
| 9 | Dua gerbang | Email belum diverifikasi → `/activate`; mode pemulihan → `/recovery/secure` |
| 10 | `new Router()` | Rute plugin dimuat lebih dulu, rute inti setelahnya (inti yang sama nama menimpa), rute halaman admin plugin sebelum inti |
| 11 | `Router::dispatch()` | Pencocokan tepat → pencocokan dengan parameter → jika tidak ada yang cocok, 404 |
| 12 | Kontroler | Menanyakan database, memvalidasi CSRF, menyiapkan data |
| 13 | `Response::view()` | `Skins::template()` mencari template → merender menjadi `$content` → `Skins::layoutFile()` mencari layout → output |
| 14 | `Url::filterHtml()` | Menulis ulang tautan internal dalam mode tanpa penulisan ulang URL, lalu menyerahkannya ke browser |

## Dua gerbang (langkah 9)

Kedua bagian ini dijalankan **sebelum** routing, jadi halaman plugin juga berada dalam cakupannya.

**Gerbang verifikasi email**: Akun yang sudah masuk tetapi belum memverifikasi satu pun alamat penerima selalu diarahkan 302 ke `/activate`, kecuali halaman dari proses aktivasi itu sendiri. Daftar putihnya adalah `/activate*`, `/logout`, `/settings/emails/verify*`.

Dua pengecualian tidak diblokir:

- `/nomen-api*`: API situs menilai izin sendiri berdasarkan token; jika diarahkan ke halaman aktivasi, akses programatik tidak akan berfungsi.
- `/.well-known/openid-configuration` dan `/oidc/*`: dokumen discovery dan kunci publik OIDC harus dapat diakses secara anonim.

**Gerbang mode pemulihan**: Setelah akun memasuki proses perbaikan keamanan, semua **GET berbentuk halaman** ditarik kembali ke `/recovery/secure`, hanya yang diizinkan `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`. POST / AJAX tidak diblokir — tindakan perbaikan itu sendiri adalah POST; jika diblokir, antarmukanya tidak akan berfungsi.

Untuk memeriksa kedua status ini sendiri dari dalam plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Urutan routing

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Rute plugin didaftarkan lebih dulu, tetapi rute inti yang didaftarkan kemudian akan menimpanya dengan **jalur eksak bernama sama**. Jadi:

- plugin tidak bisa menimpa pintu masuk inti seperti `/login`, `/oauth/*` — ini disengaja;
- sebaliknya, plugin bisa menyadap banyak alamat dengan satu rute wildcard yang sangat lebar — jangan lakukan itu.

## Rendering

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: skin saat ini → skin default → `templates/` inti.
1. Setelah `extract($data)`, `require` templat dan bufferkannya menjadi `$content`.
1. `Skins::layoutFile('default')`: skin saat ini → **skin default** (tidak ada fallback inti, jadi skin harus menyertakan tiga layout).
1. Layout dibuffer dan dikeluarkan, seluruh bagian melewati `Url::filterHtml()` — hanya mengubah tautan internal dalam mode tanpa penulisan ulang URL.

`Response::viewPartial()` melewati langkah pertama dan kedua, tanpa membungkus layout, dan langsung mengembalikan string. Gunakan ini saat plugin menyusun fragmen untuk dirinya sendiri.

## Di langkah mana hook berada

| Hook | Waktu |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | Di kontroler, sebelum/sesudah perubahan sesi |
| `nav.items` | Saat layout memanggil `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | Saat layout dirender (dipanggil oleh skin) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | Rendering halaman utama |
| `admin.*` | Sebelum `/api/admin/*` mengembalikan data |
| `meta.tags` | Setelah meta di head selesai disusun |

Daftar lengkap lihat [referensi hook](../hooks/index.nomen).

## Urutan untuk menelusuri masalah

Saat ada masalah, tentukan dulu di langkah mana:

| Gejala | Kira-kira di langkah mana |
| --- | --- |
| Selalu 302 ke `/activate` | Langkah 9, gerbang email |
| Selalu 302 ke `/recovery/secure` | Langkah 9, mode pemulihan |
| 404 tetapi alamatnya benar | Langkah 11 tidak cocok (rute plugin tidak didaftarkan? penulisan ulang URL belum dikonfigurasi?) |
| 500 dan halaman hanya berisi teks polos | Fallback `ErrorPage`, lihat log error |
| Gaya tidak dimuat | Langkah 1 (nginx memblokir `/plugin-assets/`) atau langkah 13 (aset tidak terdaftar) |
| Semua tautan internal menjadi `?page=` | Mode tanpa penulisan ulang URL aktif, itu normal |
