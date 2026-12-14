# Móc: trang chủ

> Trang này do `code-scripts/docgen.php` tạo ra; sau khi sửa mã hãy tạo lại; sửa tay sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã

## Móc trong nhóm này

| Móc | Loại | Đối số | Khi nào |
|---|---|---|---|
| `homepage.links` | filter | links | nhóm liên kết ở cuối trang chủ; nếu mục thêm vào mang `by` (tên hiển thị của plugin), trình sửa «Trang chủ» trong quản trị đánh dấu là «được lưu trữ bởi X» |
| `homepage.sections` | filter | sections, home | các khối nội dung trang chủ mặc định; plugin trả về mảng các đoạn HTML |

## Điểm kích hoạt

### homepage.links

- Loại: filter
- Đối số: links
- Khi nào: nhóm liên kết ở cuối trang chủ; nếu mục thêm vào mang `by` (tên hiển thị của plugin), trình sửa «Trang chủ» trong quản trị đánh dấu là «được lưu trữ bởi X»
- Điểm kích hoạt:
  - `src/Homepage.php` (filter)

### homepage.sections

- Loại: filter
- Đối số: sections, home
- Khi nào: các khối nội dung trang chủ mặc định; plugin trả về mảng các đoạn HTML
- Điểm kích hoạt:
  - `templates/home.php` (filter)
