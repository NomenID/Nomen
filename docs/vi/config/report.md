# config/report.php

> Trang này được tạo bởi `code-scripts/docgen.php`; sau khi sửa mã hãy tạo lại — các thay đổi thủ công sẽ bị ghi đè.
>
> Nguồn: `config/report.php`

Báo cáo gửi đi. Một lần sau khi hoàn tất cài đặt và một lần sau mỗi lần nâng cấp, tên máy chủ của trang web, phiên bản Nomen và loại sự kiện (`install` / `upgrade`) được báo cáo; địa chỉ localhost, riêng tư và dành riêng không được gửi. `enabled` bật khi bỏ qua và tắt khi là `false`; `endpoint` trống cũng tắt nó.

Tổng cộng 1 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | Địa chỉ nhận báo cáo. Trống hoặc địa chỉ không hợp lệ = không gửi; mặc định là `/official-api/install` của trang web chính thức. |
