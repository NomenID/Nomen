<h1>Plugin</h1>

Plugin là một thư mục `plugins/<slug>/` cộng với một tệp `plugin.json`. Cài plugin không sửa mã lõi: đưa thư mục vào `plugins/` và ghi tên vào `enabled` trong `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Ba trạng thái

| Trạng thái | Ý nghĩa |
| --- | --- |
| Đã bật | Tải bình thường |
| Chưa bật | Có trong `plugins/` nhưng không có trong `enabled` |
| Đã bật nhưng tải thất bại | Có trong `enabled` nhưng bị bỏ qua; dòng phía trên ghi lý do (không đạt phiên bản / thiếu PHP extension / class không gọi được) |

Tải thất bại **không làm trang web báo lỗi**, chỉ ghi một dòng vào `error_log`. Nếu plugin "đột nhiên không phản hồi", hãy xem trạng thái này trước.

## Kèm theo gói và độc lập

- Sáu plugin đi kèm: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` và `api-code` mặc định tắt sau khi cài).
- Không đi kèm: `quick-central-login`, `site-notice` — tự clone.
- Mỗi plugin là một kho riêng, Apache-2.0, không liên quan đến nhịp phát hành phiên bản của lõi.

Danh sách xem tại [Plugin chính thức](plugins/index.nomen).

## Lõi giữ tính phổ dụng

Lõi Nomen chỉ chứa những gì mọi trang web đều dùng. Quy trình, trang, cách đăng nhập và thành phần xác minh riêng của một trang web nên làm thành plugin, thay vì sửa lõi — nếu không trang đó phải duy trì một fork mỗi lần nâng cấp. Trang web của bên thứ nhất cũng theo quy tắc này: lõi là dependency thượng nguồn, phần tùy biến của trang nằm trong `plugins/`. Điểm mở rộng frontend của các trang đăng nhập / đăng ký / xác minh hai bước xem tại [Slot frontend](plugin-dev/ui-slots.nomen).

## Tệp cấu hình để ở đâu

Cấu hình plugin nằm trong `config/plugins/<slug>.json`, không nằm trong thư mục plugin. Nâng cấp plugin không ghi đè cài đặt của quản trị viên trang web.

```json
{"base_path": "/w"}
```

Khi đọc, cấu hình được gộp với giá trị mặc định; nếu tệp không tồn tại thì dùng giá trị mặc định. Khi đổi đường dẫn "điểm gắn kết" trong trang quản trị, tệp được ghi chính là tệp này.

## Tự viết

Bắt đầu từ khung mẫu: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Chủ đề | Tài liệu |
| --- | --- |
| Thư mục, manifest, thay đổi đầu tiên | [Viết một plugin](plugin-dev/index.nomen) |
| Từng trường của manifest | [Các trường manifest](plugin-dev/manifest.nomen) |
| Hook | [Hook](plugin-dev/hooks.nomen) |
| Trang và route | [Trang và route](plugin-dev/pages-and-routes.nomen) |
| Trang quản trị | [Trang quản trị](plugin-dev/admin-pages.nomen) |
| Mẫu và tài nguyên | [Mẫu và tài nguyên](plugin-dev/templates-and-assets.nomen) |
| Tạo bảng và lệnh | [Migration và lệnh](plugin-dev/migrations.nomen) |
| API trang web | [API trang web](plugin-dev/api.nomen) |
| Đa ngôn ngữ | [Đa ngôn ngữ](plugin-dev/i18n.nomen) |
| Phát hành | [Xuất bản plugin](plugin-dev/release.nomen) |

Danh sách đầy đủ các hook nằm trong [Tài liệu tham khảo hook](hooks/index.nomen) (tài liệu đó được sinh tự động; nếu xóa hook trong mã mà tài liệu không cập nhật theo, CI sẽ báo lỗi).

## Những điều không nên làm

- **Đừng ALTER bảng của lõi**. Cấu trúc bảng của lõi không phải API plugin; nó sẽ thay đổi khi nâng cấp.
- **Đừng nhét `vendor/` vào thư mục plugin**. Cài dependency vào thư mục gốc dự án.
- **Đừng ghi khóa hoặc token vào nhật ký hoạt động hoặc nội dung thông báo**.
- **Plugin chạy bằng PHP toàn quyền**. Chỉ cài những plugin đáng tin cậy.
