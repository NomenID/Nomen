<h1>Ghi đè mẫu</h1>

Cách để skin thay đổi giao diện là **đặt một tệp cùng tên**. Khi lõi render `login`, nó tìm trong thư mục skin trước; nếu tìm thấy thì dùng tệp của bạn, không thấy thì dùng tệp của lõi.

## Thứ tự tìm kiếm

`Response::view('login', $data)`:

1. `skins/<skin>/templates/login.php` của skin hiện tại
1. `skins/<default>/templates/login.php` của skin mặc định
1. `templates/login.php` của lõi

Mẫu của plugin (`@<slug>/<name>`) có thêm một lớp:

1. Skin hiện tại `skins/<skin>/templates/@example/list.php`
1. Skin mặc định `skins/<default>/templates/@example/list.php`
1. Riêng của plugin `plugins/example/templates/list.php`

Vì vậy **mẫu của plugin cũng có thể được skin thống nhất giao diện** — đây chính là chìa khóa giúp plugin và skin có thể bảo trì riêng rẽ.

## Nên ghi đè những gì

| Muốn đổi | Ghi đè | Ghi chú |
| --- | --- | --- |
| Bố cục trang đăng nhập | `templates/login.php` | Tên trường của biểu mẫu và `action` không được đổi; đổi là đăng nhập hỏng |
| Trang đăng ký | `templates/register.php` | Như trên |
| Trang chủ | `templates/home.php` | Nếu chỉ là bố cục, đổi tiêu đề và nút bấm ở mục "Trang chủ" trong bảng điều khiển sẽ tiện hơn |
| Vỏ ngoài của trang đặc biệt | `templates/special.php` | Trang phiên bản và trang giấy phép đều dùng tệp này |
| Bốn trang khôi phục tài khoản | `templates/recovery*.php` | Bốn trang là một nhóm; đổi một trang thì đổi luôn cả bốn |

Mỗi mẫu dùng được những biến nào, xem [tham chiếu mẫu](../templates/index.nomen) — tài liệu đó được sinh ra từ tất cả điểm gọi `Response::view()`, đáng tin hơn danh sách viết tay.

## Biến do bên gọi cung cấp

Các biến trong mẫu đến từ mảng trong `Response::view('login', [...])`; skin không thể tự nhiên đòi thêm một biến. Muốn mẫu có thêm biến thì chỉ còn cách sửa mã lõi — vì vậy **khi ghi đè mẫu hãy dùng đúng các biến gốc**, đừng tự thêm.

Một ví dụ thực tế (các biến của `templates/login.php`):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Khi thay đổi giao diện, giữ nguyên tất cả các biến này và chỉ sửa cấu trúc HTML cùng class.

## Vỏ ngoài trang và cấp bậc nội dung

Layout (`layouts/`) đảm nhiệm vỏ ngoài, mẫu (`templates/`) đảm nhiệm nội dung. Hai việc tách bạch:

- Chỉ đổi đầu/cuối trang → sửa layout
- Chỉ đổi phần bên trong của một trang nào đó → sửa mẫu
- Đổi màu sắc → sửa biến CSS (xem [Tài nguyên tĩnh](assets.nomen))

Chép toàn bộ HTML của trang vào mẫu và để layout chỉ còn `$content` cũng chạy được, nhưng khi ấy lõi cập nhật layout (ví dụ thêm meta mới) thì bạn sẽ tụt lại phía sau. **Nếu chỉ cần sửa layout thì đừng chép mẫu.**

## Ba chế độ của trang chủ

Trang chủ không phải một mẫu cố định; nó tùy thuộc cách cấu hình "Trang chủ" trong bảng điều khiển:

| Chế độ | Kết xuất |
| --- | --- |
| Mặc định | `templates/home.php` |
| Chỉ định trang Pages | `templates/home-page.php` (nội dung đến từ nội dung trang) |
| `config/home-*.php` | `templates/home-custom.php` (vỏ ngoài; nội dung do tệp đó trả về) |

Ghi đè `home.php` chỉ ảnh hưởng đến chế độ đầu tiên. Chủ trang web đổi chế độ thì phần ghi đè của bạn không còn tác dụng — đây là hành vi dự kiến, không phải lỗi.

## Mảnh riêng của skin

Skin có thể có `partials/` riêng, layout `require` trực tiếp:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Mảnh không định để bị ghi đè thì viết như vậy không sao**; nếu cũng muốn mảnh này được skin khác thay thế cho "skin hiện tại" (ví dụ bạn làm một gia đình skin), hãy đặt nó vào `templates/` và lấy bằng `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Hai mảnh công cộng của lõi (`_lang_picker`, `_mobile_menu`) đúng là cách dùng này; skin có thể ghi đè, plugin cũng có thể tái sử dụng.

## Đừng sửa tệp của lõi

`templates/` và `public/css/` thuộc về lõi; skin sửa thì lần nâng cấp sau sẽ ghi đè. Mọi thay đổi hãy để trong thư mục skin:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Danh sách kiểm tra

- [ ] Các biến trong mẫu bị ghi đè không thiếu biến nào
- [ ] `method` / `action` / tên trường / trường CSRF của biểu mẫu đều không bị đụng
- [ ] Đã chuyển lần lượt ba chế độ của trang chủ và xem qua
- [ ] Đổi về skin mặc định, trang vẫn hoạt động bình thường (cho thấy phần ghi đè không làm ô nhiễm lõi)
