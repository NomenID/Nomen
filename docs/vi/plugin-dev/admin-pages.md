<h1>Trang quản trị</h1>

Vỏ quản trị là ứng dụng Vue một trang; trang của plugin vẫn là **HTML do máy chủ trả về**: giao diện trước lấy `{title, description, tabs, body}` từ `/api/admin/plugin/<slug>` và nhét `body` vào bảng điều khiển. Vậy plugin không cần biết Vue; chỉ cần xuất ra HTML.

## Đăng ký

Viết trong manifest:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Hoặc viết mã trong `boot` (tương đương):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Trường | Mô tả |
| --- | --- |
| `title` | Tên trang, viết nguyên câu tiếng Anh; khi render đi qua `t()` |
| `description` | Dòng mô tả dưới tên trang; cũng đi qua `t()` |
| `handler` | Trả về chuỗi HTML |
| `menu` | Chuỗi = chữ menu; `false` = không vào menu, chỉ truy cập trực tiếp tại `/admin/<slug>` |
| `ability` | Tùy chọn. Khả năng cần để xem trang và gọi API dữ liệu (vd. `bookmarks.manage`); nếu không ghi thì chỉ yêu cầu `admin.access`. Menu, `/api/admin/plugin/<slug>` và bộ điều khiển đều bị chặn theo nó |
| `group` | Tên nhóm thanh bên; nếu không ghi thì xếp ngang với các trang lõi |
| `order` | Càng nhỏ càng đứng trước; các trang lõi dùng 10–30 |

slug chỉ được dùng `a-z`, `0-9` và dấu gạch nối; nếu viết sai sẽ có một dòng trong nhật ký và trang không được đăng ký. Khi tự đăng ký tuyến cho điểm cuối POST của biểu mẫu, cũng phải gắn cùng middleware khả năng đó, đừng chỉ chặn API của trang.

## Tab

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Khi có `tabs` thì `handler` không còn được dùng. Giao diện trước chuyển tab bằng cách đổi `?tab=<id>` và lấy lại JSON, nên handler của mỗi tab phải render độc lập được.

## Biểu mẫu

Thêm `data-admin-ajax` vào biểu mẫu; việc gửi do vỏ đảm nhận: nó POST tới `action` của biểu mẫu, và sau khi thành công bảng điều khiển tự động làm mới.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Muốn hiện hộp xác nhận trước: `data-admin-confirm="Delete this bookmark?"` (chữ bị escape nên cứ viết trực tiếp).
- Muốn quay về trang quản trị sau khi xử lý: kèm `<input type="hidden" name="_return" value="admin">` trong biểu mẫu, tự xử lý trong controller.
- **Bắt buộc có CSRF**: `Csrf::field()` xuất ra trường ẩn; trong hàm xử lý dùng `Csrf::verify()`.
- Liên kết trỏ tới `/admin/...` sẽ do SPA đảm nhận; liên kết ngoài thêm `target="_blank"`.

## Kiểu dáng

Quản trị có sẵn một bộ class; dùng trực tiếp, đừng chép bộ khác:

| Class | Công dụng |
| --- | --- |
| `a-card` | Vùng chứa thẻ trắng |
| `a-table` | Bảng |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Nút bấm |
| `a-input` / `a-select` / `a-textarea` | Điều khiển biểu mẫu |
| `a-field` | Bọc nhãn + điều khiển |
| `a-tabs` | Thanh tab |
| `a-empty` | Trạng thái rỗng |

Cần CSS / JS bổ sung:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Cả hai chỉ xuất ra trong bố cục quản trị. Đường dẫn là địa chỉ tương đối với gốc site, không phải thư mục plugin.

## Sửa trang quản trị của lõi

Mọi danh sách trong quản trị đều mở `filter`; plugin có thể thêm vào dữ liệu (không xóa được ý nghĩa của các trường lõi):

