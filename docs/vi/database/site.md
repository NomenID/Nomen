# Bảng dữ liệu: site và nội dung

> Trang này được tạo bởi `code-scripts/docgen.php`; sau khi sửa mã chỉ cần tạo lại — sửa tay sẽ bị ghi đè.
>
> Nguồn: `database/schema.sql` và `docs-internal/docmeta/tables.json`

## Site và nội dung

### site_settings

Các cài đặt của site có thể chỉnh từ trang “Cài đặt” trong bảng điều khiển. Lưu dưới dạng cặp khóa–giá trị, ghi đè các giá trị mặc định cùng tên trong `config/`.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Không | — | — |
| `v` | TEXT | Không | — | — |

Chỉ mục: khóa chính `PRIMARY` (k)

### app_meta

Siêu dữ liệu của site. Ghi phiên bản đã cài và trạng thái nâng cấp; `php bin/nomen upgrade` dựa vào đó để xác định có migration nào cần chạy không.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Không | — | — |
| `v` | TEXT | Không | — | — |

Chỉ mục: khóa chính `PRIMARY` (k)

### activity_logs

Nhật ký hoạt động. Đăng nhập, đổi mật khẩu và các thao tác trong bảng điều khiển đều được ghi ở đây; bảng điều khiển hiển thị theo UNID, tiện ích ghi vào qua `ActivityLog::record`.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | BIGINT | Không | — | Khóa chính tự tăng |
| `unid` | CHAR(26) | Không | — | Mã công khai (ULID 26 ký tự, giao diện chỉ hiển thị mã này) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Không | user | — |
| `actor_id` | INT | Có | NULL | — |
| `actor_username` | VARCHAR(64) | Có | NULL | — |
| `action` | VARCHAR(64) | Không | — | — |
| `category` | VARCHAR(32) | Không | — | — |
| `level` | VARCHAR(16) | Không | blue | — |
| `target_type` | VARCHAR(32) | Có | NULL | — |
| `target_id` | VARCHAR(64) | Có | NULL | — |
| `target_name` | VARCHAR(255) | Có | NULL | — |
| `summary` | VARCHAR(255) | Có | NULL | — |
| `changes` | MEDIUMTEXT | Có | — | — |
| `ip_address` | VARCHAR(45) | Có | NULL | IP máy khách |
| `user_agent` | VARCHAR(500) | Có | NULL | UA máy khách |
| `device_name` | VARCHAR(100) | Có | NULL | — |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời gian tạo |

Chỉ mục: duy nhất `uk_unid` (unid); khóa chính `PRIMARY` (id); thường `idx_actor` (actor_type, actor_id, created_at); thường `idx_action` (action, created_at); thường `idx_category` (category, created_at); thường `idx_level` (level, created_at); thường `idx_created` (created_at)

### notifications

Thông báo trong site. `notification.created` chỉ được kích hoạt sau khi ghi vào cơ sở dữ liệu; việc có gửi email hay không do công tắc theo danh mục của người dùng quyết định.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | BIGINT | Không | — | Khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `category` | VARCHAR(20) | Không | — | — |
| `title` | VARCHAR(190) | Không | — | — |
| `body` | TEXT | Không | — | — |
| `link` | VARCHAR(500) | Có | NULL | — |
| `link_text` | VARCHAR(50) | Có | NULL | — |
| `dedupe_key` | VARCHAR(64) | Có | NULL | — |
| `email_sent_at` | DATETIME | Có | NULL | Thời gian |
| `read_at` | DATETIME | Có | NULL | Thời gian |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời gian tạo |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uk_user_dedupe` (user_id, dedupe_key); thường `idx_user_read` (user_id, read_at)

### user_notification_settings

Công tắc cho từng danh mục thông báo. Không có bản ghi nghĩa là tất cả dùng mặc định; danh mục nào người dùng đã thay đổi mới được lưu một dòng.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `user_id` | INT | Không | — | Tài khoản sở hữu (`users.id`) |
| `notify_system_important` | TINYINT | Không | 1 | — |
| `notify_system_general` | TINYINT | Không | 0 | — |
| `notify_system_interact` | TINYINT | Không | 0 | — |
| `updated_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời gian sửa đổi cuối cùng |

Chỉ mục: khóa chính `PRIMARY` (user_id)

### cache_items

Bảng dùng cho trình điều khiển bộ nhớ đệm của cơ sở dữ liệu. Khi chưa cấu hình Redis, bộ nhớ đệm được lưu ở đây; theo key lưu thời gian hết hạn và giá trị đã tuần tự hóa.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Không | — | — |
| `v` | MEDIUMTEXT | Không | — | — |
| `expires_at` | INT | Không | — | Thời gian |

