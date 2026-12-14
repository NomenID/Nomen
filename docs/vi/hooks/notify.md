# Hook: Email và thông báo

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã

## Hook trong nhóm này

| Hook | Loại | Tham số | Thời điểm |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | trước khi gửi SMTP thực sự; mảng trả về sẽ thay thế nó |
| `email.sent` | run | to, subject, ok, error | sau khi gửi SMTP kết thúc (kích hoạt cả khi thành công lẫn thất bại); SMTP chưa cấu hình / thiếu vendor cũng được tính là `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | sau khi lưu thông báo nội bộ trang web, trước khi gửi email |

## Điểm gọi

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

### notification.created

- Loại: run
- Tham số: userId, category, title, body, notificationId
- Thời điểm: sau khi lưu thông báo nội bộ trang web, trước khi gửi email
- Điểm gọi:
  - `src/NotificationHelper.php` (run)