| Móc | Nhận được | Thêm vào |
| --- | --- | --- |
| `admin.menu.items` | Mục menu thanh bên | Mục menu tùy chỉnh (loại không vào sổ đăng ký `pages`) |
| `admin.dashboard.stats` | Số thống kê trang tổng quan | Trừ tài khoản đặc biệt theo tiêu chí của site |
| `admin.dashboard.cards` | Thẻ thống kê trang tổng quan | Thẻ đếm riêng của plugin |
| `admin.dashboard.online` | Người dùng trực tuyến | Lọc danh sách trực tuyến |
| `admin.dashboard.recent_logs` | Hoạt động gần đây | Lọc log gần đây |
| `admin.dashboard.site` | Khối thông tin site trên trang tổng quan | Bổ sung như trạng thái chạy, phiên bản |
| `admin.dashboard.news` | Thẻ tin tức trang tổng quan | Thông báo / tin riêng của plugin |
| `admin.dashboard.data` | Toàn bộ dữ liệu tổng quan | Chỗ dựa cuối: đổi trường hoặc phân trang |
| `admin.site_health.tests` | Danh sách kiểm tra sức khỏe site | Kiểm tra sức khỏe riêng của plugin |
| `admin.users.query` | Truy vấn danh sách người dùng | Thêm `where` / `from` / `order` |
| `admin.users.filters` | Tùy chọn lọc danh sách người dùng | Thêm tùy chọn lọc |
| `admin.users.sorts` | Tùy chọn sắp xếp danh sách người dùng | Thêm cách sắp xếp |
| `admin.users.rows` | Dòng danh sách người dùng | Mỗi người dùng thêm một cột dữ liệu |
| `admin.users.data` | Toàn bộ dữ liệu danh sách người dùng | Chỗ dựa cuối: đổi trường hoặc phân trang |
| `admin.user.detail` | Payload chi tiết người dùng | Thêm một khối vào trang chi tiết |
| `admin.apps.list` / `admin.apps.detail` | Danh sách / chi tiết ứng dụng | Như trên |
| `admin.logs.rows` | Dòng nhật ký hoạt động | Như trên |
| `admin.settings.data` | Dữ liệu trang cài đặt | Thêm một khu vực vào trang cài đặt |
| `admin.settings.saved` | Giá trị cài đặt đã lưu | Lưu vào cơ sở dữ liệu hoặc xóa cache tương ứng |
| `admin.plugin.page.body` | HTML trang quản trị của plugin | Thêm thứ gì đó vào trang của plugin khác (ít dùng) |

### Truy vấn danh sách người dùng

`admin.users.query` nhận `select`, `from`, `where`, `params`, `order`, `limit`, `offset` và `search` / `filter` / `sort` / `page`, rồi trả về cấu trúc tương tự. `where` là mảng các đoạn SQL, `params` là placeholder có tên; `from` và `order` được ghép nguyên xi vào SQL, plugin tự đảm bảo an toàn. Lọc theo bảng liên quan thì dùng `EXISTS`, đừng JOIN một-nhiều, nếu không tổng phân trang sẽ bị trùng. Thêm tùy chọn lọc trong `admin.users.filters`, và trong truy vấn thêm `where` tương ứng theo `filter`.

### Định dạng kiểm tra sức khỏe site

Mỗi mục thêm vào `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` do plugin tự dịch; lõi chỉ phân loại và hiển thị.

Mục tin tức trên trang tổng quan (`admin.dashboard.news`) dùng `{id, title, date, url, priority, summary}`; `priority` dùng `security` / `critical` / `normal` / `feature`, chỉ ảnh hưởng màu huy hiệu.

Khi thêm trường vào `admin.users.rows` chú ý: **đừng cho giá trị nhạy cảm vào**; danh sách quản trị được xuất CSV.

## Một ví dụ hoàn chỉnh

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

Địa chỉ `save` không phải trang `/admin/...` mà là một route POST thường, đăng ký trong `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Đích POST của biểu mẫu quản trị có thể là bất kỳ địa chỉ nào; `data-admin-ajax` chỉ yêu cầu trả về JSON.
