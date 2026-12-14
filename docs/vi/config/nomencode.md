# config/nomencode.php

> Trang này do `code-scripts/docgen.php` tạo ra; sau khi thay đổi mã, chỉ cần tạo lại; các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `config/nomencode.php`

Cài đặt của trình phân tích NomenCode: dùng PHP hay daemon thường trú / tệp thực thi C cài trên máy, có mở rộng mẫu tệp hay không, công tắc danh sách trắng HTML, và giá trị mặc định dùng khi `@redirect` không ghi mã trạng thái.

Tổng cộng 9 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `engine` | — | php | Trình phân tích: `php` dùng bản triển khai tích hợp trong lõi (mặc định), `c` dùng daemon thường trú hoặc tệp thực thi NomenCode do `binary` chỉ định, còn `auto` dùng C nếu có một trong hai. |
| `socket` | — | '' | Đường dẫn socket Unix của `nomencode daemon --socket`, ví dụ `/run/nomencode/render.sock`. Nếu được đặt, quy trình thường trú được ưu tiên dùng; một lần kết xuất chỉ tốn một lượt đi-về cục bộ; nếu không kết nối được, tự động quay lại dùng `binary` và PHP. |
| `endpoint` | — | '' | `host:port` của daemon, dùng cho Windows hoặc một máy khác; `socket` được ưu tiên. |
| `binary` | — | '' | Đường dẫn tuyệt đối của trình phân tích C; dùng nó để khởi động tiến trình con khi không có daemon. Để trống nghĩa là không dùng C. Trên máy chủ BaoTa, cần thêm thư mục này vào `open_basedir`. |
| `templates` | — | true | Có mở rộng `{{Name\|arg}}` qua hook `nomencode.template` hay không. Lõi không tự đọc tệp; mẫu do Pages cung cấp. |
| `template_depth` | — | 16 | Số cấp lồng nhau tối đa của mẫu; nếu vượt quá, giữ nguyên văn bản gốc và ghi nhật ký. |
| `html` | — | true | Có cho phép HTML thô và khối `::html` hay không. Khi tắt, cả hai cách viết đều hiển thị dưới dạng mã và mọi nội dung đều được thoát. |
| `timeout` | — | 1 | Số giây tối đa một lần kết xuất C (daemon hoặc tiến trình con) được chờ; nếu vượt quá, lần đó quay lại dùng PHP. |
| `redirect_status` | — | 301 | Mã trạng thái dùng khi `@redirect` không ghi `code=` / `status=` / `permanent` / `temporary`; chỉ có thể là 301 hoặc 302. Pages mặc định 301; muốn khớp với bản C dòng lệnh thì ghi 302. |
