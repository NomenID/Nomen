# Bảng cơ sở dữ liệu: tài khoản và danh tính

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `database/schema.sql` và `docs-internal/docmeta/tables.json`

## Tài khoản và danh tính

### users

Bảng chính của tài khoản. Mỗi dòng là một tài khoản; băm mật khẩu, trạng thái, vai trò và công tắc TOTP đều ở đây.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | Khóa chính tự tăng |
| `unid` | CHAR(26) | Không | — | Định danh công khai (ULID 26 ký tự; chỉ giá trị này được hiển thị trên giao diện) |
| `oauth_id` | VARCHAR(100) | Có | NULL | ID ngoài còn sót lại từ lần đăng nhập bên thứ ba cũ; các tích hợp sau đi qua `user_identities` |
| `username` | VARCHAR(32) | Không | — | Tên đăng nhập, duy nhất; giao diện ưu tiên hiển thị `display_name` |
| `email` | VARCHAR(255) | Có | NULL | Email chính (cột cũ; dữ liệu nhiều email thực sự nằm trong `user_emails`) |
| `country` | CHAR(2) | Có | NULL | Mã quốc gia / vùng; chỉ thu thập khi bật tính năng tùy chọn `country` |
| `birth_date` | DATE | Có | NULL | Ngày sinh; tham gia xác định độ tuổi đồng ý |
| `gender` | VARCHAR(30) | Có | NULL | Giới tính; các giá trị cho phép được định nghĩa trong `config/genders.php` |
| `locale` | VARCHAR(16) | Có | NULL | Tùy chọn ngôn ngữ của tài khoản; ưu tiên hơn ngôn ngữ trình duyệt |
| `skin` | VARCHAR(32) | Có | NULL | Skin tài khoản chọn; thiết bị chưa đăng nhập dùng skin mặc định của trang |
| `timezone` | VARCHAR(64) | Có | NULL | Múi giờ cá nhân (tên IANA); nếu để trống, theo múi giờ trang từ `config/time.php` |
| `dashboard_order` | TEXT | Có | — | — |
| `admin_columns` | TEXT | Có | — | Tùy chọn cột cho danh sách người dùng trong bảng quản trị (mảng JSON); chỉ được đọc ở khu vực quản trị, không ảnh hưởng frontend |
| `password_hash` | VARCHAR(255) | Không | '' | Băm mật khẩu (trộn với pepper từ `config/app.php`) |
| `display_name` | VARCHAR(64) | Có | NULL | Tên hiển thị; nếu trống, giao diện quay lại tên người dùng |
| `avatar` | VARCHAR(512) | Có | NULL | URL ảnh đại diện; ảnh tải lên nằm trong `public/assets/avatars/` |
| `bio` | TEXT | Có | — | Tiểu sử cá nhân |
| `email_verified` | TINYINT(1) | Không | 0 | Email chính đã xác minh chưa; tài khoản chưa xác minh bị chặn tại `/activate` |
| `email_send_disabled` | TINYINT(1) | Không | 0 | — |
| `email_verify_token` | VARCHAR(64) | Có | NULL | Token kích hoạt đăng ký (dùng một lần) |
| `email_verify_token_expires_at` | DATETIME | Có | NULL | Thời gian hết hạn của token kích hoạt |
| `email_verify_last_sent_at` | DATETIME | Có | NULL | Lần cuối gửi lại email kích hoạt; dùng để giới hạn tần suất |
| `pending_email` | VARCHAR(255) | Có | NULL | Địa chỉ mới được giữ tạm khi đổi email; chỉ ghi vào `user_emails` sau khi xác minh |
| `pending_email_token` | VARCHAR(64) | Có | NULL | Token xác nhận đổi email |
| `pending_email_token_expires_at` | DATETIME | Có | NULL | Thời gian hết hạn của token đổi email |
| `status` | TINYINT(1) | Không | 1 | 1 bật, 0 tắt; tài khoản bị tắt luôn bị từ chối khi đăng nhập |
| `role` | ENUM('USER','ADMIN') | Không | user | `user` hoặc `admin` |
| `created_by` | INT | Có | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Không | new_device | Chính sách xác minh hai bước: `every_login` yêu cầu ở mỗi lần đăng nhập, `new_device` chỉ trên thiết bị mới |
| `two_factor_disabled` | TINYINT(1) | Không | 0 | — |
| `last_login_at` | DATETIME | Có | NULL | Thời điểm đăng nhập cuối; chỉ ghi khi đăng nhập thành công |
| `last_login_ip` | VARCHAR(45) | Có | NULL | IP đăng nhập cuối |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời điểm tạo |
| `updated_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời điểm sửa đổi lần cuối |
| `password_reset_code` | VARCHAR(6) | Có | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Có | NULL | Thời điểm |

Chỉ mục: duy nhất `uk_unid` (unid); khóa chính `PRIMARY` (id); duy nhất `username` (username); duy nhất `email` (email); duy nhất `uk_oauth_id` (oauth_id); thường `idx_email` (email); thường `idx_username` (username); thường `idx_email_verify_token` (email_verify_token); thường `idx_pending_email_token` (pending_email_token); thường `idx_created_by` (created_by)

### user_activity

Thời điểm hoạt động cuối và IP. Được ghi bởi các yêu cầu đã đăng nhập theo khoảng giới hạn trong `config/activity.php`; danh sách trực tuyến trong bảng quản trị cũng đọc bảng này và không sửa `users.updated_at`.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `last_active_at` | DATETIME | Không | — | Thời điểm |
| `last_active_ip` | VARCHAR(45) | Có | NULL | IP tại lần hoạt động cuối; chỉ hiển thị trên trang chi tiết quản trị |

Chỉ mục: khóa chính `PRIMARY` (user_id); thường `idx_last_active` (last_active_at)

### user_emails

Email của một tài khoản. Một tài khoản có thể có nhiều email, trong đó một email là chính; đăng nhập, thông báo và khôi phục đều xem trạng thái xác minh ở đây.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | Khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `email` | VARCHAR(255) | Không | — | — |
| `is_primary` | TINYINT(1) | Không | 0 | — |
| `verified` | TINYINT(1) | Không | 0 | — |
| `verify_token` | VARCHAR(64) | Có | NULL | — |
| `verify_token_expires_at` | DATETIME | Có | NULL | Thời điểm |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời điểm tạo |
| `verified_at` | DATETIME | Có | NULL | Thời điểm |
| `secondary_email` | VARCHAR(255) | Có | — | — |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uniq_user_email` (user_id, email); duy nhất `uniq_secondary_email` (secondary_email); thường `idx_email` (email)

