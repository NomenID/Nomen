<h1>OpenID Connect</h1>

Nomen cung cấp cả OAuth 2.0 và OpenID Connect. Bên tích hợp nhận được «người dùng này là ai», không liên quan đến bất kỳ dữ liệu nào khác của trang web:

- Chỉ cần danh tính và sẵn sàng tự gọi `/api/userinfo`: dùng luồng mã ủy quyền OAuth 2.0.
- Trình khách OIDC tiêu chuẩn: đọc tài liệu discovery và lấy danh tính trực tiếp từ `id_token`, không cần gọi lại giao diện.

**Không cần công tắc**: luôn khả dụng khi PHP có extension openssl; nếu không có openssl chỉ cung cấp OAuth thông thường và không phát hành `id_token`.

## Tạo ứng dụng trước

Tạo trong mục «Ứng dụng» của bảng quản trị, hoặc trên nền tảng mở (khi cài `open-platform`) để nhà phát triển tự tạo. Hai thứ cần điền:

| Trường | Mô tả |
| --- | --- |
| Địa chỉ callback | Mã ủy quyền được gửi đến đâu. **Phải khớp từng byte**, thêm một dấu gạch chéo cũng không được |
| scope | Tích chọn các scope được phép yêu cầu |

Sau khi tạo xong bạn nhận được `client_id` và `client_secret`. **secret chỉ hiển thị một lần**; nếu mất chỉ có thể đặt lại. Ứng dụng cần PKCE có thể tích chọn «Bắt buộc PKCE» trên ứng dụng (`oauth_clients.pkce_required`).

