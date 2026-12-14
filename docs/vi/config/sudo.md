# config/sudo.php

> Trang này do `code-scripts/docgen.php` tạo; sau khi đổi mã, chỉ cần tạo lại — chỉnh tay sẽ bị ghi đè.
>
> Nguồn: `config/sudo.php`

Chế độ sudo: thời hạn phiên khi không hoạt động, giới hạn tần suất thử xác minh, và cảnh báo cổ điển hiện bao nhiêu lần. Thiết bị đầu cuối Web xác minh lại qua liên kết xác minh (TOTP hoặc mật khẩu); CLI vẫn nhận mật khẩu.

Tổng cộng 4 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `ttl` | — | 900 | Phiên sudo hết hạn sau bao nhiêu giây không hoạt động, mặc định 900 = 15 phút. Mỗi lệnh sudo đẩy cửa sổ về phía trước; giao diện không hiển thị đếm ngược. |
| `max_attempts` | — | 5 | Số lần nhập sai mật khẩu / mã xác minh được phép trong `window` giây, mặc định 5. |
| `window` | — | 600 | Cửa sổ giới hạn tần suất (giây), mặc định 600. |
| `lecture` | — | until_success | Cảnh báo cổ điển sudo hiện bao nhiêu lần: `until_success` hiện mỗi lần cho đến khi xác minh thành công đầu tiên (mặc định), `once` chỉ hiện lần đầu mỗi tài khoản chạy sudo, `always` hiện mỗi lần, `off` không hiện. |
