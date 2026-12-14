<h1>Yerleşimler</h1>

Yerleşim, sayfanın dış kabuğudur: `<html>`, head, üst başlık, alt bilgi, betikler. Çekirdek şablon yalnızca içeriği üretir; `Response::view()` içeriği bir dizgeye dönüştürüp `$content` içine koyar, sonra `require` yerleşimi yükler.

Üç yerleşimin görevleri ve yazılışları farklıdır:

| Yerleşim | Özellik |
| --- | --- |
| `default` | Tam PHP çıktısı: üst menü, alt bilgi, mobil çekmece ve betiklerin hepsi burada |
| `app` | Yalnızca mount noktaları ve kaynaklar; arayüz kabuğunu frontend bileşenleri çizer |
| `admin-app` | Aynısı, yönetim paneli için |

## default yerleşimi

İskelet sürümünün (`layouts/default.php`) iskelet yapısı:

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

### Atlanmaması gereken dört satır

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head`, çekirdeğin generator / sürüm / skin / dil meta etiketlerini ve eklentilerin head içeriğini çıkarır. Bunları atlarsan bu etiketler kaybolur.
- `body.start` / `body.end`, eklentilerin betik ve katman eklediği yerlerdir.
- Üçüncü parametre yerleşimin adıdır (`default` / `app` / `admin`); eklenti buna bakarak "bunu yalnızca app yerleşimine ekliyorum" der.

`Csrf::field()`, genel bir gizli CSRF alanı çıkarır; frontend betikleri token'ı buradan alır. **Atlamayın.**

### Hangi değişkenler var

| Değişken | Açıklama |
| --- | --- |
| `$content` | Sayfa içeriği, çıkarılması zorunlu |
| `$title` | Sayfa başlığı, ayarlanmamış olabilir |
| `$extraCss` | Ek stil adresleri dizisi, olmayabilir |
| `$extraJs` | Ek betik adresleri, olmayabilir |

`$title`, çekirdekle aynı şekilde kurulur:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Gezinme

Gezinme öğeleri `Nav::items($userId)` tarafından verilir; çekirdek de eklentiler de buraya ekler, yerleşimde sabit yazmayın:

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

Her öğede `key` / `href` / `label` / `icon` bulunur. `key` özel işlemler için kullanılır (örneğin `notifications` öğesine okunmamış sayısı eklemek).

### Alt bilgi

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Önce `config/footer.php` aranır (site sahibinin değiştirdiği dosya); yoksa geçerli skin'in `partials/footer.php` dosyası kullanılır. Bu yüzden **skin bir `partials/footer.php` içermeli**; yoksa site sahibi yapılandırma yapmadığında alt bilgi boş kalır.

Parçada kullanılabilen değişkenler: `$brand`, `$links`, `$layout`.

### Dil ve RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

RTL diller için aynalı stil yüklenmelidir:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Dil seçici yalnızca değiştirmeye izin verildiğinde görünür:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Mobil çekmece

`_mobile_menu` çekirdek parçasıdır; skin onu geçersiz kılabilir. Kullanımı:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Çekmece istemiyorsan hiç çıktı verme; çekirdek başka hiçbir yerde ona bağlı değildir.

### Tema değiştirme

Çekirdeğin `app.js` dosyasında `toggleTheme()` vardır; yerleşime bir düğme eklemen yeterli:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

İlk ekranda yanıp sönmesin: CSS'ten önce inline bir betikle `data-theme` değerini ayarla (iskelet ve resmi skin'lerde bu kod vardır, aynen kopyala).

## app / admin-app yerleşimleri

Bu ikisi yalnızca belge iskeletini ve kaynakları çıkarır; arayüzü frontend çizer:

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

- `ViteAssets::entry()`, build çıktısında doğru hash'li dosya adını bulur; `/assets/dist/app-xxxx.js` yolunu elle yazmayın.
- Yönetim paneli için bunu `src/entries/admin.js` ile değiştirin ve `admin.css` dosyasını head'e ekleyin.
- Bu iki sayfada PHP üst başlık ve alt bilgiyi **çıkarmayın**; Vue bileşenleri kendileri çizer; yinelenen gezinme iki katmana biner.
- `<meta name="robots" content="noindex">` ekleyin; giriş yaptıktan sonraki sayfalar dizine eklenmemeli.

## Kontrol listesi

- [ ] Üç yerleşim de mevcut
- [ ] `layout.*` kancalarının üçü de çağrıldı, üçüncü parametre doğru yazıldı
- [ ] `$content` çıktısı verildi
- [ ] `Csrf::field()` `</body>` etiketinden önce
- [ ] `Footer::render()` çağrıldı ve `partials/footer.php` mevcut
- [ ] `Plugins::styles()` / `scripts()` döngüyle çıkarıldı (eklenti kaynakları bununla yüklenir)
- [ ] RTL stilleri bağlandı
- [ ] Telefonda gezinme tek bir yığın hâline gelmiyor
