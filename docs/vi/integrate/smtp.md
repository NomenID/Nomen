<h1>Email (SMTP)</h1>

Trang web vẫn chạy bình thường khi chưa cấu hình SMTP, chỉ là không gửi được thư: kích hoạt đăng ký, khôi phục mật khẩu và email thông báo đều bị bỏ qua một cách âm thầm, không có lỗi nào hiển thị trên trang. **Vậy nên nếu "đăng ký xong không nhận được email", việc đầu tiên là kiểm tra xem SMTP đã cấu hình chưa.**

## Cấu hình

`config/email.php` (hoặc `SMTP_*` trong `.env`, hoặc phần `smtp` mà trình cài đặt ghi vào `config/installed.php`):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Thứ tự ưu tiên: `.env` → `installed.php` → giá trị viết trực tiếp ở đây. `host` trống = không gửi thư.

Các tổ hợp phổ biến:

| Cổng | encryption | Mô tả |
| --- | --- | --- |
| 587 | `tls` | Cổng gửi thư chuẩn, bắt đầu bằng văn bản thường rồi mới STARTTLS, **nên dùng** |
| 465 | `ssl` | TLS ngay từ đầu, nhà cung cấp cũ thường dùng |
| 25 | trống | Chuyển phát giữa các máy chủ; nhiều nhà cung cấp đám mây chặn cổng 25 gửi ra |

`from_email` phải khớp với tên miền của `host`, nếu không thư sẽ bị bên kia từ chối. `from_name` là tên hiển thị, để trống thì dùng tên trang web.

## Ba bản ghi DNS cho tên miền gửi thư

Cấu hình SMTP chỉ có nghĩa là "gửi được ra ngoài"; thư có vào được hộp thư đến hay không còn tùy vào ba thứ này:

| Bản ghi | Tác dụng |
| --- | --- |
| SPF | Khai báo những máy chủ nào được phép gửi thư thay cho bạn. `v=spf1 include:... ~all` |
| DKIM | Ký lên thư để chứng minh không bị sửa đổi. Nhà cung cấp đưa một bản ghi TXT, điền vào là xong |
| DMARC | Báo cho bên nhận biết phải làm gì khi SPF/DKIM không qua. `v=DMARC1; p=none; rua=mailto:...` |

Trước tiên đặt `p=none` quan sát một thời gian, thu thập báo cáo, rồi mới thắt chặt thành `quarantine` / `reject`. **Bỏ qua SPF mà gửi thẳng, Gmail gần như chắc chắn đưa thư vào thư rác.**

## Chính sách địa chỉ email

`config/email-policy.php` chặn những địa chỉ rõ ràng là bịa ra:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Tên miền dành riêng và hậu tố dành riêng nằm trong RFC 2606 / 6761 / 7686——thư gửi đến đó không bao giờ đến nơi.
- `blocked_domains` dành cho quản trị viên thêm những tên miền mình không thích.
- Thư bị chặn đều nhận về **cùng một câu trả lời** (`EmailPolicy::REJECT_MESSAGE`), không phân biệt lý do theo tên miền——tách lý do khác nhau khác nào nói với đối phương "chỉ còn thiếu một tên miền nữa là qua".

## Giới hạn tần suất email thông báo

Nhắc quản trị viên về "phiếu mới" được gộp theo `admin_notify_window`: khi phiếu đầu tiên đến trong cửa sổ thì gửi một email, những phiếu còn lại chỉ lưu vào cơ sở dữ liệu, đợi cửa sổ tiếp theo gửi cùng. Mặc định 86400 giây (nhiều nhất một email mỗi ngày).

Các công tắc danh mục thông báo phía người dùng nằm trong `user_notification_settings`; không có bản ghi nghĩa là theo mặc định (gửi).

## Kiểm thử

Cách nhanh nhất là chạy qua luồng "quên mật khẩu":

1. Điền một địa chỉ email **thực sự nhận được thư**.
1. Xem trang báo thành công hay không (dù gửi được hay không, trang luôn báo thành công——để tránh bị dò xem hộp thư có tồn tại không).
1. Ra hộp thư nhận; không nhận được thì xem nhật ký lỗi.

Trong nhật ký sẽ có kết quả kết nối SMTP và mã lỗi. Thường gặp:

| Lỗi | Nguyên nhân |
| --- | --- |
| `Connection refused` | Sai host / port, hoặc kết nối gửi ra bị chặn |
| `Authentication failed` | Sai tên người dùng hoặc mật khẩu, hoặc cần dùng "mã ủy quyền" thay vì mật khẩu đăng nhập |
| `Sender address rejected` | Tên miền của `from_email` không được tài khoản SMTP này cho phép |
| `Certificate verify failed` | Dùng `ssl` để kết nối dịch vụ không hỗ trợ, hoặc giờ trên máy chủ bị sai |

Kiểm tra nhanh bằng dòng lệnh (không đi qua Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## Những điều không nên làm

- **Đừng điền email của người dùng vào `from_email`**. Sẽ bị coi là giả mạo và rơi thẳng vào thư rác.
- **Đừng gửi lại cùng một email liên tục**. Email kích hoạt có giới hạn tần suất (`email_verify_last_sent_at`); lách qua chỉ là tự chuốc bị giới hạn.
- **Đừng đưa thông tin riêng tư ngoài mã thông báo vào nội dung email**. Email có thể bị chuyển tiếp và lưu trữ.
- **Đừng commit mật khẩu SMTP vào kho lưu trữ**. `config/email.php` là tệp được phân phối kèm gói; hãy đặt mật khẩu trong `.env` hoặc `installed.php`.

## Danh sách kiểm tra

- [ ] `host` không trống
- [ ] Cổng và encryption khớp nhau (587+tls / 465+ssl)
- [ ] Tên miền của `from_email` khớp với tài khoản SMTP
- [ ] Đã cấu hình đủ SPF / DKIM / DMARC
- [ ] Đã nhận được thư bằng một hộp thư thật
- [ ] Không có lỗi xác thực trong nhật ký lỗi