### pending_registrations

Đăng ký đang chờ kích hoạt. Được giữ ở đây sau khi điền xong biểu mẫu đăng ký và trước khi bấm liên kết kích hoạt; bị xóa sau khi kích hoạt hoặc hết hạn.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | BIGINT | Không | — | Khóa chính tự tăng |
| `email` | VARCHAR(255) | Không | — | — |
| `username` | VARCHAR(32) | Không | — | — |
| `password_hash` | VARCHAR(255) | Không | — | Băm mật khẩu (trộn với pepper từ `config/app.php`) |
| `country` | CHAR(2) | Có | NULL | — |
| `birth_date` | DATE | Có | NULL | — |
| `gender` | VARCHAR(30) | Có | NULL | — |
| `is_under_16` | TINYINT(1) | Không | 0 | — |
| `code_hash` | CHAR(128) | Không | — | — |
| `attempts` | TINYINT | Không | 0 | — |
| `last_sent_at` | DATETIME | Có | NULL | Thời điểm |
| `expires_at` | DATETIME | Không | — | Thời điểm |
| `ip_address` | VARCHAR(45) | Có | NULL | IP máy khách |
| `user_agent` | VARCHAR(500) | Có | NULL | User agent máy khách |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời điểm tạo |
| `updated_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời điểm sửa đổi lần cuối |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uk_email` (email); thường `idx_expires` (expires_at)

### user_devices

Thiết bị đã đăng nhập. Phân biệt theo `device_id`; ghi lại IP và UA, và `trusted_at` khác rỗng nghĩa là quản trị viên trang hoặc người dùng đã tin cậy thiết bị này.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | Khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `device_id` | VARCHAR(64) | Không | — | — |
| `device_name` | VARCHAR(200) | Không | '' | — |
| `ip_address` | VARCHAR(45) | Không | '' | IP máy khách |
| `user_agent` | TEXT | Có | — | User agent máy khách |
| `first_seen_at` | TIMESTAMP | Có | CURRENT_TIMESTAMP | Thời điểm |
| `last_seen_at` | TIMESTAMP | Có | NULL | Thời điểm |
| `trusted_at` | TIMESTAMP | Có | NULL | Thời điểm |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uk_device` (user_id, device_id)

### user_biometrics

Thông tin xác thực WebAuthn / sinh trắc học. Khóa công khai lưu ở đây, khóa riêng tư nằm trên thiết bị của người dùng, và đăng nhập thực hiện một lần xác minh chữ ký.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | BIGINT | Không | — | Khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `credential_id` | TEXT | Không | — | — |
| `public_key` | TEXT | Không | — | — |
| `sign_count` | INT | Có | 0 | — |
| `transports` | TEXT | Có | — | — |
| `device_type` | VARCHAR(50) | Có | NULL | — |
| `revoked` | TINYINT | Có | 0 | — |
| `created_at` | DATETIME | Có | CURRENT_TIMESTAMP | Thời điểm tạo |

Chỉ mục: khóa chính `PRIMARY` (id); thường `idx_user_id` (user_id)

### user_totp_secrets

Khóa bí mật và trạng thái bật của xác minh hai bước (TOTP). Khóa bí mật nằm trong bảng riêng; xóa một dòng tương đương với tắt xác minh hai bước của tài khoản đó.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | Khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `secret` | VARCHAR(64) | Không | — | — |
| `verified` | TINYINT(1) | Không | 0 | — |
| `created_at` | TIMESTAMP | Có | CURRENT_TIMESTAMP | Thời điểm tạo |
| `updated_at` | TIMESTAMP | Có | CURRENT_TIMESTAMP | Thời điểm sửa đổi lần cuối |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uk_user` (user_id)

