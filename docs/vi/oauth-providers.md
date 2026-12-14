<h1>Đăng nhập qua bên thứ ba</h1>

Người dùng có thể đăng nhập bằng GitHub, Google, Microsoft, CaelLabID hoặc bất kỳ nhà cung cấp nào tương thích với OAuth2 / OIDC. Nhà cung cấp được lưu trong cơ sở dữ liệu `identity_providers`; `config/identity-providers.php` chỉ là "cấu hình mặc định khi tạo mới".

## Tạo mới một nhà cung cấp

Quản trị → "Phương thức đăng nhập" → Thêm mới:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

Ý nghĩa các trường: xem [kết nối nhà cung cấp danh tính bên ngoài](integrate/oauth-provider.nomen).

**URL callback là cố định**: `https://你的站点/auth/<slug>/callback`; URL này hiển thị theo thời gian thực trong biểu mẫu quản trị kèm nút sao chép. Khi điền vào trang quản trị của nhà cung cấp, phải khớp từng byte một.

## Chi tiết giao thức

- Luồng mã ủy quyền; `state` chống CSRF, **PKCE S256** (bật nếu nhà cung cấp hỗ trợ).
- Giới hạn tần suất theo IP của bên yêu cầu: `/auth/<slug>/redirect` 120 lần mỗi phút.
- `type` nhận giá trị `oauth2` hoặc `oidc`; với `oidc` sẽ lấy endpoint từ tài liệu discovery (nếu nhà cung cấp có).
- `token_auth` nhận giá trị `post` hoặc `basic`, quyết định đặt thông tin xác thực ở đâu khi đổi token.

## Quy tắc liên kết tài khoản

| Trường hợp | Hành vi |
| --- | --- |
| Nhà cung cấp trả về email **đã xác minh** và trang đã có tài khoản cùng email đó | Tự động liên kết với tài khoản đó |
| Email chưa xác minh / không cung cấp email | Tạo tài khoản mới (nếu trùng tên người dùng thì tự động thêm hậu tố) |
| Cùng một tài khoản ngoài đăng nhập lại | Dùng liên kết đã có |

**Để trống `email_verified_field` nghĩa là tin tưởng email do nhà cung cấp trả về**. Đây là một đánh đổi về bảo mật: khi để trống, email chưa xác minh vẫn có thể được gộp vào tài khoản đã có, có thể bị mạo danh. Nếu nhà cung cấp cung cấp cờ xác minh thì nhất định phải điền.

## Cấu hình mặc định

| Định danh | Loại | scope mặc định | Ghi chú |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | Email trong thông tin người dùng có thể trống; khi đó sẽ truy vấn thêm `/user/emails` |
| `google` | oidc | `openid profile email` | Kiểm tra `email_verified` |
| `microsoft` | oidc | `openid profile email` | Dùng `sub` làm ID, không phải `id` |
| `caellabid` | oidc | `openid profile` | `avatar` là đường dẫn tương đối trong trang; scope email không bật theo mặc định |

## Quan hệ với công tắc tổng của phương thức đăng nhập

- "Đăng nhập qua bên thứ ba" trên trang "Phương thức đăng nhập" là **công tắc tổng**; khi tắt, tất cả `/auth/*` trả về 404.
- "Bật" của từng nhà cung cấp chỉ kiểm soát việc hiển thị nút và có thể bắt đầu ủy quyền hay không.
- Khi công tắc tổng tắt, kiểm tra khả dụng không tính bên thứ ba là phương thức khả dụng.

## Xử lý sự cố

| Hiện tượng | Nguyên nhân |
| --- | --- |
| 400 `invalid_client` | client\_id / secret sai, hoặc điền sai `token_auth` |
| Trang callback trả về 500 | Ánh xạ trường sai hoặc đổi token thất bại; xem log |
| Sau khi đăng nhập không gộp vào tài khoản đã có | Email của nhà cung cấp chưa xác minh |
| Nút không hiển thị | Nhà cung cấp chưa bật, hoặc công tắc tổng đang tắt |
| Cứ quay về trang đăng nhập | `state` không khớp (cookie bị xóa? khác miền?) |

## Danh sách kiểm tra

- [ ] Điền URL callback vào trang quản trị của nhà cung cấp từng byte một
- [ ] `subject_field` là trường ổn định
- [ ] Đã điền `email_verified_field` (nếu nhà cung cấp cung cấp)
- [ ] Đã yêu cầu email trong scope
- [ ] Đã đăng nhập đầy đủ một lần bằng tài khoản mới
