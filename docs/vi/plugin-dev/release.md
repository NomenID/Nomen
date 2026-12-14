<h1>Phát hành plugin</h1>

Số phiên bản, README, giấy phép và quy trình phát hành của plugin là hai việc hoàn toàn riêng biệt so với lõi. Nâng cấp lõi không nên buộc plugin phải nâng cấp theo, và plugin cũng không nên cho rằng mình luôn được phát hành đồng bộ với lõi.

## Số phiên bản

`major.minor.patch`, ghi trong `version` của `plugin.json`:

| Vị trí | Khi nào thay đổi |
| --- | --- |
| `patch` | Chỉ sửa lỗi, đổi văn bản hoặc đổi giấy phép |
| `minor` | Thêm khả năng mới (hook mới, trang mới, lệnh mới) |
| `major` | Thay đổi không tương thích: xóa khóa cấu hình, thay đổi cấu trúc bảng, yêu cầu lõi phiên bản mới hơn |

`requires.Nomen` cũng phải sửa theo: nếu dùng giao diện chỉ có ở lõi mới thì nâng giới hạn dưới lên. **Đặt giới hạn dưới thấp hơn một chút không có hại**; đặt quá cao khác nào chặn các trang cũ vẫn còn dùng được.

## Trước khi phát hành

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

Mục 4 rất dễ bỏ sót: `.mysql.sql` viết đúng đến đâu thì bản SQLite vẫn có thể có khác biệt về cú pháp; không thử ở máy cục bộ thì chỉ còn cách chờ người dùng báo lỗi.

## Trong gói nên có gì

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

Đoạn đầu của `LICENSE` là lời khai của chính tác giả, cách một dòng trống rồi đến toàn văn giấy phép; `license` trong `plugin.json` ghi mã định danh SPDX, hai bên phải khớp nhau. Phần đầu của các tệp mã nguồn cũng theo cùng một bộ (thói quen của kho này là bảy dòng: bản quyền, giấy phép, chỉ dẫn đến LICENSE, Source, Project).

## README phải ghi rõ những gì

- Plugin làm gì, cài ở đâu (`enabled` trong `config/plugins.php`)
- Mở những địa chỉ nào: trang đặc biệt, điểm gắn (mount), trang quản trị, route
- Có tạo bảng không, đã chạy những lần di trú nào
- Đã đăng ký những lệnh nào
- Cần những phần mở rộng PHP nào, yêu cầu phiên bản lõi ra sao
- Giấy phép

**Đừng để người bảo trì tiếp theo phải đoán.** Đây là phần duy nhất trong hợp đồng plugin không thể kiểm tra tự động, nhưng lại ảnh hưởng lớn nhất đến việc bảo trì lâu dài.

## Phát hành

```bash
git tag v1.2.0
git push origin main --tags
```

Trong GitHub Release, ghi rõ phiên bản này đã thay đổi những gì (thay đổi người dùng cảm nhận được, không phải tiêu đề commit), rồi đính kèm gói zip hoặc gói mã nguồn. Plugin thường không cần trang tải xuống riêng: `git clone` chính là cách cài đặt.

## Phân phối kèm gói lõi

Nếu plugin được phát hành cùng với gói phát hành của lõi (hiện có sáu: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), phải làm ba việc:

1. Thêm slug vào `$bundledPlugins` trong `code-scripts/build-dist.php` của kho lõi;
1. Danh sách mặc định `enabled` trong `config/plugins.php` quyết định sau khi cài có bật mặc định hay không—**cẩn thận**, bật mặc định nghĩa là mỗi trang mới lại có thêm một mặt tấn công và gánh nặng bảo trì; `search` chính là ví dụ đi kèm gói nhưng tắt mặc định;
1. Thêm một dòng vào bảng plugin chính thức trong `docs/plugins/index.md`.

Kịch bản đóng gói sẽ clone các plugin này vào `plugins/` trước rồi mới đóng gói; thiếu một cái là kịch bản báo lỗi và thoát ngay.

## Phân phối không kèm gói

Plugin vẫn có thể chỉ phát hành trong kho riêng của mình; người dùng clone vào `plugins/<slug>` rồi bật lên. Như vậy gói lõi không phình to vì plugin. `quick-central-login` chính thức là kiểu này.

## Nâng cấp đừng làm mất dữ liệu của người dùng

- Di trú chỉ thêm về phía trước, không sửa tệp đã phát hành.
- Khi đổi tên khóa cấu hình, phải đọc luôn cả khóa cũ (`Plugins::config()` gộp tệp lên trên giá trị mặc định, khóa cũ còn tồn tại là đọc được), rồi xóa ở phiên bản major kế tiếp.
- Gỡ cài đặt plugin**không bằng** xóa bảng. Dữ liệu còn nằm trong cơ sở dữ liệu sau khi người dùng xóa thư mục là điều tốt; nếu thật sự cần dọn dẹp, hãy cung cấp lệnh `example:uninstall` để người dùng tự quyết định.
