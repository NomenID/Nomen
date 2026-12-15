<h1>Tổng quan cấu hình</h1>

Cấu hình có ba lớp, từ ưu tiên cao nhất đến thấp nhất:

```
.env  →  config/installed.php  →  giá trị literal trong config/*.php
```

Các tệp như `config/app.php` đọc `.env` trước, rồi đến `installed.php`, và chỉ dùng giá trị mặc định ghi trong tệp khi cả hai đều không tồn tại. Những gì thay đổi ở trang «Cài đặt» trong bảng quản trị sẽ được lưu vào bảng `site_settings` trong cơ sở dữ liệu, với ưu tiên **cao hơn** ba lớp phía trên (đây là ghi đè lúc chạy).

## Mỗi vị trí trong ba vị trí quản lý gì

| Vị trí | Ai thay đổi | Có vào git không |
| --- | --- | --- |
| `.env` | vận hành (ops), thủ công | không (`.gitignore` chặn) |
| `config/installed.php` | trình cài đặt tạo, sau đó sửa thủ công | không (loại trừ khi triển khai) |
| `config/*.php` | nhà phát triển / quản trị viên trang thay đổi giá trị mặc định | có |
| `config/autoupdate.php` | quản trị viên trang cấu hình nguồn cập nhật / sao lưu / lịch trình | bản mẫu có; phiên bản do trang sửa được giữ khi nâng cấp |
| `config/passwords.php` | thuật toán băm mật khẩu / tham số / chính sách nâng cấp | bản mẫu có; phiên bản do trang sửa được giữ khi nâng cấp |
| «Cài đặt» trong bảng quản trị | quản trị viên trang | vào cơ sở dữ liệu |

**Khi nâng cấp hãy loại trừ `config/installed.php` và `.env`**, nếu không thì chẳng khác gì cài lại; các trang đã sửa `config/autoupdate.php` cũng nên loại trừ tệp đó (cập nhật tự động không tự ghi đè nó).

