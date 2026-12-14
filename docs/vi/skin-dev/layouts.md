<h1>Bố cục</h1>

Bố cục là lớp vỏ của trang: `<html>`, head, phần đầu trang, chân trang và tập lệnh. Mẫu (template) của phần lõi chỉ phụ trách phần thân trang, `Response::view()` render thân trang thành chuỗi, nhét vào `$content`, rồi `require` bố cục.

Ba bố cục có trách nhiệm khác nhau, cách viết cũng khác nhau:

| Bố cục | Đặc điểm |
| --- | --- |
| `default` | Đầy đủ đầu ra PHP: thanh điều hướng đầu trang, chân trang, ngăn kéo trên thiết bị di động và tập lệnh đều ở đây |
| `app` | Chỉ có điểm gắn kết và tài nguyên; lớp vỏ giao diện do các component frontend render |
| `admin-app` | Giống như trên, dùng cho bảng điều khiển (admin) |

## Bố cục default

Cấu trúc khung của phiên bản skeleton (`layouts/default.php`):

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

### Bốn dòng không được thiếu

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` chịu trách nhiệm xuất các meta generator / phiên bản / skin / ngôn ngữ của phần lõi, cùng với nội dung head của plugin. Thiếu các dòng này là các thẻ đó biến mất.
- `body.start` / `body.end` là nơi plugin thêm tập lệnh và thêm lớp phủ (overlay).
- Tham số thứ ba là tên bố cục (`default` / `app` / `admin`); plugin dựa vào nó để phân biệt «dòng này của tôi chỉ thêm vào bố cục app».

`Csrf::field()` xuất ra một trường ẩn CSRF toàn cục; tập lệnh frontend dựa vào nó để lấy token. **Đừng bỏ sót.**

### Có những biến nào

| Biến | Mô tả |
| --- | --- |
| `$content` | Nội dung chính của trang, bắt buộc phải xuất ra |
| `$title` | Tiêu đề trang, có thể chưa được đặt |
| `$extraCss` | Mảng địa chỉ kiểu (CSS) bổ sung, có thể không có |
| `$extraJs` | Địa chỉ tập lệnh bổ sung, có thể không có |

Cách ghép `$title` giống với phần lõi:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Điều hướng

Các mục điều hướng do `Nav::items($userId)` cung cấp; phần lõi và plugin đều thêm vào đó, đừng viết cứng trong bố cục:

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

Mỗi mục có `key` / `href` / `label` / `icon`. `key` dùng để xử lý đặc biệt (ví dụ `notifications` thêm số chưa đọc).

### Chân trang

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Nó sẽ tìm `config/footer.php` trước (do chủ site tự sửa); nếu không có thì dùng `partials/footer.php` của skin hiện tại. Vì vậy **skin cần kèm theo một `partials/footer.php`**; nếu không, khi chủ site chưa cấu hình thì chân trang sẽ trống.

Các biến dùng được trong đoạn (partial): `$brand`, `$links`, `$layout`.

### Ngôn ngữ và RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Ngôn ngữ RTL cần tải kiểu dáng phản chiếu (mirror):

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Bộ chọn ngôn ngữ chỉ xuất hiện khi được phép chuyển đổi:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Ngăn kéo trên thiết bị di động

`_mobile_menu` là đoạn (partial) của phần lõi; skin có thể ghi đè. Cách dùng:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Không muốn ngăn kéo thì đừng xuất nó ra; phần lõi không có chỗ nào khác phụ thuộc vào nó.

### Chuyển đổi chủ đề

Trong `app.js` của phần lõi có `toggleTheme()`; chỉ cần thêm một nút vào bố cục là dùng được:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Tránh nhấp nháy ở màn hình đầu tiên: đặt sẵn `data-theme` bằng tập lệnh nội tuyến trước CSS (phiên bản skeleton và skin chính thức đều có đoạn này, cứ chép theo là được).

## Bố cục app / admin-app

Hai bố cục này chỉ xuất ra khung tài liệu và tài nguyên; giao diện do frontend render:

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

- `ViteAssets::entry()` chịu trách nhiệm tìm đúng tên tệp có hash từ đầu ra của bản build; đừng tự viết tay `/assets/dist/app-xxxx.js`.
- Bản dành cho bảng điều khiển đổi thành `src/entries/admin.js`, rồi thêm `admin.css` vào head.
- Hai trang này **đừng** xuất header/footer PHP; các component Vue tự vẽ; điều hướng lặp lại sẽ chồng thành hai lớp.
- Thêm `<meta name="robots" content="noindex">`; các trang sau khi đăng nhập không nên bị lập chỉ mục.

## Danh sách kiểm tra

- [ ] Cả ba bố cục đều có
- [ ] Cả ba hook `layout.*` đều được gọi, tham số thứ ba viết đúng
- [ ] `$content` được xuất ra
- [ ] `Csrf::field()` nằm trước `</body>`
- [ ] `Footer::render()` được gọi, `partials/footer.php` tồn tại
- [ ] Cả `Plugins::styles()` / `scripts()` đều được duyệt và xuất ra (tài nguyên của plugin dựa vào đó để tải)
- [ ] Kiểu RTL đã được nối vào
- [ ] Trên điện thoại, điều hướng không bị dồn thành một cục
