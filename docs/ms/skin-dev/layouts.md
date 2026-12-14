<h1>Tata Letak</h1>

Tata letak ialah kerangka halaman: `<html>`, head, pengepala, pengaki, dan skrip. Templat teras hanya mengurus kandungan utama; `Response::view()` merender kandungan utama menjadi rentetan, memasukkannya ke `$content`, kemudian `require` tata letak.

Ketiga-tiga tata letak berbeza tanggungjawabnya, dan cara penulisannya juga berbeza:

| Tata Letak | Ciri-ciri |
| --- | --- |
| `default` | Output PHP penuh: navigasi pengepala, pengaki, laci mudah alih, dan skrip — semuanya di sini |
| `app` | Hanya titik pemasangan dan sumber; kerangka antara muka dirender oleh komponen frontend |
| `admin-app` | Sama seperti di atas, untuk kawasan admin |

## Tata letak default

Struktur rangka versi skeleton (`layouts/default.php`):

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

### Empat baris yang tidak boleh terlepas

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` bertanggungjawab mengeluarkan meta teras — generator / versi / skin / bahasa — serta kandungan head daripada pemalam. Jika terlepas, tag-tag ini akan hilang.
- `body.start` / `body.end` ialah tempat pemalam menambah skrip dan lapisan tindih.
- Parameter ketiga ialah nama tata letak (`default` / `app` / `admin`); pemalam menggunakannya untuk membezakan — "baris ini hanya saya tambah dalam tata letak app".

`Csrf::field()` mengeluarkan satu medan tersembunyi CSRF global; skrip frontend mengambil token daripadanya. **Jangan tinggalkan.**

### Apakah pemboleh ubah yang ada

| Pemboleh ubah | Keterangan |
| --- | --- |
| `$content` | Kandungan utama halaman, wajib dikeluarkan |
| `$title` | Tajuk halaman, mungkin tidak ditetapkan |
| `$extraCss` | Tatasusunan alamat gaya tambahan, mungkin tiada |
| `$extraJs` | Alamat skrip tambahan, mungkin tiada |

Cara menyusun `$title` sama seperti teras:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navigasi

Item navigasi diberikan oleh `Nav::items($userId)`; teras dan pemalam sama-sama menambah ke dalamnya — jangan hardcode dalam tata letak:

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

Setiap item mempunyai `key` / `href` / `label` / `icon`. `key` digunakan untuk pemprosesan khas (contohnya `notifications` untuk menambah bilangan belum dibaca).

### Pengaki

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Ia mencari `config/footer.php` dahulu (yang diubah sendiri oleh admin laman); jika tiada, menggunakan `partials/footer.php` daripada skin semasa. Jadi **skin mesti menyertakan `partials/footer.php`**; jika tidak, pengaki akan kosong apabila admin belum mengonfigurasikannya.

Pemboleh ubah yang tersedia dalam serpihan: `$brand`, `$links`, `$layout`.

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

Pemilih bahasa hanya muncul apabila pertukaran bahasa dibenarkan:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Laci mudah alih

`_mobile_menu` ialah serpihan teras; skin boleh mengatasi (override) ia. Penggunaan:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Jika tidak mahu laci, jangan keluarkan langsung; tiada tempat lain dalam teras yang bergantung kepadanya.

### Penukaran tema

Dalam `app.js` teras ada `toggleTheme()`; tambah satu butang dalam tata letak dan terus boleh digunakan:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Elakkan kelipan pada skrin pertama: tetapkan `data-theme` dengan skrip inline sebelum CSS (skeleton dan skin rasmi sama-sama ada bahagian ini; salin sahaja).

## Tata letak app / admin-app

Kedua-duanya hanya mengeluarkan rangka dokumen dan sumber; antara muka dirender oleh frontend:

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

- `ViteAssets::entry()` bertanggungjawab mencari nama fail ber-hash yang betul daripada hasil binaan — jangan tulis `/assets/dist/app-xxxx.js` dengan tangan.
- Untuk versi admin, tukar kepada `src/entries/admin.js` dan tambah `admin.css` ke dalam head.
- Kedua-dua halaman ini **jangan** keluarkan pengepala/pengaki PHP — komponen Vue melukis sendiri; navigasi berulang akan bertindih dua lapis.
- Tambah `<meta name="robots" content="noindex">` — halaman selepas log masuk tidak sepatutnya diindeks.

## Senarai semak

- [ ] Ketiga-tiga tata letak wujud
- [ ] Ketiga-tiga hook `layout.*` dipanggil, parameter ketiga ditulis dengan betul
- [ ] `$content` dikeluarkan
- [ ] `Csrf::field()` sebelum `</body>`
- [ ] `Footer::render()` dipanggil, `partials/footer.php` wujud
- [ ] `Plugins::styles()` / `scripts()` kedua-duanya diulang dan dikeluarkan (sumber pemalam dimuatkan melalui ini)
- [ ] Gaya RTL disambungkan
- [ ] Pada telefon mudah alih navigasi tidak sesak menjadi satu gumpalan
