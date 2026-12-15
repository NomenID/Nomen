<h1>Cài đặt</h1>

Có hai cách cài đặt: trình hướng dẫn trên web (khuyến nghị) và dòng lệnh. Sau khi cài xong có vài việc bắt buộc phải làm, bỏ qua sẽ để lại rủi ro tiềm ẩn.

## Yêu cầu môi trường

| Mục | Yêu cầu | Lệnh kiểm tra |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Tiện ích mở rộng | `openssl`, `mbstring`, `pdo_mysql` hoặc `pdo_sqlite` | `php -m` |
| Tiện ích mở rộng tùy chọn | `gd`, `fileinfo`, `curl`, `redis` | Như trên |
| Cơ sở dữ liệu | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Máy chủ web | nginx (Apache cũng được, ví dụ dùng nginx) | — |

Thiếu tiện ích mở rộng tùy chọn sẽ bị **hạ cấp** chứ không báo lỗi: không có `gd` thì tải ảnh đại diện lên sẽ thành điền liên kết, không có `fileinfo` thì xét theo phần mở rộng tên tệp, không có `redis` thì phiên và bộ nhớ đệm quay về dùng tệp. `php bin/nomen doctor` sẽ liệt kê các khả năng hiện có.

Argon2 cũng là tùy chọn: khi PHP không được biên dịch với Argon2, mật khẩu sẽ tự động chuyển sang bcrypt, trong nhật ký sẽ có một dòng `[SECURITY] 密码哈希配置已降级`. Trên máy chủ bị thiếu bộ nhớ, có thể chỉnh `memory_cost` xuống 19456 (19 MiB) trong `config/passwords.php` để tiếp tục dùng Argon2id.

## 1. Đặt tệp

```bash
cd /www/wwwroot
unzip nomen-<版本>.zip -d nomenid
```

**web root phải trỏ tới `public/`, không phải thư mục gốc của dự án.** Trỏ sai thì `config/`, `data/` đều có thể bị tải về.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Thiếu `try_files` thì chỉ trang chủ mở được; thiếu `/plugin-assets/` thì mất hết kiểu dáng của plugin; thiếu `/.well-known/` thì tài liệu khám phá OIDC bị 404.

## 2. Phân quyền

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Các tệp giải nén từ gói phát hành thường là 666, **bắt buộc phải đổi thành 644**, nếu không bảng điều khiển và kịch bản sẽ không sửa được, cũng có thể bị xử lý như tệp thực thi.

## 3. Chạy trình hướng dẫn cài đặt

Mở thư mục gốc của trang web trong trình duyệt, sẽ được chuyển hướng 302 tới `/nomen-install/`. Các bước:

1. **Kiểm tra môi trường**: tiện ích mở rộng, quyền ghi thư mục, phiên bản PHP. Có mục đỏ thì sửa trước.
1. **Cơ sở dữ liệu**: điền máy chủ, tên cơ sở dữ liệu, tài khoản, mật khẩu. **Dùng tài khoản riêng của cơ sở dữ liệu này, đừng dùng root**.
1. **Thông tin trang web**: tên trang, địa chỉ (bắt đầu bằng `https://`, cuối không có dấu gạch chéo), ngôn ngữ mặc định, có cho phép chuyển ngôn ngữ hay không. Bước này còn có công tắc "địa chỉ ngắn" — máy chủ chưa cấu hình rewrite URL thì tắt đi.
1. **Quản trị viên**: tài khoản, email, mật khẩu.
1. **Tiện ích mở rộng**: tích chọn các plugin muốn bật.
1. **Email**: SMTP. Có thể để trống, bổ sung sau trong bảng điều khiển.
1. **Xác nhận**: kiểm tra lại một lượt, rồi bấm cài đặt.

Sau khi cài xong hãy xóa hoặc đổi tên `public/nomen-install/` (tùy chọn, nhưng trang web công khai nên xóa).

## 4. Việc bắt buộc làm sau khi cài đặt

### 1. Đặt pepper

```env
APP_PEPPER=<64 位随机字符串>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**pepper một khi đã có người dùng thì tuyệt đối không được đổi nữa**: nó tham gia vào toàn bộ quá trình băm mật khẩu, đổi thì không ai đăng nhập được, cũng không thể quay lại. Trình cài đặt sẽ tạo một cái, nhưng **trang web cũ chuyển từ chương trình khác sang cần xác nhận cấu hình**. Biểu hiện khi chưa đặt là trong nhật ký lỗi có `[SECURITY] APP_PEPPER 未配置`.

### 2. Tắt chế độ gỡ lỗi

```env
APP_DEBUG=0
```

### 3. Cấu hình SMTP

Không cấu hình vẫn dùng được, chỉ là không gửi thư (kích hoạt đăng ký, lấy lại mật khẩu, thông báo đều bị bỏ qua âm thầm).

### 4. Kiểm tra một lượt

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://你的站点/api/version
```

