<h1>Khu vực quản trị</h1>

`/admin` là điểm vào của khu vực quản trị. Giao diện là ứng dụng Vue một trang, dữ liệu đi qua `/api/admin/*`, nhưng **trang của plugin vẫn là HTML do máy chủ trả về**, được lớp vỏ nhét vào bảng điều khiển.

## Thanh bên

| Menu | Địa chỉ | Chức năng |
| --- | --- | --- |
| Tổng quan | `/admin` | số liệu thống kê, phiên bản, hoạt động gần đây, trạng thái plugin |
| Quyền | `/admin/permissions` | lưới nhóm × khả năng, ba trạng thái cho phép / từ chối / mặc định |
| Trang chủ | `/admin/homepage` | chế độ trang chủ, tiêu đề, nút, liên kết cuối trang |
| Người dùng | `/admin/users` | danh sách, tìm kiếm, bật/tắt, đổi vai trò, gán nhóm, xem chi tiết |
| Ứng dụng | `/admin/apps` | ứng dụng OAuth: tạo, sửa, đặt lại secret, xóa |
| Phương thức đăng nhập | `/admin/identities` | công tắc của năm phương thức đăng nhập, phương thức đăng nhập mặc định, phương thức xác minh hai bước, quản lý nhà cung cấp bên thứ ba |
| Điểm kết nối | `/admin/mounts` | địa chỉ công khai do plugin chiếm; có thể đổi đường dẫn |
| Phiếu khôi phục | `/admin/recovery` | duyệt đơn kháng nghị |
| Nhật ký hoạt động | `/admin/logs` | bản ghi đăng nhập và thao tác, xuất được CSV |
| Cài đặt | `/admin/settings` | chính sách xác minh hai bước, backend cache và xóa cache, công tắc API của trang web |
| Trang plugin | `/admin/<slug>` | trang do plugin đăng ký, nằm trong các nhóm như «Nội dung» |

Trang plugin được đăng ký bằng `adminPages` hoặc `Admin::page()`; văn bản menu và nhóm do plugin cung cấp.

Mục menu chỉ xuất hiện khi có khả năng tương ứng (ví dụ không có `users.manage` thì không thấy mục «Người dùng»), nhưng sự chặn thực sự nằm ở các endpoint: mỗi `/api/admin/*` đều gắn middleware `can:<khả năng>` của riêng nó. Chi tiết trong [Mô hình quyền](internals/permissions.nomen).

## Trang quyền

Lưới các nhóm và khả năng. Hàng là nhóm, cột là khả năng (các khả năng của lõi nằm trong đó; khả năng do plugin đăng ký tự động xuất hiện).

- Một ô lặp qua ba trạng thái: mặc định → cho phép → từ chối → mặc định. **Từ chối luôn đè lên cho phép**, kể cả khi nhiều nhóm cùng áp dụng.
- «Mặc định» đến từ `config/permissions.php`; quy tắc tạo ra bằng cách nhấp được ghi vào bảng `group_rules` — ô có chấm tròn là ô bị quy tắc cơ sở dữ liệu ghi đè.
- Nhóm ngầm định (`*` / `user`) chỉ được hiển thị; không gán được và không sửa được quy tắc.
- Đặt nhóm `administrator` thành «không được phép gì» cũng lưu được — đó là quyền tự do của chủ sở hữu trang web; sau đó chỉ có thể cứu lại bằng `php bin/nomen group:assign <tài khoản> administrator`.

## Trang người dùng

