<h1>Thương hiệu và giao diện</h1>

Tên site, logo, bản quyền, liên kết pháp lý, chân trang và trang chủ đều đến từ hai nơi: giá trị mặc định trong `config/brand.php` và giá trị thực tế trong "Cài đặt" của bảng quản trị. **Đừng viết cứng những thứ này trong bố cục và template** — nếu không, đổi tên site sẽ phải sửa cả đống tệp.

## Tất cả các khóa của brand.php

| Khóa | Biến môi trường | Mô tả |
| --- | --- | --- |
| `name` | `BRAND_NAME` | tên site; dùng cho tiêu đề, phần đầu trang, chân trang và tiền tố chủ đề email |
| `base_url` | `APP_URL` | địa chỉ tuyệt đối (`https://example.com`, không có dấu gạch chéo ở cuối) |
| `support_email` | `SUPPORT_EMAIL` | email hỗ trợ công khai, hiển thị trên các trang |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | người nhận thông báo ticket cho quản trị viên, tách riêng với mục trên |
| `session_name` | `SESSION_NAME` | tên cookie phiên |
| `logo` | `BRAND_LOGO` | logo site, dùng ở phần đầu trang / favicon / chân trang; để trống dùng icon trong gói |
| `copyright` | `BRAND_COPYRIGHT` | dòng bản quyền ở chân trang; để trống không hiển thị |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | biến môi trường riêng của từng mục | các trang chính sách; để trống không hiển thị |
| `policies` | — | tối đa ba chính sách; `role` nhận `privacy` / `terms` / `other` |
| `additional_terms` | — | điều khoản bổ sung, không giới hạn số lượng, hiển thị thành một nhóm riêng |
| `legal_links` | — | danh sách liên kết tuyên bố pháp lý trên các trang xác thực |
| `support_name` | `BRAND_SUPPORT_NAME` | tên đội hỗ trợ; để trống ghi "đội hỗ trợ" |
| `footer_links` | — | mảng liên kết chân trang |
| `powered_by` | — | `Powered by Nomen` ở chân trang; `false` tắt |

## Dòng bản quyền có thể kèm liên kết

```php
'copyright' => '© 2026 [CaelLab](https://www.caellab.com)',
```

`[văn bản](liên kết)` sẽ được kết xuất thành `<a>`; phần còn lại được thoát. Chỉ hỗ trợ cú pháp này — đừng nhét HTML vào.

## Ba loại liên kết pháp lý

| Khóa | Xuất hiện ở đâu | Số lượng |
| --- | --- | --- |
| `policies` | hộp chọn ở trang đăng ký, chân trang | tối đa 3, `role` quyết định mục đích |
| `additional_terms` | một nhóm riêng | không giới hạn |
| `legal_links` | cuối trang đăng nhập / trang khóa tạm thời | không giới hạn; để trống quay về ba liên kết của `privacy_url` |

Khi `label` của một mục `policies` để trống, `privacy` / `terms` dùng khóa từ điển (sẽ được dịch), còn `other` phải tự viết label.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Những gì sửa trong bảng quản trị là quyết định**; `brand.php` chỉ chứa giá trị mặc định.

## Logo

Hai cách:

1. Tải lên trong "Cài đặt" của bảng quản trị (135×135, giới hạn 2 MB, rơi vào `public/assets/develops/`).
1. Cho địa chỉ trực tiếp: `BRAND_LOGO=/assets/brand/icon.svg`.

Khi máy chủ thiếu GD hoặc thư mục không ghi được, việc tải lên tự động hạ cấp thành "điền liên kết". **favicon cũng dùng chính tệp này**, nên tốt nhất là một SVG hoặc PNG vuông.

## Ba chế độ trang chủ

Chọn trong "Trang chủ" của bảng quản trị:

| Chế độ | Kết xuất | Khi nào dùng |
| --- | --- | --- |
| Mặc định | `templates/home.php` | hầu hết các site |
| Chỉ định trang Pages | `templates/home-page.php` | trang chủ là một tài liệu |
| Template tùy chỉnh | `templates/home-custom.php` + `config/home-*.php` | muốn bố cục tùy chỉnh hoàn toàn |

Ví dụ template tùy chỉnh (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => 'Một câu giải thích thứ này dùng để làm gì',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

Trong mảng mà tệp template trả về, `sections` là một mảng các đoạn HTML. **HTML ở đây không bị thoát**, nên chỉ viết các chuỗi mà bạn kiểm soát.

## Tiêu đề / phụ đề / nút của trang chủ

Những thứ này trên trang chủ mặc định được đọc từ bảng quản trị; khi để trống sẽ quay về giá trị mặc định trong từ điển:

| Mục cài đặt | Khi để trống |
| --- | --- |
| Tiêu đề | tên site |
| Phụ đề | "Thiên hà tài khoản tự do" (dịch theo ngôn ngữ) |
| Nút chính | "Tải xuống", trỏ tới `/w/download` |
| Nút phụ | "Demo", trỏ tới `/login` |

Hàng liên kết ở cuối (tài liệu / thông tin phiên bản / GitHub) có thể ẩn từng mục, và có thể thêm liên kết tùy chỉnh.

## Chân trang

Tất cả đi qua `Footer::render()`: tìm `config/footer.php` trước, không có thì dùng `partials/footer.php` của skin hiện tại.

```bash
cp config/footer.example.php config/footer.php
```

Trong đoạn có thể dùng `$brand` / `$links` / `$layout`. Plugin thêm liên kết bằng `footer.links` và sửa HTML cuối cùng bằng `footer.html`.

`config/footer.php` **không nằm trong git** (bên trong có những thứ riêng của site) và sẽ không bị ghi đè khi nâng cấp.

## Những nơi khác dùng thương hiệu

Giá trị của `Brand` còn được dùng ở:

- tiền tố chủ đề email (`EmailTemplate::subjectPrefix()`)
- issuer của TOTP (tên hiển thị trong ứng dụng xác thực)
- tên RP của WebAuthn (tên trong cửa sổ sinh trắc học)
- tiền tố tiêu đề của thông báo trong site

Sau khi đổi tên site, tất cả những thứ này đổi theo, không cần sửa từng cái.

## Cạm bẫy

- **`base_url` có dấu gạch chéo ở cuối**: các liên kết ghép ra sẽ thành `//login`, và callback OAuth cũng không khớp.
- **Đổi tên site trong bảng quản trị nhưng email vẫn là tên cũ**: tiền tố email đọc cùng một cấu hình thương hiệu — hãy kiểm tra `app.name` trong `installed.php`.
- **Viết HTML trong dòng bản quyền**: chỉ hỗ trợ `[văn bản](liên kết)`; những thứ như `<br>` sẽ hiển thị nguyên văn như chữ.
- **Sau khi tắt `powered_by`**: chân trang không còn lối vào trang phiên bản, nên HTML thuần sẽ không có liên kết tới `/special/version`.

## Danh sách kiểm tra

- [ ] Tên site, `base_url` và email hỗ trợ đều đã điền
- [ ] Logo là hình vuông và favicon hiển thị bình thường
- [ ] Các liên kết pháp lý đều mở ra trang thật
- [ ] Đã thử từng chế độ trong ba chế độ trang chủ
- [ ] Dòng bản quyền và liên kết ở chân trang đúng
- [ ] Đã mở xem trên điện thoại
