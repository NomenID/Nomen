# config/skins.php

> Trang này được tạo bởi `code-scripts/docgen.php`; sau khi sửa mã hãy tạo lại — các thay đổi thủ công sẽ bị ghi đè.
>
> Nguồn: `config/skins.php`

Skins: trang web dùng skin nào theo mặc định và cho phép người dùng chọn những skin nào. Lựa chọn của riêng người dùng được lưu trong `users.skin`; thiết bị chưa đăng nhập dùng `default`.

Tổng cộng 2 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `default` | `DEFAULT_SKIN` | nomen-2026 | Skin mặc định của trang web (biến môi trường DEFAULT_SKIN được ưu tiên). |
| `enabled` | — | nomen-2027 | Các skin được bật. Xóa một mục để tắt skin đó; bỏ qua khóa để cho phép tất cả. |
