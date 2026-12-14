# Mẫu: vỏ trang

> Trang này do `code-scripts/docgen.php` tạo ra; sau khi sửa mã hãy tạo lại; sửa tay sẽ bị ghi đè.
>
> Nguồn: các điểm gọi `Response::view()` trong mã và `docs-internal/docmeta/templates.json`

### app-shell

Vỏ của ứng dụng Vue phía trước. Chỉ xuất ra điểm mount và dữ liệu ban đầu; nội dung trang do bộ định tuyến phía trước đảm nhận.

- Tệp: `templates/app-shell.php`
- Biến: `appProps`, `title`

### admin-shell

Vỏ của ứng dụng Vue quản trị. Giống phía trước, nó là điểm mount + dữ liệu ban đầu; bố cục do `admin-app.php` của skin cung cấp.

- Tệp: `templates/admin-shell.php`
- Biến: `appProps`

### special

Vỏ của các trang đặc biệt. Trang phiên bản, trang giấy phép, trang plugin — mọi trang `/special/<slug>` đều dùng lớp này.

- Tệp: `templates/special.php`
- Biến: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: truyền true để không render tiêu đề trang (plugin Pages dùng nó)
  - `pageClass`: một class được thêm vào vùng chứa, ví dụ `special-page--docs`
  - `extraCss`: một mảng địa chỉ stylesheet bổ sung
