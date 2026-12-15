<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Thiên hà tài khoản tự do.

Nomen là phần mềm tự do dùng để làm hệ thống tài khoản cho trang web của bạn: đăng ký, đăng nhập và cấp quyền đều do nó lo. Bạn triển khai một bản, vài trang web thuộc về bạn sẽ dùng chung một hệ tài khoản — người dùng chỉ cần nhớ một danh tính, không phải đăng ký lại ở từng trang.

Dữ liệu tài khoản nằm trên máy chủ của chính bạn, không đi qua bên thứ ba. Mã nguồn được phát hành theo giấy phép GPL-3.0-only, bạn có thể tự triển khai, sửa đổi và phân phối.

Công nghệ sử dụng là PHP + MySQL / MariaDB / SQLite.

## Phiên bản chính thức

- [nomenid.org](https://nomenid.org/): trang chính thức, kèm tài liệu trên trang (`/w`), tải xuống và thông tin phiên bản
- [id.caellab.com](https://id.caellab.com/)

Hai phiên bản dùng chung một phần lõi.

## Cách hoạt động

Nomen chỉ lo tài khoản và danh tính, các trang được kết nối tự quản lý việc riêng của mình. Khi người dùng bấm đăng nhập trên trang A, họ được chuyển sang Nomen để hoàn tất xác thực, rồi quay lại trang A kèm kết quả; khi sang trang B, danh tính đã đăng nhập trước đó dùng được ngay.

Các trang kết nối với Nomen qua OAuth 2.0. Trình khách OIDC chuẩn chỉ cần đọc tài liệu khám phá (`/.well-known/openid-configuration`) là kết nối được luôn.

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Việc có dùng Nomen hay không, có chia sẻ tài khoản với các trang khác hay không, đều do người quản lý của từng trang tự quyết.

## Bắt đầu nhanh

1. Tải bản tương ứng từ [gói phát hành](https://dl.caellab.com/file/nomen/) và giải nén vào thư mục trang
1. Trỏ Web Root vào `public/`
1. Truy cập trang và làm theo trình cài đặt

Cũng có thể cài bằng dòng lệnh: `php bin/nomen install`.

Sau khi cài xong và sau mỗi lần nâng cấp, Nomen gửi một lần đến nomenid.org tên máy chủ, số phiên bản và loại sự kiện (cài đặt / nâng cấp); các bản cài trên máy cục bộ hoặc mạng nội bộ sẽ không gửi. Không muốn gửi thì đặt `enabled` trong `config/report.php` thành `false` — đặt trước khi cài hoặc trước khi nâng cấp đều được.

Nginx cần thêm quy tắc viết lại; môi trường máy chủ, tác vụ định kỳ và nâng cấp xem trong mục [Triển khai](#triển-khai) bên dưới, các chi tiết còn lại trong [INSTALL.nomen](INSTALL.nomen).

## Tính năng

**Tài khoản**

- Một tên người dùng có thể gắn tối đa 5 email, một trong số đó được đặt làm email chính
- Sáu cách đăng nhập: mật khẩu, mã email, khóa tạm thời, Passkey (WebAuthn), đăng nhập bên thứ ba, đăng nhập bằng mã QR
- Đăng nhập bên thứ ba hỗ trợ GitHub, Google, Microsoft, CaelLabID và bất kỳ nhà cung cấp OAuth 2.0 chuẩn nào
- Trạng thái đăng nhập mặc định giữ 30 ngày, mỗi lần dùng lại được gia hạn, tối đa 90 ngày. Tích chọn “This is a public device” thì chỉ có hiệu lực trong phiên trình duyệt
- Xem được thiết bị đang hoạt động và đăng xuất riêng từng phiên
- Ảnh đại diện, ngôn ngữ, tùy chọn giao diện, quản lý email, đổi mật khẩu, xóa tài khoản

**Bảo mật**

- Đăng nhập không mật khẩu bằng Passkey; xác minh hai bước có thể dùng TOTP, mã email, mật khẩu tài khoản hoặc đăng nhập bên thứ ba đã bật; mã khôi phục luôn dùng được
- Cách đăng nhập và cách xác minh hai bước đều bật/tắt được từng cái một trong bảng quản trị; có thể chỉ định cách đăng nhập mặc định cho trang, plugin còn đăng ký được cách đăng nhập mới
- Khi quên thông tin xác thực thì đi theo quy trình khiếu nại: người dùng gửi đơn, quản trị viên xét duyệt, sau khi duyệt sẽ gửi một liên kết khôi phục dùng một lần
- Captcha số học, giới hạn tốc độ đăng nhập và API, các tiêu đề bảo mật phản hồi như CSP

**Cung cấp danh tính và API**

- Luồng mã ủy quyền OAuth 2.0, PKCE chỉ chấp nhận S256
- OpenID Connect: `/oidc/jwks.json`, id\_token kèm nonce
- `/api/userinfo` trả về `sub`, tên người dùng, biệt danh, ảnh đại diện và email theo scope
- Nhà phát triển có thể tự tạo ứng dụng trên nền tảng mở, cấu hình địa chỉ gọi lại và scope
- API trang chỉ đọc: `/nomen-api`
- Khóa Bot (tùy chọn): cấp khóa giới hạn cho script, CI và các trang kết nối, ủy quyền theo nền tảng và scope, có thể đặt danh sách trắng trang và thời hạn, thu hồi bất cứ lúc nào

**Gia đình và bảo vệ trẻ vị thành niên (tùy chọn)**

- Cơ chế đồng ý của phụ huynh, cần điền email phụ huynh
- Phụ huynh có thể đặt lại mật khẩu của con, khóa tài khoản tạm thời, nhưng không xem được thông tin cá nhân khác của con
- Theo quốc gia hoặc khu vực chọn lúc đăng ký, áp dụng quy tắc độ tuổi đồng ý của địa phương

**Tài liệu và tìm kiếm**

- Trang tài liệu tích hợp: nội dung viết được bằng Markdown hoặc NomenCode; có mục lục, thanh bên cây trang và nút trang trước/trang sau, mọi thay đổi đều lưu ảnh chụp, so sánh được từng dòng. Có thể nhập tài liệu, sitemap tự động sinh ra
- Tìm kiếm trên trang mặc định truy vấn cơ sở dữ liệu, có thể chuyển sang Meilisearch, OpenSearch hoặc Elasticsearch
- Thông báo trong trang

**Quản trị và vận hành**

- Bảng quản trị một trang bằng Vue: người dùng, ứng dụng, điểm kết nối, phiếu khôi phục, quyền, nhật ký, thiết bị đầu cuối, thiết lập trang và plugin
- Quyền trong bảng quản trị phân theo nhóm: trên trang “Permissions” gán năng lực cho nhóm, trong chi tiết người dùng tích chọn nhóm, menu và API cùng có hiệu lực
- Các năng lực cài bản cập nhật, chạy tác vụ định kỳ, xóa nhật ký, xóa bất kỳ tài khoản nào và mở thiết bị đầu cuối không nằm trong ký tự đại diện `*` — phải tích riêng cho nhóm; nhóm `superadmin` có tất cả, quản trị viên tạo lúc cài đặt nằm trong đó
- Quản trị viên có quyền thiết bị đầu cuối gõ `sudo` trên trang “Terminal” trong bảng quản trị để vào Nomen Sudo Mode: mở liên kết xác minh, Passkey, TOTP, mã email hay mật khẩu đều được. Trên máy chủ, `php bin/nomen sudo` vào cùng một bộ lệnh
- Trong bảng quản trị tạo tài khoản, đặt lại mật khẩu và tắt xác minh hai bước của một tài khoản; tài khoản do chính mình tạo chưa đủ 3 ngày thì xóa được, còn lại phải xóa trong Nomen Sudo Mode
- Nhật ký hoạt động chia bốn mức theo mức độ quan trọng, lọc được theo mức, loại, người thực hiện, đối tượng; xem được so sánh trước/sau của trường và xuất CSV
- Kiểm tra sức khỏe trang: PHP và extension, cơ sở dữ liệu, quyền thư mục, cron, email, bộ nhớ đệm, cập nhật, ổ đĩa…; plugin có thể thêm mục kiểm tra
- Thẻ hoạt động / tin tức trên trang tổng quan sắp xếp được lên xuống, lưu theo từng quản trị viên
- Tác vụ định kỳ chỉ cần một dòng cron. Không cấu hình cron vẫn dùng được, chỉ là tác vụ định kỳ không chạy đúng giờ
- Tự động cập nhật trong bảng quản trị: bật mặc định, chỉ tự cài bản vá; trước khi cập nhật sao lưu cơ sở dữ liệu và tệp, lỗi thì tự động khôi phục, gói phát hành chính thức có kiểm tra chữ ký
- Bộ nhớ đệm hỗ trợ Redis, tệp và cơ sở dữ liệu; mất kết nối Redis sẽ tự động hạ cấp
- Tiêu đề, nút và mẫu trang chủ đều đổi được trong bảng quản trị, cũng có thể chỉ định một trang nội bộ làm trang chủ

**Giao diện và mở rộng**

- 25 ngôn ngữ giao diện; ngôn ngữ mặc định và việc có cho người dùng đổi ngôn ngữ hay không do chủ trang quyết
- Giao diện thay được, theo gói có sẵn hai bộ, cũng có thể tự viết; người dùng chọn dùng cái nào trong phần thiết lập
- Tính năng mở rộng qua plugin
- Tên trang, biểu tượng, bản quyền, chân trang và liên kết pháp lý đều cấu hình được

Một số tính năng tắt mặc định, có thể chọn lúc cài đặt hoặc sửa `config/installed.php` sau khi cài.

---

## Triển khai

### Môi trường

| Thành phần | Yêu cầu |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Cơ sở dữ liệu | MySQL 8+, MariaDB 10.6+ hoặc SQLite 3.35+, chọn một trong ba |
| Composer | Chỉ cần khi triển khai từ mã nguồn, gói phát hành đã kèm `vendor/` |
| Redis | Tùy chọn, dùng cho giới hạn tốc độ, bộ nhớ đệm và đăng xuất phiên đa thiết bị |
| Node.js | 20.19+ hoặc 22.12+, chỉ cần khi sửa giao diện người dùng |

### Nginx

Cần thêm quy tắc viết lại:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Thiếu dòng này thì thường chỉ mở được trang chủ. Nếu máy chủ không sửa được quy tắc viết lại, có thể tắt “địa chỉ ngắn” trong trình cài đặt và dùng địa chỉ dạng `index.php?page=…`.

Chuẩn bị cơ sở dữ liệu, quyền thư mục, email, GeoIP và xử lý sự cố — xem [INSTALL.nomen](INSTALL.nomen).

### Tác vụ định kỳ

Không cấu hình cron vẫn dùng được, nhưng việc sinh sẵn sitemap của Pages, tác vụ định kỳ của plugin và kiểm tra tự động cập nhật đều phụ thuộc vào nó. Chỉ cần thêm một dòng:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

Trong bảng điều khiển BaoTa: thêm ở “Tác vụ định kỳ → Shell script”, chu kỳ chọn mỗi phút.

Không có cron thì sitemap được tính ngay khi có yêu cầu, tác vụ plugin có thể chạy thủ công trong bảng quản trị.

### Nâng cấp

Từ 1.9.1 trở đi nên dùng `bin/nomen deploy` để cài gói cục bộ: nó diễn tập trước, sau khi xác nhận sẽ tự sao lưu, bỏ qua tệp riêng của trang và chạy migration.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Tự ghi đè cũng được, hãy giữ lại những mục sau:

- `config/installed.php`
- `.env`
- `data/`
- thư mục tải lên

Nếu triển khai bằng Git thì chỉ cần `git pull`. Sau khi cập nhật mã nguồn, chạy:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Triển khai từ mã nguồn còn phải chạy `composer install --no-dev` một lần. `upgrade` thực hiện migration cơ sở dữ liệu của lõi và plugin; yêu cầu sao lưu trước khi nâng cấp xem ở [tài liệu nâng cấp](INSTALL.nomen#nâng-cấp).

Trên trang đã bật tự động cập nhật, các bước này bảng quản trị tự hoàn tất.

### Hỗ trợ phiên bản

Từ 1.20, mỗi phiên bản phụ (x.y) có chu kỳ hỗ trợ cố định, tính từ ngày phát hành x.y.0:

| Giai đoạn | Nhận cập nhật gì | Thời hạn |
| --- | --- | --- |
| Hỗ trợ tính năng | Bản sửa, tính năng nhỏ, bản vá bảo mật | 1 tháng |
| Hỗ trợ bảo mật | Chỉ nhận bản vá bảo mật | Đến 6 tháng sau khi phát hành |

Ngày tháng được chốt ngay lúc phát hành, chỉ lùi chứ không rút ngắn. Phiên bản phụ ra khoảng mỗi tháng một bản.

Hỗ trợ tính năng của 1.11 đến 1.17 đã kết thúc, hỗ trợ bảo mật kéo dài đến 6 tháng sau khi từng bản phát hành; các phiên bản trước 1.11 đã ngừng hỗ trợ hoàn toàn. Ngày của từng dòng xem ở [vòng đời hỗ trợ phiên bản](docs/ops/version-lifecycle.nomen).

Ở lại phiên bản không còn hỗ trợ thì không nhận được bản vá bảo mật. Mục “Nomen support” trong “Site health” của bảng quản trị hiển thị trạng thái phiên bản hiện tại.

---

## Vận hành

`bin/nomen` là lối vào dòng lệnh, không phụ thuộc môi trường Web. Xem đầy đủ trong [docs/cli.nomen](docs/cli.nomen), dưới đây là vài lệnh hay dùng:

| Lệnh | Tác dụng |
| --- | --- |
| `install` | Cài đặt tương tác: tạo cơ sở dữ liệu, nhập bảng, tạo quản trị viên, ghi `config/installed.php` |
| `upgrade` | Chạy sau khi ghi đè tệp phiên bản mới: migration lõi + migration plugin |
| `plugins enable <插件>` | Bật plugin: chạy migration, gọi callback cài đặt, ghi `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Cài gói phát hành cục bộ: diễn tập, sao lưu, bỏ qua tệp riêng của trang, chạy migration |
| `doctor` | Tự kiểm tra: extension, thư mục ghi được, cấu hình, kết nối cơ sở dữ liệu, migration đang chờ |
| `backup [目录]` | Sao lưu cơ sở dữ liệu, mặc định đặt trong `data/backups/` |
| `restore <文件>` | Khôi phục từ bản sao lưu; trước khi khôi phục sẽ sao lưu lại cơ sở dữ liệu hiện tại một lần |
| `user:passwd <账号>` | Đổi mật khẩu trực tiếp, đồng thời thu hồi token của người dùng đó |
| `auth:reset` | Khi mọi cách đăng nhập đều tắt và không vào được bảng quản trị, dùng lệnh này để khôi phục mặc định |
| `sudo [--as <账号>]` | Vào thiết bị đầu cuối dòng lệnh của Nomen Sudo Mode, dùng chung một bộ lệnh với thiết bị đầu cuối trong bảng quản trị |
| `schedule run` / `schedule list` | Chạy tác vụ đến hạn / xem danh sách tác vụ và thời gian chạy tiếp theo |
| `hooks [事件]` | Xem ai đăng ký hook và plugin khai báo những hook nào |
| `update status` / `check` / `run` / `reset` | Tự động cập nhật: xem trạng thái, tìm bản mới, cài ngay, xóa bản ghi lỗi |

Ngoài ra còn có `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list`…, xem tài liệu dòng lệnh.

Xuất cơ sở dữ liệu bằng `php bin/nomen backup`, tệp thì sao lưu trực tiếp thư mục trang, có thể loại bỏ bộ nhớ đệm và tệp tạm; quy trình đầy đủ xem ở [sao lưu và khôi phục](docs/integrate/backup-restore.nomen).

Kiểm tra sức khỏe ở trang “Site health” trong bảng quản trị, cũng có thể gọi `GET /api/admin/site-health`. Vị trí nhật ký và địa chỉ probe xem ở [vận hành hằng ngày](docs/ops/maintenance.nomen) và [nhật ký và giám sát](docs/ops/logs.nomen).

---

## Phát triển và mở rộng

Thêm tính năng thì viết plugin, đổi giao diện thì viết skin, đều không cần đụng đến mã lõi.

### Plugin

Plugin đặt trong `plugins/<slug>/`, mô tả bằng `plugin.json`. Đặt xong thư mục thì chạy `php bin/nomen plugins enable <slug>`, nó sẽ chạy migration, gọi callback cài đặt và ghi vào `config/plugins.php`; `plugins list`, `plugins disable`, `plugins uninstall` cũng tương tự.

Plugin nối vào lõi qua hook, trong tệp kê khai có thể khai báo quyền, thiết lập, tài nguyên tĩnh, tác vụ định kỳ và callback vòng đời; `php bin/nomen hooks` xem được quan hệ đăng ký hiện tại.

Gói phát hành kèm theo bảy plugin:

| Plugin | Tích mặc định lúc cài | Công dụng |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Có | Tài liệu trên trang |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Có | Nền tảng mở cho nhà phát triển |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Có | Đăng nhập bằng mã QR: lấy tài khoản đã đăng nhập trên điện thoại, quét mã QR trên máy tính |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Có, trừ cài bằng dòng lệnh | Tạo mã QR xác minh hai bước ngay tại chỗ |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Không | Tra quốc gia và địa điểm theo IP (cần tự cài geoip2 và mmdb) |
| [`search`](https://github.com/NomenID/plugin-search) | Không | Tìm kiếm trên trang |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Không | Gắn định danh, đăng nhập bằng mã gửi qua giao diện HTTP |

Còn ba plugin nữa không kèm theo gói, cần thì tự cài: `attribution` (ghi nguồn đăng ký), `quick-central-login` (đăng nhập ứng dụng bên thứ nhất không cần xác nhận), `site-notice` (dải thông báo trên trang đăng nhập / đăng ký).

Tài liệu phát triển: [phát triển plugin](docs/plugin-dev/index.nomen)

### Skin

Skin đặt trong `skins/<slug>/`, mô tả bằng `skin.json`, có thể ghi đè bất kỳ mẫu nào — đổi được toàn bộ giao diện hệ thống tài khoản. Skin chính thức phát hành riêng, gói phát hành kèm hai bộ:

| Skin | Mô tả |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Skin mặc định (kèm gói) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Kèm gói, cài xong là chọn được trong thiết lập; sáng / tối theo hệ thống, có nền sao |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Skin nhẹ (cần cài thủ công) |

Tài liệu phát triển: [phát triển skin](docs/skin-dev/index.nomen)

### Giao diện người dùng và kiểm thử

Giao diện người dùng dùng Vue 3 + Vite, mã nguồn nằm trong `frontend/`, kết quả build xuất ra `public/assets/dist/`. Triển khai từ gói phát hành thì không cần tự build.

```bash
cd frontend
npm install
npm run build
```

Kiểm thử không cần cài dependency Composer, bao phủ các logic lõi như TOTP, UNID, captcha, OIDC:

```bash
php tests/run.php
```

### Cấu trúc thư mục

| Đường dẫn | Nội dung |
| --- | --- |
| `src/` | Các lớp lõi: định tuyến, phiên, cơ sở dữ liệu, email, i18n, bộ nhớ đệm, nhật ký hoạt động |
| `controllers/` `templates/` | Xử lý yêu cầu và mẫu PHP |
| `frontend/` | Mã nguồn giao diện Vue + Vite |
| `public/` | Thư mục gốc Web |
| `bin/nomen` | Công cụ dòng lệnh |
| `database/` | Cấu trúc bảng, migration, dữ liệu mẫu |
| `config/` | Cấu hình ứng dụng, thương hiệu, email, nền tảng mở… |
| `locales/` | Chuỗi ngôn ngữ của 25 ngôn ngữ trong lõi (chuỗi của plugin và skin nằm trong `i18n/` riêng của chúng) |
| `plugins/` `skins/` | Plugin và skin |
| `docs/` | Tài liệu kèm gói |
| `tests/` | Kiểm thử |
| `code-scripts/` | Script build và sinh tài liệu (không nằm trong gói phát hành) |
| `scripts/` | Script nền: hàng đợi email thông báo, ghi lại chỉ mục phiên |

---

## Tài liệu

- [Tài liệu trên trang](https://nomenid.org/w): cài đặt, cấu hình, phát triển mở rộng, vận hành
- [docs/README.nomen](docs/README.nomen): mục lục và thứ tự đọc của tài liệu kèm gói
- [INSTALL.nomen](INSTALL.nomen): cài đặt, triển khai, nâng cấp
- [Khóa Bot](docs/ops/bot-keys.nomen): cấp khóa giới hạn cho script và trang bên ngoài
- [Nhật ký thay đổi](https://nomenid.org/w/changelog) và [GitHub Releases](https://github.com/NomenID/Nomen/releases): từng phiên bản thay đổi gì, cùng phần tải xuống
- [SECURITY.nomen](SECURITY.nomen): báo cáo lỗ hổng bảo mật

Tệp nguồn tài liệu viết bằng NomenCode (`README.nomen` và `docs/**/*.nomen`), các tệp `.md` trong kho được sinh bởi `php code-scripts/docs-build.php`.

## Phản hồi và tham gia

Câu hỏi, góp ý, sửa lỗi tài liệu có thể gửi thẳng qua Issue, hoặc liên hệ với chúng tôi qua [trang này](https://caellab.org/who-we-are/contact/).

Nếu là vấn đề bảo mật, hãy xem trước [SECURITY.nomen](SECURITY.nomen), đừng công khai phát tán.

---

## Giấy phép

| Phạm vi | Giấy phép |
| --- | --- |
| Mã nguồn, mẫu, cấu hình và chuỗi ngôn ngữ (kho lõi và gói phát hành) | [GPL-3.0-only](LICENSE) |
| Tài liệu và văn bản trợ giúp (`docs/`, `README.md`, `INSTALL.md`…) | [CZS v1](LICENSES/CZS-v1.txt) |
| Nội dung trang của trang chính thức [nomenid.org](https://nomenid.org/) (trừ những phần có tuyên bố riêng) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

Phần mềm dùng GPL-3.0-only — chỉ bản 3, không kèm “hoặc bất kỳ phiên bản mới hơn”. Tài liệu và văn bản trợ giúp dùng CaelLab Zero Subject License, Version 1 (CZS v1), tài liệu nội bộ trên trang chính thức (`/w`) cũng được cấp phép theo giấy phép này.

Mã nguồn, plugin, skin, tài liệu và chuỗi ngôn ngữ do Nhóm NomenID Team và những người đóng góp khác cùng hoàn thành. Dòng bản quyền ghi chủ bản quyền, không phải danh sách tác giả đầy đủ.

### Về NOTICE

[NOTICE](NOTICE) không phải giấy phép, cũng không kèm điều kiện nào, chỉ là một vài khuyến nghị:

- Giữ lại tuyên bố bản quyền, tuyên bố giấy phép và ghi công tác giả. Khi phân phối thì GPLv3 vốn đã yêu cầu; tự triển khai thì chỉ là khuyến nghị.
- Giữ lại trang phiên bản `/special/version`, nó liệt kê ghi công của chương trình, PHP, cơ sở dữ liệu, thư viện phụ thuộc, plugin và skin. Giấy phép riêng của plugin và skin có thể yêu cầu hiển thị tuyên bố, điểm này cần bạn tự đối chiếu.
- Nomen chưa sửa đổi có thể tiếp tục gọi là Nomen; fork đã sửa mã nguồn nên đổi tên khác. Tên và logo không nằm trong phạm vi cấp phép của GPLv3, đây chỉ là đề nghị, không phải giấy phép nhãn hiệu.
- Một khi phân phối, mọi yêu cầu của GPLv3 lại có hiệu lực: cung cấp mã nguồn, giữ tuyên bố bản quyền và giấy phép, đánh dấu thay đổi. Đổi tên không tính là phân phối, cũng không miễn các nghĩa vụ này.

Dòng “Powered by Nomen” trên trang có thể tắt trong `config/brand.php`, tùy bạn.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
