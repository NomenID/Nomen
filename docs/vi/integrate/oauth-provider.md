<h1>Kết nối nhà cung cấp danh tính bên ngoài</h1>

Ngoài GitHub / Google / Microsoft / CaelLabID có sẵn, bạn có thể kết nối bất kỳ nhà cung cấp OAuth2 tiêu chuẩn nào. Cấu hình được thay đổi trong phần「Phương thức đăng nhập」trên trang quản trị, không viết vào mã nguồn.

## Tạo trong trang quản trị

Trang quản trị →「Phương thức đăng nhập」→ Tạo nhà cung cấp mới. Các trường:

| Trường | Mô tả |
| --- | --- |
| slug | Được dùng trong URL. `/auth/<slug>/redirect` |
| Tên | Văn bản trên nút; viết cụm từ gốc tiếng Anh (nó sẽ đi qua `t()`) |
| Loại | Hiện chỉ có `oauth2` |
| URL ủy quyền | Nơi trình duyệt được chuyển hướng đến |
| URL token | Nơi trao đổi token |
| URL thông tin người dùng | Nơi lấy hồ sơ (profile) |
| URL danh sách email | Tùy chọn; dùng khi lấy nhiều email |
| scopes | Phân cách bằng khoảng trắng, ví dụ `read:user user:email` |
| Ánh xạ trường | Khóa nào trong JSON của bên kia là ID duy nhất / email / tên hiển thị / hình đại diện |
| Phương thức xác thực token | `post` (mặc định) hoặc `basic` |

**URL callback có định dạng cố định trong site**; nó được hiển thị theo thời gian thực trên trang quản trị, kèm nút sao chép:

```
https://trang-cua-ban/auth/<slug>/callback
```

Nhập URL này vào trang quản trị của ứng dụng bên kia. Nó phải khớp **từng byte một**, bao gồm cả http/https và dấu gạch chéo ở cuối.

## Preset

URL và ánh xạ trường của bốn nhà cung cấp được cấu hình sẵn (preset) trong `config/identity-providers.php` và sẽ tự động điền khi bạn tạo mới trong trang quản trị. Sửa tệp này chỉ ảnh hưởng đến giá trị khởi tạo **khi tạo mới**; những gì đã tạo trong trang quản trị sẽ theo cơ sở dữ liệu.

| Preset | Ghi chú ánh xạ trường |
| --- | --- |
| GitHub | `subject_field: id`; email phải được lấy riêng qua `emails_url` |
| Google | Có `email_verified` |
| Microsoft | Dùng `sub` làm ID, không phải `id` |
| CaelLabID | `avatar` là đường dẫn tương đối trong site, cần thêm tiền tố |

## Ý nghĩa thực tế của ánh xạ trường

JSON mà bên kia trả về trông như thế này (ví dụ):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

Ánh xạ trường điền như sau:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` là **ID duy nhất** và phải ổn định, không thay đổi. Dùng email làm ID là sai—email có thể thay đổi.
- Để trống `email_verified_field` nghĩa là **tin tưởng email mà bên kia trả về**. Nếu bên kia có cờ xác minh (ví dụ `email_verified: true`) thì hãy điền vào; nếu không, email chưa xác minh cũng có thể tự động gộp vào tài khoản hiện có, tức là mở đường cho kẻ mạo danh.
- Nếu trường là **đường dẫn chấm** (dotted path) thì sẽ đọc theo kiểu lồng nhau (như `user.email`); xem gợi ý trên trang quản trị.

## Chỉ gộp email đã xác minh

Khi email của bên kết nối đã được**xác minh** và trùng với email đã xác minh của một tài khoản trong site, nó sẽ được gộp vào tài khoản đó; nếu không sẽ tạo tài khoản mới.

Quy tắc này quyết định xem「có thể dùng email làm danh tính xuyên site hay không」:

- Đã xác minh → là cùng một người, gộp.
- Chưa xác minh → có thể do người khác đăng ký; tạo tài khoản riêng, không gộp.

## Hủy liên kết và xung đột

Người dùng có thể hủy liên kết danh tính bên thứ ba trong「Cài đặt」. Sau khi hủy liên kết, tài khoản vẫn còn; chỉ là không thể đăng nhập qua lối vào đó nữa.

Một tài khoản có thể liên kết với nhiều nhà cung cấp. Nếu hai danh tính trỏ đến cùng một email nhưng một trong hai chưa từng được xác minh, mỗi danh tính sẽ có tài khoản riêng—đây là hành vi được mong đợi.

## Bẫy khi dùng nhà cung cấp tùy chỉnh

- **PKCE**: nếu bên kia yêu cầu PKCE (`S256`), hãy đánh dấu khi tạo trong trang quản trị; Nomen tự tạo và xác minh verifier.
- **Phương thức xác thực token**: GitHub dùng `post`; một số dịch vụ chỉ chấp nhận `Authorization: Basic`. Nếu điền sai, triệu chứng là `invalid_client`.
- **Dấu phân cách scope**: hầu hết là khoảng trắng. Một số ít dịch vụ yêu cầu dấu phẩy; loại đó phải đổi sang triển khai tùy chỉnh.
- **URL thông tin người dùng cần token**: Nomen tự động kèm theo `Authorization: Bearer <token>`.
- **Dữ liệu trả về không phải JSON**: một số dịch vụ trả về dạng biểu mẫu hoặc cần header `Accept` cụ thể; loại đó phải viết bộ chuyển đổi (adapter) riêng.

## Xử lý sự cố

Khi luồng đăng nhập bị kẹt, trước tiên hãy xem trình duyệt dừng ở tên miền nào:

| Dừng ở đâu | Ý nghĩa |
| --- | --- |
| Tên miền của bên kia | Chuyện phía bên kia: tài khoản chưa đăng nhập, ứng dụng chưa được ủy quyền, URL callback chưa được đăng ký |
| `/auth/<slug>/callback` của site bạn nhưng lỗi 500 | Ánh xạ trường hoặc trao đổi token sai; xem nhật ký lỗi |
| Quay lại `/login` của site bạn, đăng nhập không thành công | `state` trong callback không khớp, hoặc logic tạo người dùng từ chối (email bị chính sách chặn) |

Nhật ký sẽ có mã trạng thái và nội dung lỗi mà bên kia trả về; **không bao gồm token**.

## Danh sách kiểm tra

- [ ] URL callback đã được nhập từng byte một vào trang quản trị của bên kia
- [ ] `subject_field` dùng trường ổn định, không thay đổi
- [ ] `email_verified_field` đã điền (nếu bên kia cung cấp)
- [ ] scopes yêu cầu email (nếu không sẽ không lấy được email)
- [ ] Nhà cung cấp này đang ở trạng thái bật trong trang quản trị
- [ ] Đăng nhập một lần qua bên kia bằng tài khoản mới và xác nhận cả việc tạo tài khoản lẫn đăng nhập đều hoạt động
