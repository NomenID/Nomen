<h1>Trang nội bộ (Pages)</h1>

Viết trang Markdown ngay trong site, không cần lập một site tài liệu riêng. Mặc định phục vụ tại `/w`.

## Kích hoạt

Đi kèm gói cài đặt và bật theo mặc định. Điểm gắn kết:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Có thể đổi điểm gắn kết tại mục «Điểm gắn kết» trong bảng quản trị. `history` nhận giá trị `public`, `editors` hoặc `admin`; nếu đặt `admin` thì chỉ quản trị viên mới xem được lịch sử trang, còn khách truy cập thường (kể cả người có quyền sửa) mở địa chỉ lịch sử sẽ nhận 404. `html` bật theo mặc định, HTML trong nội dung trang được lọc theo danh sách cho phép; nếu đặt `false` thì tất cả được thoát (escape) thành văn bản. `sitemap` bật theo mặc định, `sitemap_interval` là khoảng thời gian tạo lại (giây, 60–86400, mặc định 3600); khi trang thay đổi thì khóa bộ nhớ đệm đổi theo và bản đồ site được tạo lại ngay ở yêu cầu kế tiếp.

## Viết trang

Bảng quản trị → «Nội dung» → Tạo mới, hoặc nhập từ thư mục:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Trang có thể viết bằng Markdown hoặc NomenCode và Pages nhận diện định dạng từ nội dung: `@nomencode` một mình trên một dòng là khai báo và toàn bộ trang được kết xuất bằng NomenCode. Không có khai báo thì đặc điểm xuất hiện đầu tiên quyết định — đặc điểm Markdown như tiêu đề `#`, danh sách, liên kết, hoặc đặc điểm NomenCode như tiêu đề `::`, thẻ nội tuyến; nếu không có cả hai thì dùng Markdown. Tiêu đề và mục lục bên phải vẫn được tạo như thường.
- Nội dung có thể viết HTML trực tiếp: thẻ khối (`<div>`, `<table>`, `<details>` v.v.) đọc đến dòng trống là kết thúc, thẻ nội dòng (`<b>`, `<span>`, `<a>` v.v.) vẫn xen lẫn vào chữ như thường. Thẻ và thuộc tính đều qua danh sách cho phép; tập lệnh, thuộc tính sự kiện và địa chỉ `javascript:` sẽ bị bỏ đi.
- Trang `@nomencode` và mẫu trong `templates/` cũng dùng được HTML; sau khi khai triển tham số mẫu, nội dung vẫn được lọc lại một lượt.
- `--prefix` quyết định đường dẫn trong site (`local-docs/install`).
- `--update` ghi đè trang đã có; nếu không thêm thì chỉ bổ sung trang còn thiếu.
- Thư mục được duyệt**đệ quy**, đừng để ghi chú nội bộ vào thư mục đang nhập.
- Liên kết `.md` tương đối được viết lại thành địa chỉ trong site; tham chiếu xuyên thư mục phải dùng địa chỉ tuyệt đối.

Thêm `?view=nomenpagesraw` vào cuối địa chỉ trang để xem nội dung chưa kết xuất, đầu ra là `text/plain`. Bản nháp chỉ người có quyền sửa lấy được.

## Lịch sử

Mỗi lần lưu đều giữ lại một phiên bản; nút «Lịch sử» ở góc trên bên phải trang dùng để so sánh và khôi phục. Quản trị viên có thể xóa từng phiên bản ở trang lịch sử, hoặc xóa sạch toàn bộ lịch sử của trang; nội dung trang không bị ảnh hưởng. Việc xóa phiên bản sẽ được ghi vào nhật ký hoạt động.

## Thanh bên

`page_menus` có hai chế độ:

- `manual`: ghi mục tay trong bảng quản trị (mặc định cho site cũ).
- `auto`: sinh theo cây slug, thư mục con gộp thành một nhóm, nhóm chứa trang hiện tại được mở rộng. Trang mới tự động xuất hiện.

## Dữ liệu

Hai bảng do plugin tự tạo (`CREATE TABLE IF NOT EXISTS`, không cần chạy migration): `pages` và `page_menus`. Sau khi nâng cấp site cũ, cột mới của `page_menus` sẽ được tự động bổ sung ở lần truy cập đầu tiên.

## Chi tiết

Danh sách địa chỉ, chi tiết nhập, ranh giới giữa mẫu và skin, giới hạn khả năng Markdown: xem [Plugin chính thức / Pages](plugins/pages.nomen)
