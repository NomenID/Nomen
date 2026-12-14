# Hook: OAuth và OIDC

> Trang này được tạo bởi `code-scripts/docgen.php`; sau khi sửa mã chỉ cần tạo lại; sửa tay sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã

## Các hook trong nhóm này

| Hook | Loại | Tham số | Thời điểm |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Sau khi mã ủy quyền được cấp; `silent` nghĩa là lần này không qua trang xác nhận (đã được ủy quyền, `prompt=none` hoặc plugin duyệt đường nhanh) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Giai đoạn xét duyệt yêu cầu ủy quyền; trả về chuỗi không rỗng = yêu cầu đó được cấp mã ngay mà không cần xác nhận, callback kèm `spicallogin=<返回值>` (trả về `null` sẽ đi theo quy trình xác nhận thông thường). Ứng dụng đã được ủy quyền được chuyển hướng thẳng; ứng dụng chưa được ủy quyền đi qua trang trung gian (hoạt ảnh dấu tích + tự động gửi). Đây là hook chiến lược sản phẩm; có bỏ qua xác nhận hay không do plugin tự quyết |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Kích hoạt khi plugin duyệt đăng nhập nhanh nhưng ứng dụng chưa được ủy quyền và cần hiển thị trang trung gian; trả về đường dẫn nội bộ (bắt đầu bằng /) làm liên kết tới «nơi tắt đăng nhập nhanh», trả về chuỗi rỗng thì không hiển thị liên kết (chỉ chấp nhận đường dẫn nội bộ; địa chỉ bên ngoài bị bỏ qua) |
| `oauth.scopes` | filter | scopes | Khi đọc bảng OAuth scope có thể cấp (trang ủy quyền, đăng ký ứng dụng, tài liệu khám phá OIDC); plugin thêm mục của riêng mình theo dạng «scope => mô tả», dữ liệu tương ứng phải tự thêm vào `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Sau khi access token được cấp (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Sau khi endpoint thu hồi xử lý xong |
| `oidc.claims` | filter | claims, user, scopes | Sau khi claims của id_token được lắp ráp xong; `/api/userinfo` không đi qua hook này |
| `userinfo.claims` | filter | claims, user, scopes | Sau khi `/api/userinfo` lắp ráp xong claims |

## Điểm kích hoạt

### oauth.authorize.approved

- Loại: run
- Tham số: userId, clientId, scope, silent
- Thời điểm: Sau khi mã ủy quyền được cấp; `silent` nghĩa là lần này không qua trang xác nhận (đã được ủy quyền, `prompt=none` hoặc plugin duyệt đường nhanh)
- Điểm kích hoạt:
  - `controllers/OAuthController.php` (run, 2 nơi)

### oauth.authorize.quick

- Loại: filter
- Tham số: null, userId, client, scopes
- Thời điểm: Giai đoạn xét duyệt yêu cầu ủy quyền; trả về chuỗi không rỗng = yêu cầu đó được cấp mã ngay mà không cần xác nhận, callback kèm `spicallogin=<返回值>` (trả về `null` sẽ đi theo quy trình xác nhận thông thường). Ứng dụng đã được ủy quyền được chuyển hướng thẳng; ứng dụng chưa được ủy quyền đi qua trang trung gian (hoạt ảnh dấu tích + tự động gửi). Đây là hook chiến lược sản phẩm; có bỏ qua xác nhận hay không do plugin tự quyết
- Điểm kích hoạt:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Loại: filter
- Tham số: '', userId, client
- Thời điểm: Kích hoạt khi plugin duyệt đăng nhập nhanh nhưng ứng dụng chưa được ủy quyền và cần hiển thị trang trung gian; trả về đường dẫn nội bộ (bắt đầu bằng /) làm liên kết tới «nơi tắt đăng nhập nhanh», trả về chuỗi rỗng thì không hiển thị liên kết (chỉ chấp nhận đường dẫn nội bộ; địa chỉ bên ngoài bị bỏ qua)
- Điểm kích hoạt:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Loại: filter
- Tham số: scopes
- Thời điểm: Khi đọc bảng OAuth scope có thể cấp (trang ủy quyền, đăng ký ứng dụng, tài liệu khám phá OIDC); plugin thêm mục của riêng mình theo dạng «scope => mô tả», dữ liệu tương ứng phải tự thêm vào `userinfo.claims` / `oidc.claims`
- Điểm kích hoạt:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Loại: run
- Tham số: userId, clientId, scopes, grantType
- Thời điểm: Sau khi access token được cấp (`authorization_code` / `refresh_token`)
- Điểm kích hoạt:
  - `controllers/OAuthController.php` (run, 2 nơi)

### oauth.token.revoked

- Loại: run
- Tham số: tokenTypeHint
- Thời điểm: Sau khi endpoint thu hồi xử lý xong
- Điểm kích hoạt:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Loại: filter
- Tham số: claims, user, scopes
- Thời điểm: Sau khi claims của id_token được lắp ráp xong; `/api/userinfo` không đi qua hook này
- Điểm kích hoạt:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Loại: filter
- Tham số: claims, user, scopes
- Thời điểm: Sau khi `/api/userinfo` lắp ráp xong claims
- Điểm kích hoạt:
  - `controllers/ApiController.php` (filter)
