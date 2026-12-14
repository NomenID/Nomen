# config/passwords.php

> Trang này do `code-scripts/docgen.php` tạo; sau khi đổi mã, chỉ cần tạo lại — chỉnh tay sẽ bị ghi đè.
>
> Nguồn: `config/passwords.php`

Băm mật khẩu. Theo mặc định, Argon2id được chọn tự động theo khả năng của máy chủ; khi PHP không có Argon2 hoặc `memory_limit` không đủ, sẽ tự động dùng bcrypt. Thay đổi chỉ ảnh hưởng đến băm mới được ghi sau đó; băm hiện có sẽ được ghi lại tự động ở lần đăng nhập kế tiếp của người dùng theo `upgrade`.

Tổng cộng 3 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | mảng trống | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
