<h1>Pages：Tài liệu trong site</h1>

Viết trang Markdown ngay trong site, không cần tách riêng một site tài liệu. Mặc định phục vụ tại `/w`.

## Cài đặt

Kèm theo gói, bật sẵn theo mặc định:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Cấu hình

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` là điểm gắn (mount). Trang “Điểm truy cập” trong bảng điều khiển cũng đổi được (sửa cùng một tệp). Plugin sẽ dùng `/w` làm giá trị dự phòng cho `/` và giá trị rỗng; nên đừng trông cậy vào nó để đặt tài liệu ở đường dẫn gốc——sẽ đụng với trang chủ.

## Các địa chỉ được mở

| Địa chỉ | Ai dùng | Làm gì |
| --- | --- | --- |
| `GET /w` | Công khai | Trang chủ của thư mục, liệt kê các trang nhóm theo thư mục |
| `GET /w/{slug}` | Công khai | Trang đơn, slug hỗ trợ phân cấp (`local-docs/install`) |
| `GET /w/{slug}/edit` | Quản trị viên | Trình soạn thảo Markdown (trước đây là form hiển thị trực tiếp, giờ bảng điều khiển là SPA) |
| `POST /w/{slug}/edit` | Quản trị viên | Lưu |
| `POST /w/{slug}/delete` | Quản trị viên | Xóa |
| `POST /w/-/nav` | Quản trị viên | Lưu thanh bên |
| `GET /w/sitemap` | Công khai | Sitemap của tài liệu (tự động tạo; `/w/sitemap.xml` tương đương) |
| `GET /w/assets/pages` | Công khai | Bảng định kiểu của tài liệu |

Trong bảng điều khiển, dưới “Nội dung” có ba tab: “Tất cả / Đã xuất bản / Bản nháp”, cộng thêm trang “Thư mục” để quản lý thanh bên và bản ghi thư mục.

## Sitemap

`/w/sitemap` (bí danh `/w/sitemap.xml`) được tạo từ các trang đã xuất bản trong cơ sở dữ liệu; không cần cập nhật tay sau khi tạo, sửa hay xóa trang. Bản nháp không xuất hiện; trang `index` của thư mục được xuất ra theo địa chỉ thư mục (`/w/local-docs`) và chỉ giữ `/w/local-docs/index` khi bản thân thư mục đó cũng có một trang cùng tên. Mục trang mang `lastmod`, phản hồi mang `ETag` và `Cache-Control: public, max-age=...` (tối đa 3600 giây).

`sitemap` bật theo mặc định; `sitemap_interval` là khoảng thời gian tạo lại (giây, 60–86400, mặc định 3600). Sau khi tạo, sửa, xóa hay nhập trang, khóa bộ nhớ đệm sẽ đổi theo và lần yêu cầu kế tiếp sẽ tạo lại, không tiếp tục dùng sitemap cũ.

Nếu site đã cấu hình [tác vụ định kỳ](../ops/schedule.nomen), `pages.sitemap` sẽ được tạo trước theo `sitemap_interval`; site không cấu hình cron sẽ tính ngay lúc có yêu cầu và lưu đệm cùng thời lượng đó. Khi đặt `sitemap` thành `false`, `/w/sitemap` trả về 404 và `/sitemap.xml` của lõi cũng xuất ra một `urlset` rỗng.

`/sitemap.xml` ở gốc site do lõi cung cấp, là chỉ mục trỏ tới sitemap của tài liệu này; `/robots.txt` cũng đã trỏ tới nó.

## Bộ nhớ đệm

Danh sách trang được lưu đệm 10 phút, HTML phần nội dung và mục lục của trang này được lưu đệm 7 ngày theo băm của nội dung, sitemap lưu đệm theo `sitemap_interval` (mặc định 1 giờ, được làm mới bởi tác vụ định kỳ; nếu lúc yêu cầu không có thì tính ngay và lưu đệm cùng thời lượng). Tạo, sửa, xóa, nhập trang hay đổi menu thư mục đều khiến số thế hệ +1, khóa cũ lập tức không còn khớp; đổi một ký tự trong nội dung là một băm mới. Trong bảng điều khiển, “Cài đặt → Bộ nhớ đệm → Xóa bộ nhớ đệm” có thể xóa toàn bộ.

## Dữ liệu

Hai bảng do plugin tự tạo (`CREATE TABLE IF NOT EXISTS`, không cần chạy migration):

| Bảng | Lưu gì |
| --- | --- |
| `pages` | Trang: slug, tiêu đề, nội dung (Markdown), trạng thái, thứ tự, tóm tắt, thời gian cập nhật |
| `page_menus` | Bản ghi thư mục: đường dẫn, tiêu đề, tóm tắt, thứ tự, `mode` (`auto` / `manual`) |

Các cột của `page_menus` được **tự động bổ sung**: sau khi site cũ nâng cấp lên 1.2.0, ở lần truy cập đầu tiên plugin tự `ALTER TABLE` thêm `title` / `summary` / `sort_order` / `mode`, không cần chạy migration bằng tay.

## Hai chế độ thanh bên

- `manual`: viết tay một danh sách mục trong bảng điều khiển; site cũ mặc định chế độ này, hành vi không đổi.
- `auto`: sinh trực tiếp theo cây slug. Các thư mục con thành một nhóm; **chỉ chuỗi chứa trang hiện tại được mở rộng**, còn lại thu gọn; nút lá xếp theo `sort_order` rồi theo tiêu đề. Tiêu đề nhóm là liên kết trỏ tới tài liệu đầu tiên trong nhóm (ưu tiên `index`)——không có JS thì chuyển thẳng; có JS thì bấm chỉ mở/thu gọn; bấm bằng Ctrl / nút giữa vẫn mở tab mới như thường.

Sau khi chuyển sang auto, các trang mới thêm sẽ tự xuất hiện ở thanh bên, không cần thêm tay từng mục.

## Điều hướng khi đọc

- **Mục lục trang này**: h2 / h3 trong nội dung tạo ra mục lục; màn hình rộng thì đặt bên phải, màn hình hẹp thì thu thành khối “Mục lục trang này” gấp được ở phía trên nội dung; trang không có h2 / h3 thì không hiển thị. Tiêu đề nào cũng có neo (`## 安装` → `#安装`), nên có thể liên kết thẳng tới một mục.
- **Đường dẫn mảnh (breadcrumb)**: một dòng phía trên nội dung `文档 / 目录 / 子目录 / 当前页`. Tên thư mục lấy từ tiêu đề trong bản ghi thư mục; không có thì dùng tiêu đề trang `index` của thư mục đó; vẫn không có thì thay dấu gạch nối trong slug bằng khoảng trắng.
- **Trang trước / Trang sau**: xếp theo thứ tự thanh bên hiện tại (auto giống menu viết tay); trang không gắn thanh bên thì xếp theo `sort_order` trong cùng thư mục.
- **Thu gọn thanh bên**: màn hình rộng thì thanh trái và thư mục bên phải mỗi bên có một nút “Ẩn”; sau khi thu lại, phía trên nội dung còn một nút nhỏ để mở rộng; trạng thái gấp được ghi trong cookie (`nomen_docs_panes`), giữ nguyên khi chuyển trang và làm mới. Dưới 1080px không hiển thị hai nút này.

