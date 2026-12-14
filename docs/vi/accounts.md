<h1>Tài khoản và đăng nhập</h1>

Tất cả các điểm truy cập và cấu trúc dữ liệu liên quan đến một tài khoản, từ đăng ký đến hủy bỏ. Mọi điều người vận hành cần biết đều nằm ở đây.

## Quy trình đăng ký

```
填表 → 存 pending_registrations → 发激活邮件 → 点链接 → 建 users 行 → 自动登录
```

- Biểu mẫu trước tiên phải qua chính sách email (`config/email-policy.php`); tên miền dành riêng và TLD dành riêng bị từ chối ngay lập tức.
- Độ tuổi đồng ý được xác định theo `config/consent-age.php`; tài khoản dưới ngưỡng cần có người giám hộ.
- Tài khoản chỉ có thể ở trong `pending_registrations` tối đa bằng thời gian hết hạn của `pending_registrations`; hết hạn sẽ tự động bị xóa.
- **Liên kết kích hoạt chứa mã thông báo dùng một lần**; tài khoản chỉ được tạo sau khi xác minh thành công.

Trang kích hoạt là `/activate`; gửi lại là `POST /activate/send`.

## Các cách đăng nhập

Có năm cách chính; trang "Cách đăng nhập" trong trang quản trị có thể bật/tắt từng cách, giá trị nằm trong `login.method_*` của `site_settings`:

| Cách | Điểm truy cập | Điều kiện |
| --- | --- | --- |
| Mật khẩu | `POST /login` | Không |
| Mã xác minh qua email | `POST /login/send-code` → `/login/code` | SMTP + email đã xác minh |
| Khóa tạm thời | `GET /fast-pass`, `POST /login/temp-key` | Người dùng tạo trước trong trang cài đặt của mình |
| Sinh trắc học | `/biometric/auth/options` → `verify` | Trình duyệt hỗ trợ WebAuthn và người dùng đã đăng ký thông tin xác thực |
| Bên thứ ba | `/auth/<slug>/redirect` | Đã tạo nhà cung cấp trong trang quản trị |

Plugin cũng có thể đăng ký cách đăng nhập mới (hook `login.methods`, ví dụ đăng nhập bằng mã gửi qua API của api-code). Cách của plugin xuất hiện trong "Các tùy chọn đăng nhập khác" trên trang đăng nhập và, giống như các cách chính, có thể được đặt làm mặc định; nếu plugin chưa cấu hình điểm truy cập thì nó sẽ không được đăng ký, không để lại tùy chọn bấm không được.

**Cách đăng nhập mặc định**: có thể chỉ định trong trang "Cách đăng nhập" của trang quản trị (`login.default` trong `site_settings`) và trang đăng nhập ưu tiên gợi ý nó. Khi giá trị hết hiệu lực (cách bị tắt, nhà cung cấp bị vô hiệu, plugin bị vô hiệu), sẽ tự động thay thế theo thứ tự "các cách chính đang bật → các cách của plugin".

**Phải giữ ít nhất một cách khả dụng**: nếu tắt đến mức không còn cách nào khả dụng, lưu sẽ trả về 422. Đăng nhập bên thứ ba muốn tính là "khả dụng", phải có ít nhất một nhà cung cấp đã kích hoạt.

Các cách đã tắt: không hiển thị trên trang, API từ chối trực tiếp, không có đường vòng.

## Phiên

| Tình huống | Thời hạn hiệu lực |
| --- | --- |
| Khách chưa đăng nhập | 2 giờ (`session_lifetime`) |
| Đăng nhập bình thường | 30 ngày trượt, gia hạn mỗi lần truy cập (`login_ttl`) |
| Tính từ lúc đăng nhập | Tối đa 90 ngày (`login_max_ttl`) |
| Đã chọn "đây là thiết bị công cộng" | Cookie phiên của trình duyệt; hết hạn khi đóng trình duyệt |

**Không có tùy chọn "ghi nhớ tôi"** (kể từ 1.4.1). Mặc định vốn đã là phiên dài hạn; chỉ bị hạ cấp trên thiết bị công cộng — như vậy mọi cách đăng nhập đều hoạt động nhất quán.

`last_login_at` chỉ được ghi ở các điểm truy cập khi đăng nhập thành công (`AuthController::touchLogin()`); chỗ hiển thị "chưa từng đăng nhập" trong trang quản trị nghĩa là chưa từng ghi.

## Trang cài đặt

`/settings` chuyển hướng đến `/settings/profile`; có tổng cộng bốn trang con, truy cập được sau khi đăng nhập:

| Trang con | Nội dung |
| --- | --- |
| `/settings/profile` | Hồ sơ, ảnh đại diện, thông tin tài khoản, gia đình |
| `/settings/security` | Email, mật khẩu, đặt lại bằng mã xác minh, xác minh hai bước, TOTP, mã khôi phục, sinh trắc học |
| `/settings/access` | Liên kết đăng nhập bên thứ ba, thiết bị đang hoạt động, khóa tạm thời, tất cả thiết bị |
| `/settings/prefs` | Ngôn ngữ, giao diện, thông báo |

