# Mẫu: các phần dùng chung (partial)

> Trang này do `code-scripts/docgen.php` tạo ra; sau khi sửa mã, hãy tạo lại. Sửa đổi thủ công sẽ bị ghi đè.
>
> Nguồn: các điểm gọi `Response::view()` trong mã và `docs-internal/docmeta/templates.json`

### _email_list

Phần danh sách email của tài khoản. Được hiển thị trong chi tiết người dùng ở bảng quản trị, cho thấy trạng thái xác minh của từng email và dấu hiệu email chính.

- Tệp: `templates/_email_list.php`
- Biến: `emails`, `maxEmails`, `recoveryMode`
- Lưu ý: được hiển thị bằng `Response::viewPartial` thành chuỗi nhúng vào JSON; không hiển thị dưới dạng trang riêng.

### _lang_picker

Bộ chọn ngôn ngữ. Khi không có JS, đó là một tập hợp các liên kết thường trỏ tới `/special/lang`; khi có JS, tập lệnh nâng cấp chúng thành menu thả xuống.

- Tệp: `templates/_lang_picker.php`
- Biến: không có (được đưa vào trực tiếp bằng `include`, hoặc phía hiển thị truyền toàn bộ qua `$props` hoặc tương tự)
- Lưu ý: được bố cục skin đưa vào bằng `require`; các biến đến từ phạm vi của bố cục.

### _mobile_menu

Menu dạng ngăn kéo cho thiết bị di động. Lối vào ngôn ngữ chỉ có một đường qua `/special/lang`; trang chủ không mang tham số `rt`.

- Tệp: `templates/_mobile_menu.php`
- Biến: không có (được đưa vào trực tiếp bằng `include`, hoặc phía hiển thị truyền toàn bộ qua `$props` hoặc tương tự)
- Lưu ý: được bố cục skin hiển thị bằng `viewPartial`.

### _site_sky

Nền bầu trời đầy sao. Skin mặc định dùng nó làm lớp dưới cùng của trang; skin không có bầu trời đầy sao sẽ không đưa tệp này vào.

- Tệp: `templates/_site_sky.php`
- Biến: không có (được đưa vào trực tiếp bằng `include`, hoặc phía hiển thị truyền toàn bộ qua `$props` hoặc tương tự)
- Lưu ý: được bố cục skin đưa vào bằng `require`; bản thân nó không nhận biến.

