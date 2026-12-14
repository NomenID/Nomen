<h1>Tương thích và nâng cấp</h1>

## Số phiên bản nằm ở đâu

Chỉ có một nơi: `version` trong `config/app.php`. `build-dist.php` lấy tên gói từ đó, `/special/version` hiển thị nó, `/api/version` trả về nó.

`/api/version` **chỉ trả về phiên bản thực sự đang chạy trên trang** (hậu tố `+qb` của bản quickbuild cũng được trả về nguyên dạng), không còn chia hai mức “phiên bản chính thức mới nhất / phiên bản của trang này”.

Muốn biết có bản mới hay không thì xem nguồn phát hành: trang chính thức cung cấp `/official-api/releases/latest` qua plugin `official` (đọc `data/releases.json`), các trang thường không có sẵn endpoint này, chỉ khi trong `config/autoupdate.php` trỏ `feed` về địa chỉ chính thức. Nguồn phát hành kèm địa chỉ tải xuống, SHA-256, mức ưu tiên và phiên bản hỗ trợ tối thiểu.

## Quy trình nâng cấp

Cách chắc chắn nhất là để chương trình tự cài — nó nhận biết được các tệp riêng của trang, tự sao lưu, tự chạy migration:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` và tự động cập nhật dùng chung một `UpdatePackage`: cùng một bộ quy tắc, cùng một bước diễn tập, cùng một bản sao lưu tệp. Danh sách “bỏ qua” mà `--dry-run` in ra chính là những thứ riêng của trang, một byte cũng không động vào.

`upgrade` làm bốn việc: chạy migration phần lõi, bổ sung UNID (mỗi đợt 500 bản ghi), cập nhật bản ghi phiên bản, xóa bộ nhớ đệm tạm. **Nó sẽ không** sửa những thứ trong `config/`, cũng không động vào plugin.

Plugin chạy riêng:

```bash
php bin/nomen plugins migrate
```

### Khi thay tệp bằng tay

Đừng gõ lại danh sách loại trừ bằng tay, hãy sinh nó bằng lệnh:

```bash
php bin/nomen deploy:exclude
```

Lệnh in ra sẵn một dòng tham số rsync, cùng nguồn với quy tắc và logic đóng gói.

## Tệp được chia thành ba loại

Khi đóng gói, mỗi tệp được xử lý theo một trong ba loại, quy tắc chỉ được viết một bản trong `src/PackageRules.php`:

| Loại | Ví dụ | Khi đóng gói |
| --- | --- | --- |
| Riêng của trang | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, thư mục tải lên, `public/.user.ini` | Không ghi đè, không xóa |
| Đã tồn tại thì giữ nguyên | `vendor/`, `composer.json`, `composer.lock`, các tệp khác trong `config/` ngoài `app.php`, `public/assets/brand/` | Thiếu thì bổ sung, có thì không đụng |
| Tệp chương trình | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`… | Ghi đè; thứ bản mới không cần sẽ bị xóa theo danh sách |

`config/app.php` là ngoại lệ duy nhất: nó đi theo bản mới, số phiên bản và các khóa cấu hình mới được phát hành qua nó.

Nếu trên trang có thêm những tệp mà chương trình không biết (template trang chủ tùy chỉnh, dependency tự cài), hãy ghi chúng vào `protect` trong `config/autoupdate.php`, khi đóng gói cũng sẽ không bị đụng đến.

**Tại sao việc này phải viết vào mã nguồn thay vì viết vào tài liệu**: trước đây script đóng gói, lệnh triển khai và tài liệu vận hành mỗi nơi giữ một bản danh sách loại trừ, thêm một tệp riêng của trang phải sửa ba chỗ. Lỡ một chỗ là lần triển khai kế tiếp sẽ xóa mất tệp — không phải không ghi lại, mà là ghi ba bản rồi chúng lệch nhau.

## Thế nào được tính là thay đổi phá vỡ

