<h1>Open Platform: cổng nhà phát triển</h1>

Mở một lối vào tự phục vụ cho ứng dụng bên thứ ba: đăng ký nhà phát triển, tạo ứng dụng OAuth, xem ứng dụng của mình, sửa URL callback và scope. Kể cả không bật plugin này, quản trị viên vẫn tạo được ứng dụng trong mục «Ứng dụng» ở bảng điều khiển — lõi `OAuthClients` không phụ thuộc vào plugin.

## Cài đặt

Đi kèm trong gói và được bật mặc định. Không cần thì xóa nó khỏi `enabled`, `/open` sẽ biến mất ngay, còn các ứng dụng đang có vẫn cấp quyền bình thường.

## Cấu hình

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Có thể sửa ở trang «Điểm truy cập» trong bảng điều khiển.

## Các địa chỉ được mở

| Địa chỉ | Ai | Làm gì |
| --- | --- | --- |
| `GET /open` | Công khai | Trang chủ cổng, giới thiệu làm được gì |
| `GET /open/dashboard` | Đã đăng nhập | Danh sách ứng dụng của tôi |
| `GET /open/settings` | Đã đăng nhập | Hồ sơ nhà phát triển |
| `POST /open/register` | Đã đăng nhập | Đăng ký làm nhà phát triển |
| `POST /open/profile` | Đã đăng nhập | Sửa hồ sơ nhà phát triển |
| `GET/POST /open/apps/create` | Đã đăng nhập | Tạo ứng dụng mới |
| `GET /open/apps/{clientId}` | Đã đăng nhập | Chi tiết ứng dụng |
| `POST /open/apps/{clientId}/update` | Đã đăng nhập | Sửa URL callback, scope và tên |
| `POST /open/apps/{clientId}/reset-secret` | Đã đăng nhập | Đặt lại secret (cái cũ hết hiệu lực ngay) |
| `POST /open/apps/{clientId}/delete` | Đã đăng nhập | Xóa ứng dụng |

Bảng điều khiển còn có trang «Nhà phát triển» (`/admin/developers`): quản trị viên xem được toàn bộ nhà phát triển và bật/tắt bất kỳ tài khoản nào.

## Dữ liệu

| Bảng | Lưu gì |
| --- | --- |
| `developers` | Hồ sơ nhà phát triển: tài khoản sở hữu, tên, biểu tượng, hash token API, trạng thái |
| `oauth_clients` | Bản thân ứng dụng (bảng của lõi), `developer_id` trỏ về nhà phát triển |

Nhà phát triển chỉ thấy được các ứng dụng có `developer_id` là của mình. **Việc xác định quyền sở hữu này nằm trong plugin**, lõi không xử lý.

## Phân công với lõi

| Việc | Ai làm |
| --- | --- |
| Tạo / sửa / xóa ứng dụng | Plugin (bảng điều khiển cũng làm được) |
| Trang cấp quyền, phát mã, đổi token | Lõi `OAuthController` |
| Bản ghi cấp quyền của người dùng | Lõi `user_authorizations` |
| Cột «Nhà phát triển» trong danh sách ứng dụng | Plugin bổ sung qua hook `admin.apps.list` |

Vì vậy sau khi tắt plugin, các ứng dụng vẫn còn và vẫn cấp quyền được, chỉ là bản thân nhà phát triển không còn thấy giao diện quản lý nữa.

## Lưu ý

- **secret chỉ hiển thị một lần**. Sau khi đặt lại, secret cũ hết hiệu lực ngay và bên tích hợp sẽ bị ngắt — hãy nhắc người dùng trước khi đặt lại.
- **URL callback phải khớp từng ký tự**. Sửa xong trên cổng phải báo bên tích hợp sửa theo, nếu không sẽ gặp `invalid_grant`.
- **Nhà phát triển ≠ quản trị viên**. Nhà phát triển tạo được ứng dụng nhưng không vào được bảng điều khiển; quản trị viên sửa được cấu hình của bất kỳ ứng dụng nào.
- **Xóa ứng dụng không thu hồi token đã cấp**. Xóa ứng dụng rồi, access\_token người dùng đã đổi được vẫn dùng được cho đến khi hết hạn.

## Danh sách kiểm tra

- [ ] `base_path` không trùng với route khác
- [ ] Trang chủ cổng mở được
- [ ] Dùng một tài khoản thường đi trọn «đăng ký nhà phát triển → tạo ứng dụng → lấy secret»
- [ ] Trang cấp quyền của ứng dụng mới xác nhận bình thường
