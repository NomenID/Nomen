# config/activity.php

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `config/activity.php`

Theo dõi hoạt động cuối và danh sách trực tuyến: giới hạn ghi, công tắc thẻ «Người dùng trực tuyến» trong bảng quản trị và cửa sổ xác định trực tuyến (giây). Bảng `user_activity` chỉ lưu thời điểm hoạt động cuối và IP; không sửa dấu thời gian trên hồ sơ người dùng.

Tổng cộng 3 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Số giây giữa các lần ghi hoạt động cuối cho người dùng đã đăng nhập. 0 = mọi yêu cầu; mặc định 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Hiển thị thẻ «Người dùng trực tuyến» trên bảng điều khiển quản trị. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Số giây trong đó một nhịp tim được tính là trực tuyến; mặc định 900 = 15 phút. |
