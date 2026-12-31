# config/csp.php

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `config/csp.php`

Chính sách bảo mật nội dung: theo mặc định chỉ gửi báo cáo (Content-Security-Policy-Report-Only); chuyển sang enforce sau khi quản trị viên trang xem nhật ký `/csp-report`. enforce chặn các tập lệnh nội tuyến và thuộc tính `onclick` không có nonce trong skin / plugin.

Tổng cộng 4 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Mặc định | Mô tả |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL báo cáo vi phạm. Trống = không có report-uri. |
| `script_src` | — | mảng trống | Nguồn bổ sung thêm vào `script-src`, ví dụ `['https://verify.example.com']`. Trống = chỉ trang này và tập lệnh nội tuyến có nonce của yêu cầu. |
| `connect_src` | — | mảng trống | Nguồn bổ sung thêm vào `connect-src`, ví dụ `['https://api.example.com']`. Trống = chỉ yêu cầu cùng origin. |
