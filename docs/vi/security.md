<h1>Chính sách bảo mật</h1>

Trang này nói về «trong các thiết lập mặc định, cái nào liên quan đến bảo mật — đừng động vào». Các vấn đề ở cấp triển khai (nginx, quyền hạn, sao lưu) nằm ở [proxy ngược (reverse proxy)](integrate/reverse-proxy.nomen) và [sao lưu và phục hồi](integrate/backup-restore.nomen)

## Băm mật khẩu

Thuật toán và tham số nằm trong `config/passwords.php`, mặc định là `auto`: nếu máy chủ có Argon2id và `memory_limit` đủ chỗ (PHP mặc định cần 64 MiB) thì dùng Argon2id, còn không thì tự động chuyển sang bcrypt.

- Máy chủ ít bộ nhớ không cần đổi thẳng sang bcrypt: hạ Argon2id xuống các tham số tối thiểu của OWASP `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1` là đáng hơn. Lưu ý: điều này chỉ ảnh hưởng đến băm mới; khi xác minh băm Argon2id đã có, bộ nhớ vẫn được cấp theo `memory_cost` của chính băm đó.
- PHP biên dịch mà không có Argon2 sẽ rơi về bcrypt, trong nhật ký có dòng `[SECURITY] 密码哈希配置已降级`; sức khỏe trang web (site health) sẽ đánh dấu nó là `recommended`.
- Ở nhánh bcrypt, pepper đi qua băm trước (pre-hash) HMAC-SHA-384 nên không vướng giới hạn cắt 72 byte của bcrypt.
- Đổi thuật toán / tham số** không khiến người dùng cũ không đăng nhập được**: xác minh chạy theo đúng thuật toán của băm đó trong cơ sở dữ liệu.
- Băm cũ được ghi đè tự động khi đăng nhập thành công (`upgrade => 'on_login'`); băm cũ không có pepper cũng đi theo đường này. Đổi sang `off` thì chỉ còn chờ người dùng tự đổi mật khẩu.
- **Đừng gọi trực tiếp `password_hash` trong controller**, hãy thống nhất đi qua `Nomen\Src\Password`, nếu không khi đổi thuật toán sẽ có băm bị sót.

## Pepper

Pepper được nối vào sau văn bản rõ (Argon2id) hoặc dùng làm khóa HMAC (bcrypt), không lưu trong cơ sở dữ liệu.

- Nằm ở `APP_PEPPER` trong `.env` (hoặc `pepper` trong `installed.php`).
- **Tuyệt đối không đổi sau khi đã có người dùng**: đổi là mọi mật khẩu đều không xác minh được và không thể quay lại.
- Nếu chưa cấu hình, lúc khởi động sẽ ghi vào nhật ký `[SECURITY] APP_PEPPER 未配置`.

## CSRF

Mọi biểu mẫu POST đều kèm token, `Csrf::field()` xuất ra, `Csrf::verify()` kiểm tra.

- Hàm xử lý POST của riêng plugin phải tự gọi `Csrf::verify()`, tầng định tuyến không làm việc này.
- Các mô-đun ghi dữ liệu của API trang web cũng phải tự kiểm tra (phần lõi chỉ lo quyền đọc).
- Khi biểu mẫu trong bảng điều khiển (admin) dùng `data-admin-ajax`, token do tầng bên ngoài đảm nhiệm, nhưng** trong biểu mẫu vẫn phải có `Csrf::field()`**.

## Bảo vệ đăng nhập

| Cấu hình | Mặc định | Tác dụng |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Chỉ khi số lần thử đăng nhập của một IP trong một phút vượt giá trị này mới cần CAPTCHA |
| `login_ip_hard_limit` | 20 | Giới hạn cứng cho một IP mỗi phút, vượt quá là từ chối thẳng |
| `login_failed_method_ttl` | 900 | Nhắc nhở «cách này vừa thử không được» giữ trong bao lâu |
| `two_factor_pending_ttl` | 600 | Thời hạn hiệu lực của phiên đang chờ xác minh bước hai |

Giới hạn tính theo **IP**. Nếu phía trước có CDN thì phải truyền qua (pass-through) IP thật, nếu không cả văn phòng sẽ dùng chung một thùng giới hạn.

## Giới hạn API

