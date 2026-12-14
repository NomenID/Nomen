# Hook: kết xuất trang và điều hướng

> Trang này được tạo bởi `code-scripts/docgen.php`; chỉ cần tạo lại sau khi thay đổi mã; chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã

## Hook trong nhóm này

| Hook | Loại | Tham số | Thời điểm |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML cuối cùng của chân trang (sau khi kết xuất config/footer.php hoặc partial của skin) |
| `footer.links` | filter | links, brand, layout | Mảng liên kết của chân trang |
| `layout.body.end` | filter | html, layout | Trước `</body>` của bố cục |
| `layout.body.start` | filter | html, layout | Sau `<body>` của bố cục |
| `layout.head` | filter | html, layout | Trước `</head>` của bố cục; giá trị trả về được xuất nguyên vẹn (lõi cung cấp meta generator / phiên bản / skin / ngôn ngữ ở đây) |
| `meta.robots` | filter | directives, layout, path | Khi lắp ráp meta robots trong head; trả về mảng chỉ thị (ví dụ `['noindex']`); mảng rỗng nghĩa là không xuất gì. Bố cục bảng quản trị mặc định là `noindex, nofollow`; plugin có thể mở theo đường dẫn hoặc thêm các chỉ thị như `noarchive` |
| `meta.tags` | filter | tags, layout | Sau khi lắp ráp meta trong head của trang; những thẻ bắt đầu bằng `og:` được xuất dưới dạng `property`, còn lại là `name` |
| `nav.items` | filter | items, userId | Sau khi lắp ráp điều hướng của trang web (dùng chung cho bố cục PHP và vỏ Vue) |
| `viewer.props` | filter | viewer, userId, user | Sau khi lắp ráp dữ liệu viewer của SPA |

## Điểm kích hoạt

### footer.html

- Loại: filter
- Tham số: html, layout, brand, links
- Thời điểm: HTML cuối cùng của chân trang (sau khi kết xuất config/footer.php hoặc partial của skin)
- Điểm kích hoạt:
  - `src/Footer.php`（filter）

### footer.links

- Loại: filter
- Tham số: links, brand, layout
- Thời điểm: Mảng liên kết của chân trang
- Điểm kích hoạt:
  - `src/Footer.php`（filter）

### layout.body.end

- Loại: filter
- Tham số: html, layout
- Thời điểm: Trước `</body>` của bố cục
- Điểm kích hoạt: được kích hoạt từ phía bố cục skin; mã nguồn nằm trong repository riêng của nó

### layout.body.start

- Loại: filter
- Tham số: html, layout
- Thời điểm: Sau `<body>` của bố cục
- Điểm kích hoạt: được kích hoạt từ phía bố cục skin; mã nguồn nằm trong repository riêng của nó

### layout.head

- Loại: filter
- Tham số: html, layout
- Thời điểm: Trước `</head>` của bố cục; giá trị trả về được xuất nguyên vẹn (lõi cung cấp meta generator / phiên bản / skin / ngôn ngữ ở đây)
- Điểm kích hoạt: được kích hoạt từ phía bố cục skin; mã nguồn nằm trong repository riêng của nó

### meta.robots

- Loại: filter
- Tham số: directives, layout, path
- Thời điểm: Khi lắp ráp meta robots trong head; trả về mảng chỉ thị (ví dụ `['noindex']`); mảng rỗng nghĩa là không xuất gì. Bố cục bảng quản trị mặc định là `noindex, nofollow`; plugin có thể mở theo đường dẫn hoặc thêm các chỉ thị như `noarchive`
- Điểm kích hoạt:
  - `src/Meta.php`（filter）

### meta.tags

- Loại: filter
- Tham số: tags, layout
- Thời điểm: Sau khi lắp ráp meta trong head của trang; những thẻ bắt đầu bằng `og:` được xuất dưới dạng `property`, còn lại là `name`
- Điểm kích hoạt:
  - `src/Meta.php`（filter）

### nav.items

- Loại: filter
- Tham số: items, userId
- Thời điểm: Sau khi lắp ráp điều hướng của trang web (dùng chung cho bố cục PHP và vỏ Vue)
- Điểm kích hoạt:
  - `src/Nav.php`（filter）

### viewer.props

- Loại: filter
- Tham số: viewer, userId, user
- Thời điểm: Sau khi lắp ráp dữ liệu viewer của SPA
- Điểm kích hoạt:
  - `src/AppData.php`（filter）
