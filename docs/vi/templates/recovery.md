# Mẫu: Trang khôi phục tài khoản

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: các điểm gọi `Response::view()` trong mã và `docs-internal/docmeta/templates.json`

### recovery

Điểm vào của yêu cầu khôi phục. Điền thông tin tài khoản, thông tin liên hệ và tài liệu chứng minh; sau khi gửi sẽ tạo một phiếu.

- Tệp: `templates/recovery.php`
- Biến: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Trang khôi phục liên quan đến nhóm gia đình. Được dùng khi đi theo đường của người giám hộ, tách khỏi yêu cầu thông thường.

- Tệp: `templates/recovery-family.php`
- Biến: `username`, `maskedGuardian`, `error`

### recovery-secure

Trang thiết lập và hiển thị thông tin xác thực khôi phục. Mã khôi phục và liên kết xác minh hai bước mới được hoàn tất tại đây; mã QR của `TotpSection` được plugin totp-qr vẽ cục bộ.

- Tệp: `templates/recovery-secure.php`
- Biến: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Trang thông báo sau khi gửi yêu cầu thành công. Không tiết lộ phiếu có tồn tại hay không, để tránh bị dùng để dò tìm tài khoản.

- Tệp: `templates/recovery-sent.php`
- Biến: `title`, `contact`