| Điểm cuối (endpoint) | Giới hạn |
| --- | --- |
| `POST /oauth/token` | 30 lần / phút / IP |
| `GET /api/userinfo` | 60 lần / phút / IP |
| `GET /api/token-info` | 30 lần / phút / IP |
| `GET /api/version` | 60 lần / phút / IP |
| `GET /auth/<slug>/redirect` | 120 lần / phút / IP |

Vượt quá thì trả về 429 kèm `Retry-After`.

## Phiên (session)

| Mục | Giá trị |
| --- | --- |
| Khách chưa đăng nhập | `session_lifetime` (2 giờ) |
| Hạn trượt (sliding) sau khi đăng nhập | `login_ttl` (30 ngày, gia hạn mỗi lần truy cập) |
| Giới hạn cứng sau khi đăng nhập | `login_max_ttl` (90 ngày, tính từ lúc đăng nhập) |
| Thiết bị công cộng | cookie phiên của trình duyệt, đóng trình duyệt là hết hiệu lực |

`gc_maxlifetime` của PHP được nâng lên 90 ngày (PHP chỉ cho đặt toàn cục), nên dữ liệu phía máy chủ của phiên ẩn danh cũng giữ 90 ngày.

## Token

- token access / refresh **chỉ lưu dạng băm**, bản rõ chỉ trả về đúng lúc cấp phát.
- Mã ủy quyền 10 phút, access 1 giờ, refresh 180 ngày.
- Mỗi lần dùng refresh, token cũ lập tức hết hiệu lực (xoay vòng).
- `sub` sinh theo từng ứng dụng, giữa các ứng dụng không thể dùng chung tài khoản.

## Tiêu đề phản hồi

Đặt toàn cục trong `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS để nginx thêm thống nhất, không lặp lại trong mã. **Đừng siết CSP đến mức cấm script nội tuyến (inline)** — trong bố cục có script nội tuyến chống nhấp nháy (flash), nếu không màn hình sẽ trắng.

## Tải lên

- Ảnh đại diện 135×135, giới hạn 2MB, lưu vào `public/assets/avatars/`.
- Tài liệu minh chứng lưu vào `public/assets/recovery/`, mỗi tệp 1MB, tối đa 5 tệp.
- Tài nguyên tĩnh của plugin chỉ phục vụ các loại trong danh sách cho phép (css/js/ảnh/phông chữ/json), đường dẫn không được vượt ra ngoài `assets/`.
- **Thư mục tải lên không được thực thi PHP**: các tệp `.php` trong `public/assets/*` nên bị nginx từ chối thực thi.

## Công tắc gỡ lỗi

`APP_DEBUG` trong `.env`: khi bật, trang 500 kèm loại ngoại lệ, số dòng trong tệp và stack trace.

**Trên môi trường chạy thật luôn tắt.** Trước khi bàn giao hãy kiểm tra:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugin và skin

Plugin chạy bằng PHP với toàn quyền, template của skin cũng bị `require` trực tiếp. **Cài phần mở rộng của bên thứ ba tức là trao cho nó quyền trên mã nguồn của trang**, chỉ cài những thứ đáng tin. Các bất biến (invariant) quan trọng của phần lõi (mật khẩu, bảo vệ bước hai, duyệt phục hồi)** không làm thành hook có thể sửa kết quả**.

## Chính sách mật khẩu

Không có quy tắc phức tạp bắt buộc (độ dài, loại ký tự) — loại quy tắc này lợi ích thực tế thấp, còn khuyến khích sinh ra `Password1!`. Thứ thực sự có tác dụng:

- Argon2id (bcrypt khi máy chủ không hỗ trợ) + pepper;
- Giới hạn đăng nhập + CAPTCHA;
- Xác minh hai bước tùy chọn;
- Quy trình phục hồi tài khoản phải qua duyệt thủ công.

Muốn thêm quy tắc riêng, hãy thêm kiểm tra trong `handleRegister`; việc băm thống nhất đi qua `Nomen\Src\Password`, đừng gọi trực tiếp `password_hash` trong controller.

## Danh sách tự kiểm tra

- [ ] `APP_PEPPER` là giá trị ngẫu nhiên, đã sao lưu, chưa từng đổi
- [ ] `APP_DEBUG` tắt trên môi trường chạy thật
- [ ] CDN truyền qua IP thật (có giới hạn mới có ý nghĩa)
- [ ] Thư mục tải lên không thực thi PHP
- [ ] Plugin / skin đã cài đều là loại đáng tin
- [ ] Xác minh hai bước bật theo nhu cầu và SMTP dùng được
- [ ] Tệp sao lưu không nằm trong web root