Các địa chỉ `/settings#sec-xxx` cũ được ánh xạ tới điểm neo của trang con tương ứng; quay về sau khi liên kết OAuth sẽ rơi vào `/settings/access#sec-identities`.

API vẫn như cũ, được nhóm theo chức năng:

| Chức năng | Địa chỉ |
| --- | --- |
| Hồ sơ (tên hiển thị, mô tả ngắn) | `POST /settings/profile` |
| Ảnh đại diện | `POST /settings/avatar` |
| Mật khẩu | `POST /settings/password` (có thể gửi mã xác minh thay cho mật khẩu cũ) |
| Quản lý email | `/settings/emails/{add,primary,remove,resend,verify}` |
| Thiết bị | `POST /settings/devices/revoke`, `revoke-all` |
| Sinh trắc học | `/settings/biometrics`, `/delete` |
| Khóa tạm thời | `/settings/temp-keys`, `/generate`, `/delete` |
| Xác minh hai bước | `/settings/two-factor/policy`, `/2fa/*` |
| Công tắc thông báo | `POST /settings/notifications` |
| Ngôn ngữ | `POST /settings/locale` |
| Giao diện | `POST /settings/skin` |
| Liên kết bên thứ ba | `POST /settings/identities/unlink` |

## Nhiều email

Một tài khoản có thể gắn nhiều email, trong đó một email là email chính:

- Email chính quyết định địa chỉ mặc định cho đăng nhập và thông báo.
- `users.email` là**trường cũ**; dữ liệu thực nằm trong `user_emails`.
- Đổi email chính phải xác minh địa chỉ mới; chỉ chuyển sau khi xác minh thành công.
- Đổi email gồm hai bước: `pending_email` lưu tạm địa chỉ mới, sau khi xác minh thành công sẽ ghi vào `user_emails`.

**Muốn biết "có email đã xác minh hay không" phải xem cả hai phía**: `users.email_verified` chỉ quản lý email chính; tài khoản trẻ em có thể không có email nào.

## Thiết bị

Các thiết bị đã đăng nhập được ghi trong `user_devices`: `device_id`, tên, IP, UA, thời điểm xuất hiện lần đầu/lần cuối và trạng thái tin cậy.

- Người dùng có thể thu hồi một thiết bị hoặc toàn bộ thiết bị trong trang cài đặt.
- `trusted_at` không rỗng nghĩa là thiết bị từng được tin cậy — khi chiến lược xác minh hai bước là `new_device`, thiết bị tin cậy không yêu cầu yếu tố thứ hai.

## Hủy tài khoản

`POST /activate/delete-account`: xóa tài khoản và xóa các phiên. **Dữ liệu liên quan được xử lý riêng theo từng bảng**:

- Email, thiết bị, xác minh hai bước, mã khôi phục, khóa tạm thời: xóa cùng nhau.
- Nhật ký hoạt động và thông báo: giữ lại (phục vụ kiểm toán), nhưng không còn liên kết với một người cụ thể.
- Liên kết bên thứ ba: xóa.
- Bảng của riêng plugin: plugin tự xử lý (phần lõi không biết).

Các trang web muốn "làm sạch triệt để" còn phải dọn các tham chiếu `user_id` trong bảng của plugin sau khi xóa.

## Xử lý sự cố

| Hiện tượng | Nguyên nhân |
| --- | --- |
| Ngay sau khi đăng nhập bị đưa đến `/activate` | Không có email nào đã xác minh |
| Mật khẩu đúng nhưng đăng nhập thất bại | Pepper đã thay đổi (cơ sở dữ liệu và `installed.php` không cùng một bộ) |
| Không nhận được mã xác minh | SMTP chưa được cấu hình, hoặc email bị chính sách chặn |
| Cùng một trình duyệt xuất hiện nhiều lần trong danh sách thiết bị | `device_id` được lưu trong cookie; xóa cookie thì nó là thiết bị mới |
| Trang quản trị hiển thị "chưa từng đăng nhập" | Tài khoản đó chưa từng đi qua `touchLogin()` (đường đăng nhập ngay sau đăng ký và đường bấm liên kết kích hoạt cũng ghi) |

## Danh sách kiểm tra

- [ ] Ít nhất một cách đăng nhập đang bật
- [ ] SMTP khả dụng (mã xác minh qua email và kích hoạt đều dựa vào nó)
- [ ] Tài khoản có email chưa xác minh sẽ bị chặn ở trang kích hoạt (không dùng được ngay)
- [ ] Phiên của thiết bị công cộng không được giữ lâu
- [ ] Quy trình hủy tài khoản đã xóa xác minh hai bước và mã khôi phục
