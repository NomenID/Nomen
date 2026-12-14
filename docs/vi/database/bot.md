# Bảng dữ liệu: khóa Bot

> Trang này do `code-scripts/docgen.php` tạo; sau khi sửa mã chỉ cần tạo lại. Chỉnh sửa tay sẽ bị ghi đè.
>
> Nguồn: `database/schema.sql` và `docs-internal/docmeta/tables.json`

## Khóa Bot

### bot_keys

Bảng chính của BotKey. Chỉ lưu hàm băm SHA-256 của khóa gốc; nền tảng, phạm vi (scope), danh sách cho phép tài nguyên và thời gian hết hạn đều nằm ở đây. Một khóa có thể bao phủ nhiều nền tảng cùng lúc.

| Trường | Loại | Cho phép NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | Khóa chính tự tăng |
| `key_uid` | CHAR(26) | Không | — | Mã định danh bên ngoài (ULID 26 ký tự), dùng trong URL và nhật ký; không lộ hàm băm |
| `token_hash` | VARCHAR(128) | Không | — | Hàm băm SHA-256 của khóa gốc; văn bản rõ chỉ được trả về một lần lúc tạo |
| `token_prefix` | VARCHAR(16) | Không | — | Tiền tố khóa, dùng trên trang để nhận biết là khóa nào; không tham gia xác minh |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `name` | VARCHAR(80) | Không | — | — |
| `audience` | VARCHAR(32) | Không | — | Nền tảng chính (nền tảng đầu tiên nếu có nhiều); danh sách đầy đủ xem các khóa của scopes |
| `scopes` | TEXT | Không | — | Ánh xạ JSON nền tảng → danh sách scope, ví dụ `{"local":["site.apps.read","own"]}`; dữ liệu cũ là mảng scope, khi đọc được quy đổi theo audience |
| `resources` | TEXT | Có | NULL | Danh sách cho phép tài nguyên nhóm theo nền tảng (JSON, ví dụ `{"space":{"sites":["my-site"]}}`); dữ liệu cũ là `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Không | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Có | NULL | Ứng dụng OAuth nào cấp; nếu không rỗng, khóa này chỉ có thể ở lại nền tảng đó |
| `expires_at` | DATETIME | Không | — | Thời gian |
| `last_used_at` | DATETIME | Có | NULL | Thời gian |
| `last_ip` | VARCHAR(45) | Có | NULL | — |
| `revoked_at` | DATETIME | Có | NULL | Thời gian |
| `revoked_reason` | VARCHAR(16) | Có | NULL | `manual` = thu hồi thủ công, `expired` = tự động thu hồi khi hết hạn |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời gian tạo |
| `updated_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời gian sửa đổi lần cuối |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uk_bot_keys_uid` (key_uid); duy nhất `uk_bot_keys_hash` (token_hash); thường `idx_bot_keys_user` (user_id); thường `idx_bot_keys_expires` (expires_at)

### bot_approvals

Sự kiện phê duyệt BotKey của trang này. Payload và hàm băm được cố định lúc tạo; thứ được thực thi sau khi phê duyệt chính là nội dung này.

| Trường | Loại | Cho phép NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | Khóa chính tự tăng |
| `approval_uid` | CHAR(26) | Không | — | — |
| `key_id` | INT | Không | — | — |
| `key_uid` | CHAR(26) | Không | — | — |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `audience` | VARCHAR(32) | Không | — | — |
| `scope` | VARCHAR(96) | Không | — | — |
| `action` | VARCHAR(64) | Không | — | — |
| `summary` | TEXT | Không | — | — |
| `payload` | TEXT | Không | — | — |
| `payload_hash` | CHAR(64) | Không | — | SHA-256 của hành động + nội dung đầu vào; cả phê duyệt và thực thi đều dựa vào nó |
| `status` | VARCHAR(16) | Không | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Có | NULL | — |
| `user_agent` | VARCHAR(255) | Có | NULL | UA của máy khách |
| `expires_at` | DATETIME | Không | — | Thời gian |
| `decided_at` | DATETIME | Có | NULL | Thời gian |
| `decided_ip` | VARCHAR(45) | Có | NULL | — |
| `executed_at` | DATETIME | Có | NULL | Thời gian |
| `result` | MEDIUMTEXT | Có | NULL | — |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời gian tạo |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uk_bot_approvals_uid` (approval_uid); thường `idx_bot_approvals_key` (key_id); thường `idx_bot_approvals_user_status` (user_id, status); thường `idx_bot_approvals_hash` (payload_hash); thường `idx_bot_approvals_expires` (expires_at)

### bot_events

Nhật ký sự kiện nhẹ của BotKey. Ghi lại các lần gọi khóa, phê duyệt, kết quả thực thi và IP nguồn; khóa gốc không được lưu vào cơ sở dữ liệu.

| Trường | Loại | Cho phép NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | BIGINT | Không | — | Khóa chính tự tăng |
| `key_id` | INT | Có | NULL | — |
| `key_uid` | CHAR(26) | Có | NULL | — |
| `user_id` | INT | Có | NULL | Tài khoản sở hữu (`users.id`) |
| `audience` | VARCHAR(32) | Không | '' | — |
| `scope` | VARCHAR(96) | Không | '' | — |
| `action` | VARCHAR(64) | Không | '' | — |
| `status` | VARCHAR(16) | Không | '' | Dấu hiệu trạng thái |
| `detail` | TEXT | Có | NULL | — |
| `ip` | VARCHAR(45) | Có | NULL | — |
| `user_agent` | VARCHAR(255) | Có | NULL | UA của máy khách |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời gian tạo |

Chỉ mục: khóa chính `PRIMARY` (id); thường `idx_bot_events_user` (user_id); thường `idx_bot_events_key` (key_id); thường `idx_bot_events_created` (created_at)
