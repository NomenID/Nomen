<h1>Mô hình dữ liệu</h1>

30 bảng, trung tâm là `users`. Giữa các bảng **không có ràng buộc khóa ngoài**, quan hệ tham chiếu do tầng ứng dụng duy trì — nhờ vậy xóa người dùng, di chuyển cơ sở dữ liệu hay nạp dữ liệu kiểm thử đều không bị ràng buộc cản lại, cái giá là các hàng mồ côi phải tự dọn.

## Tài khoản

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

Về quyền hạn, còn có một bảng `group_rules`: các ủy quyền ghi đè được ghi trên trang «Quyền» của trang quản trị (nhóm × khả năng = cho phép / từ chối), liên kết theo tên nhóm với `user_groups`, không gắn vào người dùng cụ thể nào.

Mấy điểm dễ vấp:

- `users.email` là **trường cũ**, dữ liệu thực của nhiều email nằm ở `user_emails`. Muốn biết «có email đã xác minh hay không» phải xem cả hai bên.
- `users.unid` là ULID 26 ký tự, **ra ngoài chỉ lộ mỗi cái này**; `users.id` vẫn là khóa chính tự tăng, trình cắm và hook đều thấy dạng int.
- `email_verified` chỉ quản email chính. Khi tài khoản trẻ em không có email riêng, dùng xác nhận của phụ huynh (`FamilyHelper::guardianConfirmed()`).
- Thiết bị là «gặp là ghi nhớ», không phải danh sách trắng: `trusted_at` chỉ ảnh hưởng đến phán đoán chính sách của xác minh hai bước.

## Danh tính bên thứ ba và sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` là chìa khóa của OIDC: **`sub` được sinh theo từng ứng dụng**, cùng một người dùng ở các ứng dụng khác nhau nhận được sub khác nhau, các ứng dụng không thể dùng sub để khớp tài khoản với nhau. Đừng gửi `users.id` cho bên tích hợp.

Danh tính bên thứ ba đã xác minh email sẽ tự động gộp vào tài khoản cùng email; chưa xác minh hoặc không cung cấp email thì tạo tài khoản mới.

## Nền tảng mở

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

Trong bảng token **không có bản rõ**. Bản rõ chỉ được trả về cho ứng dụng đúng lúc cấp phát, sau đó nếu mất thì chỉ còn cách ủy quyền lại.

## Gia đình và khôi phục

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` chứa token khôi phục dùng một lần (đã băm) và đường dẫn tài liệu chứng minh. Sau khi yêu cầu được duyệt sẽ gửi một liên kết dùng một lần có hiệu lực 7 ngày, dùng rồi là hết.

## Vận hành trang

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` và `plugin_migrations` là **có thể bỏ được**: xóa bộ nhớ đệm không ảnh hưởng đến nghiệp vụ, mất bản ghi migration thì lần sau `plugins migrate` sẽ chạy lại (vì vậy script migration phải chạy lại được, hoặc tự kiểm tra xem mình đã chạy chưa).

## Những gì bắt buộc phải sao lưu

| Bảng | Mất thì sao |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Tài khoản mất hết |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | Xác minh hai bước và sinh trắc học của người dùng đều hỏng, chỉ còn cách đi theo quy trình khôi phục |
| `oauth_clients` | Mọi bên tích hợp lập tức mất hiệu lực |
| `site_settings` | Cài đặt của trang quản trị quay về giá trị mặc định trong `config/` |
| `activity_logs` / `notifications` | Mất lịch sử ghi lại, nghiệp vụ không bị ảnh hưởng |

Mất `cache_items` / `plugin_migrations` thì gần như không nhận ra.

## Cân nhắc về UNID

Khóa chính vẫn là int tự tăng: đổi khóa chính phải đụng vào mọi bảng liên quan, hợp đồng trình cắm và tham số hook, tính phá vỡ quá lớn. Vì vậy thêm riêng một cột `unid`:

- Trong `schema.sql` của trang mới cài là `NOT NULL`, do mã chèn tạo ra một cách tường minh (`Unid::generate()`).
- Trang cũ nâng cấp qua migration thêm cột **có thể để trống**, trong `php bin/nomen upgrade` thì `Unid::backfill()` điền bù theo từng đợt (mỗi đợt 500 dòng).
- URL, nhật ký và CSV của trang quản trị dùng UNID; trình cắm vẫn nhận được int.

Những bảng nào có `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Các bảng khác không lộ số ra ngoài, không thêm.

## Hai loại cơ sở dữ liệu

`database/schema.sql` (MySQL/MariaDB) và `database/schema.sqlite.sql` (SQLite) được **duy trì song song**, script migration cũng đi thành cặp (`*.mysql.sql` / `*.sqlite.sql`).

Khi viết SQL hãy chú ý sự khác biệt giữa hai bên:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | Không có |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + kiểm tra ở tầng ứng dụng |

Khi đổi cấu trúc bảng thì **cả hai bản đều phải sửa**, chạy cả hai loại trên máy local rồi mới bàn giao. CI chỉ chạy SQLite (`tests/run.php`), lỗi cú pháp MySQL phải tự kiểm tra trên local.

## Truy vấn

Trình cắm truy vấn bảng của mình dùng `Database::getInstance()` để lấy PDO, đi theo driver của trang:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Ba quy tắc:

- **Luôn dùng prepared statement**, đừng nối input của người dùng vào SQL.
- Đừng truy vấn cơ sở dữ liệu trong vòng lặp (kiểu chưa tra xong lần này lại tra tiếp lần kia), hoặc lấy một lượt bằng `IN (...)`, hoặc dùng bộ nhớ đệm.
- Bảng lớn phân trang dùng `WHERE id < :last ORDER BY id DESC LIMIT n`, đừng dùng `LIMIT offset, n` — lật về sau càng ngày càng chậm.
