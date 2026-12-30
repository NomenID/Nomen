<h1>API trang web</h1>

`/nomen-api` là giao diện chỉ đọc để các chương trình bên ngoài lấy dữ liệu; tham số theo thông lệ của MediaWiki: `action=query` kèm `meta` / `list` / `titles`. Lõi có mô-đun thông tin trang và phiên bản; mô-đun liên quan đến trang do plugin Pages tự đăng ký — plugin khác cũng có thể gắn mô-đun của mình trong `boot` theo cùng cách.

## Đăng ký

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

Bốn phương thức đăng ký có cùng chữ ký: `(name, callback, access, description, parameters)`. `parameters` ánh xạ tên tham số sang mô tả tiếng Anh và xuất hiện nguyên văn trong `action=help`; hãy viết mô tả và thông báo lỗi bằng tiếng Anh — đầu ra API không được dịch. Quyền truy cập có ba giá trị:

| Giá trị | Ai đọc được |
| --- | --- |
| `public` | Ai cũng đọc được, kể cả khách ẩn danh |
| `admin` | Phiên quản trị viên, hoặc `Authorization: Bearer` kèm token OAuth của quản trị viên |
| Tên khả năng, ví dụ `users.manage` | Tài khoản đứng sau phiên hoặc token sở hữu khả năng này (đăng ký trước bằng `Permissions::register()`) |

**Viết sai tên quyền sẽ trả 500 ngay lập tức** — không bao giờ được ngầm coi là public cho qua. Đây là chủ ý: lỗi trong kiểm tra quyền phải thật rõ ràng.

Tên khả năng được đăng ký trong `boot()` của plugin; trang «Quyền» trong trang quản trị sẽ có thêm một cột, và quản trị viên trang quyết định cấp cho nhóm nào:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Bốn loại mô-đun

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

Mảng trả về được dùng trực tiếp làm phần thân phản hồi.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

Mảng trả về được hợp vào `query`. Khóa `continue` nếu có sẽ được nâng lên tầng cao nhất (giống MediaWiki) để máy khách dùng nó phân trang.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

Phần lõi ghép `query.pages` theo thứ tự của `titles` và đánh dấu các mục không có trong kết quả của bạn là `missing`. **Thứ tự được phần lõi đảm bảo** — bạn chỉ cần trả về mảng.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Được hợp vào cùng tầng với `query`, phù hợp cho «thống kê nhỏ cấp trang web».

## Tham số

`$params` chứa các tham số chuỗi thô đã gộp (`$_GET` + `$_POST`); hãy tự phân tích và giới hạn `limit`, `offset`, v.v. **Đừng giả định các khóa không gửi có tồn tại** — hãy gán giá trị mặc định cho tất cả. Chỉ callback `prop` mới nhận mảng `titles` đã tách (theo `|`). `titles` đến dưới dạng mảng (tách bằng `|`). **Đừng giả định khóa bị bỏ qua là tồn tại**; hãy luôn cung cấp giá trị mặc định.

Tự giới hạn `limit`. Đừng để một yêu cầu đổ ra cả bảng — API là công khai và sẽ bị quét.

## Lỗi

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Lỗi được trả về thống nhất:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` gọi thẳng `exit`, nên sau đó không cần `return`.

## Thao tác ghi

Phần lõi chỉ lo quyền **đọc**. Muốn cung cấp endpoint ghi, hãy tự bảo vệ chúng:

- Phiên + CSRF: `Api::requireAdmin()` lo quyền; CSRF tự xác minh bằng `Csrf::verify()`
- Token Bearer: tự thiết kế; đừng tái sử dụng token của người khác trong `oauth_access_tokens`

Cân nhắc kỹ trước khi đặt endpoint ghi lên `/nomen-api`: công tắc tổng của nó được thiết kế cho dữ liệu chỉ đọc, nên khi quản trị viên trang tắt nó, endpoint ghi của bạn cũng biến mất theo. Với thao tác ghi, thông thường mở một route thường riêng sẽ rõ ràng hơn.

## Công tắc tổng

Trong «Cài đặt» của trang quản trị có `api.nomen_api`, mặc định bật. Khi tắt, toàn bộ `/nomen-api` trả về 404, kể cả các mô-đun bạn đã đăng ký.

`action=help` liệt kê mọi mô-đun đã cài với mô tả, quyền truy cập và tài liệu tham số — **hãy viết mô tả (đối số thứ tư) và tài liệu tham số (đối số thứ năm) bằng tiếng Anh**; mô tả và thông báo lỗi không đi qua `t()`.

## Thử nghiệm

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Khi trang cục bộ không có URL tĩnh, đường dẫn là `/index.php?page=nomen-api&action=...` (xem [Chế độ không dùng URL tĩnh](../config.nomen)).

## Danh sách kiểm tra

- [ ] Mỗi mô-đun đều có mô tả, đọc được trong `action=help`
- [ ] `limit` có giới hạn trên
- [ ] Truyền `titles` 200 giá trị một lần không sập (truy vấn theo từng phần)
- [ ] Mô-đun công khai không lộ dữ liệu riêng tư của người dùng (không có email, IP hay id nội bộ)
