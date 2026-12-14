<h1>Tata Letak</h1>

Tata letak adalah kerangka halaman: `<html>`, head, header, footer, dan skrip. Template inti hanya menangani konten utama; `Response::view()` merender konten utama menjadi string, memasukkannya ke `$content`, lalu `require` tata letak.

Ketiga tata letak berbeda tanggung jawabnya dan juga cara penulisannya:

| Tata Letak | Karakteristik |
| --- | --- |
| `default` | Output PHP lengkap: navigasi header, footer, drawer seluler, dan skrip — semua ada di sini |
| `app` | Hanya titik mount dan aset; kerangka antarmuka dirender oleh komponen frontend |
| `admin-app` | Sama seperti di atas, untuk area admin |

## Tata letak default

Struktur kerangka dari versi skeleton (`layouts/default.php`):

```php
<?php $brand = \Nomen\Src\Brand::all(); ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="...">
    <title>...</title>
    <link rel="stylesheet" href="/css/style.css?v=k2f9xw6t">
    <?php foreach (\Nomen\Src\Plugins::styles() as $href): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($href) ?>">
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
</head>
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>

    <header>... 导航 ...</header>

    <main><?= $content ?></main>

    <?php \Nomen\Src\Footer::render('default'); ?>

    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <script src="/js/app.js?v=kbjnj594"></script>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
    <?= \Nomen\Src\Csrf::field() ?>
</body>
</html>
```

### Empat baris yang tidak boleh terlewat

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` bertugas mengeluarkan meta inti — generator / versi / skin / bahasa — beserta konten head dari plugin. Kalau terlewat, tag-tag ini hilang.
- `body.start` / `body.end` adalah tempat plugin menambahkan skrip dan lapisan overlay.
- Parameter ketiga adalah nama tata letak (`default` / `app` / `admin`); plugin memakainya untuk membedakan — "baris ini hanya saya tambahkan di tata letak app".

`Csrf::field()` mengeluarkan satu field tersembunyi CSRF global; skrip frontend mengambil token darinya. **Jangan dihilangkan.**

### Variabel apa saja yang tersedia

| Variabel | Keterangan |
| --- | --- |
| `$content` | Konten utama halaman, wajib dikeluarkan |
| `$title` | Judul halaman, mungkin tidak diatur |
| `$extraCss` | Array alamat gaya tambahan, mungkin kosong |
| `$extraJs` | Alamat skrip tambahan, mungkin tidak ada |

Cara merangkai `$title` sama dengan inti:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navigasi

Item navigasi diberikan oleh `Nav::items($userId)`; inti dan plugin sama-sama menambahkannya — jangan hardcode di dalam tata letak:

```php
<?php
$navUserId = \Nomen\Src\Session::get('user_id');
$navUserId = $navUserId ? (int)$navUserId : null;
$navItems = \Nomen\Src\Nav::items($navUserId);
?>
<?php foreach ($navItems as $item): ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endforeach; ?>
```

Setiap item memiliki `key` / `href` / `label` / `icon`. `key` dipakai untuk penanganan khusus (misalnya `notifications` untuk menambahkan jumlah yang belum dibaca).

### Footer

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Ia mencari `config/footer.php` dulu (yang diubah sendiri oleh admin situs); kalau tidak ada, memakai `partials/footer.php` dari skin saat ini. Jadi **skin harus menyertakan `partials/footer.php`**; kalau tidak, footer akan kosong saat admin belum mengonfigurasinya.

Variabel yang tersedia di dalam fragmen: `$brand`, `$links`, `$layout`.

### Bahasa dan RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Bahasa RTL perlu memuat gaya cermin:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Pemilih bahasa hanya muncul saat peralihan bahasa diizinkan:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Drawer seluler

`_mobile_menu` adalah fragmen inti; skin bisa menimpanya. Pemakaian:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Kalau tidak ingin drawer, jangan keluarkan sama sekali; tidak ada tempat lain di inti yang bergantung padanya.

### Penggantian tema

Di `app.js` inti ada `toggleTheme()`; cukup tambahkan tombol di tata letak dan langsung berfungsi:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Hindari kedipan di layar pertama: atur `data-theme` dengan skrip inline sebelum CSS (skeleton dan skin resmi sama-sama punya bagian ini; tinggal salin).

## Tata letak app / admin-app

Keduanya hanya mengeluarkan kerangka dokumen dan aset; antarmuka dirender oleh frontend:

```php
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'app') ?>
    <?= $content ?>
    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <?= \Nomen\Src\ViteAssets::entry('src/entries/app.js') ?>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'app') ?>
</body>
```

- `ViteAssets::entry()` bertugas menemukan nama file ber-hash yang benar dari hasil build — jangan tulis `/assets/dist/app-xxxx.js` dengan tangan.
- Untuk yang admin, ganti ke `src/entries/admin.js` lalu tambahkan `admin.css` ke head.
- Kedua halaman ini **jangan** mengeluarkan header/footer PHP — komponen Vue yang menggambarnya sendiri; navigasi ganda akan bertumpuk dua lapis.
- Tambahkan `<meta name="robots" content="noindex">` — halaman setelah login tidak seharusnya terindeks.

## Daftar periksa

- [ ] Ketiga tata letak ada
- [ ] Ketiga hook `layout.*` dipanggil, parameter ketiga ditulis dengan benar
- [ ] `$content` dikeluarkan
- [ ] `Csrf::field()` sebelum `</body>`
- [ ] `Footer::render()` dipanggil, `partials/footer.php` ada
- [ ] `Plugins::styles()` / `scripts()` keduanya diloop dan dikeluarkan (aset plugin dimuat lewat ini)
- [ ] Gaya RTL terpasang
- [ ] Di ponsel navigasi tidak berdesakan jadi satu gumpalan
