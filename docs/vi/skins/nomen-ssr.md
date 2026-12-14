<h1>nomen-ssr（giao diện nhẹ）</h1>

Không có bản đồ sao、không xếp chồng thẻ，ưu tiên chữ、đọc theo cột hẹp。Trang chủ và tài liệu đều do PHP xuất trực tiếp。

> **Từ 2026-11-25 trở đi sẽ không còn được phân phối kèm gói phát hành。** Khi cần hãy cài đặt thủ công： `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`， rồi thêm `nomen-ssr` vào `enabled` trong `config/skins.php`。 Nếu trang được nâng cấp từ gói cũ，quá trình nâng cấp sẽ xoá bản sao cũ kèm trong gói；nếu vẫn muốn dùng thì hãy cài đặt trước，rồi thêm `skins/nomen-ssr` vào `protect` trong `config/autoupdate.php`。

## Mục lục

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Đặc điểm

- **`templates/home.php`** thay thế trang chủ mặc định của lõi：tiêu đề、một đoạn mô tả、vài liên kết，không có thẻ tính năng và nhóm nút。
- **Không có nền sao**：không `require` `_site_sky`，màu nền trang chính là `--color-bg`。
- **Cột hẹp**：`max-width` thu hẹp lại，chiều cao dòng nới rộng，phù hợp với văn bản dài。
- **Vẫn dùng CSS của lõi**：không viết thêm bảng kiểu riêng，đổi sang nó chỉ đổi bố cục và kiểu trang chủ。

## Khi nào nên chọn

- Trang chủ yếu dùng để viết tài liệu（kết hợp với plugin Pages），khách truy cập đến để đọc。
- Máy chủ yếu、muốn tải ít hơn（bố cục của nó không có trang trí thừa）。
- Không thích cảm giác bầu trời sao tối。

## Khác biệt so với giao diện mặc định

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Nền sao | Có | Không |
| Trang chủ | Trang chủ mặc định của lõi（tiêu đề + nút + khối） | Thay bằng kiểu ưu tiên chữ |
| Trang xác thực | Thẻ căn giữa | Cùng kiểu lõi，cột hẹp |
| Chân trang | Bản quyền + liên kết + Powered by | Cũng ba thứ đó，mộc mạc hơn |
| Thành phần frontend | Đều cần | **Đều cần**（khu ứng dụng và trang quản trị là Vue，phần này không thể bỏ） |

**Đây không phải giao diện「không JS」**：`/dashboard`、`/settings`、`/admin` vẫn là trang đơn Vue。Thứ nó bỏ đi là trang trí màn hình đầu， không phải framework frontend。

## Cạm bẫy

- **Thay thế `home.php`**：khi quản trị viên chuyển trang chủ sang「trang Pages」hoặc「mẫu tuỳ chỉnh」trong trang quản trị，việc thay thế này sẽ không còn tác dụng。
- **Cột hẹp + bảng rộng**：các bảng lớn trong tài liệu sẽ tràn ngang，kiểu của Pages đã xử lý việc này，khi tự viết mẫu hãy chú ý `overflow-x: auto`。
- **Đừng xoá `app.php`**：có người tưởng「giao diện SSR không cần Vue」nên đã xoá nó，kết quả là `/dashboard` trả về 500 ngay lập tức。

## Mã nguồn

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr)（Apache-2.0）
