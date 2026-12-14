# config/app.php

> Trang này do `code-scripts/docgen.php` tạo ra; sau khi sửa mã chỉ cần tạo lại — sửa tay sẽ bị ghi đè.
>
> Nguồn: `config/app.php`

Cấu hình chính của framework: số phiên bản, tham số bảo mật, thời hạn phiên, ngưỡng giới hạn tốc độ, công tắc tính năng tùy chọn, kết nối cơ sở dữ liệu và Redis. Hầu hết các khóa có thể bị ghi đè qua `.env` hoặc `config/installed.php` do trình cài đặt tạo ra; «giá trị mặc định» trong bảng là giá trị dự phòng dùng khi cả hai đều không được đặt.

Tổng cộng 59 mục.

## Basics

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `name` | — | ← brand.name | Lấy từ `name` trong `config/brand.php` |
| `version` | — | 1.17.3 | Số phiên bản; nơi duy nhất trong toàn bộ kho. Đổi ở đây khi phát hành; script đóng gói lấy tên gói từ nó |
| `base_url` | — | ← brand.base_url | Lấy từ `base_url` trong `config/brand.php` |

## Security

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | CẢNH BÁO: pepper là một phần của mọi hàm băm mật khẩu. Sau khi đưa vào vận hành không được đổi nữa; đổi nó làm mọi mật khẩu hiện có không thể xác minh, không thể khôi phục. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Hiện chưa dùng; giữ cho tương lai. |
| `csrf_enabled` | — | true | Có kiểm tra mã thông báo CSRF hay không. Bình thường đừng tắt; tắt thì mọi biểu mẫu đều không còn bảo vệ chéo trang |

## Session

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Thời hạn cookie cho khách chưa đăng nhập: 2 giờ |
| `session_name` | — | ← brand.session_name | Lấy từ `session_name` trong `config/brand.php` |
| `login_ttl` | — | 2592000 | Thời hạn mặc định sau khi đăng nhập: đăng nhập lại sau 30 ngày không hoạt động; mỗi lần truy cập đều gia hạn. |
| `login_max_ttl` | — | 7776000 | Giới hạn cứng tính từ lúc đăng nhập: 90 ngày, sau đó phải đăng nhập mới. |
| `login_captcha_threshold` | — | 5 | Bảo vệ đăng nhập: số lần thử đăng nhập mỗi IP mỗi phút, vượt quá thì phải nhập captcha |
| `login_ip_hard_limit` | — | 20 | Giới hạn cứng số lần thử đăng nhập mỗi IP mỗi phút; vượt quá thì từ chối |
| `two_factor_pending_ttl` | — | 600 | Thời hạn của phiên yếu tố thứ hai đang chờ (giây) |
| `login_failed_method_ttl` | — | 900 | Trang đăng nhập nhớ «phương thức này đã thử rồi» bao lâu (giây); sau đó gợi ý bị bỏ đi để ngày hôm sau quay lại không bị bối rối. |
| `support_email` | — | ← brand.support_email | Địa chỉ liên hệ công khai hiển thị cho người dùng; đừng dùng hộp thư quản trị cá nhân ở đây. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Người nhận thông báo quản trị «phiếu mới»: hộp thư của chính quản trị viên, tách khỏi support_email. Thông báo được gộp theo admin_notify_window bên dưới; không phải một email cho mỗi phiếu. |
| `recovery_ctx_ttl` | — | 7200 | Thời hạn ngữ cảnh tài khoản cho khôi phục tài khoản trên trang kháng nghị (giây) |
| `recovery_submit_limit` | — | 5 | Số lần gửi kháng nghị mỗi IP |
| `recovery_submit_window` | — | 3600 | Cửa sổ cho giới hạn trên (giây) |
| `recovery_token_ttl` | — | 604800 | Thời hạn liên kết đăng nhập khôi phục (giây) |
| `recovery_attach_max_bytes` | — | 1048576 | Giới hạn bằng chứng mỗi ảnh (1 MB; tệp lớn hơn bị từ chối) |
| `recovery_attach_max_count` | — | 5 | Số ảnh tối đa mỗi kháng nghị |
| `recovery_attach_tmp_ttl` | — | 7200 | Ảnh đã chuẩn bị chưa gửi được giữ bao lâu (giây) |
| `recovery_upload_limit` | — | 40 | Số tải lên mỗi IP mỗi giờ |
| `recovery_upload_window` | — | 3600 | Cửa sổ thống kê cho giới hạn số lần tải lên trên (giây) |
| `admin_notify_window` | — | 86400 | Cửa sổ hạn chế thông báo quản trị «phiếu mới» (giây). Một cửa sổ được dùng chung toàn trang: phiếu đầu tiên trong cửa sổ gửi ngay email tóm tắt; các phiếu sau trong cùng cửa sổ được lưu không gửi email và được đưa vào cửa sổ tiếp theo. 86400 = nhiều nhất một email mỗi ngày (mặc định được yêu cầu); giảm xuống để thông báo nhanh hơn. |

