<h1>Khôi phục tài khoản</h1>

Con đường cuối cùng khi mất hết mật khẩu, email và xác thực hai yếu tố. **Đây là quy trình xét duyệt thủ công, không phải đặt lại tự động**——điều này được thiết kế có chủ đích, vì đặt lại tự động khác nào mở cửa cho kỹ thuật xã hội.

## Quy trình

```
Người dùng gửi đơn  →  Phiếu yêu cầu pending  →  Quản trị viên xét duyệt
                                 ├─ Từ chối → rejected (người dùng chỉ thấy phản hồi chung, không tiết lộ lý do)
                                 └─ Duyệt → approved, gửi liên kết khôi phục dùng một lần (7 ngày)
                                             ↓
                                       Người dùng bấm liên kết → sửa chữa bảo mật bắt buộc
                                             ↓
                                      completed (mật khẩu mới + xác thực hai yếu tố mới)
```

## Phía người dùng

Lối vào: `/recovery`.

1. Điền thông tin tài khoản (tên người dùng, email có thể có, ngày sinh/giới tính đã khai khi đăng ký, v.v.).
1. Để lại thông tin liên lạc.
1. Tải lên tài liệu chứng minh (không bắt buộc, tối đa 5 tệp, mỗi tệp 1MB).
1. Gửi.

Sau khi gửi sẽ đến `/recovery/sent`; **dù phiếu yêu cầu có thực sự tồn tại hay không, thông báo hiển thị vẫn giống nhau**——để tránh bị dùng để dò tìm tài khoản.

Các API liên quan:

| Đường dẫn | Tác dụng |
| --- | --- |
| `POST /recovery` | Gửi đơn |
| `POST /recovery/upload` | Tải lên tài liệu chứng minh (lưu tạm) |
| `GET /recovery/ticket` | Kiểm tra trạng thái phiếu của mình |
| `GET /recovery/secure` | Trang sửa chữa bảo mật vào qua liên kết dùng một lần |
| `POST /recovery/secure/finish` | Gửi mật khẩu mới / xác thực hai yếu tố mới, kết thúc chế độ khôi phục |

## Phía quản trị viên

Trang "Khôi phục" trong bảng điều khiển quản trị liệt kê các phiếu; có thể thấy:

- Thông tin người dùng đã điền và **kết quả đối chiếu với cơ sở dữ liệu** (ngày sinh/giới tính có khớp không, `birth_date_match` / `gender_match`).
- Tài liệu chứng minh đã tải lên.
- Tài khoản này còn những yếu tố khả dụng nào (có mật khẩu không, có email đã xác minh không, có TOTP không) — cơ sở để đánh giá độ tin cậy.

Thao tác xét duyệt thực hiện qua `POST /admin/recovery/{unid}/{approve,reject}` v.v.; phiếu được xác định theo UNID, không lộ id tự tăng.

Sau khi duyệt, hệ thống gửi email chứa liên kết dùng một lần; liên kết chứa hàm băm (hash) của token, và **chỉ dùng được một lần**.

## Chế độ khôi phục

Khi người dùng mở liên kết, tài khoản bước vào "chế độ khôi phục":

- Mọi **trang GET** trừ các trang cần cho việc sửa chữa đều bị 302 đến `/recovery/secure`.
- POST / AJAX không bị chặn (bản thân thao tác sửa chữa là POST).
- Danh sách cho phép: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Để kiểm tra trạng thái này trong plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // Tài khoản này đang bị sửa chữa bắt buộc. API riêng của plugin có nên từ chối không?
}
```

Khi sửa chữa hoàn tất, trạng thái chuyển thành `completed` và chế độ khôi phục được gỡ bỏ.

## Dữ liệu

`account_recovery_requests`:

| Trường | Mô tả |
| --- | --- |
| `unid` | Mã hiển thị bên ngoài, dùng trong URL của bảng điều khiển |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Kết quả đối chiếu giữa thông tin người dùng điền và cơ sở dữ liệu |
| `recovery_token_hash` | Hàm băm token của liên kết dùng một lần |
| `recovery_token_expires_at` | 7 ngày |
| `recovery_token_used_at` | Thời điểm đã dùng |
| `admin_note` / `reviewed_by` / `reviewed_at` | Bản ghi xét duyệt |

Tệp tài liệu chứng minh được đặt trong `public/assets/recovery/`; **chỉ quản trị viên mới truy cập được**, đừng để vào thư mục công khai.

## Giới hạn tần suất

| Mục | Mặc định |
| --- | --- |
| Gửi đơn theo IP | 5 lần / giờ |
| Tải lên theo IP | 40 lần / giờ |
| Dọn ảnh tạm | Xóa nếu không gửi trong vòng 2 giờ |
| Liên kết dùng một lần | 7 ngày |

Tất cả nằm trong các khóa `recovery_*` ở `config/app.php`.

## Cạm bẫy

- **Thư mục tài liệu chứng minh phải ghi được nhưng không thực thi được**: `public/assets/recovery/` không chấp nhận `.php`.
- **Đừng đưa chi tiết phiếu vào email**: email có thể bị chuyển tiếp. Chỉ gửi liên kết.
- **Liên kết dùng một lần bị ứng dụng email tìm nạp trước**: một số email doanh nghiệp tìm nạp trước liên kết khiến token bị tiêu hao. Giảm thiểu: cho liên kết đi đến trang xác nhận trước, chỉ khi bấm nút token mới thực sự bị tiêu hao.
- **Việc xét duyệt của quản trị viên cần hai người**: một người xét duyệt có rủi ro kỹ thuật xã hội cao; trang nhỏ thì đành chịu, nhưng phải biết sự đánh đổi này.
- **Sau khi khôi phục xong, phiên cũ không bị dọn**: người dùng có thể vẫn đang đăng nhập ở trình duyệt khác; khi kết thúc quy trình khôi phục hãy dọn các phiên khác.

## Danh sách kiểm tra

- [ ] Trang đơn gửi được, tài liệu chứng minh tải lên được
- [ ] Phiếu hiển thị trong bảng điều khiển, kết quả đối chiếu hiển thị đúng
- [ ] Sau khi duyệt email nhận được, liên kết dùng được một lần
- [ ] Trong chế độ khôi phục, các trang thường thực sự bị chặn
- [ ] Sau khi sửa chữa xong, chế độ khôi phục được gỡ bỏ
- [ ] Thư mục tài liệu chứng minh không công khai
