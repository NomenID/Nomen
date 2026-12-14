# config/email.php

> Trang này được tạo bởi `code-scripts/docgen.php`; sau khi sửa mã hãy tạo lại — các thay đổi thủ công sẽ bị ghi đè.
>
> Nguồn: `config/email.php`

Cấu hình gửi thư SMTP. Nếu để trống toàn bộ khối, không có thư nào được gửi: kích hoạt đăng ký, khôi phục mật khẩu và thư thông báo bị bỏ qua một cách âm thầm, còn bản thân các tính năng không bị ảnh hưởng.

Tổng cộng 7 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
