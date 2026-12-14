<h1>Hành trình của một yêu cầu</h1>

Từ lúc khách truy cập bấm vào liên kết đến khi trình duyệt nhận được HTML, giữa chừng có khoảng hơn mười bước cố định. Khi truy tìm vấn đề kiểu «tại sao chỗ này không có tác dụng» hay «tại sao bị chuyển hướng sang trang khác», đối chiếu theo thứ tự này sẽ nhanh hơn việc rải `var_dump` khắp nơi.

## Các giai đoạn

| # | Ở đâu | Làm gì |
| --- | --- | --- |
| 1 | nginx | Tệp tĩnh được gửi trực tiếp; `try_files` chuyển các yêu cầu còn lại cho `public/index.php` |
| 2 | `public/index.php` | Kiểm tra xem đã cài đặt chưa; chưa cài thì 302 sang `/nomen-install/` |
| 3 | Như trên | Tải `src/I18n.php`; hàm `t()` toàn cục được định nghĩa ở đây |
| 4 | Như trên | Xuất các header an toàn của phản hồi (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Đọc cookie, khôi phục phiên, căn cứ vào `login_ttl` / `login_max_ttl` để quyết định có gia hạn hay không |
| 6 | `I18n::init()` | Xác định ngôn ngữ: `?lang` \> tùy chọn tài khoản \> cookie \> trình duyệt \> mặc định của site |
| 7 | `Plugins::boot()` | Đọc `config/plugins.php`, kiểm tra `requires`, đăng ký autoload / hook / trang đặc biệt / trang khu quản trị / điểm gắn kết, rồi gọi `boot` của từng plugin |
| 8 | Lõi `Nav::add()` v.v. | Đăng ký thanh điều hướng lõi, menu quản trị |
| 9 | Hai cổng chặn | Email chưa xác minh → `/activate`; chế độ khôi phục → `/recovery/secure` |
| 10 | `new Router()` | Route của plugin được nạp trước, route của lõi nạp sau (route lõi trùng tên sẽ ghi đè); route trang plugin ở khu quản trị nằm trước route của lõi |
| 11 | `Router::dispatch()` | Khớp chính xác → khớp có tham số → không khớp thì trả 404 |
| 12 | Controller | Truy vấn cơ sở dữ liệu, kiểm tra CSRF, chuẩn bị dữ liệu |
| 13 | `Response::view()` | `Skins::template()` tìm template → render thành `$content` → `Skins::layoutFile()` tìm layout → xuất ra |
| 14 | `Url::filterHtml()` | Ở chế độ không dùng pseudo-static, viết lại các liên kết nội bộ rồi giao cho trình duyệt |

## Hai cổng chặn (bước 9)

Hai đoạn này chạy **trước** khi định tuyến, nên trang của plugin cũng nằm trong phạm vi quản lý của chúng.

**Cổng xác minh email**: tài khoản đã đăng nhập nhưng chưa xác minh địa chỉ nhận thư nào, trừ trang của chính luồng kích hoạt, đều bị 302 sang `/activate`. Danh sách trắng là `/activate*`, `/logout` và `/settings/emails/verify*`.

Hai trường hợp ngoại lệ không bị chặn:

- `/nomen-api*`: API của site tự xét quyền theo token; nếu bị đẩy sang trang kích hoạt thì không thể truy cập bằng chương trình được.
- `/.well-known/openid-configuration` và `/oidc/*`: tài liệu discovery và khóa công khai của OIDC phải truy cập được ẩn danh.

**Cổng chế độ khôi phục**: sau khi tài khoản vào luồng sửa chữa an toàn, mọi **GET dạng trang** đều bị kéo về `/recovery/secure`, chỉ cho phép `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`. POST / AJAX không bị chặn — bản thân thao tác sửa chữa là POST; chặn thì API sẽ hỏng.

Tự kiểm tra hai trạng thái này trong plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Thứ tự route

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Route của plugin được đăng ký trước, nhưng lõi đăng ký sau sẽ dùng**đường dẫn chính xác trùng tên** để ghi đè. Vì vậy:

- Plugin không ghi đè được các lối vào lõi như `/login`, `/oauth/*` — điều này là cố ý;
- Ngược lại, plugin có thể dùng một route wildcard rất rộng để chặn một lượng lớn địa chỉ — đừng làm vậy.

## Render

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: skin hiện tại → skin mặc định → `templates/` của lõi.
1. Sau khi `extract($data)`, `require` template và đệm thành `$content`.
1. `Skins::layoutFile('default')`: skin hiện tại → **skin mặc định** (không có dự phòng từ lõi, nên skin phải tự mang đủ ba layout).
1. Đệm đầu ra của layout, cho cả đoạn đi qua `Url::filterHtml()` — chỉ viết lại liên kết nội bộ ở chế độ không dùng pseudo-static.

`Response::viewPartial()` thực hiện bước một và bước hai, không bọc layout, trả về chuỗi trực tiếp. Plugin dùng nó khi tự ghép các mảnh cho mình.

## Hook chạy ở bước nào

| Hook | Thời điểm |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | Trong controller, trước và sau khi phiên thay đổi |
| `nav.items` | Khi layout gọi `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | Khi layout đang render (do skin gọi) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | Khi render trang chủ |
| `admin.*` | Trước khi `/api/admin/*` trả dữ liệu |
| `meta.tags` | Sau khi meta trong head được lắp ráp xong |

Danh sách đầy đủ xem [tham chiếu hook](../hooks/index.nomen).

## Thứ tự truy tìm vấn đề

Gặp vấn đề, trước tiên xác định nó nằm ở bước nào:

| Hiện tượng | Khoảng ở bước nào |
| --- | --- |
| Cứ 302 sang `/activate` | Bước 9, cổng email |
| Cứ 302 sang `/recovery/secure` | Bước 9, chế độ khôi phục |
| 404 nhưng địa chỉ đúng | Bước 11 không khớp (route plugin chưa đăng ký? chưa cấu hình pseudo-static?) |
| 500 và trang chỉ có văn bản thuần | `ErrorPage` xử lý cuối cùng; xem nhật ký lỗi |
| Kiểu không tải được | Bước 1 (nginx chặn `/plugin-assets/`) hoặc bước 13 (tài nguyên chưa đăng ký) |
| Liên kết nội bộ toàn biến thành `?page=` | Chế độ không dùng pseudo-static đang bật; bình thường |
