<h1>Nền tảng mở</h1>

Một lối vào tự phục vụ cho ứng dụng của bên thứ ba: nhà phát triển đăng ký, tạo ứng dụng OAuth, đổi địa chỉ callback và phạm vi. **Có thể tạo ứng dụng trong trang quản trị ngay cả khi chưa cài đặt nó**;  `OAuthClients` của lõi không phụ thuộc vào trình cắm.

## Bật ở đâu

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Có thể đổi từ trang «Điểm kết nối» trong trang quản trị. Địa chỉ mặc định `/open`.

## Nhà phát triển làm được gì

| Địa chỉ | Chức năng |
| --- | --- |
| `/open` | Trang chủ của cổng thông tin |
| `/open/dashboard` | Ứng dụng của tôi |
| `/open/apps/create` | Tạo ứng dụng mới |
| `/open/apps/{clientId}` | Chi tiết, đổi cấu hình, đặt lại secret, xóa |
| `/open/settings` | Hồ sơ nhà phát triển |

Quản trị viên thấy mọi ứng dụng trong trang «Ứng dụng» của trang quản trị và có thể bật/tắt tài khoản nhà phát triển trong trang «Nhà phát triển».

## Sau khi vô hiệu hóa

Ứng dụng vẫn còn và vẫn ủy quyền được; chỉ là nhà phát triển không còn thấy giao diện quản lý. Luồng ủy quyền và token của lõi hoàn toàn không bị ảnh hưởng.

## Chi tiết

Bảng dữ liệu, danh sách route, bẫy: xem [Trình cắm chính thức / Open Platform](plugins/open-platform.nomen). Bên kết nối dùng các ứng dụng này để lấy danh tính như thế nào: xem [OpenID Connect](oidc.nomen).
