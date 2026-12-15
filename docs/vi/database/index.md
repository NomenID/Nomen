# Cấu trúc dữ liệu

Cấu trúc bảng dựa trên `database/schema.sql`, trang này được sinh ra từ file đó. Bản SQLite nằm trong `database/schema.sqlite.sql`; nâng cấp dùng các script tăng dần trong `database/migrations/` (chạy bởi `php bin/nomen upgrade`).

| Nhóm | Bảng | Mô tả |
|---|---|---|
| Tài khoản và danh tính | [users](account.md) | Bảng chính của tài khoản. Mỗi dòng là một tài khoản; hash mật khẩu, trạng thái, vai trò và công tắc TOTP đều nằm ở đây. |
| Tài khoản và danh tính | [user_activity](account.md) | Thời gian hoạt động cuối và IP. Được ghi bởi các yêu cầu đã đăng nhập theo khoảng giới hạn tần suất trong `config/activity.php`; danh sách trực tuyến trong trang quản trị cũng đọc bảng này và không đụng tới `users.updated_at`. |
| Tài khoản và danh tính | [user_emails](account.md) | Email của một tài khoản. Một tài khoản có thể có nhiều email, một trong số đó là email chính; đăng nhập, thông báo và khôi phục đều kiểm tra trạng thái xác minh ở đây. |
| Tài khoản và danh tính | [pending_registrations](account.md) | Các đăng ký chờ kích hoạt. Được giữ ở đây sau khi điền xong biểu mẫu đăng ký nhưng trước khi bấm liên kết kích hoạt; bị xóa khi đã kích hoạt hoặc hết hạn. |
| Tài khoản và danh tính | [user_devices](account.md) | Các thiết bị đã đăng nhập. Phân biệt theo `device_id`; ghi lại IP và UA, và `trusted_at` không rỗng nghĩa là quản trị viên trang web hoặc người dùng đã tin tưởng thiết bị này. |
| Tài khoản và danh tính | [user_biometrics](account.md) | Thông tin xác thực WebAuthn / sinh trắc học. Khóa công khai được lưu ở đây, khóa riêng nằm trên thiết bị của người dùng, và khi đăng nhập sẽ thực hiện một lần xác minh chữ ký. |
| Tài khoản và danh tính | [user_totp_secrets](account.md) | Bí mật và trạng thái bật của xác minh hai bước (TOTP). Bí mật nằm trong bảng riêng; xóa một dòng tương đương với tắt xác minh hai bước của tài khoản đó. |
| Tài khoản và danh tính | [user_recovery_codes](account.md) | Mã khôi phục dự phòng. Mỗi mã chỉ dùng được một lần; thời điểm được đánh dấu sau khi dùng, và khi dùng hết thì phải tạo mã mới. |
| Tài khoản và danh tính | [user_temp_keys](account.md) | Khóa tạm thời. Thông tin xác thực dùng một lần được cấp cho các tình huống không tiện nhập mật khẩu; chúng hết hạn và ngừng hoạt động. |
| Tài khoản và danh tính | [user_groups](account.md) | Tư cách thành viên của người dùng trong các nhóm quyền. Một người dùng có thể nằm trong nhiều nhóm cùng lúc và quyền được lấy theo hợp; các nhóm ngầm (`*` / `user`) không được ghi ở đây. |
| Tài khoản và danh tính | [group_rules](account.md) | Các quy tắc ghi đè được viết trên trang "Quyền" của trang quản trị; chúng được ưu tiên hơn giá trị mặc định trong `config/permissions.php`, và xóa một dòng sẽ quay về cấu hình. |
| Tài khoản và danh tính | [permission_groups](account.md) | Nhóm quyền tùy chỉnh được tạo ở trang «Quyền» trong trang quản trị; nhóm tích hợp vẫn được định nghĩa trong `config/permissions.php`. |
| OAuth và nền tảng mở | [oauth_clients](oauth.md) | Ứng dụng OAuth. `client_id` / `client_secret`, danh sách cho phép của callback, các scope được phép và nhà phát triển sở hữu đều nằm trong bảng này. |
| OAuth và nền tảng mở | [oauth_authorization_codes](oauth.md) | Mã ủy quyền dùng một lần. Hiệu lực 10 phút, bị vô hiệu ngay khi đổi lấy token, và mỗi mã chỉ đổi được một lần. |
| OAuth và nền tảng mở | [oauth_access_tokens](oauth.md) | Token truy cập đã cấp. Bảng chỉ chứa hash; văn bản rõ chỉ được trả về cho ứng dụng tại thời điểm cấp phát. |
| OAuth và nền tảng mở | [oauth_refresh_tokens](oauth.md) | Token làm mới. Cũng chỉ được lưu dưới dạng hash; làm mới một lần sẽ vô hiệu ngay token cũ và cấp token mới. |
| OAuth và nền tảng mở | [developers](oauth.md) | Hồ sơ nhà phát triển cho các ứng dụng. Trên nền tảng mở, một nhà phát triển có thể sở hữu nhiều ứng dụng, và ứng dụng trỏ ngược về qua `developer_id`. |
| OAuth và nền tảng mở | [user_authorizations](oauth.md) | Bản ghi về các ủy quyền người dùng cấp cho ứng dụng. Được dùng để quyết định "đã ủy quyền, không cần xác nhận lại" và cho người dùng thu hồi từ trang cài đặt. |
| OAuth và nền tảng mở | [user_app_subjects](oauth.md) | Ánh xạ chủ thể theo ứng dụng. `sub` của OIDC được sinh theo từng ứng dụng, nên cùng một người nhận được giá trị khác nhau từ các ứng dụng khác nhau. |
| Khóa bot | [bot_keys](bot.md) | Bảng chính của BotKey. Chỉ lưu hash SHA-256 của khóa gốc; các nền tảng, scope, danh sách cho phép tài nguyên và thời gian hết hạn đều ở đây. Một khóa có thể bao phủ nhiều nền tảng cùng lúc. |
| Khóa bot | [bot_approvals](bot.md) | Sự kiện phê duyệt BotKey của trang web này. Payload và hash được cố định tại thời điểm tạo; thứ được thực thi sau khi phê duyệt chính xác là bản sao này. |
| Khóa bot | [bot_events](bot.md) | Nhật ký sự kiện nhẹ cho BotKey. Ghi lại các lần gọi khóa, phê duyệt, kết quả thực thi và IP nguồn; khóa gốc không bao giờ được lưu. |
| Đăng nhập bên thứ ba | [identity_providers](identity.md) | Cấu hình nhà cung cấp cho đăng nhập bên thứ ba. GitHub / Google / Microsoft / CaelLabID được cấu hình sẵn và bạn có thể thêm nhà cung cấp OAuth2 của riêng mình. |
| Đăng nhập bên thứ ba | [user_identities](identity.md) | Ràng buộc giữa người dùng và danh tính bên thứ ba. Một tài khoản có thể ràng buộc với nhiều nhà cung cấp; chỉ email đã xác minh mới tự động được gộp vào tài khoản có cùng email. |
| Khôi phục tài khoản và gia đình | [account_recovery_requests](recovery.md) | Vé yêu cầu khôi phục tài khoản. Dữ liệu người dùng điền, bằng chứng tải lên, kết quả xét duyệt của quản trị viên và token khôi phục dùng một lần đều ở đây. |
| Khôi phục tài khoản và gia đình | [family_groups](recovery.md) | Nhóm gia đình. Chỉ dùng khi tính năng tùy chọn `guardians` được bật; một tài khoản trẻ vị thành niên thuộc về một nhóm gia đình. |
| Khôi phục tài khoản và gia đình | [family_members](recovery.md) | Thành viên gia đình và quan hệ giám hộ. Ghi lại ai là người giám hộ của ai, lời mời có được chấp nhận không và mối quan hệ đã kết thúc chưa. |
| Trang web và nội dung | [site_settings](site.md) | Cài đặt trang web có thể sửa trên trang "Cài đặt" của trang quản trị. Lưu dạng khóa-giá trị, ghi đè các giá trị mặc định cùng tên trong `config/`. |
| Trang web và nội dung | [app_meta](site.md) | Siêu dữ liệu của trang web. Ghi lại phiên bản đã cài và trạng thái nâng cấp; `php bin/nomen upgrade` dùng dữ liệu này để quyết định xem có cần chạy migration hay không. |
| Trang web và nội dung | [activity_logs](site.md) | Nhật ký hoạt động. Đăng nhập, đổi mật khẩu và thao tác quản trị đều được ghi ở đây; khu vực quản trị hiển thị theo UNID và plugin ghi qua `ActivityLog::record`. |
| Trang web và nội dung | [notifications](site.md) | Thông báo trong trang. Chỉ sau khi được lưu mới kích hoạt `notification.created`; việc có gửi email hay không do các công tắc theo danh mục của người dùng quyết định. |
| Trang web và nội dung | [user_notification_settings](site.md) | Công tắc cho các danh mục thông báo. Không có dòng nghĩa là mọi thứ theo mặc định; chỉ lưu dòng cho danh mục mà người dùng đã thay đổi. |
| Trang web và nội dung | [cache_items](site.md) | Bảng mà trình điều khiển cache cơ sở dữ liệu dùng. Khi Redis chưa được cấu hình, cache nằm ở đây, lưu thời gian hết hạn và giá trị đã tuần tự hóa theo từng khóa. |
| Trang web và nội dung | [scheduled_tasks](site.md) | Trạng thái chạy của các tác vụ định kỳ. Mỗi tác vụ một dòng, ghi lại khoảng thời gian, lần chạy tiếp theo, khóa chiếm giữ và kết quả cuối; các cột thời gian là Unix timestamp. |
| Trang web và nội dung | [scheduled_queue](site.md) | Hàng đợi cho các tác vụ dùng một lần. `Schedule::soon()` ghi id tác vụ, payload và thời hạn vào đây, được thực thi ở heartbeat kế tiếp; callback được đăng ký trong `schedule.handlers` và closure không bao giờ được lưu. |
| Trang web và nội dung | [scheduled_runs](site.md) | Những gì bộ lập lịch vừa chạy gần đây. Tác vụ thường và tác vụ trong hàng đợi mỗi loại có một dòng; `Schedule::recentRuns()` và `Schedule::running()` đọc bảng này, và các dòng quá 7 ngày bị heartbeat dọn dẹp. |
| Trang web và nội dung | [plugin_migrations](site.md) | Bản ghi thực thi migration của plugin. `php bin/nomen plugins migrate` quyết định cái nào đã chạy dựa trên bảng và tên file. |
