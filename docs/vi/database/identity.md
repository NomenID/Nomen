# Bảng dữ liệu: đăng nhập bên thứ ba

> Trang này do `code-scripts/docgen.php` tạo ra; sau khi sửa mã, chỉ cần tạo lại là xong; sửa tay sẽ bị ghi đè.
>
> Nguồn: `database/schema.sql` và `docs-internal/docmeta/tables.json`

## Đăng nhập bên thứ ba

### identity_providers

Cấu hình các nhà cung cấp đăng nhập bên thứ ba. GitHub / Google / Microsoft / CaelLabID là các nhà cung cấp được thiết lập sẵn, bạn cũng có thể tự thêm nhà cung cấp OAuth2.

| Trường | Kiểu | Cho phép NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | INT | không | — | Khóa chính tự tăng |
| `slug` | VARCHAR(32) | không | — | — |
| `name` | VARCHAR(64) | không | — | — |
| `logo` | VARCHAR(255) | không | '' | — |
| `type` | VARCHAR(16) | không | oauth2 | — |
| `client_id` | VARCHAR(255) | không | '' | Ứng dụng sở hữu (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | không | '' | — |
| `authorize_url` | VARCHAR(500) | không | '' | — |
| `token_url` | VARCHAR(500) | không | '' | — |
| `userinfo_url` | VARCHAR(500) | không | '' | — |
| `emails_url` | VARCHAR(500) | không | '' | — |
| `scopes` | VARCHAR(500) | không | '' | — |
| `subject_field` | VARCHAR(64) | không | sub | — |
| `email_field` | VARCHAR(64) | không | email | — |
| `name_field` | VARCHAR(64) | không | name | — |
| `avatar_field` | VARCHAR(64) | không | picture | — |
| `email_verified_field` | VARCHAR(64) | không | '' | — |
| `token_auth` | VARCHAR(8) | không | post | — |
| `extra_authorize_params` | VARCHAR(500) | không | '' | — |
| `enabled` | TINYINT(1) | không | 1 | — |
| `sort_order` | INT | không | 0 | — |
| `created_at` | DATETIME | không | CURRENT_TIMESTAMP | Thời gian tạo |
| `updated_at` | DATETIME | không | CURRENT_TIMESTAMP | Thời gian sửa đổi cuối cùng |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uk_identity_providers_slug` (slug)

### user_identities

Mối quan hệ ràng buộc giữa người dùng và danh tính bên thứ ba. Một tài khoản có thể gắn nhiều nhà cung cấp; chỉ các email đã xác minh mới tự động gộp vào tài khoản cùng email.

| Trường | Kiểu | Cho phép NULL | Mặc định | Mô tả |
|---|---|---|---|---|
| `id` | BIGINT | không | — | Khóa chính tự tăng |
| `user_id` | INT | không | — | Tài khoản sở hữu (`users.id`) |
| `provider_id` | INT | không | — | — |
| `subject` | VARCHAR(191) | không | — | — |
| `email` | VARCHAR(255) | có | NULL | — |
| `display_name` | VARCHAR(191) | có | NULL | — |
| `avatar_url` | VARCHAR(500) | có | NULL | — |
| `raw` | MEDIUMTEXT | có | — | — |
| `created_at` | DATETIME | không | CURRENT_TIMESTAMP | Thời gian tạo |
| `updated_at` | DATETIME | không | CURRENT_TIMESTAMP | Thời gian sửa đổi cuối cùng |

Chỉ mục: khóa chính `PRIMARY` (id); duy nhất `uk_user_identities_provider_subject` (provider_id, subject); duy nhất `uk_user_identities_user_provider` (user_id, provider_id); thường `idx_user_identities_user` (user_id)
