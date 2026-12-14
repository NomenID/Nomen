# config/time.php

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `config/time.php`

Thời gian và múi giờ: múi giờ của trang web (tên IANA hoặc độ lệch cố định), có cho phép người dùng chọn múi giờ riêng hay không, múi giờ nguồn dùng để chuyển đổi dữ liệu cũ sang UTC, và callback `resolver` cho các quy tắc đặc biệt. Cơ sở dữ liệu luôn lưu UTC.

Tổng cộng 4 mục.

## Các mục cấu hình

| Khóa | Biến môi trường | Mặc định | Mô tả |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Khi nâng cấp, dữ liệu cũ được chuyển đổi sang UTC một lần bằng múi giờ này. Đặt nó trước khi nâng cấp một trang web hiện có sang múi giờ mà dữ liệu cũ thực sự sử dụng; cài đặt mới không cần quan tâm. Để trống = dùng `timezone` trước; nếu vẫn là UTC mặc định, múi giờ mặc định trước khi PHP khởi động được dùng làm dự phòng. Khi múi giờ máy chủ MySQL và PHP khác nhau, phải ghi rõ ràng. Trước khi chuyển đổi, cơ sở dữ liệu được sao lưu tự động và một dấu hiệu được ghi trong `app_meta`; chỉ chạy một lần. |
| `resolver` | — | null | Quy tắc múi giờ tùy chỉnh: nhận thời điểm UTC hiện tại và trả về `DateTimeZone` hoặc tên múi giờ / chuỗi độ lệch. Phù hợp cho logic dựa trên ngày tháng lịch sử hoặc DST bất thường; khi trả về null / giá trị không hợp lệ, nó quay lại dùng `timezone`. |

