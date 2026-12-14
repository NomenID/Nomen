# Mẫu: trang đăng nhập và đăng ký

> Trang này do `code-scripts/docgen.php` sinh ra; sau khi sửa mã chỉ cần sinh lại, chỉnh sửa tay sẽ bị ghi đè.
>
> Nguồn: các điểm gọi `Response::view()` trong mã và `docs-internal/docmeta/templates.json`

### login

Trang đăng nhập. Năm cách thức chuyển đổi trên một trang: mật khẩu, mã xác minh qua email, khóa tạm thời, xác minh sinh trắc học và đăng nhập qua bên thứ ba; hiển thị cách nào do công tắc «Cách đăng nhập» của quản trị viên quyết định.

- Tệp: `templates/login.php`
- Biến: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Lưu ý: gắn đảo `LoginApp` để tiếp quản toàn bộ trang; nếu không có JavaScript chỉ hiển thị thông báo tiếng Anh, không cung cấp biểu mẫu đăng nhập HTML thuần túy.

### register

Trang đăng ký. Khi đăng ký bằng mật khẩu bị tắt, chỉ còn lại nút đăng nhập qua bên thứ ba; phán đoán này nằm ở thuộc tính `passwordRegistration` của `RegisterApp`.

- Tệp: `templates/register.php`
- Biến: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Trang nhắc «vào email và bấm liên kết kích hoạt» sau khi hoàn tất đăng ký.

- Tệp: `templates/register-verify.php`
- Biến: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Trang đích của liên kết kích hoạt. Cả ba kết quả — thành công, thất bại hoặc đã kích hoạt — đều dùng trang này và được phân biệt qua biến.

- Tệp: `templates/activate.php`
- Biến: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Trang nhập xác minh hai bước. Sau khi vượt qua kiểm tra đăng nhập sẽ dừng ở đây; chỉ khi nhập đúng TOTP hoặc mã khôi phục mới thực sự tạo phiên.

- Tệp: `templates/2fa-verify.php`
- Biến: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Trang xác nhận ủy quyền OAuth. Liệt kê tên ứng dụng, các scope được yêu cầu và tài khoản đang đăng nhập; với `prompt=none` hoặc nếu đã ủy quyền thì trang này không được render.

- Tệp: `templates/authorize.php`
- Biến: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Lưu ý: nếu không có JavaScript chỉ hiển thị thông báo tiếng Anh và không render biểu mẫu ủy quyền.

### fast-pass

Trang khóa tạm thời (Fast Pass). Tạo thông tin xác thực dùng một lần cho những tình huống nhập mật khẩu bất tiện.

- Tệp: `templates/fast-pass.php`
- Biến: `error`, `success`, `redirect_to`
- Lưu ý: gắn đảo `FastPassApp`; nếu không có JavaScript chỉ hiển thị thông báo tiếng Anh, không cung cấp biểu mẫu HTML thuần túy.