Các tệp cấu hình tùy chọn (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **khi không có sẽ dùng giá trị mặc định tích hợp** mà không báo lỗi; `config/app.php` (bao gồm kết nối cơ sở dữ liệu) và `installed.php` vẫn bắt buộc.

## Thay đổi cục bộ của trang: `config/NomenModification.php`

Nếu không muốn viết plugin cho một thay đổi nhỏ, hãy đặt mã trong tệp này. Tệp chạy sau khi plugin được tải và có thể dùng trực tiếp `Nomen\Src\Hooks::add()` và `Nomen\Src\Nav::add()` — hook và điều hướng hoạt động y hệt như trong plugin. Nâng cấp không ghi đè tệp này (giống các tệp `config/*.php` khác, phiên bản của trang được giữ lại).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Mục điều hướng được đăng ký trước điều hướng lõi; mục trùng tên với mục của lõi sẽ bị lõi tiếp quản. Để đổi văn bản / độ hiển thị của mục điều hướng lõi, hãy dùng hook `nav.items`. Tệp này chạy sớm trong yêu cầu; đừng đặt output, việc nặng hay logic phụ thuộc trạng thái đăng nhập vào đó.

## Tên miền ngoài cho tài nguyên tải lên

Ảnh đại diện, biểu tượng ứng dụng và đăng nhập, tệp đính kèm khôi phục tài khoản mặc định dùng `/assets/...` của trang này. Nếu muốn trình duyệt tải các tệp này từ tên miền khác, hãy cấu hình trong `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` chỉ thay tên miền và giữ đường dẫn `/assets/<type>/...`; `types` thay toàn bộ tiền tố cho một loại (nếu không sẽ dùng `base_url`). Nomen chỉ thay đổi các liên kết xuất ra; **các tệp vẫn nằm trên trang này**: bạn phải tự sao chép, đặt reverse proxy hoặc đồng bộ các thư mục tương ứng trong `public/assets/` lên tên miền đó, kể cả tệp mới tải lên, nếu không sẽ 404. Nên dùng HTTPS cho tên miền ngoài: CSP mặc định `img-src` chỉ cho phép `https:`; tên miền http sẽ bị trình duyệt chặn khi chuyển sang enforce. Ảnh đại diện đã là liên kết `http(s)://` được giữ nguyên và không dùng tên miền ngoài. Plugin có thể ghi đè URL bằng các hook `asset.*`; xem tài liệu hook.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 ký tự ngẫu nhiên>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<mật khẩu>
# Để dùng SQLite hãy dùng dòng này, driver để là sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<mật khẩu>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` ở dạng CRLF cũng không sao** (bị cắt khoảng trắng khi phân tích), nhưng đừng đặt khoảng trắng trong giá trị ngoài dấu ngoặc kép.

## installed.php

Trình cài đặt viết ra gần như thế này:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 ký tự ngẫu nhiên>',
    'secret' => '<ngẫu nhiên>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Một vài khóa dễ bị bỏ sót:

| Khóa | Mô tả |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` của OAuth và liên kết trong email đều dùng nó — **đổi tên miền bắt buộc phải đổi ở đây** |
| `app.pretty_urls` | giá trị `false` dùng `index.php?page=`; bật nó khi chưa cấu hình URL đẹp |
| `app.features` | hai tính năng tùy chọn `guardians` / `country`, mặc định tắt |
| `pepper` | tham gia băm mật khẩu; **tuyệt đối không đổi sau khi đã có người dùng** |
| `redis.db` | khi chạy nhiều chương trình trên cùng một Redis, hãy cấp db riêng cho từng trang |

## config/\*.php

Giải thích chi tiết từng khóa của từng tệp nằm ở các trang riêng trong [tài liệu tham khảo cấu hình](config/index.nomen). Ở đây chỉ nói cách đổi:

```php
// config/brand.php: sửa giá trị mặc định
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Đổi literal ở đây chỉ ảnh hưởng đến trường hợp «cả hai lớp đầu đều không tồn tại». Giá trị đã đặt trong bảng quản trị sẽ không bị ghi đè ngược.

## Cài đặt quản trị

Bảng quản trị ← trang «Cài đặt», được ghi vào `site_settings`:

| Khóa | Mô tả |
| --- | --- |
| `security.login_2fa` | chính sách xác minh hai bước trên toàn trang |
| `cache.backend` | backend bộ nhớ đệm |
| `api.nomen_api` | công tắc chính của API trang |
| `homepage.*` | chế độ trang chủ, tiêu đề, nút, liên kết |
| `login.method_*` | công tắc của năm phương thức đăng nhập |
| `security.2fa_method_*` | công tắc của các phương thức xác minh hai bước (`oauth_<slug>` tương ứng với nhà cung cấp bên thứ ba) |

Thay đổi của quản trị viên có hiệu lực **ngay lập tức** (yêu cầu tiếp theo đọc cơ sở dữ liệu); không cần reload PHP.

## Khi nào thay đổi có hiệu lực

| Đã đổi gì | Cách có hiệu lực |
| --- | --- |
| `.env` / `config/*.php` | yêu cầu tiếp theo. Nếu bật opcache và tắt kiểm tra dấu thời gian, hãy reload PHP-FPM |
| Cài đặt quản trị | yêu cầu tiếp theo |
| Frontend `frontend/` | build lại (`npm run build`); không cần làm gì nếu triển khai từ gói phát hành |
| Skin / plugin | yêu cầu tiếp theo |
| nginx | `nginx -t` qua rồi mới `reload` |

## Kiểm tra cấu hình có hiệu lực

```bash
# Phiên bản thực sự đang chạy trên trang này
curl -s https://your-site.example/api/version

# Nguồn phát hành chính thức (plugin official; chỉ trang chính thức có)
curl -s https://nomenid.org/official-api/releases/latest

# Trang phiên bản hiển thị tên trang, skin và ngôn ngữ
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Khi cấu hình sai khiến trang không khởi động được, hãy bật `APP_DEBUG=1` tạm thời (**tắt ngay sau khi kiểm tra xong**) để thấy chính xác tệp và dòng nào.

## Cạm bẫy

- **Đã đổi `config/app.php` nhưng không có hiệu lực**: có khóa trùng tên trong `.env` hoặc `installed.php` (ưu tiên cao hơn).
- **Đổi tên miền chỉ trong nginx**: `base_url` không đổi nên callback đăng nhập và liên kết email đều trỏ về tên miền cũ.
- **`config('app.pepper')` không trả về gì**: các tệp cấu hình được `require` trọn vẹn; hãy đọc khóa bằng `$config['pepper']`.
- **`installed.php` bị gói nâng cấp ghi đè**: chẳng khác gì cài lại — cơ sở dữ liệu không kết nối được và `pepper` đã đổi.

## Danh sách kiểm tra

- [ ] `.env` và `installed.php` đều có trong bản sao lưu
- [ ] `base_url` khớp với địa chỉ thực (bao gồm https)
- [ ] `APP_PEPPER` được lưu ở nơi an toàn
- [ ] `APP_DEBUG` tắt trên môi trường production
- [ ] Sau khi đổi cấu hình, đã kiểm tra bằng `/api/version`