### user_recovery_codes

Mã khôi phục dự phòng. Mỗi mã chỉ dùng một lần; sau khi dùng sẽ đánh dấu thời điểm, và khi dùng hết phải tạo mã mới.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | Khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `code_hash` | VARCHAR(255) | Không | — | — |
| `batch_id` | VARCHAR(32) | Không | — | — |
| `used_at` | TIMESTAMP | Có | NULL | Thời điểm |
| `created_at` | TIMESTAMP | Có | CURRENT_TIMESTAMP | Thời điểm tạo |

Chỉ mục: khóa chính `PRIMARY` (id); thường `idx_user` (user_id); thường `idx_user_used` (user_id, used_at); thường `idx_batch` (batch_id)

### user_temp_keys

Khóa tạm thời. Thông tin xác thực dùng một lần cấp cho những tình huống gõ mật khẩu bất tiện; hết hạn là không còn dùng được.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | Khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `key_hash` | VARCHAR(255) | Không | — | — |
| `label` | VARCHAR(50) | Có | NULL | — |
| `expires_at` | DATETIME | Không | — | Thời điểm |
| `last_used_at` | DATETIME | Có | NULL | Thời điểm |
| `created_at` | DATETIME | Có | CURRENT_TIMESTAMP | Thời điểm tạo |

Chỉ mục: khóa chính `PRIMARY` (id); thường `idx_user_temp_keys_user` (user_id); thường `idx_user_temp_keys_expires` (expires_at)

### user_groups

Sự gán ghép người dùng vào nhóm quyền. Một người dùng có thể thuộc nhiều nhóm cùng lúc và quyền năng là hợp nhất; nhóm ngầm định (`*` / `user`) không được ghi ở đây.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `user_id` | INT | Không | — | ID tài khoản, tương ứng với `users.id` |
| `grp` | VARCHAR(64) | Không | — | Tên nhóm. Các nhóm và quyền cấp mặc định được định nghĩa trong `config/permissions.php` |
| `granted_by` | INT | Không | 0 | ID của tài khoản thực hiện cấp quyền; 0 nghĩa là bộ cài đặt hoặc dòng lệnh ghi |
| `granted_at` | TIMESTAMP | Không | CURRENT_TIMESTAMP | Thời điểm cấp quyền |

Chỉ mục: khóa chính `PRIMARY` (user_id, grp); thường `idx_user_groups_grp` (grp)

### group_rules

Quy tắc ghi đè được viết từ trang «Quyền» trong bảng quản trị; chúng ưu tiên hơn các giá trị mặc định trong `config/permissions.php`, và xóa một dòng sẽ quay lại cấu hình.

> `allowed` = 0 là từ chối tường minh và đè lên quyền cho phép của mọi nhóm khác.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Không | — | Tên nhóm |
| `ability` | VARCHAR(128) | Không | — | Tên quyền năng, ví dụ `users.manage`; cũng hỗ trợ ký tự đại diện `*` và `users.*` |
| `allowed` | TINYINT | Không | 1 | 1 cho phép, 0 từ chối |
| `updated_at` | TIMESTAMP | Không | CURRENT_TIMESTAMP | Thời điểm sửa đổi lần cuối |

Chỉ mục: khóa chính `PRIMARY` (grp, ability)

### permission_groups

Nhóm quyền tùy chỉnh được tạo ở trang «Quyền» trong trang quản trị; nhóm tích hợp vẫn được định nghĩa trong `config/permissions.php`.

> Tư cách thành viên nằm ở `user_groups`, quy tắc khả năng nằm ở `group_rules`; chỉ nhóm rỗng mới xóa được.

| Cột | Kiểu | Có thể null | Mặc định | Mô tả |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Không | — | Tên nhóm, duy nhất; chữ thường, chữ số và dấu gạch nối |
| `label` | VARCHAR(191) | Không | — | Tên nhóm hiển thị trong trang quản trị |
| `created_by` | INT | Không | 0 | id tài khoản người tạo |
| `created_at` | TIMESTAMP | Không | CURRENT_TIMESTAMP | Thời gian tạo |

Chỉ mục: khóa chính `PRIMARY` (name)
