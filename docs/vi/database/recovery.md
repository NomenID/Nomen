# Bảng dữ liệu: khôi phục tài khoản và gia đình

> Trang này được tạo bởi `code-scripts/docgen.php`; sau khi sửa mã, chỉ cần tạo lại — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `database/schema.sql` và `docs-internal/docmeta/tables.json`

## Khôi phục tài khoản và gia đình

### account_recovery_requests

Các yêu cầu khiếu nại để khôi phục tài khoản. Thông tin người dùng điền, tài liệu chứng minh đã tải lên, kết luận xét duyệt của quản trị viên và mã thông báo khôi phục dùng một lần đều được lưu tại đây.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | không | — | khóa chính tự tăng |
| `unid` | CHAR(26) | không | — | số hiệu bên ngoài (ULID 26 ký tự, chỉ giá trị này được hiển thị trên giao diện) |
| `user_id` | INT | không | — | tài khoản sở hữu (`users.id`) |
| `username` | VARCHAR(64) | không | — | — |
| `account_email` | VARCHAR(255) | có | NULL | — |
| `birth_date_input` | DATE | có | NULL | — |
| `gender_input` | VARCHAR(32) | có | NULL | — |
| `birth_date_match` | TINYINT(1) | có | NULL | — |
| `gender_match` | TINYINT(1) | có | NULL | — |
| `description` | TEXT | có | — | — |
| `contact_email` | VARCHAR(255) | không | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | không | pending | dấu hiệu trạng thái |
| `admin_note` | TEXT | có | — | — |
| `skip_extra_methods` | TINYINT(1) | không | 0 | — |
| `reviewed_by` | INT | có | NULL | — |
| `reviewed_at` | DATETIME | có | NULL | thời gian |
| `recovery_token_hash` | CHAR(128) | có | NULL | — |
| `recovery_token_expires_at` | DATETIME | có | NULL | thời gian |
| `recovery_token_used_at` | DATETIME | có | NULL | thời gian |
| `completed_at` | DATETIME | có | NULL | thời gian |
| `admin_email_notify_at` | DATETIME | có | NULL | thời gian |
| `ip_address` | VARCHAR(45) | có | NULL | IP máy khách |
| `user_agent` | VARCHAR(500) | có | NULL | UA máy khách |
| `created_at` | DATETIME | không | CURRENT_TIMESTAMP | thời gian tạo |

Chỉ mục: duy nhất `uk_unid` (unid); khóa chính `PRIMARY` (id); thường `idx_user` (user_id); thường `idx_status_created` (status, created_at); thường `idx_token` (recovery_token_hash)

### family_groups

Nhóm gia đình. Chỉ được dùng khi bật tính năng tùy chọn `guardians`; một tài khoản của người chưa thành niên thuộc về một nhóm gia đình.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | không | — | khóa chính tự tăng |
| `unid` | CHAR(26) | không | — | số hiệu bên ngoài (ULID 26 ký tự, chỉ giá trị này được hiển thị trên giao diện) |
| `status` | VARCHAR(16) | không | unclaimed | dấu hiệu trạng thái |
| `created_at` | DATETIME | không | CURRENT_TIMESTAMP | thời gian tạo |
| `claimed_at` | DATETIME | có | NULL | thời gian |
| `updated_at` | DATETIME | không | CURRENT_TIMESTAMP | thời gian sửa đổi lần cuối |

Chỉ mục: duy nhất `uk_unid` (unid); khóa chính `PRIMARY` (id)

### family_members

Thành viên gia đình và quan hệ giám hộ. Ghi lại ai là người giám hộ của ai, lời mời đã được chấp nhận hay chưa và mối quan hệ đã chấm dứt hay chưa.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | không | — | khóa chính tự tăng |
| `group_id` | INT | không | — | — |
| `kind` | VARCHAR(8) | không | — | — |
| `user_id` | INT | có | NULL | tài khoản sở hữu (`users.id`) |
| `email` | VARCHAR(255) | có | NULL | — |
| `relationship` | VARCHAR(16) | có | NULL | — |
| `status` | VARCHAR(16) | không | — | dấu hiệu trạng thái |
| `consent_at` | DATETIME | có | NULL | thời gian |
| `release_requested_at` | DATETIME | có | NULL | thời gian |
| `independent_at` | DATETIME | có | NULL | thời gian |
| `independent_reason` | VARCHAR(16) | có | NULL | — |
| `left_at` | DATETIME | có | NULL | thời gian |
| `created_at` | DATETIME | không | CURRENT_TIMESTAMP | thời gian tạo |
| `updated_at` | DATETIME | không | CURRENT_TIMESTAMP | thời gian sửa đổi lần cuối |

Chỉ mục: khóa chính `PRIMARY` (id); thường `idx_group` (group_id); thường `idx_user_kind` (user_id, kind); thường `idx_guardian_email` (email)