CaelLabID là một trong những phiên bản đó, nền tảng mở của nó tại [https://id.caellab.com/open](https://id.caellab.com/open); các phiên bản Nomen khác thay tên miền trong ví dụ bằng tên miền của mình.

## Scope và rủi ro

Trang ủy quyền được sắp xếp theo mức rủi ro: scope rủi ro thấp được tích mặc định, mức trung bình và cao thì không và người dùng phải tự tích; nếu tích mức trung bình hoặc cao, sẽ hiện thêm một xác nhận trước khi gửi.

| scope | Rủi ro | Cấp gì |
| --- | --- | --- |
| `openid` | thấp | Luôn được cấp, chỉ `sub` |
| `profile` | thấp | Tên người dùng, tên hiển thị, ảnh đại diện |
| `email` | trung bình | Email đã xác minh |
| `gender` | trung bình | Giới tính |
| `birthdate` | trung bình | Ngày sinh, `YYYY-MM-DD` |
| `country` | trung bình | Quốc gia / khu vực (`ISO 3166-1 alpha-2`) |
| `bot.keys` | cao | Cấp khóa Bot thay mặt người dùng; khóa có thể ghi thay mặt người dùng |

Các mức được đổi trong `scope_risks` của `config/app.php` và chỉ chấp nhận `low` / `medium` / `high`; scope do plugin thêm vào nếu không khai báo rủi ro sẽ tính là `high`. Nếu sau khi đổi mà danh sách scope trong tài liệu discovery không theo kịp, thì thiếu sót nằm ở đây.

Trên trang web cài `quick-central-login`, ứng dụng bên thứ nhất bỏ qua hoàn toàn bước xác nhận — điều đó được thiết kế theo nguyên tắc «ứng dụng này thuộc về chính trang web»; gợi ý duy nhất còn lại cho người dùng là `spicallogin` trong callback.

## Điểm cuối

| Địa chỉ | Mục đích |
| --- | --- |
| `/.well-known/openid-configuration` | Tài liệu discovery: điểm cuối, scope, thuật toán ký; trình khách tiêu chuẩn thường chỉ đọc cái này |
| `/oidc/jwks.json` | Khóa công khai ký `id_token` (RS256), kèm `kid` |
| `/oauth/authorize` | Trang ủy quyền (dùng chung cho OAuth và OIDC) |
| `/oauth/token` | Đổi mã ủy quyền lấy token, làm mới token |
| `/api/userinfo` | Đọc thông tin người dùng (Bearer) |
| `/api/token-info` | Kiểm tra token có hợp lệ không |
| `/oauth/revoke` | Thu hồi token |

`issuer` trong tài liệu discovery lấy từ `base_url`; bên tích hợp xác thực `iss` dựa trên giá trị đó.

**nginx phải cho phép `/.well-known/` đi qua**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Triệu chứng khi thiếu: «tài liệu discovery trả 404, các điểm cuối khác bình thường» — rất dễ bị chẩn đoán nhầm là chưa triển khai OIDC.

## Luồng mã ủy quyền

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Sau khi người dùng xác nhận, sẽ được chuyển hướng trở lại:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **Phải xác thực `state`**, nếu không sẽ là CSRF.
- **`spicallogin` chỉ là dấu hiệu «đăng nhập nhanh»**; đừng so sánh giá trị (khác nhau giữa các trang web), thấy thì coi là gợi ý.
- `code` có hiệu lực **10 phút** và bị vô hiệu ngay sau một lần dùng.

Đổi lấy token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

Cũng có thể đặt `client_id` / `client_secret` trong biểu mẫu; cả hai cách đều được hỗ trợ. Phản hồi:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Token

| Loại | Thời hạn |
| --- | --- |
| Mã ủy quyền | 10 phút |
| access\_token | 1 giờ |
| refresh\_token | 180 ngày; **một lần làm mới khiến mã cũ vô hiệu ngay lập tức** |

Token chỉ được lưu dưới dạng hash; sau khi phát hành, ngay cả trang web cũng không lấy lại được văn bản gốc. Thu hồi dùng `POST /oauth/revoke` (`token` + tùy chọn `token_type_hint=access_token|refresh_token`), luôn trả về 200. Xác thực máy khách: `client_id` + `client_secret` (máy khách bí mật) hoặc chỉ `client_id` (máy khách công khai), hoặc dùng Basic.

Khi làm mới, thời hạn của `refresh_token` mới được tính lại từ 180 ngày.

## id\_token

`id_token` là JWT được ký bằng RS256, `kid` của nó tương ứng với JWKS.

| claim | Khi nào có | Mô tả |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | luôn có | `aud` là client\_id; `exp` theo `access_token_ttl` |
| `nonce` | khi yêu cầu ủy quyền có `nonce` | Ghi lại nguyên vẹn; trình khách tự so sánh |
| `preferred_username` / `name` / `picture` | khi scope chứa `profile` | `picture` là địa chỉ tuyệt đối |
| `email` / `email_verified` | khi scope chứa `email` |  |
| `gender` | khi scope chứa `gender` | Giá trị do `config/genders.php` quyết định |
| `birthdate` | khi scope chứa `birthdate` | `YYYY-MM-DD`; không điền thì claim này không xuất hiện |
| `country` | khi scope chứa `country` | `ISO 3166-1 alpha-2` |

**`sub` có phạm vi theo ứng dụng**: cùng một người nhận được `sub` khác nhau ở các ứng dụng khác nhau, và đó là giá trị mà `/api/userinfo` trả về. Muốn liên kết giữa các ứng dụng phải dùng cách khác.

Khi làm mới token, `id_token` cũng được phát hành lại, nhưng `nonce` không được ghi lại nữa (tiêu chuẩn chỉ yêu cầu ở bước mã ủy quyền).

## Khóa ký

Tạo RSA 2048 ở lần dùng đầu tiên và lưu trong `data/oidc-key.json` (0600, không vào repo, không vào gói phát hành).

- **Xóa tệp này tương đương với đổi khóa**: bên tích hợp đã cache JWKS phải lấy lại, và mọi id\_token đã phát hành đều không qua được xác thực.
- Dùng chung khóa giữa nhiều máy cần chia sẻ `data/`.
- Không có openssl, `jwks.json` trả về danh sách trống và `/oauth/token` không phát hành `id_token`; phần còn lại hoạt động bình thường.

## Xác thực id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Đừng chỉ đọc payload mà không xác minh chữ ký**: `id_token` là JWT, payload là base64 — ai cũng có thể sửa được.

## Thông tin người dùng

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Các trường được cấp theo scope: `openid` cấp `sub`; `profile` cấp `username` / `display_name` / `avatar`; `email` cấp `email` / `email_verified`; `gender` cấp `gender`; `birthdate` cấp `birthdate` (`YYYY-MM-DD`). Khi hai trường cuối không được điền, trả về `null` và bên tích hợp có thể xóa giá trị cũ dựa trên đó. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` có thể là đường dẫn tương đối trong trang web**; trước khi dùng hãy thêm địa chỉ trang web vào phía trước.
- **`sub` có phạm vi theo ứng dụng**; đừng dùng nó để nhận diện cùng một người giữa các ứng dụng.

|  | id\_token | userinfo |
| --- | --- | --- |
| Hình thức | Token ký dùng một lần | Phải gọi bằng Bearer mỗi lần |
| `picture` | Địa chỉ tuyệt đối | `avatar` là đường dẫn tương đối trong trang web |
| Tùy chỉnh claim | Hook `oidc.claims` | Hook `userinfo.claims` |

Hai hook không liên quan với nhau: `oidc.claims` chỉ ảnh hưởng đến id\_token.

## Giới hạn tần suất

| Điểm cuối | Giới hạn (theo IP yêu cầu) |
| --- | --- |
| `/oauth/token` | 30 lần / phút |
| `/api/userinfo` | 60 lần / phút |
| `/api/token-info` | 30 lần / phút |

Vượt giới hạn sẽ trả 429, header phản hồi có `Retry-After`. **Với lệnh gọi giữa máy chủ, đừng đổi token cho từng người dùng**; cache access\_token cho đến khi hết hạn.

## Lỗi

Định dạng thống nhất:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Nguyên nhân thường gặp |
| --- | --- |
| `invalid_client` | client\_id / secret sai, hoặc cách xác thực không đúng |
| `invalid_grant` | Mã hết hạn, đã dùng, hoặc redirect\_uri không khớp |
| `invalid_request` | Thiếu tham số, hoặc `response_type` sai |
| `invalid_scope` | Yêu cầu scope chưa được tích chọn |
| `rate_limited` | Bị chạm giới hạn tần suất |

`redirect_uri` không khớp là trường hợp thường gặp nhất. Khi gỡ lỗi, in cả hai địa chỉ và so sánh từng ký tự, chú ý gạch chéo cuối, http/https và số cổng.

## Kiểm thử

Không cần tài khoản thật vẫn kiểm tra được phần lớn:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Nếu cấu trúc đúng và `kid` khớp với khóa công khai, chuỗi ký hoạt động. Đăng nhập thật vẫn cần người dùng phê duyệt ủy quyền (có thể kèm xác minh hai bước).

## Bẫy

- **Proxy ngược chỉ cho phép `/oauth/*` đi qua**: tài liệu discovery trả 404.
- **Cloudflare đã cache `/.well-known/*`**: sau khi xoay khóa, bên tích hợp vẫn nhận bản cũ. Hãy đặt cache ngắn cho đường dẫn này.
- **`iss` và `base_url` không khớp**: đổi tên miền nhưng không đổi `base_url`, nên xác thực `iss` của mọi bên tích hợp đều thất bại.
- **Quyền của tệp khóa riêng**: `data/oidc-key.json` phải là 0600 và chủ sở hữu là `www`.
- **Thừa một dấu gạch chéo trong `redirect_uri`**: đổi mã ủy quyền lấy token sẽ lập tức báo `invalid_grant`.

## Danh sách kiểm tra

- [ ] Tài liệu discovery trả 200 và `issuer` là địa chỉ đúng
- [ ] `jwks.json` có `kid`
- [ ] nginx cho phép `/.well-known/` đi qua
- [ ] `data/oidc-key.json` có trong bản sao lưu
- [ ] Đã xác thực `state`
- [ ] Đã xác minh chữ ký và xác thực `iss` / `aud` / `exp` / `nonce`
- [ ] Dùng `sub` làm khóa chính của người dùng, không phải email
- [ ] Lưu `refresh_token` và xử lý «bản cũ bị vô hiệu»
- [ ] Token được cache đến khi hết hạn, không đổi ở mỗi yêu cầu
