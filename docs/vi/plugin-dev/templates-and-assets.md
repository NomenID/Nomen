<h1>Mẫu và tài nguyên</h1>

HTML của plugin chỉ có hai đường đi: tệp PHP trong `templates/`, hoặc nối chuỗi trực tiếp trong hàm xử lý. **HTML quá hai mươi dòng thì đừng nối** hãy đưa vào mẫu, giao diện còn có thể ghi đè nó được.

## Mẫu

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表页
├── layouts/
│   └── wide.php          插件自带的布局（可选）
└── assets/
    └── example.css
```

Kết xuất (render):

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站点默认布局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的布局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要布局
```

Sau `@` là slug của plugin. Các biến dùng được trong mẫu chính là các khóa của mảng tham số thứ hai (đã qua `extract()`), nên:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

Đoạn chú thích `@var` ở đầu tệp để cho người đọc, không bắt buộc, nhưng trình soạn thảo PHP dựa vào nó để gợi ý hoàn thiện mã, nên đáng để viết.

**Tất cả đầu ra đều phải escape.** Mẫu là PHP thuần, không có lớp escape tự động, nên `<?= $row['title'] ?>` chính là XSS.

### Giao diện có thể ghi đè

Thứ tự tra cứu (`Skins::template()`):

1. Giao diện hiện tại `skins/<skin>/templates/@example/list.php`
1. Giao diện mặc định `skins/<skin>/templates/@example/list.php`
1. Bản thân plugin `plugins/example/templates/list.php`

Bố cục riêng của plugin cũng vậy: giao diện đặt ở `skins/<skin>/layouts/@example/wide.php`. Nghĩa là plugin lo nội dung, giao diện lo hình thức; khi quản trị viên đổi giao diện, trang của plugin đổi theo.

### Đoạn dùng chung đừng tự chép lại

Với những đoạn đã có sẵn trên trang, hãy dùng thứ lõi cung cấp, đừng chép thêm một bản vào plugin:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 语言选择器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移动端抽屉
```

`Skins::template()` trả về một đường dẫn, `require` nó vào là được, biến lấy từ phạm vi hiện tại. Giao diện cũng ghi đè được các đoạn này.

## Tài nguyên tĩnh

Đặt trong `plugins/example/assets/`, được phục vụ qua `/plugin-assets/<slug>/<path>` mà lõi đã đăng ký sẵn.

Tốt nhất là khai báo trong manifest — bố cục sẽ tự động đưa chúng ra, lại ghi rõ được cả phụ thuộc và chỉ tải ở những trang nào:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` là ký tự đại diện (wildcard) cho đường dẫn; để trống nghĩa là toàn trang. Chi tiết các trường xem [các trường trong manifest](manifest.md#assets).

Nếu cần quyết định tải gì theo giá trị lúc chạy, thì đăng ký trong `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Hai cách sẽ được gộp lại và loại trùng; những gì khai báo trong manifest được xếp trước.

Lấy địa chỉ của một tài nguyên (dùng khi tự viết `<img>` trong mẫu):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` sẽ sinh ra `/plugin-assets/example/icon.svg?v=<8 ký tự đầu của hash nội dung>` — đổi tệp là địa chỉ đổi theo, không phải tự sửa `?v=`.

### Có thể phục vụ những loại nào

| Loại | Phần mở rộng |
| --- | --- |
| Kiểu dáng | css |
| Tập lệnh | js |
| Hình ảnh | svg png jpg jpeg gif webp ico |
| Phông chữ | woff woff2 ttf |
| Dữ liệu | json |

Mọi loại khác đều trả về 404. `.php`, `.sql`, `.env`... không bao giờ được phục vụ, và đường dẫn cũng không thể thoát ra ngoài `assets/`.

Phản hồi tài nguyên kèm `Cache-Control: public, max-age=604800` (7 ngày). **Khi đổi tệp mà số phiên bản không đổi**, CDN và trình duyệt có thể vẫn lấy bản cũ; số phiên bản theo mtime của `assetUrl()` giải quyết được điều này, còn nếu tự viết địa chỉ thì tự thêm `?v=<8 ký tự ngẫu nhiên>`.

### CSS dùng biến của trang

Kiểu của plugin phải theo chế độ sáng/tối của trang, đừng viết cứng màu:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

Tham số thứ hai của `var()` là giá trị dự phòng, dùng khi giao diện chưa định nghĩa biến đó. Bảng biến đầy đủ xem tại [tài nguyên tĩnh của giao diện](../skin-dev/assets.nomen). Màu thương hiệu chỉ để làm điểm nhấn, đừng phủ cả khối.

## Bổ sung cho thành phần khác

Có một trường hợp plugin không xuất ra trang, mà bổ sung khả năng cho một thành phần nào đó của lõi. Quy ước là **đối tượng toàn cục + phát hiện khả năng**; lõi không lấy được thì hạ cấp (degrade):

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿这两个字段画 <svg>
    }
};
```

Phía lõi:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件给的能力
} else {
    // 降级：显示文字让用户手动输
}
```

Ví dụ hiện có là plugin `totp-qr`: nó vẽ mã QR xác minh hai bước ngay trong trình duyệt, khóa bí mật không rời khỏi trang; khi chưa cài plugin này, trang cài đặt chỉ hiển thị văn bản khóa. Viết plugin dạng này nhớ rằng **lõi phải chạy được ngay cả khi không biết bạn tồn tại**, đừng để thiếu plugin là màn hình trắng.

## Danh sách kiểm tra

- [ ] Mọi `<?=` trong mẫu đều có `htmlspecialchars()`
- [ ] `@<slug>` khớp với tên thư mục
- [ ] Tài nguyên đều được đăng ký qua `Plugins::style()` / `script()`, không viết tay `<link>` trong mẫu
- [ ] Màu dùng biến CSS, đã thử cả chế độ sáng lẫn tối
- [ ] Đã mở trên điện thoại xem (trang danh sách của plugin dễ tràn ngang nhất)
