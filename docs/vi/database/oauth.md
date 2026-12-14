# Bảng dữ liệu: OAuth và nền tảng mở

> Trang này được tạo bởi `code-scripts/docgen.php`; chỉ cần tạo lại sau khi sửa mã — chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `database/schema.sql` và `docs-internal/docmeta/tables.json`

## OAuth và nền tảng mở

### oauth_clients

Các ứng dụng OAuth. `client_id` / `client_secret`, danh sách trắng callback, các scope được phép và nhà phát triển sở hữu đều nằm trong bảng này.

| Trường | Kiểu | Có thể NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | khóa chính tự tăng |
| `client_id` | VARCHAR(64) | Không | — | Định danh công khai của ứng dụng, xuất hiện trong các liên kết ủy quyền |
| `client_secret` | VARCHAR(128) | Không | — | Bí mật của ứng dụng; chỉ lưu hàm băm (hash); hiển thị cho quản trị viên trang web một lần khi tạo |
| `client_type` | VARCHAR(20) | Không | confidential | — |
| `pkce_required` | TINYINT(1) | Không | 0 | — |
| `name` | VARCHAR(128) | Không | — | — |
| `icon` | VARCHAR(255) | Có | NULL | — |
| `description` | TEXT | Có | — | — |
| `homepage_url` | VARCHAR(512) | Có | NULL | — |
| `logo_url` | VARCHAR(512) | Có | NULL | — |
| `redirect_uris` | TEXT | Không | — | Danh sách trắng địa chỉ callback; nhiều địa chỉ phân tách bằng dấu xuống dòng; phải khớp từng byte |
| `scopes` | VARCHAR(512) | Không | openid profile email | — |
| `owner_id` | INT | Có | NULL | — |
| `developer_id` | INT | Có | NULL | Nhà phát triển sở hữu (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Có | NULL | BotKey nào đã tạo (lưu `bot_keys.key_uid`); "nội dung do BotKey này tạo" được quy cho nó |
| `status` | TINYINT(1) | Không | 1 | cờ trạng thái |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm tạo |
| `updated_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm sửa đổi cuối cùng |

Chỉ mục: khóa chính `PRIMARY`（id）；duy nhất `client_id`（client_id）；thường `idx_client_id`（client_id）；thường `owner_id`（owner_id）；thường `idx_developer_id`（developer_id）

### oauth_authorization_codes

Mã ủy quyền dùng một lần. Hiệu lực 10 phút, bị vô hiệu ngay khi đổi lấy token, mỗi mã chỉ đổi được một lần.

| Trường | Kiểu | Có thể NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | khóa chính tự tăng |
| `code` | VARCHAR(128) | Không | — | — |
| `client_id` | VARCHAR(64) | Không | — | Ứng dụng sở hữu bản ghi này (`oauth_clients.client_id`) |
| `user_id` | INT | Không | — | Tài khoản sở hữu bản ghi này (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Không | — | — |
| `scopes` | VARCHAR(512) | Không | — | — |
| `code_challenge` | VARCHAR(256) | Có | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Có | NULL | — |
| `nonce` | VARCHAR(255) | Có | NULL | — |
| `expires_at` | DATETIME | Không | — | thời điểm |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm tạo |

Chỉ mục: khóa chính `PRIMARY`（id）；duy nhất `code`（code）；thường `idx_code`（code）；thường `idx_expires`（expires_at）；thường `client_id`（client_id）；thường `user_id`（user_id）

### oauth_access_tokens

Token truy cập đã cấp. Trong bảng chỉ lưu hàm băm; văn bản rõ chỉ trả về cho ứng dụng một lần khi cấp.

| Trường | Kiểu | Có thể NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | khóa chính tự tăng |
| `token_hash` | VARCHAR(128) | Không | — | — |
| `client_id` | VARCHAR(64) | Không | — | Ứng dụng sở hữu bản ghi này (`oauth_clients.client_id`) |
| `user_id` | INT | Không | — | Tài khoản sở hữu bản ghi này (`users.id`) |
| `scopes` | VARCHAR(512) | Không | — | — |
| `expires_at` | DATETIME | Không | — | thời điểm |
| `revoked` | TINYINT(1) | Không | 0 | — |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm tạo |

Chỉ mục: khóa chính `PRIMARY`（id）；duy nhất `token_hash`（token_hash）；thường `idx_token_hash`（token_hash）；thường `idx_expires`（expires_at）；thường `client_id`（client_id）；thường `user_id`（user_id）

### oauth_refresh_tokens

Token làm mới. Cũng chỉ lưu hàm băm; mỗi lần làm mới, token cũ bị vô hiệu ngay và cấp token mới.

| Trường | Kiểu | Có thể NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | khóa chính tự tăng |
| `token_hash` | VARCHAR(128) | Không | — | — |
| `access_token_id` | INT | Không | — | — |
| `client_id` | VARCHAR(64) | Không | — | Ứng dụng sở hữu bản ghi này (`oauth_clients.client_id`) |
| `user_id` | INT | Không | — | Tài khoản sở hữu bản ghi này (`users.id`) |
| `scopes` | VARCHAR(512) | Không | — | — |
| `expires_at` | DATETIME | Không | — | thời điểm |
| `revoked` | TINYINT(1) | Không | 0 | — |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm tạo |

Chỉ mục: khóa chính `PRIMARY`（id）；duy nhất `token_hash`（token_hash）；thường `idx_token_hash`（token_hash）；thường `access_token_id`（access_token_id）；thường `client_id`（client_id）；thường `user_id`（user_id）

### developers

Hồ sơ nhà phát triển ứng dụng. Trên nền tảng mở, một nhà phát triển có thể sở hữu nhiều ứng dụng; ứng dụng trỏ ngược về qua `developer_id`.

| Trường | Kiểu | Có thể NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu bản ghi này (`users.id`) |
| `name` | VARCHAR(128) | Không | — | — |
| `icon` | VARCHAR(255) | Có | NULL | — |
| `api_token_hash` | VARCHAR(128) | Có | NULL | — |
| `status` | TINYINT(1) | Không | 1 | cờ trạng thái |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm tạo |
| `updated_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm sửa đổi cuối cùng |

Chỉ mục: khóa chính `PRIMARY`（id）；duy nhất `uk_user`（user_id）

### user_authorizations

Bản ghi ủy quyền người dùng cấp cho ứng dụng. Dùng để xác định "đã ủy quyền thì không cần xác nhận lại" và để người dùng thu hồi trong trang cài đặt.

| Trường | Kiểu | Có thể NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu bản ghi này (`users.id`) |
| `client_id` | VARCHAR(64) | Không | — | Ứng dụng sở hữu bản ghi này (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Không | — | — |
| `created_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm tạo |
| `updated_at` | DATETIME | Không | CURRENT_TIMESTAMP | thời điểm sửa đổi cuối cùng |

Chỉ mục: khóa chính `PRIMARY`（id）；duy nhất `uk_user_client`（user_id, client_id）；thường `client_id`（client_id）

### user_app_subjects

Ánh xạ sub cấp ứng dụng. `sub` của OIDC được tạo theo từng ứng dụng; cùng một người nhận được các giá trị khác nhau ở các ứng dụng khác nhau.

| Trường | Kiểu | Có thể NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | Không | — | khóa chính tự tăng |
| `user_id` | INT | Không | — | Tài khoản sở hữu bản ghi này (`users.id`) |
| `client_id` | VARCHAR(64) | Không | — | Ứng dụng sở hữu bản ghi này (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Không | — | Mã người dùng mà ứng dụng đó nhìn thấy; duy nhất trên toàn hệ thống, không đổi khi tài khoản đổi tên |
| `created_at` | TIMESTAMP | Có | CURRENT_TIMESTAMP | thời điểm tạo |

Chỉ mục: khóa chính `PRIMARY`（id）；duy nhất `uq_user_client`（user_id, client_id）；duy nhất `uq_subject`（subject_id）；thường `client_id`（client_id）
