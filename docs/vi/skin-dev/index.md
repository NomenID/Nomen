<h1>Viết một skin</h1>

Skin quyết định giao diện của trang web; nó không đụng đến route, cũng không đụng đến dữ liệu. Một skin là một thư mục `skins/<slug>/` chứa `skin.json`.

Bài này bắt đầu từ bộ khung. Các bài sau lần lượt nói về bố cục, ghi đè template, tài nguyên tĩnh và phát hành phiên bản.

## 1. Lấy bộ khung

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

Bộ khung có đủ cả ba bố cục, cùng với partial chân trang và hai tệp ngôn ngữ:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Bật lên:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Muốn nó trở thành giao diện mặc định của một trang mới, hãy đổi cả `default` thành `example`. Lựa chọn cá nhân của người dùng được lưu trong `users.skin`, còn khách chưa đăng nhập dùng `default`.

## 2. Cả ba bố cục đều phải có

| Bố cục | Ai dùng |
| --- | --- |
| `default` | Mọi trang được dựng trực tiếp: trang chủ, đăng nhập, đăng ký, tài liệu, trang đặc biệt và trang plugin |
| `app` | Khu vực ứng dụng sau khi đăng nhập (bảng điều khiển, cài đặt, tin nhắn); nội dung là điểm gắn của Vue single-page |
| `admin-app` | Trang quản trị, cũng là Vue single-page |

**Thiếu một bố cục sẽ không rơi về core** (core không có bố cục), mà chỉ rơi về bố cục cùng tên của **skin mặc định**. Nếu skin này chính là skin mặc định, trang đó sẽ trả về 500 ngay. Nên phải viết cả ba, dù `app` / `admin-app` chỉ là chép từ bộ khung.

## 3. Skin được đụng vào những gì

| Được | Không được |
| --- | --- |
| Đổi bố cục, màu sắc và kiểu chữ | Đổi route và logic xử lý POST |
| Ghi đè mọi template của core | Vòng qua CSRF |
| Ghi đè template của plugin để plugin theo giao diện của trang | Cho rằng plugin chắc chắn đã được cài |
| Thêm CSS / JS của riêng mình | Nhúng dữ liệu nghiệp vụ vào template để tính toán |

Template của skin là PHP được `require` trực tiếp — **ngang với quyền trên mã nguồn của trang**. Cài skin của bên thứ ba cũng phải cẩn thận như cài plugin của bên thứ ba.

## 4. Thay đổi đầu tiên

Sửa đoạn `<header>` trong `layouts/default.php` là thấy hiệu quả ngay; chỉ cần lưu và làm mới trang, không cần xóa bộ nhớ đệm.

Màu sắc nên chỉnh qua biến CSS, đừng đổi từng màu một:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Tên biến theo đúng trong core `public/css/style.css` (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary` v.v.; danh sách đầy đủ ở [Tài nguyên tĩnh](assets.nomen)). **Đừng sửa tệp CSS của core** — chúng dùng chung cho mọi skin.

## 5. Kiểm tra

- Mở từng trang này một lần: trang chủ, `/login`, `/register`, `/w/*` (chỉ khi đã cài Pages) và `/special/version`.
- Sau khi đăng nhập, vào `/dashboard` và `/settings` — chúng dùng bố cục `app`.
- Vào `/admin` — nó dùng bố cục `admin-app`.
- Mở trên điện thoại một lần; thanh điều hướng và bảng dễ vỡ nhất.
- Chuyển sang tiếng Ả Rập một lần, xem RTL có lộn ngược gì sai không.

## 6. Trước khi bắt tay, hãy đọc ba bài này

| Muốn xem gì | Đi đâu |
| --- | --- |
| Trong bố cục nên gọi những hook nào, có những biến nào | [Bố cục](layouts.nomen) |
| Thứ tự tìm kiếm khi ghi đè template | [Ghi đè template](templates.nomen) |
| Đặt CSS / JS ở đâu, địa chỉ tài nguyên được sinh ra thế nào | [Tài nguyên tĩnh](assets.nomen) |
| Quy tắc phát hành phiên bản và kích hoạt | [Phát hành](release.nomen) |
