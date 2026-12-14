# Mẫu: trang chủ

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: các điểm gọi `Response::view()` trong mã và `docs-internal/docmeta/templates.json`

### home

Trang chủ mặc định. Đầu ra PHP thuần; tiêu đề, phụ đề và nút được đọc từ cài đặt trang, và các phần nội dung do hook `homepage.sections` quyết định.

- Tệp: `templates/home.php`
- Biến: `home`, `brand`, `urls`, `links`

### home-page

Lớp bọc khi trang chủ trỏ đến một trang Pages. Đặt phần nội dung trang vào vỏ của trang web mà không thêm bố cục.

- Tệp: `templates/home-page.php`
- Biến: `page`, `html`

### home-custom

Lớp bọc cho các mẫu trang chủ tùy chỉnh. HTML do `config/home-*.php` trả về được nhúng trực tiếp; trang chính thức dùng nó để gắn `home-nomenid.php`.

- Tệp: `templates/home-custom.php`
- Biến: `body`
