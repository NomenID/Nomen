<h1>Giao diện chính thức</h1>

Tất cả đều là kho lưu trữ độc lập dưới giấy phép Apache-2.0. `nomen-2026` được kèm theo gói; `nomen-ssr` chuyển sang cài đặt thủ công từ 2026-11-25:

| Giao diện | Vai trò | Cài đặt |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Giao diện mặc định: nền sao, trang xác thực dạng thẻ | Kèm theo gói |
| [nomen-ssr](nomen-ssr.nomen) | Nhẹ: không có nền sao, đầu ra PHP thuần, đọc cột hẹp | Cài đặt thủ công |

Cài đặt `nomen-ssr`: clone vào `skins/nomen-ssr/`, rồi thêm `nomen-ssr` vào `enabled` trong `config/skins.php`.

## Bật và chuyển đổi

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: giao diện mà khách truy cập chưa đăng nhập nhìn thấy; biến môi trường `DEFAULT_SKIN` được ưu tiên.
- `enabled`: những giao diện người dùng có thể chọn trong trang cài đặt. Không viết toàn bộ khóa nghĩa là không có giới hạn.
- Khi `default` trỏ đến giao diện không tồn tại, nó tự động chuyển sang giao diện khả dụng đầu tiên trong danh sách.

Lựa chọn của người dùng được ưu tiên hơn mặc định của trang: cài đặt tài khoản → cookie `nomen_skin` → mặc định của trang. Vì vậy, đổi giao diện mặc định **không ảnh hưởng đến người dùng hiện có**.

## Cấu trúc chung

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Mọi kiểu dáng đều dùng lại `public/css/style.css` của lõi; bản thân giao diện không kèm tệp CSS — đổi màu sắc qua biến CSS, không phải ghi đè stylesheet.

## Tự viết một giao diện

Xem [Viết một giao diện](../skin-dev/index.nomen) và kho lưu trữ khung mẫu [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