- Danh sách hiển thị theo UNID — **id tự tăng không xuất hiện trên giao diện**.
- Tìm kiếm được theo tên người dùng / email / UNID.
- «Tạo người dùng mới» tạo tài khoản trực tiếp: tên người dùng, email, tên hiển thị, mật khẩu (để trống sẽ tự động sinh), quốc gia / khu vực, ngày sinh và giới tính đều có thể điền tùy chọn. Tài khoản do quản trị viên tạo được xem là đã kích hoạt, không cần nhận thêm email xác minh.
- Khi để trống email, `tên-người-dùng@0user.nomenid.org` được dùng làm địa chỉ giữ chỗ (trường email của OAuth không thể để trống), địa chỉ này tự động được xử lý như «không bao giờ gửi thư».
- Khi tạo tài khoản có thể đánh dấu «Coi email này là đã xác minh, nhưng không bao giờ gửi thư đến nó». Khi đánh dấu, `users.email_send_disabled = 1`, và **không một email nào trên toàn trang web được gửi đến địa chỉ đó nữa** (`Email::sendDetailed()` chặn ở mọi nơi), thích hợp cho địa chỉ thử nghiệm không tồn tại. Cờ này tự động được xóa khi người dùng đổi sang email mới và xác minh nó; quản trị viên cũng có thể bật/tắt thủ công trên trang chi tiết.
- Thao tác theo hàng: vô hiệu hóa / kích hoạt, đặt làm quản trị viên / gỡ quản trị viên. Hai thao tác này gửi hook `admin.user.status_changed` và `admin.user.role_changed`.
- Trang chi tiết: hồ sơ, danh sách email, thiết bị, trạng thái xác minh hai bước, liên kết bên thứ ba, **nhóm quyền** (đánh dấu rồi lưu, gửi `admin.user.groups_changed`), hoạt động gần đây.
- Trang chi tiết có thể **đặt lại mật khẩu**: nhập mật khẩu mới hoặc để trống để tự động sinh; có thể đánh dấu «gửi mật khẩu mới đến email của họ». Nếu email bị đánh dấu không bao giờ gửi thư, hoặc tài khoản không có địa chỉ dùng được, thư sẽ không được gửi và giao diện giải thích lý do. Việc đặt lại thu hồi mọi token OAuth và các phiên khác của tài khoản đó.
- Menu thả xuống **xác minh hai bước** trên trang chi tiết có thể chọn «không bao giờ bật» (`users.two_factor_disabled = 1`). Mục này đè lên chính sách của trang web — thích hợp cho tài khoản có email là địa chỉ giữ chỗ và không nhận được mã xác minh; khi người dùng tự đổi chính sách trong cài đặt của mình, sự ghi đè này được gỡ bỏ.
- **Xóa tài khoản** chỉ xuất hiện trên trang chi tiết và chỉ dành cho tài khoản thường được tạo trong vòng 7 ngày (không xóa được chính mình, không xóa được quản trị viên khác). Trước khi xóa, tên người dùng, email, quốc gia, ngày sinh và giới tính được ghi vào nhật ký hoạt động (`admin.user_delete`), rồi theo quy trình hủy tài khoản dọn sạch các bảng runtime không có khóa ngoại; hook `user.deleted` vẫn kích hoạt như bình thường.
- Tên cột khi xuất CSV là «ID / ID người thao tác / ID mục tiêu»; giá trị đều là UNID.

## Trang ứng dụng

Tạo ứng dụng cần điền: tên, địa chỉ callback (nhiều cái thì mỗi cái một dòng), scopes, có bắt buộc PKCE không.

- `client_secret` **chỉ hiển thị một lần**; sau đó chỉ có thể đặt lại.
- Đặt lại secret làm secret cũ mất hiệu lực ngay lập tức.
- Xóa ứng dụng **không thu hồi token đã phát hành** (token hết hạn tự nhiên).

## Nhật ký hoạt động

Ghi lại đăng nhập, đổi mật khẩu, thao tác trong khu vực quản trị và thay đổi xác minh hai bước. Có thể lọc theo hành động, phân loại và thời gian.

**Đừng ghi giá trị nhạy cảm vào đó**: mật khẩu, token, secret đều không được — nhật ký sẽ được xuất và sao lưu. `ActivityLog` có một danh sách đen các trường, plugin khi ghi nhật ký cũng phải tránh những trường đó.

## Trang cài đặt

| Khu vực | Đổi được gì |
| --- | --- |
| Xác minh hai bước khi đăng nhập | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, cùng với «xóa cache» (chỉ xóa tiền tố của trang này) |
| API của trang web | công tắc tổng |
| Trang chủ | chế độ, tiêu đề, phụ đề, nút, liên kết |
| Phương thức đăng nhập | công tắc của năm phương thức, phương thức đăng nhập mặc định, phương thức xác minh hai bước |

Thay đổi có hiệu lực ngay lập tức (lưu trong `site_settings`; yêu cầu tiếp theo đọc cơ sở dữ liệu).

## Phiếu khôi phục

Trang duyệt xem được thông tin người dùng điền, tài liệu chứng minh, kết quả đối chiếu với cơ sở dữ liệu và các yếu tố hiện có của tài khoản. Sau khi duyệt qua sẽ gửi liên kết dùng một lần.

Chi tiết trong [Khôi phục tài khoản](recovery.nomen).

## Điểm mù

- **Bảng quản trị không hiển thị id tự tăng**: khi xử lý sự cố hãy dùng UNID, đừng đối chiếu id trong cơ sở dữ liệu.
- **Kiểu dáng của trang plugin**: dùng bộ class `a-*`, đừng tự viết bộ khác (sẽ xung đột với theme của khu vực quản trị).
- **Khu vực quản trị không tối ưu cho thiết bị di động**: trên điện thoại chỉ miễn cưỡng dùng được; thao tác nghiêm túc vẫn trên máy bàn.
- **Ngôn ngữ của khu vực quản trị**: giao diện cố định tiếng Trung (`tIn('zh-hans', ...)`). Đây là thiết kế có chủ đích, không phải thiếu bản dịch.
- **Cache của khu vực quản trị**: `/api/admin/*` không được cache; mỗi lần đều là dữ liệu trực tiếp.

## Danh sách kiểm tra

- [ ] Có ít nhất hai tài khoản quản trị viên (một cái bị khóa vẫn còn cái kia)
- [ ] Phiếu khôi phục có quy trình duyệt rõ ràng (ai duyệt, nhanh thế nào)
- [ ] Nhật ký hoạt động có chính sách lưu giữ (đừng để tăng vô hạn)
- [ ] Trang plugin hiển thị bình thường trong khu vực quản trị