| Thay đổi | Phá vỡ | Vì sao |
| --- | --- | --- |
| Thêm bảng / thêm cột (nullable) | Không | Dữ liệu cũ không cần động |
| Thêm hook / thêm tham số (thêm vào cuối) | Không | Callback cũ bỏ qua các tham số thừa |
| Đổi thứ tự tham số hook / xóa hook | Có | Callback của plugin sẽ nhận dữ liệu sai vị trí |
| Đổi cấu trúc bảng phần lõi (xóa cột, đổi kiểu) | Có | Plugin có thể đọc cột đó |
| Đổi trường bắt buộc của `plugin.json` | Có | Plugin cũ không tải lên được |
| Đổi tên biến template | Có | Template bị skin ghi đè sẽ nhận undefined |
| Thêm biến template | Không (nhưng skin không dùng đến) | Template cũ bỏ qua biến mới |
| Đổi tên khóa trong `config/` | Có | Cấu hình trang cũ mất hiệu lực, âm thầm quay về giá trị mặc định |

Thay đổi phá vỡ phải nằm ở vị trí `major`, và trong tài liệu nâng cấp phải viết rõ cách migrate.

## Những khác biệt thầm lặng khi nâng cấp trang cũ

Phiền phức hơn cả sập là “không báo lỗi nhưng hành vi đã đổi”:

- Các khóa mới còn thiếu trong `config/installed.php` sẽ dùng giá trị mặc định. Đa số trường hợp không sao, nhưng loại khóa **không ghi tức là true** như `pretty_urls` phải để ý.
- Khi `requires.Nomen` của plugin không được thỏa, plugin sẽ bị **bỏ qua thầm lặng**, chỉ ghi một dòng trong `error_log`. Sau khi nâng cấp nhớ chạy `php bin/nomen plugins list` xem có plugin nào `未启用` không.
- Khi skin thiếu layout, nó sẽ quay về skin mặc định, trông “kiểu dáng hơi kỳ lạ” thay vì báo lỗi.
- `data/build.json` là dấu hiệu của bản quickbuild, gói chính thức không kèm nó; khi chuyển từ bản quickbuild sang gói chính thức phải xóa nó đi, nếu không trang phiên bản sẽ luôn hiển thị thông tin bản build.

## Chế độ không dùng URL tĩnh

`app.pretty_urls` trong `config/installed.php`:

| Giá trị | Hành vi |
| --- | --- |
| `true` / không ghi | Đường dẫn bình thường (`/login`) |
| `false` | Chế độ chuỗi truy vấn (`index.php?page=login`) |

Với trang không bật URL tĩnh, `Router` lấy đường dẫn từ `$_GET['page']`, `Response::redirect()` và các liên kết nội bộ trong template sẽ bị `Url::filterHtml()` viết lại. **Plugin và skin không cần sửa code vì điều này**, nhưng địa chỉ tuyệt đối viết tay phải đi qua `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

`<a href="/example">` tự viết trong chế độ chuỗi truy vấn sẽ bị `filterHtml()` đổi đi (chỉ đổi những địa chỉ không có tệp thực tồn tại dưới `public/`), nên thường không cần bận tâm; nhưng địa chỉ ghép bằng JS thì không đổi được, phải tự gọi `window.Nomen.url()`.

## Môi trường chạy

| Mục | Yêu cầu |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (CI chạy cả ba mức) |
| Extension | `openssl`, `pdo_mysql` hoặc `pdo_sqlite`; tùy chọn: `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Không có `openssl` thì OIDC chỉ phát OAuth thường (không phát id\_token); không có `gd` thì tải lên ảnh đại diện bị hạ cấp thành điền liên kết; không có `fileinfo` thì tải lên dựa vào phần mở rộng tên tệp để nhận diện; không có `redis` thì phiên và bộ nhớ đệm quay về tệp / cơ sở dữ liệu.

**Các lần hạ cấp này đều thầm lặng**, `php bin/nomen doctor` sẽ liệt kê năng lực của môi trường hiện tại.

## Cách viết migration tương thích

Khi viết migration, hãy giả định “phiên bản của trang này có thể rất cũ”:

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Những thay đổi không thể đảo ngược (xóa cột, đổi kiểu) phải nằm riêng một phiên bản, và trước hết cho mọi code đang đọc nó ngừng đọc, rồi mới xóa.

## Danh sách kiểm tra

- [ ] Trước khi nâng cấp đã sao lưu cơ sở dữ liệu và tệp, bản sao lưu không nằm trong web root
- [ ] Cả `upgrade` và `plugins migrate` đều đã chạy
- [ ] Trong `plugins list` không có plugin bị bỏ qua thầm lặng
- [ ] `/api/version` là số mới
- [ ] Trang phiên bản không còn `data/build.json` sót lại
- [ ] Trang không dùng URL tĩnh đã kiểm tra thử các liên kết nội bộ
