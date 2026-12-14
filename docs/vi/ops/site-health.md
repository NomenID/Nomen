<h1>Sức khỏe trang web</h1>

Mục "Sức khỏe trang web" trong bảng điều khiển (`/admin/site-health`) gom PHP, tiện ích mở rộng, cơ sở dữ liệu, migration, quyền thư mục, tác vụ định kỳ, email, địa chỉ trang web, bộ nhớ đệm, cập nhật tự động, hỗ trợ Nomen, Opcache, ổ đĩa, mã băm mật khẩu và các phụ thuộc của plugin thành một danh sách. Mục phiên bản PHP còn kiểm tra cả PHP2Shell (CVE-2026-109618 / CVE-2026-109619); khi bị ảnh hưởng sẽ đưa ra cảnh báo nâng cấp hoặc đóng trang kèm liên kết tham khảo. Mục "Mã băm mật khẩu" thực sự tính và xác minh mã băm một lần, đồng thời đếm xem còn bao nhiêu tài khoản đang dùng thuật toán cũ; nếu máy chủ không có Argon2 hoặc thiếu bộ nhớ phải tự động hạ xuống bcrypt, nó sẽ đưa ra gợi ý. Mỗi kết quả được chia thành ba mức:

| Trạng thái | Ý nghĩa |
| --- | --- |
| `critical` | Đã ảnh hưởng đến việc sử dụng, xử lý mục này trước |
| `recommended` | Không ảnh hưởng đến việc mở trang, nhưng nên sửa |
| `good` | Bình thường |

Trên trang có thể bấm "Kiểm tra lại" bất cứ lúc nào; trang tổng quan cũng có một thẻ tóm tắt. Mỗi mục kiểm tra mặc định được thu gọn; khi mở ra sẽ thấy mô tả đầy đủ, liên kết tham khảo và "Bỏ qua mục này".

## Bỏ qua các mục kiểm tra

Các mục kiểm tra bị bỏ qua không tham gia vào trạng thái tổng thể và không xuất hiện trong danh sách nhóm, chỉ nằm ở phần "Các mục kiểm tra đã bỏ qua" cuối trang và có thể khôi phục bất cứ lúc nào. Quy tắc bỏ qua được lưu trong `health.ignored` của bảng `site_settings` (mảng JSON). Khi plugin bị vô hiệu hóa, các mục kiểm tra của nó không còn chạy được, nhưng vẫn nằm trong danh sách bỏ qua để dễ khôi phục.

Bỏ qua chỉ dừng cảnh báo, không thay đổi gì cả. Với các mục như phiên bản PHP, migration cơ sở dữ liệu, sau khi bỏ qua thì vấn đề vẫn còn đó.

## Plugin thêm mục kiểm tra

Dùng bộ lọc `admin.site_health.tests` để thêm vào, định dạng:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` chỉ được bắt đầu bằng chữ thường và gồm các ký tự `a-z0-9._-`, tối đa 64; nếu `status` không phải một trong ba mức thì được xử lý như `good`. `label` / `description` đưa trực tiếp văn bản cuối cùng, plugin tự dịch. `links` sẽ hiển thị trong mục đã mở rộng.

## Thẻ trên trang tổng quan

Các thẻ "Sức khỏe trang web", "Redis", "Plugin", "Tin tức" và "Hoạt động" trên trang tổng quan có thể di chuyển lên xuống, thứ tự được lưu theo quản trị viên, nằm trong `users.dashboard_order`; phần thống kê số ở đầu trang được cố định tại chỗ. Plugin có thể thêm mục vào thẻ tin tức:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
