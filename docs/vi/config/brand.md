# config/brand.php

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `config/brand.php`

Các giá trị dự phòng liên quan đến thương hiệu: tên trang web, URL, email hỗ trợ, biểu tượng, dòng bản quyền chân trang, liên kết pháp lý. Trình hướng dẫn cài đặt và trang "Cài đặt" trong bảng quản trị ghi vào `installed.php` và cơ sở dữ liệu; các giá trị ở đây chỉ là giá trị khởi tạo ban đầu. Giá trị đã sửa trong bảng quản trị sẽ không ghi đè ngược về đây.

Tổng cộng 18 mục.

## Các mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Biểu tượng trang web: dùng trong tiêu đề, favicon và chân trang. Trống = biểu tượng Nomen đi kèm. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Ảnh xem trước cho mạng xã hội (og:image). Nhiều nền tảng không chấp nhận SVG nên ảnh này tách riêng khỏi biểu tượng trang web. Mặc định là ảnh bìa 1200x630 đi kèm; hãy đặt ảnh của bạn hoặc để trống để bỏ og:image. |
| `loading_logo` | — | false | Dùng biểu tượng trang web làm dấu tải trong lần vẽ đầu tiên. Mặc định false: luôn dùng dấu Nomen đi kèm để hoạt ảnh tải vẫn nhận diện được sau khi thay biểu tượng trang web. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Dòng bản quyền chân trang, do chủ trang web điền. Trống = ẩn. Liên kết dùng dạng [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Trang chính sách công khai và hướng dẫn dành cho nhà phát triển; giá trị trống sẽ ẩn các liên kết tương ứng. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | mảng rỗng | Chính sách của trang web, tối đa ba. role là privacy / terms / other và quyết định mục được dùng thế nào trong hộp chọn đăng ký và liên kết chính sách; label có thể trống với privacy / terms (dùng khóa từ điển) nhưng bắt buộc với other; url trống sẽ ẩn mục đó. Sau khi trang cài đặt trong bảng quản trị được dùng, cơ sở dữ liệu sẽ thắng; đây chỉ là các giá trị mặc định. |
| `additional_terms` | — | mảng rỗng | Điều khoản bổ sung: số lượng mục tùy ý, hiển thị thành một nhóm riêng mà không dùng ba ô chính sách. Mỗi mục: ['label' => ..., 'url' => ...] |
| `legal_links` | — | mảng rỗng | Liên kết pháp lý trên các trang xác thực (đăng nhập / khóa tạm thời), mỗi mục ['label' => ..., 'url' => ...]. Nhãn hiển thị đúng như đã viết; các khóa từ điển như 'Privacy Policy' sẽ được dịch. Trống = dùng lại privacy_url / terms_url / developer_guidelines_url theo thứ tự đó. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Tên đội hỗ trợ dùng trên trang đăng nhập và trang khôi phục; trống = "Support team". |
| `footer_links` | — | mảng rỗng | Liên kết chân trang, thêm khi cần: ['label' => 'Privacy', 'url' => '/privacy'] Khi bật plugin Pages, Brand::footerLinks() cũng thêm một mục docs. |
| `powered_by` | — | true | Ghi công ở chân trang. Tùy chọn: tắt không ảnh hưởng đến bất kỳ giấy phép nào (NOTICE chỉ mang tính tư vấn). Khi bật, nó liên kết đến /special/version; nếu không có JS, href trỏ thẳng đến trang phiên bản. |