Chỉ mục: khóa chính `PRIMARY` (k); thường `idx_expires_at` (expires_at)

### scheduled_tasks

Trạng thái chạy của các tác vụ định kỳ. Mỗi tác vụ một dòng, ghi khoảng thời gian, thời điểm chạy kế tiếp, khóa chiếm giữ và kết quả lần trước; các cột thời gian đều là dấu thời gian Unix.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Không | — | ID tác vụ; của core là `core.tick`, tiện ích dùng `slug.name` |
| `interval_seconds` | INT | Không | 300 | Khoảng thời gian tác vụ khai báo, chỉ để hiển thị trong bảng điều khiển; thời điểm thực sự đến hạn xem `next_run_at` |
| `next_run_at` | BIGINT | Không | 0 | Thời điểm đến hạn kế tiếp; 0 nghĩa là chạy ở lần nhịp tim kế tiếp |
| `running_until` | BIGINT | Không | 0 | Thời điểm hết hạn của khóa chiếm giữ; 0 nghĩa là đang rảnh |
| `last_run_at` | BIGINT | Không | 0 | Thời điểm bắt đầu thực thi lần trước |
| `last_finished_at` | BIGINT | Không | 0 | Thời điểm kết thúc lần trước |
| `last_status` | VARCHAR(16) | Không | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Không | '' | Thông báo lỗi của lần thất bại trước; được xóa khi thành công |
| `failures` | INT | Không | 0 | Số lần thất bại liên tiếp; một lần thành công sẽ về 0 |

Chỉ mục: khóa chính `PRIMARY` (name)

### scheduled_queue

Hàng đợi tác vụ một lần. `Schedule::soon()` ghi ID tác vụ, payload và thời điểm đến hạn vào đây; lần nhịp tim kế tiếp sẽ thực thi; callback được đăng ký trong `schedule.handlers`, không lưu closure.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | BIGINT | Không | — | Khóa chính tự tăng |
| `task` | VARCHAR(64) | Không | — | ID tác vụ trong hàng đợi, tương ứng với callback đã đăng ký trong `schedule.handlers` |
| `payload` | MEDIUMTEXT | Không | — | Chuỗi JSON, dữ liệu mà callback nhận được |
| `due_at` | BIGINT | Không | 0 | Thời điểm đến hạn, dấu thời gian Unix |
| `created_at` | BIGINT | Không | 0 | Thời điểm vào hàng đợi |
| `claimed_until` | BIGINT | Không | 0 | Thời điểm hết hạn của khóa chiếm giữ khi thực thi; 0 nghĩa là đang rảnh |
| `status` | VARCHAR(16) | Không | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Không | '' | Thông báo lỗi của lần thất bại cuối cùng |
| `finished_at` | BIGINT | Không | 0 | Thời điểm kết thúc; 0 nghĩa là chưa chạy xong |

Chỉ mục: khóa chính `PRIMARY` (id); thường `idx_scheduled_queue_due` (status, due_at); thường `idx_scheduled_queue_task` (task)

### scheduled_runs

Bộ lập lịch gần đây đã chạy gì. Tác vụ thường và tác vụ hàng đợi mỗi loại ghi một dòng; `Schedule::recentRuns()` và `Schedule::running()` đọc bảng này; các bản ghi quá 7 ngày được nhịp tim dọn dẹp.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | BIGINT | Không | — | Khóa chính tự tăng |
| `task` | VARCHAR(64) | Không | — | ID tác vụ |
| `kind` | VARCHAR(16) | Không | task | `task` (tác vụ thường) / `queue` (tác vụ hàng đợi một lần) |
| `started_at` | BIGINT | Không | 0 | Thời điểm bắt đầu |
| `finished_at` | BIGINT | Không | 0 | Thời điểm kết thúc; 0 nghĩa là vẫn đang chạy |
| `status` | VARCHAR(16) | Không | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Không | '' | Thông báo lỗi cộng thời lượng; khi thành công chỉ có thời lượng |

Chỉ mục: khóa chính `PRIMARY` (id); thường `idx_scheduled_runs_started` (started_at); thường `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Bản ghi thực thi migration của tiện ích. `php bin/nomen plugins migrate` dựa vào bảng và tên tệp để xác định cái nào đã chạy.

| Trường | Kiểu | Có thể rỗng | Mặc định | Mô tả |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Không | — | — |
| `filename` | VARCHAR(191) | Không | — | — |
| `applied_at` | DATETIME | Không | CURRENT_TIMESTAMP | Thời gian |

Chỉ mục: khóa chính `PRIMARY` (plugin, filename)
