<h1>Trang và route</h1>

Plugin cung cấp địa chỉ cho bên ngoài theo ba cách, mỗi cách có mục đích khác nhau:

| Cách | Địa chỉ | Phù hợp |
| --- | --- | --- |
| Trang đặc biệt | `/special/<slug>` | Trang trạng thái, trang giới thiệu, trang kiểm tra dành cho quản trị viên |
| Điểm gắn + route | Bạn tự quyết định, mặc định là `/example` | Lối vào chính thức của plugin, chủ trang web có thể đổi đường dẫn |
| Chỉ đăng ký route | Đường dẫn cố định | API nội bộ, nơi phát tài nguyên, địa chỉ callback |

## Trang đặc biệt

Chỉ cần khai báo trong manifest là được, không cần viết route:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

slug có thể chứa dấu gạch chéo, `"pages/allpages"` sẽ là `/special/pages/allpages`, không bắt buộc dùng tiền tố riêng của plugin.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- Hàm xử lý trả về **chuỗi HTML**, phần lõi đặt nó vào khung ngoài `templates/special.php` (tiêu đề, breadcrumb do khung ngoài đảm nhiệm).
- `access` là `public`, `auth`, `admin` hoặc `can:bookmarks.manage` (nhiều cái thì ghi `can:a|b`). `auth` khi chưa đăng nhập sẽ 302 đến trang đăng nhập kèm địa chỉ quay lại; `admin` còn chặn người không phải quản trị viên; `can:` yêu cầu đã đăng nhập và có khả năng tương ứng.
- `styles` là danh sách địa chỉ của các bảng kiểu bổ sung, sẽ xuất hiện trong head của trang; bản thân tệp kiểu phải được phát ra qua route hoặc điểm gắn.
- `title` viết bằng câu tiếng Anh gốc, khi hiển thị sẽ đi qua `t()`.

Lợi ích của trang đặc biệt là không phải lo gì cả: địa chỉ cố định, không chiếm chỗ trong thanh điều hướng, khung ngoài thống nhất với skin của trang web. **Nếu dùng được trang đặc biệt thì đừng tự tạo route.**

## Điểm gắn + route

Điểm gắn khai báo “plugin này chiếm địa chỉ công khai nào”; chủ trang web có thể xem và sửa tại trang “Điểm gắn” trong bảng quản trị:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` chỉ tên khóa trong `config/plugins/<slug>.json`. Khi chủ trang web đổi đường dẫn, giá trị được ghi vào tệp đó và plugin sẽ đọc lại:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` trả về `null` khi plugin chưa được cài; khi dùng nội bộ cho trang của mình có thể rơi về giá trị mặc định.

Route phải được đăng ký trong `boot`, đường dẫn lấy từ `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Tham số đường dẫn

`{name}` khớp một đoạn (không chứa `/`), `{path:.*}` khớp nhiều đoạn. Tham số được truyền vào hàm xử lý theo **tên**:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

Tên phải khớp chính xác với tên trong `{}`. Viết `$name` trong khi route là `{slug}` sẽ báo lỗi tham số.

Có hai cách viết:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

Tham số thứ ba là mảng middleware:

| Tên | Tác dụng |
| --- | --- |
| `auth` | Chưa đăng nhập thì 302 đến `/login`, kèm địa chỉ quay lại |
| `admin` | Trên lớp `auth` còn yêu cầu là quản trị viên, nếu không sẽ 403 |
| `can:<khả năng>` | Yêu cầu người dùng hiện tại có khả năng đó, nếu không thì 403; nhiều cái thì ghi `can:a\|b`, chỉ cần một cái là đủ |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

Trong hàm xử lý POST bạn phải tự kiểm tra CSRF (`Csrf::verify()`), lớp route không làm việc này.

## Hai chốt chặn toàn cục

Hai chốt chặn này — email chưa xác minh và “chế độ khôi phục” — được thực thi trước route:

- Tài khoản có email chưa xác minh sẽ bị 302 đến `/activate`. Trang của plugin không nằm trong danh sách cho phép, **vì vậy đừng mong cung cấp trang cho người dùng chưa xác minh**.
- Khi chế độ khôi phục được kích hoạt, các trang thông thường bị chặn, nhưng giao diện POST của plugin vẫn truy cập được. Chỗ nào thực sự cần chặn thì tự bạn quyết định:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Thứ tự của route

Route của plugin được đăng ký **trước** route của phần lõi, đường dẫn chính xác trùng tên sẽ bị phần lõi đè lên. Vì vậy:

- Muốn đè lên một địa chỉ thì plugin không làm được (điều này là cố ý);
- Đăng ký một route đại diện quá rộng (ví dụ `/{path:.*}`) sẽ chặn sạch mọi địa chỉ của phần lõi, đừng làm vậy.

## Tài nguyên tĩnh

Có hai cách:

1. Thư mục `assets/` + `/plugin-assets/<slug>/<path>`, phần lõi đã đăng ký sẵn, chỉ cần khai báo kiểu:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Tự đăng ký một route để phát tệp (khi cần kiểm tra quyền, hoặc khi tệp không nằm dưới `assets/`). `/plugin-assets/` của phần lõi chỉ phát các loại nằm trong danh sách cho phép (css, js, hình ảnh, font, json), đường dẫn không được vượt ra ngoài `assets/`.

Chi tiết xem [Template và tài nguyên](templates-and-assets.nomen).

## Một ví dụ hoàn chỉnh

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` dùng bố cục mặc định của trang web; muốn plugin tự mang bố cục riêng thì viết `'@<slug>/<布局名>'`, skin vẫn có thể ghi đè.
