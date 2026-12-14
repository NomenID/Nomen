<h1>Plugin chính thức</h1>

Sáu plugin đi kèm gói phát hành: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` và `api-code`. Hai plugin còn lại (`quick-central-login` và `site-notice`) không có trong gói; hãy tự cài khi cần.

Mỗi plugin là **một kho lưu trữ riêng, Apache-2.0**, theo nhịp phát hành riêng độc lập với lõi. Cách bật đều giống nhau cho tất cả: đặt thư mục vào `plugins/` và thêm tên vào `enabled` trong `config/plugins.php`.

| Plugin | Bật mặc định | Chức năng | Yêu cầu thêm |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Có | Tài liệu trong trang: viết trang Markdown bên trong trang | Không |
| [open-platform](open-platform.nomen) | Có | Cổng nhà phát triển: cho người khác tự tạo ứng dụng OAuth | Không |
| [geoip](geoip.nomen) | Có | Tra cứu quốc gia / vị trí theo IP | **Bạn phải tự cài geoip2 và mmdb** |
| [totp-qr](totp-qr.nomen) | Có | Vẽ mã QR xác minh hai bước trong trình duyệt | Không |
| [search](search.nomen) | **Không** | Tìm kiếm trong trang | Công cụ ngoài tùy chọn |
| [api-code](../api-code.nomen) | **Không** | Gắn định danh + đăng nhập bằng mã qua HTTP endpoint | Một HTTP endpoint có thể gửi mã |
| [quick-central-login](quick-central-login.nomen) | Không có trong gói | Đăng nhập không cần xác nhận cho ứng dụng bên thứ nhất | Lõi ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Không có trong gói | Thanh thông báo trên trang đăng nhập | Lõi ≥ 1.5.0 |

## Cài một plugin không có trong gói

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Sau đó thêm vào `enabled` và chạy:

```bash
php bin/nomen plugins list      # xác nhận nó «được bật», không phải «bật nhưng tải thất bại»
```

## Ba bước gỡ rối chung

1. `php bin/nomen plugins list` — đã tải chưa và điều kiện nào bỏ qua nó (phiên bản / extension PHP).
1. Xem `error_log`; tải plugin thất bại sẽ ghi một dòng kèm lý do.
1. Xem các trang của plugin: đường dẫn `mounts` và slug `specialPages` trong manifest của nó.

Lý do bị bỏ qua phổ biến nhất là `requires.Nomen` không được đáp ứng. Nếu plugin nào đó đột nhiên «không phản hồi» sau khi nâng cấp lõi, hãy kiểm tra điều này trước.