## Nhập Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` là tiền tố đường dẫn khi nhập vào site, quyết định slug (`local-docs/install`).
- Tiêu đề xem `title` trong frontmatter trước; không có thì lấy H1 đầu tiên của nội dung (và xóa dòng đó khỏi nội dung); cả hai đều không có thì dùng tên tệp.
- `--update` ghi đè trang đã tồn tại; không thêm thì chỉ bổ sung phần thiếu, trang đã sửa trong site sẽ không bị đè. Nếu tệp không ghi `sort:` thì giữ nguyên thứ tự đã xếp trong site.
- Thư mục là **đệ quy**: đừng đặt thư mục không muốn nhập vào trong thư mục sẽ được nhập (ví dụ để ghi chú nội bộ dưới `docs/`).
- Liên kết `.md` tương đối sẽ được viết lại tự động thành `/w/<前缀>/xxx`; tham chiếu vượt ra ngoài thư mục phải viết địa chỉ tuyệt đối, nếu không sẽ thành liên kết chết.

## Mẫu và skin

Mẫu nội dung (`templates/page.php`, `templates/index.php`) nằm trong thư mục riêng của plugin, **được `require` trực tiếp, skin không ghi đè được**. Lớp bên ngoài dùng `templates/special.php` của lõi, skin có thể ghi đè nó, nên đầu trang và chân trang đồng nhất với site.

Muốn đổi kiểu dáng trang tài liệu:

- Đổi bảng định kiểu: CSS do `GET /w/assets/pages` phục vụ (kèm theo plugin), hoặc thêm quy tắc ghi đè trong skin của mình.
- Đổi lớp vỏ: ghi đè mẫu `special` của lõi; lưu ý nó mang ba biến `hideTitle` / `pageClass` / `extraCss`.

## Cạm bẫy

- **`README` trong slug**: `/w/*` của Pages có danh sách trắng nginx (`pages-mount.conf`); từ nhạy cảm làm slug sẽ không 404; nhưng đừng thử kiểu vượt đường dẫn như `..`.
- **Đổi `base_path` thì địa chỉ cũ không chuyển hướng**: liên kết cũ 404 thẳng; liên kết trong site được viết lại, còn bên ngoài tự xử lý.
- **Nội dung chỉ tồn tại trong cơ sở dữ liệu**: các trang như `/w/readme`, `/w/download` sửa trong bảng điều khiển, không nằm trong kho; `docs/` trong kho chỉ là nguồn nhập.
- **Markdown không hỗ trợ HTML thô**: qua `htmlspecialchars` trước rồi mới dựng; viết `<div>` sẽ hiển thị nguyên văn dạng chữ.

## Danh sách kiểm tra

- [ ] `base_path` không đụng với route khác
- [ ] Nhập đã dùng đúng `--prefix`
- [ ] Chọn đúng chế độ thanh bên (site mới nên dùng auto)
- [ ] Đã bấm qua các liên kết trong site, không có kiểu `/w/../`