## OAuth

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Thời hạn mã ủy quyền: 10 phút |
| `access_token_ttl` | — | 3600 | Thời hạn mã thông báo truy cập: 1 giờ |
| `refresh_token_ttl` | — | 15552000 | Thời hạn mã thông báo làm mới: 180 ngày |
| `token_hash_algorithm` | — | sha512 | Thuật toán băm mã thông báo (giữ các dòng SHA-256 cũ có thể xác minh) |

## features

Tính năng tùy chọn: tất cả đều tắt theo mặc định, nên trang chỉ bật những gì cần. guardians — giám sát gia đình và trẻ vị thành niên (đồng ý của phụ huynh, email phụ huynh, trang gia đình); country — hỏi quốc gia / khu vực khi đăng ký (có điền sẵn theo IP). Bước «Phần mở rộng» của trình cài đặt có thể bật chúng; sau đó sửa phần features trong config/installed.php hoặc dùng biến môi trường.

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `features.guardians` | — | tắt (bật bằng FEATURE_* hoặc `installed.php`) | Giám sát gia đình và trẻ vị thành niên: đồng ý của phụ huynh, email phụ huynh, trang gia đình |
| `features.country` | — | tắt (bật bằng FEATURE_* hoặc `installed.php`) | Điền quốc gia / khu vực khi đăng ký (có điền sẵn theo IP) |
| `features.botkeys` | — | tắt (bật bằng FEATURE_* hoặc `installed.php`) | — |

## Khác

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Ngôn ngữ dự phòng khi chưa đăng nhập và ngôn ngữ trình duyệt không khớp gì cả; bước «Trang web» của trình cài đặt đặt nó. |
| `language_allow_switch` | — | true | Khi tắt, trang luôn dùng ngôn ngữ mặc định: bộ chọn ngôn ngữ, ?lang= và tùy chọn mỗi tài khoản ngừng hoạt động. |

## Database

Trình điều khiển là mysql / mariadb / sqlite; SQLite dùng path, tương đối với gốc dự án; các trường khác bị bỏ qua.

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; khi viết `sqlite` chỉ xét `path` |
| `db.host` | `DB_HOST` | 127.0.0.1 | Tên máy chủ MySQL hoặc IP |
| `db.port` | `DB_PORT` | 3306 | Cổng MySQL |
| `db.name` | `DB_NAME` | nomen | Tên cơ sở dữ liệu |
| `db.user` | `DB_USER` | nomen | Tài khoản cơ sở dữ liệu. Mỗi cơ sở dữ liệu dùng tài khoản riêng; đừng dùng root |
| `db.pass` | `DB_PASS` | '' | Mật khẩu cơ sở dữ liệu |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Đường dẫn tệp SQLite; đường dẫn tương đối tính từ gốc dự án |

## Redis

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Tên máy chủ Redis hoặc IP |
| `redis.port` | `REDIS_PORT` | 6379 | Cổng Redis |
| `redis.db` | `REDIS_DB` | 0 | Số cơ sở dữ liệu Redis; dịch chuyển khi dùng chung phiên bản với chương trình khác |
| `redis.password` | `REDIS_PASSWORD` | '' | Mật khẩu Redis; để trống nếu không đặt mật khẩu |

## Cache

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Giới hạn thư mục bộ đệm tệp; mục cũ nhất bị loại trước. 0 = không giới hạn. |

## OAuth scopes

Các phạm vi OAuth có sẵn

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `scopes.openid` | — | Hồ sơ cơ bản | Chỉ cấp `sub`, mã định danh danh tính |
| `scopes.profile` | — | tên người dùng, tên hiển thị, ảnh đại diện | Tên hiển thị và ảnh đại diện |
| `scopes.email` | — | Email đã xác minh | Email đã xác minh |
| `scopes.gender` | — | Giới tính | — |
| `scopes.birthdate` | — | Ngày sinh | — |
| `scopes.bot.keys` | — | Tạo và quản lý khóa bot cho bạn | — |

## scope_risks

Mức rủi ro của trang ủy quyền (low / medium / high). Mục không ghi sẽ dùng mặc định của lõi (xem OAuthClients): loại danh tính thấp, loại liên hệ và hồ sơ trung bình, loại có thể thao tác thay người dùng cao. Phạm vi do plugin thêm vào mặc định là high.

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Khác

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | RP ID của WebAuthn; phải khớp với trang web trong thanh địa chỉ trình duyệt |
| `webauthn_rp_name` | — | ← brand.name | Tên trang hiển thị trong cửa sổ WebAuthn |
