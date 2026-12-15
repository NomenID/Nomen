# Hook: Đăng nhập và tài khoản

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã

## Hook trong nhóm này

| Hook | Loại | Tham số | Thời điểm |
|---|---|---|---|
| `auth.human_check` | filter | check, context | xác minh con người khi trang đăng nhập / đăng ký được render và gửi đi; `check` là `required` (có cần CAPTCHA không) / `verified` (đã vượt qua chưa), `context` có page (login / register), stage (render / verify), identifier, ip, user_agent. Plugin có thể thay thế CAPTCHA số học cốt lõi bằng các cơ chế như PoW: khi `verified=true` không còn yêu cầu CAPTCHA và khi `required=false` ngay cả ô nhập liệu cũng không hiển thị |
| `auth.login.accounts` | filter | accounts, identifier | Sau khi đăng nhập phân giải ra các tài khoản ứng viên và trước khi kiểm tra mật khẩu / mã xác minh / khóa tạm thời; `accounts` chỉ mang trường công khai (id / username / display_name / email / avatar / status / role / trạng thái xác minh email và 2FA / locale / skin / as_primary, cố ý không gửi password_hash). Plugin có thể xóa hoặc sắp xếp lại ứng viên theo id; id không xác định và id trùng sẽ bị bỏ qua, lõi điền lại theo hàng gốc |
| `auth.login.addresses` | filter | options, userId, context | Khi đăng nhập bằng tên người dùng cần người dùng chọn địa chỉ nhận trong nhiều email đã liên kết; `options` chỉ có id / địa chỉ che / is_primary, `context` có is_ajax. Trả về mảng sẽ thay thế danh sách ứng viên |
| `auth.login.candidates` | filter | options, accounts, context | Khi email khớp với nhiều tài khoản và đang hiển thị các ứng viên «Chọn tài khoản»; `options` là id / username / display_name / avatar / as_primary gửi xuống frontend; `accounts` là các ứng viên gốc (không gồm hash); `context` có identifier / is_ajax. Trả về mảng sẽ thay thế danh sách ứng viên |
| `auth.login.failed` | run | message, userId, context | lối ra thống nhất khi đăng nhập thất bại (sau khi ghi mục nhật ký hoạt động); `context` mang method, identifier, ip, is_ajax và cả decision khi quy trình sàng lọc rủi ro từ chối nỗ lực đó |
| `auth.login.pre` | filter | screen, context | các điểm vào đăng nhập dựa trên thông tin xác thực trước khi xác minh thông tin xác thực / thiết lập phiên (mật khẩu, mã email, đăng nhập bên thứ ba). `screen` là `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` có method, identifier, accounts (chỉ id / username / email), ip, user_agent, is_ajax. `challenge` khiến lần thử tiếp theo phải có CAPTCHA hình ảnh; plugin không bao giờ thấy mật khẩu và không thể cho người dùng qua mà không xác minh |
| `auth.notice` | filter | html | bên dưới phần đầu trang đăng nhập / đăng ký; giá trị trả về được xuất nguyên trạng và có hiệu lực ở cả hai đường render, PHP và Vue |
| `auth.page` | run | page, context | trước khi render trang đăng nhập / đăng ký / khóa tạm thời; `page` là `login` / `register` / `fast-pass`, plugin có thể đặt cookie thiết bị hoặc đặt trước trạng thái thử thách ở bước này |
| `auth.register.pre` | filter | screen, context | trước khi trang đăng ký cốt lõi và việc tạo tài khoản bên thứ ba ghi vào cơ sở dữ liệu; hình dạng của `screen` giống `auth.login.pre`, `context` có username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | sau khi ảnh đại diện được thay đổi và ghi vào cơ sở dữ liệu; cả hai tên tệp đều không mang tiền tố `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Trước khi xóa tài khoản ghi nhật ký hoạt động và xóa dữ liệu (xóa từ trang quản trị, sudo `user delete` và tự xóa tài khoản chưa kích hoạt đều đi qua đây); `screen` có cùng dạng với hook bảo mật mật khẩu / khôi phục (allow / block / degraded; khi block thì message là lý do thất bại), và `context` có user_id, username, email, actor_id, actor_username, source (admin / self). block sẽ dừng việc xóa |
| `user.deleted` | run | userId, username, email | trước khi xóa tài khoản chưa xác minh khỏi cơ sở dữ liệu; nhận được ảnh chụp nhanh lấy trước khi xóa |
| `user.email.changed` | run | userId, oldEmail, newEmail | sau khi việc chuyển email chính thành công |
| `user.login.succeeded` | run | userId, username | sau khi phiên được thiết lập |
| `user.logout` | run | userId, username | trước khi xóa phiên |
| `user.password.change.pre` | filter | screen, context | trước khi ghi băm mật khẩu mới (đổi từ trang cài đặt, đổi trong luồng khôi phục, đặt lại bằng mã email, đặt lại bởi quản trị viên). `screen` là `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` có user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (mật khẩu mới dạng văn bản thuần), ip, user_agent, cộng thêm admin_id / admin_username khi đặt lại bởi quản trị viên. block ngừng ghi và trả về phản hồi lỗi |
| `user.password.changed` | run | userId, source | sau khi ghi băm mật khẩu mới; `source` là `settings` (đổi từ trang cài đặt) / `recovery` (luồng khôi phục) / `email_code` (đặt lại bằng mã email) |
| `user.profile.changed` | run | userId, profile, before | sau khi lưu hồ sơ (tên hiển thị / tiểu sử); `profile` là giá trị mới, `before` là giá trị cũ |
| `user.registered` | run | userId, username, email (có thể là null) | sau khi đăng ký thành công và bản ghi email được đồng bộ |

## Điểm gọi

### auth.human_check

- Loại: filter
- Tham số: check, context
- Thời điểm: xác minh con người khi trang đăng nhập / đăng ký được render và gửi đi; `check` là `required` (có cần CAPTCHA không) / `verified` (đã vượt qua chưa), `context` có page (login / register), stage (render / verify), identifier, ip, user_agent. Plugin có thể thay thế CAPTCHA số học cốt lõi bằng các cơ chế như PoW: khi `verified=true` không còn yêu cầu CAPTCHA và khi `required=false` ngay cả ô nhập liệu cũng không hiển thị
- Điểm gọi:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Loại: filter
- Tham số: accounts, identifier
- Thời điểm: Sau khi đăng nhập phân giải ra các tài khoản ứng viên và trước khi kiểm tra mật khẩu / mã xác minh / khóa tạm thời; `accounts` chỉ mang trường công khai (id / username / display_name / email / avatar / status / role / trạng thái xác minh email và 2FA / locale / skin / as_primary, cố ý không gửi password_hash). Plugin có thể xóa hoặc sắp xếp lại ứng viên theo id; id không xác định và id trùng sẽ bị bỏ qua, lõi điền lại theo hàng gốc
- Điểm gọi:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Loại: filter
- Tham số: options, userId, context
- Thời điểm: Khi đăng nhập bằng tên người dùng cần người dùng chọn địa chỉ nhận trong nhiều email đã liên kết; `options` chỉ có id / địa chỉ che / is_primary, `context` có is_ajax. Trả về mảng sẽ thay thế danh sách ứng viên
- Điểm gọi:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Loại: filter
- Tham số: options, accounts, context
- Thời điểm: Khi email khớp với nhiều tài khoản và đang hiển thị các ứng viên «Chọn tài khoản»; `options` là id / username / display_name / avatar / as_primary gửi xuống frontend; `accounts` là các ứng viên gốc (không gồm hash); `context` có identifier / is_ajax. Trả về mảng sẽ thay thế danh sách ứng viên
- Điểm gọi:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Loại: run
- Tham số: message, userId, context
- Thời điểm: lối ra thống nhất khi đăng nhập thất bại (sau khi ghi mục nhật ký hoạt động); `context` mang method, identifier, ip, is_ajax và cả decision khi quy trình sàng lọc rủi ro từ chối nỗ lực đó
- Điểm gọi:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Loại: filter
- Tham số: screen, context
- Thời điểm: các điểm vào đăng nhập dựa trên thông tin xác thực trước khi xác minh thông tin xác thực / thiết lập phiên (mật khẩu, mã email, đăng nhập bên thứ ba). `screen` là `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` có method, identifier, accounts (chỉ id / username / email), ip, user_agent, is_ajax. `challenge` khiến lần thử tiếp theo phải có CAPTCHA hình ảnh; plugin không bao giờ thấy mật khẩu và không thể cho người dùng qua mà không xác minh
- Điểm gọi:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Loại: filter
- Tham số: html
- Thời điểm: bên dưới phần đầu trang đăng nhập / đăng ký; giá trị trả về được xuất nguyên trạng và có hiệu lực ở cả hai đường render, PHP và Vue
- Điểm gọi:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Loại: run
- Tham số: page, context
- Thời điểm: trước khi render trang đăng nhập / đăng ký / khóa tạm thời; `page` là `login` / `register` / `fast-pass`, plugin có thể đặt cookie thiết bị hoặc đặt trước trạng thái thử thách ở bước này
- Điểm gọi:
  - `controllers/AuthController.php` (run, 3 điểm)

### auth.register.pre

- Loại: filter
- Tham số: screen, context
- Thời điểm: trước khi trang đăng ký cốt lõi và việc tạo tài khoản bên thứ ba ghi vào cơ sở dữ liệu; hình dạng của `screen` giống `auth.login.pre`, `context` có username, email, ip, user_agent, data
- Điểm gọi:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Loại: run
- Tham số: userId, oldAvatar, newAvatar
- Thời điểm: sau khi ảnh đại diện được thay đổi và ghi vào cơ sở dữ liệu; cả hai tên tệp đều không mang tiền tố `/assets/avatars/`
- Điểm gọi:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Loại: filter
- Tham số: screen, context
- Thời điểm: Trước khi xóa tài khoản ghi nhật ký hoạt động và xóa dữ liệu (xóa từ trang quản trị, sudo `user delete` và tự xóa tài khoản chưa kích hoạt đều đi qua đây); `screen` có cùng dạng với hook bảo mật mật khẩu / khôi phục (allow / block / degraded; khi block thì message là lý do thất bại), và `context` có user_id, username, email, actor_id, actor_username, source (admin / self). block sẽ dừng việc xóa
- Điểm gọi:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Loại: run
- Tham số: userId, username, email
- Thời điểm: trước khi xóa tài khoản chưa xác minh khỏi cơ sở dữ liệu; nhận được ảnh chụp nhanh lấy trước khi xóa
- Điểm gọi:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Loại: run
- Tham số: userId, oldEmail, newEmail
- Thời điểm: sau khi việc chuyển email chính thành công
- Điểm gọi:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Loại: run
- Tham số: userId, username
- Thời điểm: sau khi phiên được thiết lập
- Điểm gọi:
  - `controllers/AuthController.php` (run)

### user.logout

- Loại: run
- Tham số: userId, username
- Thời điểm: trước khi xóa phiên
- Điểm gọi:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Loại: filter
- Tham số: screen, context
- Thời điểm: trước khi ghi băm mật khẩu mới (đổi từ trang cài đặt, đổi trong luồng khôi phục, đặt lại bằng mã email, đặt lại bởi quản trị viên). `screen` là `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` có user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (mật khẩu mới dạng văn bản thuần), ip, user_agent, cộng thêm admin_id / admin_username khi đặt lại bởi quản trị viên. block ngừng ghi và trả về phản hồi lỗi
- Điểm gọi:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 điểm)

### user.password.changed

- Loại: run
- Tham số: userId, source
- Thời điểm: sau khi ghi băm mật khẩu mới; `source` là `settings` (đổi từ trang cài đặt) / `recovery` (luồng khôi phục) / `email_code` (đặt lại bằng mã email)
- Điểm gọi:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 điểm)

### user.profile.changed

- Loại: run
- Tham số: userId, profile, before
- Thời điểm: sau khi lưu hồ sơ (tên hiển thị / tiểu sử); `profile` là giá trị mới, `before` là giá trị cũ
- Điểm gọi:
  - `controllers/DashboardController.php` (run)

### user.registered

- Loại: run
- Tham số: userId, username, email (có thể là null)
- Thời điểm: sau khi đăng ký thành công và bản ghi email được đồng bộ
- Điểm gọi:
  - `controllers/AuthController.php` (run, 2 điểm)
  - `controllers/IdentityController.php` (run)
