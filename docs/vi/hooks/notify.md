# Hook: Email và thông báo

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã

## Hook trong nhóm này

| Hook | Loại | Tham số | Thời điểm |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` sau `email.sending` và trước khi kiểm tra cờ chặn và giao thư; `to` là địa chỉ người nhận hiện tại; trả về chuỗi không rỗng sẽ đổi nơi giao (ví dụ ở môi trường thử nghiệm, gom hết về một hộp thư) |
| `email.sending` | filter | payload (to / subject / body), embedded | trước khi gửi SMTP thực sự; mảng trả về sẽ thay thế nó |
| `email.sent` | run | to, subject, ok, error | sau khi gửi SMTP kết thúc (kích hoạt cả khi thành công lẫn thất bại); SMTP chưa cấu hình / thiếu vendor cũng được tính là `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` trước khi dịch nội dung và ghép HTML; `opts` gồm title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` là ngôn ngữ người nhận. Trả về mảng sẽ thay thế dữ liệu mẫu |
| `notification.created` | run | userId, category, title, body, notificationId | sau khi lưu thông báo nội bộ trang web, trước khi gửi email |
| `notification.recipient` | filter | to, userId, context | Sau khi thông báo hệ thống chuẩn bị gửi thư và địa chỉ người nhận đã được phân giải (gồm tài khoản chưa thành niên chuyển sang email người giám hộ); `context` có category / title / email. Trả về chuỗi không rỗng sẽ thay thế địa chỉ người nhận |

## Điểm gọi

### email.recipients

- Loại: filter
- Tham số: to, subject
- Thời điểm: `Email::sendDetailed()` sau `email.sending` và trước khi kiểm tra cờ chặn và giao thư; `to` là địa chỉ người nhận hiện tại; trả về chuỗi không rỗng sẽ đổi nơi giao (ví dụ ở môi trường thử nghiệm, gom hết về một hộp thư)
- Điểm gọi:
  - `src/Email.php` (filter)

### email.sending

- Loại: filter
- Tham số: payload (to / subject / body), embedded
- Thời điểm: trước khi gửi SMTP thực sự; mảng trả về sẽ thay thế nó
- Điểm gọi:
  - `src/Email.php` (filter)

### email.sent

- Loại: run
- Tham số: to, subject, ok, error
- Thời điểm: sau khi gửi SMTP kết thúc (kích hoạt cả khi thành công lẫn thất bại); SMTP chưa cấu hình / thiếu vendor cũng được tính là `ok=false`
- Điểm gọi:
  - `src/Email.php` (run)

### email.template.data

- Loại: filter
- Tham số: opts, locale
- Thời điểm: `EmailTemplate::render()` trước khi dịch nội dung và ghép HTML; `opts` gồm title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` là ngôn ngữ người nhận. Trả về mảng sẽ thay thế dữ liệu mẫu
- Điểm gọi:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Loại: run
- Tham số: userId, category, title, body, notificationId
- Thời điểm: sau khi lưu thông báo nội bộ trang web, trước khi gửi email
- Điểm gọi:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Loại: filter
- Tham số: to, userId, context
- Thời điểm: Sau khi thông báo hệ thống chuẩn bị gửi thư và địa chỉ người nhận đã được phân giải (gồm tài khoản chưa thành niên chuyển sang email người giám hộ); `context` có category / title / email. Trả về chuỗi không rỗng sẽ thay thế địa chỉ người nhận
- Điểm gọi:
  - `src/NotificationHelper.php` (filter)
