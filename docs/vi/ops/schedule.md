<h1>Tác vụ theo lịch</h1>

Một crontab trên máy chủ gọi nhân (core) mỗi phút một lần; việc thực sự chạy gì do khoảng thời gian mà mỗi tác vụ tự khai báo quyết định.

## Cấu hình

Thêm một dòng vào crontab, đổi đường dẫn thành thư mục gốc của site:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

BaoTa: Tác vụ theo lịch → Shell Script → mỗi phút một lần, nhập lệnh `php /www/wwwroot/.../bin/nomen schedule run`. Phiên bản PHP chọn trong bảng điều khiển phải trùng với site; nếu lệnh `php` không nằm trong PATH thì ghi đường dẫn đầy đủ (`/www/server/php/83/bin/php`).

Sau khi cấu hình xong chờ một phút, trong bảng quản trị ("Cài đặt → Tác vụ theo lịch") sẽ thấy thời gian heartbeat; nếu chưa chạy thì sẽ hiển thị thời điểm heartbeat lần trước.

## Không cấu hình thì sao

Site vẫn hoạt động bình thường. Không có cron thì tác vụ không chạy đúng giờ: sitemap của Pages được tính ngay lúc có yêu cầu, còn tác vụ do plugin đăng ký thì chủ site phải bấm "Chạy ngay" trong bảng quản trị. Chức năng không biến mất chỉ vì thiếu cron, chỉ là dữ liệu không còn mới.

## Tác vụ từ đâu ra

- Nhân: `core.tick`, mỗi phút một lần, bản thân nó không làm gì — `last_run_at` của nó chính là tín hiệu sức khỏe của cron.
- Nhân: `update.check`, được gọi mỗi giờ một lần, nhưng có thực sự kiểm tra hay không do [cập nhật tự động](auto-update.nomen) và `config/autoupdate.php` (`interval` / `check_at`) quyết định; khi công tắc trong bảng quản trị tắt thì chỉ kiểm tra chứ không cài.
- Plugin: đăng ký hook `schedule.tasks`, xem [tài liệu tham khảo hook](../hooks/index.nomen).

Id của tác vụ có dấu chấm (`pages.sitemap`); với cùng một id, tác vụ đăng ký trước sẽ có hiệu lực, và của nhân không bị plugin chiếm chỗ.

## Xem trạng thái / chạy thủ công

```bash
php bin/nomen schedule list
```

Lệnh này liệt kê khoảng thời gian, thời điểm lần trước / lần sau, số lần thất bại của từng tác vụ, và dòng crontab cần thêm. "Cài đặt → Tác vụ theo lịch" trong bảng quản trị là cùng một dữ liệu; "Chạy ngay" chỉ xếp tác vụ vào lần heartbeat kế tiếp, không thực thi trong yêu cầu trang web.

## Hành vi

- Trước khi chạy, tác vụ chiếm một dòng khóa trong `scheduled_tasks`, tối đa 10 phút; dù cùng một phút có hai tiến trình khởi động thì chỉ một cái được thực thi.
- Một lần `schedule run` chạy tối đa 45 giây, các tác vụ còn lại để cho phút tiếp theo (`NOMEN_SCHEDULE_BUDGET` có thể thay đổi).
- Tác vụ thất bại chỉ ghi `last_error` và số lần thất bại, không tự tắt, cũng không làm site báo lỗi.
- Tác vụ bị bỏ lỡ không chạy bù: dịch vụ dừng một ngày rồi quay lại, tác vụ chỉ chạy một lần, sau đó đếm lại theo khoảng thời gian của chính nó.
- `daily_at` tính theo múi giờ PHP (`date_default_timezone_get()`), không phải UTC.

## Bảng

Bảng `scheduled_tasks` được tạo khi chạy `php bin/nomen upgrade`. Các cột thời gian đều là Unix timestamp. Muốn tạm dừng một tác vụ, hãy đổi `next_run_at` của nó sang rất xa (ví dụ một năm sau) — heartbeat chỉ bù các dòng thiếu, không đổi giá trị này; xóa hẳn dòng thì lần heartbeat kế tiếp sẽ tạo lại và xử lý như "đã đến hạn ngay lập tức".

## Quan hệ với hàng đợi email

Việc gửi bù email thông báo vẫn thuộc về tiến trình thường trực `scripts/mail-drain.php` (xem mục "Email" trong [tài liệu cài đặt](../install.nomen)), không nằm trong bộ lập lịch này.