`doctor` sẽ báo kết nối cơ sở dữ liệu, quyền thư mục, pepper, tiện ích mở rộng tùy chọn.

Các plugin như GeoIP và tìm kiếm cần thêm phụ thuộc (geoip2 / mmdb, công cụ tìm kiếm bên ngoài), không cài vẫn chạy được, chỉ là tính năng chạy không hiệu quả; cách cài xem [plugin chính thức](plugins/index.nomen).

## 5. Cài đặt bằng dòng lệnh

Không muốn dùng trình hướng dẫn trên web:

```bash
php bin/nomen install
```

Hỏi tương tác các câu hỏi giống nhau. Phù hợp để triển khai bằng kịch bản, cài xong cũng là bốn việc ở trên.

## 6. Nâng cấp

Từ 1.9.1 trở đi nên dùng `bin/nomen deploy`, nó dùng chung một bộ quy tắc với tự động cập nhật: chạy thử trước, sau khi xác nhận sẽ tự động sao lưu, bỏ qua tệp riêng của trang web, chạy di trú.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Nếu ghi đè thủ công:

```bash
# 1. 备份
mysqldump --single-transaction -u<用户> -p <库> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. 替换文件，排除这些
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini（被 chattr +i 锁着）
#    config/autoupdate.php（改过更新源 / 备份 / 计划的话）
#
#    plugins.php 和 skins.php 里的 enabled 列表是站点配置，不是发行包模板——
#    被包覆盖会把你启用的插件 / 皮肤重置回默认。

# 3. 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 验证
curl -s https://你的站点/api/version
```

Cũng có thể để trang web tự chạy [cập nhật tự động](ops/auto-update.nomen), nó sẽ sao lưu cơ sở dữ liệu và tệp trước, rồi ghi đè, di trú, kiểm tra lại.

Chi tiết nâng cấp và "thế nào là thay đổi phá vỡ" xem [tương thích và nâng cấp](internals/compatibility.nomen).

## 7. Chạy một bản cục bộ

Không cấu hình nginx vẫn chạy được, máy chủ tích hợp sẵn của PHP là đủ:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` mô phỏng `try_files` của nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP 内置服务器对带扩展名的地址会把 SCRIPT_NAME 设成请求路径本身，
// 真实 nginx 下是 /index.php。不修正的话 /plugin-assets/*.css、/sitemap.xml 会 404。
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Xử lý sự cố

| Hiện tượng | Nguyên nhân |
| --- | --- |
| Mọi trang 404, chỉ trang chủ mở được | Thiếu `try_files` |
| Địa chỉ thư mục (`/w/`) 404 | `try_files` thiếu `$uri/` |
| Mất hết kiểu dáng của plugin, trang vẫn mở được | Trong vhost có `location ~ .*\.(js\|css)?$` chạy trước PHP, thêm `^~ /plugin-assets/` |
| 500 và trong nhật ký có `[nomen] [xxxxxxxx]` | Lấy mã số này để grep nhật ký lỗi |
| Cứ bị 302 tới `/nomen-install/` | Chưa tạo `config/installed.php`, cài đặt chưa hoàn tất |
| Không ai đăng nhập được | pepper đã đổi, hoặc cơ sở dữ liệu và `installed.php` không cùng một bộ |
| Chữ Trung thành dấu chấm hỏi | Kết nối cơ sở dữ liệu không phải utf8mb4 |

## Danh sách kiểm tra

- [ ] root trỏ tới `public/`
- [ ] `try_files` có `$uri/`, cho phép `/plugin-assets/` và `/.well-known/`
- [ ] Tệp thuộc sở hữu `www:www`, 644, thư mục ghi được 775
- [ ] `APP_PEPPER` là giá trị ngẫu nhiên và được ghi ở nơi an toàn
- [ ] `APP_DEBUG` đã tắt
- [ ] SMTP đã cấu hình (hoặc xác định rõ không gửi thư)
- [ ] `/api/version` trả về được
- [ ] Kịch bản sao lưu đã được gắn
