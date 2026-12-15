<h1>Các trường trong manifest</h1>

`plugin.json` là JSON nghiêm ngặt (không được viết chú thích `//` — chỉ cần một dòng sai là toàn bộ plugin không tải được). Tối thiểu bạn cần `name`, `version` và ít nhất một trong `autoload` / `boot`; phần còn lại thêm tùy theo nhu cầu.

Manifest của bộ khung (skeleton):

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Tổng quan các trường

| Trường | Kiểu | Mô tả |
| --- | --- | --- |
| `name` | Chuỗi | Tên hiển thị, được liệt kê trong `/special/version` |
| `version` | Chuỗi | Số phiên bản riêng của plugin, không liên quan đến phiên bản lõi |
| `description` | Chuỗi | **Viết dưới dạng câu gốc tiếng Anh**; khi render sẽ đi qua `t()`; bản dịch đặt trong `i18n/<ngôn ngữ>.json` |
| `license` | Chuỗi | Định danh SPDX, ví dụ `Apache-2.0`, `GPL-3.0-only` |
| `author` | Mảng | Tên tác giả, một hoặc nhiều |
| `homepage` | Chuỗi | Địa chỉ trang giới thiệu plugin, được liên kết từ `/special/version` |
| `requires.Nomen` | Chuỗi | Ràng buộc phiên bản như `>=1.2.0`, `>=1.5`; nếu không thỏa, toàn bộ plugin bị bỏ qua |
| `requires.php` | Mảng | Các extension PHP cần thiết; thiếu một là bỏ qua, ví dụ `["curl", "fileinfo"]` |
| `autoload` | Đối tượng | PSR-4: tiền tố không gian tên → thư mục, tương đối với gốc plugin |
| `boot` | Mảng | `[lớp, phương thức]`, được gọi một lần sau khi mọi đăng ký hoàn tất |
| `hooks` | Đối tượng | Tên sự kiện → callback, xem [Hook](hooks.nomen) |
| `nomenCode` | Đối tượng | Đăng ký tag / hàm / directive NomenCode trong manifest |
| `provides` | Đối tượng | Hook bạn sẽ kích hoạt → mô tả; phải bắt đầu bằng slug của plugin cộng dấu chấm; xem [Hook của riêng bạn](hooks.md#hook-cua-rieng-ban) |
| `specialPages` | Đối tượng | Trang `/special/<slug>` |
| `adminPages` | Đối tượng | Trang `/admin/<slug>` |
| `mounts` | Đối tượng | Khai báo điểm gắn công khai; trang «Điểm gắn plugin» trong bảng quản trị xem và đổi được đường dẫn |
| `requires.plugins` | Đối tượng | Plugin khác mà bạn phụ thuộc, quyết định thứ tự tải; thiếu là không tải |
| `requires.message` | Chuỗi | Giải thích điều kiện tiên quyết bằng NomenCode; không viết thì bảng quản trị tự động liệt kê trạng thái theo phụ thuộc |
| `permissions` | Đối tượng | Khai báo năng lực (ability) và cấp quyền mặc định |
| `settings` | Đối tượng | Khai báo các trường cài đặt; lõi chịu trách nhiệm kiểm tra và lưu trữ |
| `assets` | Đối tượng | Khai báo style / script kèm phụ thuộc và điều kiện trang |
| `schedule` | Đối tượng | Khai báo tác vụ định kỳ |
| `lifecycle` | Đối tượng | Callback kích hoạt / vô hiệu hóa / nâng cấp / gỡ cài đặt |

## Hai loại requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

So sánh phiên bản dùng `version_compare` của PHP; mọi dạng như `>=`, `<`, `^` đều được nhận. Với số phiên bản quick-build (`1.5.0+qb.20261112`), phần sau `+` bị loại bỏ trước khi so sánh, nên phát triển dựa trên phiên bản qb không cần đổi ràng buộc.

**Không thỏa yêu cầu sẽ không tạo ra trang lỗi** — chỉ một dòng trong `error_log`, và `php bin/nomen plugins list` hiển thị `chưa kích hoạt` hoặc `đã kích hoạt nhưng tải thất bại`. Nếu thắc mắc vì sao plugin không phản hồi, hãy bắt đầu từ đây.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Tiền tố phải kết thúc bằng `\\` (dấu gạch chéo ngược được escape trong JSON). Lớp `Nomen\Plugin\Example\Hooks` tương ứng với `src/Hooks.php`. Tên tệp và tên lớp phải khớp chính xác, kể cả chữ hoa/thường — Linux phân biệt chữ hoa/thường, còn các thử nghiệm chữ thường trên Windows đánh lừa bạn.

Một plugin có thể đăng ký nhiều tiền tố, hoặc viết một plugin không cần thư mục `src/` nào cả (hàm hook thuần viết trong `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Thứ tự đăng ký: `autoload` → `hooks` → `provides` (chỉ đăng ký) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Vì vậy `boot` có thể dùng trực tiếp mọi thứ đã đăng ký, nhưng mã trong hook không được giả định rằng `boot` đã chạy (`boot` chạy cuối cùng).

`boot` phù hợp để: đăng ký route (`Plugins::route()`), đăng ký trang quản trị (`Admin::page()`), đăng ký lệnh (`Plugins::command()`) và đăng ký driver cache (`Cache::registerDriver()`).

Không phù hợp để: truy vấn cơ sở dữ liệu, gửi email, ghi log. `boot` chạy ở mọi yêu cầu.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- Địa chỉ là `/special/<slug>`; slug chính là khóa ở đây.
- `title` được viết dưới dạng câu gốc tiếng Anh và đi qua `t()` khi render.
- `access` có thể là `public`, `auth`, `admin` hoặc `can:bookmarks.manage` (nếu chỉ cần một trong số đó thì ghi `can:a|b`). `admin` yêu cầu đã đăng nhập và là quản trị viên; `can:` yêu cầu đã đăng nhập và có khả năng đó; nếu không thì 302 đến trang đăng nhập hoặc 403.
- `handler` trả về chuỗi HTML; lõi đặt nó vào khung của trang đặc biệt (`templates/special.php`).

Chi tiết trong [Trang và tuyến](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` nếu là chuỗi thì là chữ trong menu; nếu là `false` thì trang không vào menu (chỉ truy cập trực tiếp tại `/admin/<slug>`).
- `ability` là khả năng cần để xem trang và gọi API dữ liệu; nếu không ghi thì chỉ yêu cầu `admin.access`. Menu, API của trang và bộ điều khiển đều bị chặn theo nó.
- `group` là tên nhóm ở thanh bên; không viết thì trang nằm phẳng cạnh các trang của lõi.
- `order` càng nhỏ càng xuất hiện trước.

Chi tiết trong [Trang quản trị](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

Điểm gắn là **sự khai báo một điểm vào công khai**, không phải route. Vai trò của nó: trang «Điểm gắn plugin» trong bảng quản trị liệt kê plugin chiếm địa chỉ nào và chủ sở hữu trang web có thể đổi đường dẫn; sau khi đổi sẽ được ghi lại vào `config/plugins/<slug>.json` và plugin đọc lại bằng `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

Route thực tế vẫn phải đăng ký trong `boot` bằng `Plugins::route()`, lấy đường dẫn từ `mountUrl()` — đừng viết cứng.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- Khi khởi động, thứ tự được sắp xếp theo bảng này; plugin được phụ thuộc tải trước.
- Phụ thuộc chưa cài, chưa kích hoạt hoặc không thỏa phiên bản nghĩa là **plugin này hoàn toàn không tải**; lý do thấy trong `error_log` và `plugins list`.
- Cách viết ràng buộc giống `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; chuỗi rỗng nghĩa là phiên bản bất kỳ.
- Các tích hợp kiểu «có thì dùng, không có cũng chạy» không nên viết ở đây; quyết định bằng `class_exists` / hook.

## requires.message

Tùy chọn, một đoạn NomenCode giải thích vì sao cần các plugin này. Trang `/special/plugins` trong bảng quản trị render nó thành văn bản mô tả; nếu không viết: có phụ thuộc thì liệt kê nhãn trạng thái (đã kích hoạt / chưa cài đặt / phiên bản quá cũ / tải thất bại), không có phụ thuộc thì hiển thị «Không có yêu cầu plugin nào».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` được viết dưới dạng câu gốc tiếng Anh và đi qua `t()` trước khi render; để dịch, hãy sao chép toàn bộ câu (bao gồm cú pháp `{}`) vào `i18n/<ngôn ngữ>.json` của riêng plugin. Cú pháp xem trong [NomenCode](../nomencode.nomen).

## nomenCode

Plugin có thể đăng ký cú pháp NomenCode riêng mà không đụng đến lõi. Sau khi cài, kích hoạt và kết nối autoload, lõi đăng ký nó từ bảng này:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, callback `($inner, $context)`.
- `functions`: `{references}` / `{references:đối số|đối số}`, callback `($args, $context)`.
- `directives`: `@cite|...`, giá trị giống các tùy chọn của `NomenCode::registerDirective()`; muốn dùng trần thì viết `"bare": true`.
- Callback trả về chuỗi sẽ được escape dưới dạng văn bản thuần; trả về `['html' => ...]` thì xuất nguyên văn.
- Bạn cũng có thể gọi `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` trực tiếp trong `boot`; hiệu quả như nhau. Cú pháp xem trong [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- Tên năng lực dùng chữ thường, số và dấu chấm; nên có tiền tố plugin (`bookmarks.`) để không trùng với lõi hoặc plugin khác.
- `label` / `description` là khóa từ điển, đi qua `t()` khi render.
- `defaults` chỉ lấp khoảng trống chưa ai quy định: quy tắc viết trong bảng quản trị và `config/permissions.php` đều đè được nó. Bản nâng cấp plugin đổi giá trị mặc định sẽ không âm thầm hoàn nguyên lựa chọn của chủ sở hữu.
- Việc xét vẫn chỉ dựa vào khả năng: middleware tuyến ghi `['can:bookmarks.manage']`, hoặc trong mã `Gate::can('bookmarks.manage')`. Với bất kỳ khả năng nào, dùng `Gate::canAny()` / `Gate::userCanAny()` hoặc middleware `can:a|b`.
- Việc xét quyền sở hữu được đăng ký trong `boot` bằng `Permissions::register('bookmarks.edit', [...], $checker)`, hoặc dùng thẳng `Permissions::owns()`.
- Hook lọc `gate.groups` có thể thêm hoặc bỏ nhóm cho người dùng theo nguồn bên ngoài; `permissions.changed` được kích hoạt sau khi quy tắc, vai trò, nhóm tùy chỉnh và tư cách thành viên thay đổi, dùng để xóa bộ nhớ đệm hoặc đồng bộ hệ thống bên ngoài. Cả hai chỉ dùng trong mã plugin phía máy chủ.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Khóa | Mô tả |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Dùng khi chưa lưu giá trị nào; giá trị không hợp lệ sẽ quay về mặc định của kiểu và được ghi log |
| `label` / `description` | Khóa từ điển |
| `required` | Từ chối lưu khi gửi giá trị rỗng |
| `secret` | Không hiển thị lại khi xuất từ bảng quản trị; chỉ hiện mặt nạ |
| `min` / `max` | Phạm vi cho trường số |
| `max_length` | Độ dài cắt bớt cho chuỗi |
| `pattern` | Regex mà chuỗi phải khớp, ví dụ `/^[a-z0-9-]+$/` |
| `options` | Giá trị ứng viên cho `enum` |

Giá trị nằm trong `config/plugins/<slug>.settings.json`, không nằm trong thư mục plugin, nên nâng cấp plugin không ghi đè chúng. Đọc và ghi:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

Dòng lệnh cũng đổi được:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- Đường dẫn tương đối với thư mục `assets/` của plugin; `styles` chỉ nhận `.css` và `scripts` chỉ nhận `.js`.
- `deps` đảm bảo thứ tự bằng cách trỏ đến tệp khác cùng loại; viết sai chỉ bị ghi log, tài nguyên không mất.
- `when` là ký tự đại diện đường dẫn, `*` khớp với ký tự bất kỳ; không viết thì tải trên toàn trang web. `/admin*` khớp cả `/admin` lẫn `/admin/users`.
- `priority` càng nhỏ xuất càng sớm; chỉ so sánh giữa các tài nguyên không có quan hệ phụ thuộc.
- Bạn vẫn có thể đăng ký động trong `boot` bằng `Plugins::style()` / `Plugins::script()`; cả hai được gộp lại và loại bỏ trùng lặp.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- id tác vụ không có dấu chấm sẽ tự động được thêm tiền tố `<slug>.`; `every` tính bằng giây, tối thiểu 30.
- `daily_at` dùng `HH:MM` theo múi giờ của trang web; chọn hoặc nó hoặc `every`.
- Tác vụ xuất hiện trong danh sách tác vụ ở trang cài đặt của bảng quản trị và cũng được chạy bằng `php bin/nomen schedule run`.
- Cần kiểm soát nhiều hơn (đăng ký động, thêm tác vụ có điều kiện) thì hook `schedule.tasks` vẫn có thể dùng.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Chỉ chạy từ `php bin/nomen plugins enable/disable/upgrade/uninstall`; yêu cầu thông thường không đụng đến.
- Thứ tự: migration → `install` (chỉ lần đầu) → `enable`. `enable` nhận một đối số cho biết có phải lần cài đầu tiên không.
- `upgrade($from, $to)` chỉ được gọi khi số phiên bản manifest thay đổi; `$purge` trong `uninstall($purge)` nghĩa là chủ sở hữu trang web yêu cầu xóa cấu hình trang web.
- Nếu callback ném exception, việc kích hoạt / vô hiệu hóa sẽ dừng; danh sách `enabled` không được ghi.
- Chi tiết và cách khôi phục trong [Vòng đời](lifecycle.nomen).

## Lỗi thường gặp

| Triệu chứng | Nguyên nhân |
| --- | --- |
| Danh sách plugin hiển thị `đã kích hoạt nhưng tải thất bại` và log nói «không gọi được» | Tên lớp hoặc phương thức trong `hooks` viết sai, hoặc tiền tố `autoload` không khớp với `namespace` |
| Đổi rồi mà không có tác dụng | Tệp có nhưng chưa thêm vào `enabled`; hoặc opcache chưa làm mới |
| `plugin.json` khai báo `specialPages` mà vẫn 404 | Nếu chữ hoa/thường của khóa đúng, hãy xem `handler` có gọi được không; slug của trang đặc biệt khớp theo chữ thường |
| Mô tả trên trang web tiếng Trung vẫn là tiếng Anh | `i18n/zh-hans.json` thiếu mục này; khóa của `description` chính là câu gốc tiếng Anh |

Khi đọc cấu hình / biến môi trường, với khóa mà 0 là giá trị hợp lệ (như giới hạn trên của một công tắc) **đừng dùng `?:` làm fallback** — trong PHP, `"0"` là falsy, nên 0 do người dùng đặt sẽ âm thầm quay về giá trị mặc định mà không thấy lỗi nào. Dùng `??` cho mảng, và kiểm tra rỗng tường minh cho biến môi trường:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
