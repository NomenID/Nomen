<h1>NomenCode 3.7</h1>

Bản triển khai PHP của NomenCode được phân phối kèm theo lõi (core) và không thể cài đặt riêng; trình phân tích C là một daemon hoặc tệp thực thi tùy chọn. Lõi chỉ hiểu các dạng gốc `{}` / `::` bên dưới; khả năng tương thích Markdown do plugin Pages xử lý, và HTML có thể viết trực tiếp sau khi đi qua bộ lọc danh sách trắng. Phiên bản 2.0 thêm khai triển mẫu (template) và bảng gốc; phiên bản 3.0 thêm HTML an toàn. Theo mặc định, PHP thực hiện phân tích, và chủ sở hữu trang web cũng có thể cài đặt daemon hoặc tệp thực thi NomenCode để chuyển sang trình phân tích C nhanh hơn. 3.7: liên kết chưa giải quyết giữ đích trong href với dấu `?nc-redlink=1`, `@redirect` mặc định 301, và thẻ cùng hàm không xác định sẽ cảnh báo; các lớp ngôn ngữ ở <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a>, khác biệt đầy đủ ở <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## Trong dòng

| Cách viết | Kết quả |
| --- | --- |
| `{b}in đậm{/b}` | **in đậm** |
| `{i}in nghiêng{/i}` | *in nghiêng* |
| `{u}gạch chân{/u}` | <u>gạch chân</u> |
| `{s}gạch ngang{/s}` | ~~gạch ngang~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | chỉ số dưới / chỉ số trên |
| `{mark}tô sáng{/mark}` | <mark>tô sáng</mark> |
| `{small}chữ nhỏ{/small}` | <small>chữ nhỏ</small> |
| `{link:/w/start\|Bắt đầu}` | [Bắt đầu](/w/start) |
| `{url:https://example.com\|Trang web}` | [Trang web](https://example.com) |
| `{img:https://example.com/a.png\|Hình minh họa}` | ![Hình minh họa](https://example.com/a.png) |
| `{br}` | Ngắt dòng |

- Thẻ có thể lồng nhau: `{b}đậm có {i}nghiêng{/i}{/b}`. - Các `{...}` chưa đăng ký được hiển thị nguyên trạng; không gây lỗi và không được thực thi. - Để hiển thị `{b}` theo nghĩa đen, hãy đặt dấu gạch chéo ngược trước dấu ngoặc nhọn để escape; nội dung trong khối `::code` không được phân tích. - Đích liên kết hỗ trợ `plugin:slug`, `/đường dẫn`, `#neo` và `?truy vấn`; các đích khác được giải quyết bởi hook `nomencode.link`, và những đích không giải quyết được hiển thị dưới dạng liên kết đỏ.

## Khối

Các cấu trúc cấp khối gốc đều bắt đầu bằng `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- Mức lồng của danh sách được xác định theo số lượng `*` / `#`. - Khối mã được viết gồm ba phần: `::code php`, nội dung và `::end`; thẻ NomenCode bên trong nội dung không được phân tích.

## Bảng

Bảng được bọc bằng `::table` và `::end`, các hàng được phân tách bằng `|`. Hàng đầu tiên là tiêu đề; hàng thứ hai có thể là hàng căn chỉnh: `:---` căn trái, `---:` căn phải, `:---:` căn giữa. Hàng căn chỉnh không hiển thị trên trang.

| Khóa | Mô tả |
| :--- | ---: |
| `engine` | Triển khai trình phân tích |
| `html` | Có cho phép HTML hay không (`::html` và thẻ trần) |

- `{link:...|...}` trong ô, hoặc `|` trong thẻ mã, không tách cột. - Nếu cần dấu gạch đứng theo nghĩa đen, hãy escape bằng dấu gạch chéo ngược phía trước; trình phân tích bảng sẽ khôi phục nó thành dấu gạch đứng. - Hàng bảng phải được viết bên trong khối `::table`; dòng bắt đầu bằng `|` bên ngoài khối như vậy vẫn là đoạn văn thông thường.

## HTML an toàn

HTML có thể viết trực tiếp trong nội dung; trước khi xuất ra, nó đi qua danh sách trắng. Một thẻ cấp khối trên dòng riêng được tính là một khối HTML:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Thẻ trong dòng được chèn vào văn bản như thường lệ; nội dung mẫu cũng vậy:

```text
温度 <b>26°C</b>，适合出门。
```

Bạn cũng có thể bọc một cấu trúc một cách tường minh bằng `::html` và `::end`, phù hợp khi bên trong có dòng trống hoặc khi bạn muốn rõ ràng:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Các thẻ được giữ lại gồm đoạn văn, tiêu đề, danh sách, bảng, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` và `time`. - `script`, `style`, `iframe`, `object`, điều khiển biểu mẫu, SVG và MathML bị loại bỏ; thuộc tính sự kiện (như `onclick`) và địa chỉ `javascript:` / `data:` cũng không được giữ lại. - Kiểu trong dòng chỉ cho phép các thuộc tính như màu, đường viền, khoảng cách, chiều rộng/chiều cao và căn chỉnh; giá trị chứa `url()` hoặc `expression` bị loại bỏ. - Khối HTML trần chạy cho đến dòng trống; `pre` chạy đến `</pre>` và chú thích đến `-->`. Nội dung của chúng được chuyển cho danh sách trắng nguyên trạng và không còn được phân tích như Markdown hay NomenCode. - Trang web có thể tắt HTML bằng cách đặt `html` thành `false` trong `config/nomencode.php`; khi tắt, `::html` và thẻ trần được hiển thị dưới dạng mã. - Danh sách đầy đủ các thẻ, thuộc tính, giá trị và ví dụ có trong [tài liệu HTML của NomenCode](https://nomenid.org/w/nomencode/html). - Trình phân tích C dòng lệnh áp dụng cùng bộ lọc danh sách trắng; khi xử lý tệp cục bộ do bạn tự viết, hãy thêm `--allow-html` để xuất nội dung `::html` nguyên trạng. Khi Nomen dùng engine C, nội dung có HTML vẫn được PHP lọc, đảm bảo đầu ra nhất quán với các trang Pages.

## Chỉ thị

Dòng điều khiển vẫn là phần gốc của NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` là chỉ thị tích hợp của lõi. Viết trên dòng riêng, nó quyết định địa chỉ này được phục vụ như thế nào mà không để lại dấu vết trong nội dung. Đích có thể viết dưới dạng `target=` hoặc đối số vị trí đầu tiên; mã trạng thái chấp nhận các dạng sau:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Khi không viết mã trạng thái, `redirect_status` từ `config/nomencode.php` được dùng, mặc định là 301. Các trang Pages dùng `NomenCode::redirect()` để lấy đích và trạng thái đã chuẩn hóa; đích không hợp lệ được coi như không được viết, và `way=temporary` từ các trang trước vẫn được nhận diện.

Các chỉ thị có thể bị nhầm lẫn với nội dung phải mang `@`. Các chỉ thị không mơ hồ có thể đăng ký với chế độ viết trần được bật:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

Viết trần chỉ áp dụng cho các tên được đăng ký tường minh; các chỉ thị như `redirect` giữ nguyên `@`.

## Mẫu (Template)

Mẫu được gọi bằng dấu ngoặc nhọn kép; đối số được phân tách bằng `|` và có thể viết dưới dạng `键=值` hoặc đối số vị trí:

```text
{{Notice|type=warning|正文}}
```

Trong nội dung mẫu, `{{{name}}}` đọc đối số của lời gọi, và `{{{name|默认值}}}` dùng giá trị mặc định khi không có giá trị nào được truyền:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- Nội dung mẫu được cung cấp bởi hook `nomencode.template`; bản thân lõi không đọc tệp và không thực thi gì. - Plugin Pages coi các trang đã xuất bản dưới `templates/` là mẫu: `{{Notice}}` đọc trang `templates/notice`. - Mẫu có thể gọi mẫu khác; độ sâu 1–32 (mặc định 16), đầu vào và đầu ra giới hạn 1 MiB, tối đa 512 lần khai triển và tổng ngân sách khai triển 4 MiB; vượt quá thì giữ văn bản gốc và ghi nhật ký. - Đối số mẫu được đánh giá trong lúc khai triển; các chỉ thị như `@redirect` viết trong mẫu cũng được tạo trước rồi mới phân tích. - `{{{name}}}` chỉ có ý nghĩa bên trong nội dung mẫu; trong nội dung thông thường nó giữ nguyên nghĩa đen.

## Dùng cả trang trong Pages

Trang có thể viết bằng Markdown hoặc NomenCode và Pages nhận diện định dạng từ nội dung. `@nomencode` một mình trên một dòng là khai báo và toàn bộ trang được kết xuất bằng NomenCode; tiêu đề tự động có neo và mục lục bên phải cũng đi theo. Không có khai báo thì đặc điểm Markdown hoặc NomenCode xuất hiện đầu tiên trong nội dung quyết định. Mẫu vẫn được lấy từ `templates/`.

## Trình phân tích

Phân tích dùng PHP theo mặc định và hoạt động ngay sau khi cài đặt. **Nên cài thêm một trình phân tích C**: với cùng cú pháp, phân tích và kết xuất nhanh hơn nhiều, rõ nhất ở các trang tài liệu có toàn bộ trang là NomenCode; khi C không khả dụng hoặc báo lỗi, lõi quay lại dùng PHP cho lời gọi đó, không ảnh hưởng đến đầu ra của trang.

Cách nhanh nhất là giữ `nomencode daemon` trực thường trực: khi tiến trình còn sống và cấu hình đã được đọc trước, mỗi lần kết xuất chỉ là một vòng đi-về cục bộ. Giao nó cho trình quản lý dịch vụ như systemd, rồi cho Nomen kết nối với Unix socket:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Không có daemon, bạn cũng có thể khởi động một tiến trình con `nomencode` mỗi lần:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Trên Windows, hoặc khi daemon chạy trên máy khác, hãy dùng `endpoint` với `host:port`; `socket` được ưu tiên. Khi `engine` là `auto`, có bất kỳ một trong `socket` / `endpoint` / `binary` sẽ bật C.

- Trang phiên bản hiển thị bản triển khai hiện tại: bản PHP báo phiên bản ngôn ngữ, ví dụ `3.7 (PHP Edition)`; bản C đọc phiên bản trực tiếp từ daemon hoặc tệp nhị phân, ví dụ `3.7 (C Edition)`, theo sát thay đổi, và kết quả được lưu cache một ngày. - Nếu không kết nối được daemon, hoặc nó trả về status 1 (lỗi phân tích trong nội dung), lời gọi đó chuyển sang `binary`; nếu vẫn thất bại, quay lại PHP. - Trên các máy chủ như panel BaoTa giới hạn `open_basedir` trong thư mục trang web, hãy thêm thư mục chứa socket hoặc thư mục tệp nhị phân vào danh sách cho phép; nếu không, lõi không thấy tệp và xử lý mọi thứ như PHP. - Tiến trình C chỉ dùng để phân tích và kết xuất; mẫu, giải quyết liên kết và lưu cache vẫn thuộc về PHP. - Khi plugin đăng ký thẻ hoặc hàm, Nomen tự động dùng PHP, vì tiến trình C không chạy được callback PHP. - HTML trần và khối `::html` luôn được PHP xử lý, đảm bảo bộ lọc danh sách trắng được áp dụng. - Cả daemon lẫn tiến trình con đều chạy với `--safe`: không đọc cấu hình trang web, không khai triển mẫu tệp và không thực thi Module. - Lõi không cung cấp Module. Các trang web cần Module tự dùng dòng lệnh NomenCode và viết `"modules_enabled": true` trong cấu hình, hoặc thêm `--allow-modules` khi chạy; nếu không có cả hai, Module không khởi động.

## Phần mở rộng plugin

### Khai báo trong manifest

Plugin có thể đăng ký trực tiếp trong `plugin.json` mà không cần thay đổi lõi:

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

Khi plugin được bật và autoloader của nó được gắn, lõi đăng ký các mục này. Callback thẻ là `($inner, $context)` và callback hàm là `($args, $context)`; hàm không đối số có thể viết dưới dạng `{references}` hoặc `{references:}`. Mô tả trường nằm trong [trường manifest](/w/local-docs/plugin-dev/manifest#nomencode).

### Ví dụ Cite

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

Viết `{ref}来源一{/ref}` trong nội dung và `{references}` ở cuối. Các thẻ có trạng thái nên trả về `0` từ `nomencode.render.cache.ttl`, hoặc đưa trang / yêu cầu vào `context` và khóa cache; nếu không, lần kết xuất thứ hai sẽ dùng thẳng cache và danh sách tham chiếu không bao giờ được cập nhật.

### Đăng ký thẻ

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Cách dùng: `{badge}新{/badge}`.

- Trả về chuỗi: được xuất ra sau khi escape dưới dạng văn bản thường. - Trả về `['html' => '...']`: được xuất nguyên trạng; plugin chịu trách nhiệm escape. - Tên thẻ chỉ có thể chứa chữ thường, chữ số và dấu gạch nối.

### Đăng ký hàm

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Cách dùng: `{upper:abc}`. Đối số được chia bằng `|` và khoảng trắng xung quanh bị loại bỏ.

### Hook

| Hook | Mục đích |
| --- | --- |
| `nomencode.link` | Giải quyết đích liên kết nội bộ thành URL; trả về `null` nghĩa là không giải quyết được |
| `nomencode.template` | Cung cấp nội dung mẫu; đối số là tên mẫu và ngữ cảnh, trả về `null` nghĩa là mẫu không tồn tại |
| `nomencode.template.signature` | Phiên bản nội dung mẫu; khi thay đổi, cache phân tích / kết xuất cũ bị vô hiệu |
| `nomencode.tags` | Thêm vào bảng thẻ, trả về `name => callable` |
| `nomencode.functions` | Thêm vào bảng hàm, trả về `name => callable` |
| `nomencode.render` | Thay đổi kết quả trước khi toàn bộ HTML được xuất ra |
| `nomencode.render.cache.ttl` / `.key` | Cache kết xuất; trả về `0` sẽ tắt nó, và khóa phải chứa ngữ cảnh ảnh hưởng đến đầu ra |
| `nomencode.link.cache.ttl` / `.key` | Cache giải quyết liên kết, quy tắc giống như trên |
| `nomencode.parse` | Viết lại kết quả phân tích chỉ thị sau khi nó được tạo ra |
| `nomencode.directives` | Thêm vào bảng chỉ thị `@` |

## Bảo mật

- Đầu ra của thẻ, hàm và liên kết gốc được escape theo mặc định; chỉ khi plugin tường minh trả về `['html' => ...]` mới xuất nguyên trạng. - Liên kết ngoài chỉ cho phép `http` / `https` / `mailto` và địa chỉ tương đối trong trang web; `javascript:` và `data:` không bao giờ trở thành liên kết. - `{...}` chưa đăng ký và thẻ HTML được xử lý như văn bản; HTML chỉ vào qua `::html` và đi qua danh sách trắng.

## Lưu cache

- Kết quả phân tích chỉ thị và khai triển mẫu được lưu cache theo hàm băm của nội dung, mặc định một giờ; phiên bản mẫu đi vào khóa cache. - Kết quả kết xuất và giải quyết liên kết được lưu cache riêng, mặc định một giờ; ngữ cảnh đi vào khóa cache. - Nếu thẻ của bạn trả về nội dung khác nhau theo từng người dùng / yêu cầu, hãy trả về `0` từ `nomencode.render.cache.ttl`, hoặc thêm ngữ cảnh của riêng bạn vào `nomencode.render.cache.key`.
