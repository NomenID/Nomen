<h1>Email và thông báo</h1>

Email phục vụ hai mục đích: **liên quan đến tài khoản** (kích hoạt, khôi phục, mã xác minh hai yếu tố) và **bản sao email của thông báo trong trang**. Khi SMTP chưa được cấu hình, cả hai đều bị bỏ qua một cách âm thầm——chức năng không hỏng, chỉ là người dùng không nhận được.

Cách cấu hình SMTP và thiết lập SPF/DKIM, xem [Email (SMTP)](integrate/smtp.nomen). Trang này nói về cơ chế email và thông báo nội bộ của trang web.

## Mẫu email

| Email | Điều kiện kích hoạt | Mẫu |
| --- | --- | --- |
| Kích hoạt | Sau khi đăng ký | Có sẵn, nút trỏ đến `/activate` |
| Xác nhận đổi email | Người dùng thêm/đổi email | Có sẵn |
| Đặt lại mật khẩu | Người dùng yêu cầu | Có sẵn |
| Mã xác minh hai yếu tố | Đăng nhập cần yếu tố thứ hai và chọn email | Có sẵn (văn bản ngắn) |
| Phiếu khôi phục được duyệt | Được quản trị viên phê duyệt | Có sẵn, nút trỏ đến liên kết dùng một lần |
| Nhắc quản trị viên về phiếu mới | Có khiếu nại mới | Có sẵn, tổng hợp theo cửa sổ thời gian |
| Email thông báo | Sau khi thông báo trong trang được lưu | Theo nội dung thông báo |

Mọi email đều đi qua `EmailTemplate`: tiêu đề thống nhất (tên trang, logo), kiểu nút, chân trang (thương hiệu + email hỗ trợ). **Tên trang, logo và địa chỉ đều lấy từ cấu hình thương hiệu**, đừng viết cứng trong mẫu.

Tiền tố chủ đề là `EmailTemplate::subjectPrefix()`, nội dung có dạng `[Tên trang] chủ đề`.

## Người dùng có thể kiểm soát gì

| Thiết lập | Lưu ở đâu |
| --- | --- |
| Công tắc danh mục thông báo | `user_notification_settings` |
| Địa chỉ email | `user_emails` (email chính quyết định địa chỉ nhận thư) |

Không có bản ghi nghĩa là theo mặc định (gửi). Người dùng thay đổi trong `/settings/notifications`.

## Danh mục thông báo

Thông báo trong trang có ba loại (`NotificationHelper::CATEGORY_LABELS`):

| Loại | Mô tả |
| --- | --- |
| Thông báo hệ thống quan trọng | Liên quan đến bảo mật, **không bị ảnh hưởng bởi công tắc của người dùng** |
| Thông báo hệ thống chung | Loại thông báo của trang |
| Tương tác hệ thống | Có người nhắc đến bạn, thứ của bạn được xử lý, v.v. |

Thông báo quan trọng không thể tắt——tắt nghĩa là người dùng sẽ bỏ lỡ những thư như「mật khẩu của bạn đã bị đổi」.

## Giới hạn tốc độ gửi

| Tình huống | Giới hạn |
| --- | --- |
| Gửi lại email kích hoạt | `email_verify_last_sent_at`, cùng một địa chỉ chỉ gửi một lần trong thời gian ngắn |
| Nhắc quản trị viên về phiếu mới | `admin_notify_window` (mặc định 86400 giây = tối đa một thư mỗi ngày) |

Quy tắc nhắc phiếu: khi**phiếu đầu tiên** vào trong cửa sổ thời gian, ngay lập tức gửi một thư tổng hợp; các phiếu sau trong cửa sổ chỉ được lưu, không gửi, và được gửi kèm khi cửa sổ tiếp theo mở.

## Địa chỉ bị chặn

`config/email-policy.php` chặn các tên miền dành riêng và TLD dành riêng (`example.com`, `.test`, `.invalid` v.v.). Các địa chỉ bị chặn nhận **cùng một thông báo**, không phân biệt lý do theo tên miền.

Thêm tên miền bạn không muốn nhận thư:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Xử lý sự cố email không gửi được

1. Kiểm tra `smtp.host` trong `.env` / `installed.php` có trống không.
1. Tìm `SMTP` hoặc `mail` trong nhật ký lỗi, xem kết quả kết nối và mã lỗi.
1. Thử một lần riêng từ dòng lệnh bằng `swaks` (lệnh nằm trong [SMTP](integrate/smtp.nomen)).
1. Người nhận rơi vào thư rác? Kiểm tra SPF / DKIM / DMARC.

**Trang luôn hiển thị「Đã gửi」**, bất kể thực tế có gửi hay không——điều này nhằm ngăn việc dùng「gửi thành công hay không」để dò xem email có tồn tại. Vì vậy chỉ có thể phán đoán qua nhật ký.

## Sửa mẫu email

Mẫu lõi nằm trong `src/EmailTemplate.php` (cấu trúc) và nội dung email của các bộ điều khiển. Đổi văn bản qua khóa `t()`, đừng sửa trực tiếp chuỗi: email cũng phải theo ngôn ngữ.

```php
$subject = t('Your password was changed');
```

## Bẫy

- **`from_email` không khớp với tài khoản SMTP**: bị bên nhận từ chối.
- **Liên kết tương đối trong email**: người dùng bấm vào thành `http://localhost/...`. Liên kết luôn dùng `base_url` để ghép địa chỉ tuyệt đối.
- **Tệp đính kèm lớn**: đừng nhét tài liệu vào email, chỉ gửi liên kết.
- **Thông tin nhạy cảm trong email thông báo**: email có thể bị chuyển tiếp; nội dung thông báo chỉ ghi「đã xảy ra chuyện gì」, đừng ghi chi tiết.

## Danh sách kiểm tra

- [ ] SMTP đã cấu hình và nhận được một thư qua email thực
- [ ] Tiền tố chủ đề hiển thị tên trang, không phải giá trị mặc định
- [ ] Liên kết trong email là địa chỉ tuyệt đối và mở được
- [ ] Thông báo quan trọng không bị công tắc của người dùng tắt
- [ ] Tên miền bị chặn đã được thêm khi cần
- [ ] Nhật ký lỗi không có lỗi xác thực SMTP
