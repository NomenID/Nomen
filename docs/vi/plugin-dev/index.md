<h1>Viết một plugin</h1>

Plugin là một thư mục `plugins/<slug>/` chứa `plugin.json` bên trong. Cài plugin không cần sửa mã lõi: chỉ cần đưa nó vào `plugins/` rồi kích hoạt bằng `php bin/nomen plugins enable <slug>` (lệnh này ghi tên thư mục vào trường `enabled` của `config/plugins.php`).

Bài viết này bắt đầu từ kho skeleton và từng bước biến nó thành một plugin dùng được. Các bài tiếp theo lần lượt nói về manifest, hook, trang, khu quản trị, template, slot giao diện, migration, API và đa ngôn ngữ.

## 1. Lấy skeleton

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Hoặc chỉ cần copy cả thư mục. Skeleton đã có sẵn một trang đặc biệt, một hook và một stylesheet:

```
example/
├── plugin.json            清单
├── src/Plugin.php         boot + 钩子处理函数
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Kích hoạt nó:

```bash
php bin/nomen plugins enable example
```

Bước này chạy migration của riêng plugin, gọi callback `install` / `enable` trong manifest, rồi ghi `config/plugins.php`. Bạn cũng có thể sửa trực tiếp mảng `enabled` trong file đó — hiệu quả tương tự, chỉ là bỏ qua callback.

Truy cập `/special/example` để thấy bảng nhỏ đi kèm skeleton; phía trên trang đăng nhập sẽ có thêm một dòng thông báo.

```bash
php bin/nomen plugins list
```

Sẽ liệt kê tất cả plugin và ba trạng thái: `đã kích hoạt` / `chưa kích hoạt` / `đã kích hoạt nhưng tải không thành công`. Phía trên dòng tải lỗi thường có thêm một dòng nêu lý do, ví dụ `yêu cầu Nomen >=1.5.0, hiện tại 1.3.10`.

## 2. Điều gì xảy ra khi có yêu cầu đến

1. `public/index.php` gọi `Plugins::boot()`.
1. Đọc `enabled` từ `config/plugins.php`, sắp xếp thứ tự theo `requires.plugins`, rồi lần lượt đọc từng `plugins/<slug>/plugin.json`.
1. Kiểm tra `requires` (phiên bản Nomen, extension PHP, plugin phụ thuộc). Không đáp ứng thì plugin bị bỏ qua, ghi một dòng vào `error_log` và không hiển thị gì trên trang.
1. Đăng ký tiền tố PSR-4 của `autoload`, gắn `hooks`, `provides`, `permissions`, `settings`, trang, điểm gắn kết, `assets` và `schedule`, rồi mới gọi `boot` sau cùng.
1. Route của lõi được đăng ký sau route của plugin, nên plugin không thể ghi đè các điểm truy cập như `/login` hoặc `/oauth/*`.

`boot` chỉ chạy một lần, thích hợp để đăng ký route, trang quản trị và lệnh CLI. **Đừng** truy vấn cơ sở dữ liệu, gửi thư hay ghi log trong `boot` — nó chạy ở mỗi yêu cầu.

## 3. Thay đổi đầu tiên: đổi slug

Slug trong skeleton là `example`; đổi thành tên của bạn (ví dụ `bookmarks`) cần sửa bốn chỗ:

| Vị trí | Đổi gì |
| --- | --- |
| Tên thư mục | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, tiền tố của `autoload` và tên class trong `boot` và các hook |
| `src/Plugin.php` | dòng `namespace Nomen\Plugin\Bookmarks;` |
| Phần đăng ký `Assets` | `Plugins::style('bookmarks', 'bookmarks.css')`, kèm đổi tên file tài nguyên |

Tiền tố namespace theo thông lệ là `Nomen\Plugin\<slug viết hoa chữ cái đầu>`, thư mục là `src/`. Tên class và tên file phải khớp nhau, PSR-4 mới tìm thấy.

## 4. Sửa trang này

`renderStatus()` trong `src/Plugin.php` trả về chuỗi HTML và lõi đưa nó vào khung của trang đặc biệt:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<template>', $data)` render `templates/status.php` và trả kết quả dưới dạng chuỗi. Dữ liệu truyền qua mảng kết hợp và dùng trực tiếp như biến trong template (sau khi `extract()`).

Mọi đầu ra trong template đều phải được escape — đây là yêu cầu bắt buộc:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Đổi nội dung nghĩa là đổi từ điển

Khóa của `t()` là **câu gốc tiếng Anh**, không phải định danh ngắn. `t('Bookmarks')` ở site tiếng Anh hiển thị nguyên văn; ở site tiếng Trung nó tìm bản dịch của `"Bookmarks"` trong `i18n/zh-hans.json`; không tìm thấy thì quay về câu tiếng Anh.

Vì vậy, thêm một câu nội dung mới phải làm hai việc: viết `t('English sentence.')` trong code, rồi thêm câu đó vào `i18n/en.json` (khóa = giá trị) và `i18n/zh-hans.json` (khóa = bản dịch tiếng Trung). Các ngôn ngữ khác thiếu thì chỉ quay về tiếng Anh, không báo lỗi.

## 6. Gỡ lỗi

- **Màn hình trắng / 500**: xem nhật ký lỗi PHP (`/www/wwwlogs/<tên miền>.error.log`; trên máy cục bộ xem đầu ra của `php -S`). Plugin tải không thành công chưa chắc là lỗi nghiêm trọng; `plugins list` sẽ đánh dấu.
- **Sửa rồi không có tác dụng**: nếu opcache bật và tắt kiểm tra dấu thời gian thì phải reload PHP-FPM; file PHP thường sẽ có tác dụng sau khi lưu và làm mới trang.
- **Route 404**: `Plugins::route()` chỉ có tác dụng trong `boot`; dù đã khai báo điểm gắn kết trong `plugin.json` thì vẫn phải tự đăng ký route.
- **Hook không chạy**: trước tiên dùng `php bin/nomen plugins list` để xác nhận plugin `đã kích hoạt`, rồi kiểm tra tên class và tên method trong `hooks` của manifest có viết đúng không.

## 7. Những điều không nên làm

- **Đừng ALTER bảng của lõi.** Cấu trúc bảng của lõi không phải API plugin và sẽ thay đổi khi nâng cấp. Muốn lưu dữ liệu thì dùng bảng riêng của plugin (xem [Migration và lệnh](migrations.nomen)).
- **Đừng nhét `vendor/` vào thư mục plugin.** Cài dependency ở thư mục gốc của dự án; plugin dùng thẳng autoload.
- **Đừng ghi bí mật, token hay mật khẩu vào `ActivityLog` hoặc nội dung thông báo.** Khu quản trị và bản xuất CSV sẽ đưa chúng ra ngoài.
- **Plugin chạy PHP với toàn quyền**, ngang với mã của site. Chỉ cài những plugin bạn tin tưởng.

## Tiếp theo

| Muốn xem gì | Đi đâu |
| --- | --- |
| Từng trường của `plugin.json` | [Các trường manifest](manifest.nomen) |
| Viết mô tả, đăng ký cú pháp | [NomenCode](../nomencode.nomen) |
| Gắn hook để đổi hành vi | [Hooks](hooks.nomen) |
| Thêm trang, route và điểm truy cập công khai | [Trang và route](pages-and-routes.nomen) |
| Thêm trang quản trị | [Trang quản trị](admin-pages.nomen) |
| Gắn UI vào trang giao diện | [Slot giao diện](ui-slots.nomen) |
| Template và tài nguyên tĩnh | [Template và tài nguyên](templates-and-assets.nomen) |
| Tạo bảng, chạy migration, đăng ký lệnh | [Migration và lệnh](migrations.nomen) |
| Kích hoạt, tắt, gỡ cài đặt, nâng cấp | [Vòng đời](lifecycle.nomen) |
| Thêm module cho `/nomen-api` | [API của site](api.nomen) |
| Đa ngôn ngữ | [Đa ngôn ngữ](i18n.nomen) |
| Polling trạng thái di động | [Trạng thái di động và xác nhận trên điện thoại](mobile-status.nomen) |
| Phát hành | [Phát hành](release.nomen) |
