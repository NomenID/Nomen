<h1>Xác minh hai bước</h1>

Hai cấp độ: chính sách của trang web (khu quản trị) và chính sách của người dùng (trang Cài đặt).**Cả hai đều có hiệu lực, cấp độ nào nghiêm ngặt hơn sẽ được áp dụng**.

## Chính sách của trang web

Khu quản trị → "Cài đặt" → "Xác minh hai bước khi đăng nhập", nằm trong `security.login_2fa` của `site_settings`:

| Giá trị | Hành vi |
| --- | --- |
| `off` (mặc định) | Không thực hiện bước xác minh thứ hai |
| `new_device` | Chỉ cần yếu tố thứ hai khi thiết bị hiện tại không phải thiết bị đáng tin cậy |
| `every_login` | Cần cho mỗi lần đăng nhập |

**Kiểm tra trước khi bật**: trang web đã cấu hình SMTP, người dùng đã thiết lập TOTP hoặc đã liên kết tài khoản bên thứ ba. Nếu không, người dùng có thể không có yếu tố thứ hai nào dùng được — trong trường hợp đó hệ thống sẽ cho qua (xem "Hạ cấp" bên dưới), tức là bật cũng vô ích.

## Chính sách của người dùng

Trang Cài đặt cho phép chọn "Chỉ với thiết bị mới" hoặc "Xác minh mỗi lần đăng nhập" (`POST /settings/two-factor/policy`).

Khi chọn "Xác minh mỗi lần đăng nhập", tài khoản phải có ít nhất một yếu tố thứ hai dùng được; nếu không**phía máy chủ sẽ từ chối lưu** — để tránh tự khóa mình bên ngoài.

Khi chính sách của trang web là `off`, chính sách của người dùng không có hiệu lực.

## Các yếu tố thứ hai

Khu quản trị → "Phương thức đăng nhập" → "Phương thức xác minh hai bước" có thể tắt từng loại theo từng trang; mặc định bật tất cả. Yếu tố chỉ xuất hiện khi tài khoản thực sự có nó. Mã khôi phục không bị ảnh hưởng bởi các công tắc này và luôn là phương án dự phòng.

Loại đã dùng làm yếu tố thứ nhất sẽ không xuất hiện lại (đăng nhập bằng mật khẩu thì bước thứ hai sẽ không hỏi mật khẩu nữa; đăng nhập bằng GitHub thì bước thứ hai sẽ không hiện GitHub nữa).

| Yếu tố | Điều kiện | Lưu ở đâu |
| --- | --- | --- |
| Mã xác minh email | SMTP khả dụng + tài khoản có email đã xác minh | Không có (mã tạm thời đi qua phiên) |
| Ứng dụng xác thực (TOTP) | Người dùng bật trong trang Cài đặt | `user_totp_secrets` |
| Mã khôi phục | Đã tạo và còn mã chưa dùng | `user_recovery_codes` |
| Mật khẩu | Chỉ dùng được khi yếu tố thứ nhất không phải mật khẩu | `users.password_hash` |
| Tài khoản bên thứ ba | Nhà cung cấp đã bật + tài khoản đã liên kết + khu quản trị chưa tắt | `user_identities` |

### Tài khoản bên thứ ba làm yếu tố thứ hai

Sau khi chọn mục này, người dùng chuyển sang ủy quyền của nhà cung cấp; khi quay lại chỉ chấp nhận danh tính**đã liên kết với tài khoản hiện tại**; không tạo tài khoản mới và không tự động liên kết. Độ mạnh của bước này do chính mức bảo mật của nhà cung cấp quyết định.

### Hạ cấp: không có yếu tố nào dùng được thì cho qua

Đây là**cố ý thiết kế**, không phải lỗ hổng: trang web bật `every_login` nhưng người dùng không có TOTP, không có email, không có mã khôi phục và cũng chưa liên kết tài khoản bên thứ ba — chặn cứng thì chỉ khóa chết người dùng. Vì vậy trường hợp này được cho qua thẳng.

Cái giá phải trả: **bật xác minh hai bước cấp trang không có nghĩa là ai cũng được bảo vệ**. Muốn bảo vệ thực sự thì dùng TOTP hoặc buộc xác minh email.

## Thiết lập TOTP

Trang Cài đặt → "Xác minh hai bước" → "Ứng dụng xác thực":

1. Máy chủ tạo khóa bí mật và liên kết `otpauth://` (`/2fa/totp/setup`).
1. Trang hiển thị mã QR (vẽ ngay trong trình duyệt nếu cài plugin `totp-qr`) và khóa bí mật để nhập tay.
1. Người dùng nhập mã 6 chữ số; sau khi `/2fa/totp/verify` xác minh thành công và đặt `verified = 1`, TOTP chính thức được bật.
1. Tắt (`/2fa/totp/disable`) cũng phải xác nhận danh tính.

Mỗi tài khoản chỉ giữ một bản ghi. Khóa nằm trong `user_totp_secrets`;**xóa dòng đó tức là tắt xác minh hai bước**.

## Mã khôi phục

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- Mỗi lần 8 mã, mỗi mã 12 chữ số,**chỉ hiển thị một lần**.
- Tạo lô mới sẽ xóa lô cũ.
- Mỗi mã chỉ dùng được một lần; sau khi dùng sẽ ghi `used_at`.
- Cả tạo và xóa đều yêu cầu nhập mật khẩu; ở chế độ khôi phục tài khoản thì bỏ qua (mật khẩu cũ đúng là vấn đề).

Mã khôi phục**chỉ là yếu tố thứ hai khi đăng nhập**, không phải cách khôi phục tài khoản. Khi không vào được tài khoản, hãy dùng [Khôi phục tài khoản](recovery.nomen).

## Phiên chờ xác minh

Khi yếu tố thứ nhất đã qua nhưng cần yếu tố thứ hai, hệ thống ghi một phiên `2fa_pending`, có hiệu lực `two_factor_pending_ttl` (mặc định 600 giây). Hết thời gian hoặc đổi trình duyệt đều phải đăng nhập lại.

Phiên này còn kèm ảnh chụp nhanh của tài khoản: bấm "không thể xác minh" trên trang xác minh hai bước sẽ mang nó vào quy trình khiếu nại, người dùng không phải điền lại tên đăng nhập và email.

## Toàn bộ chuỗi khi đăng nhập

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Cạm bẫy

- **Trang bật `every_login` nhưng không ai thiết lập TOTP**: coi như chưa bật.
- **Khu quản trị tắt một loại phương thức mà tài khoản không còn yếu tố nào dùng được**: sẽ rơi vào hạ cấp cho qua ở trên.
- **SMTP hỏng là đường mã xác minh email đứt**: người dùng chỉ còn TOTP, mã khôi phục hoặc tài khoản bên thứ ba đã liên kết.
- **Mã khôi phục hiển thị một lần**: người dùng không lưu lại thì chỉ còn cách tạo mới, mà tạo mới lại cần đăng nhập — khóa chết.
- **`two_factor_pending_ttl` quá ngắn**: người dùng nhập mã chậm một chút là hết hạn, biểu hiện là "nhập đúng mà lại bị đẩy về trang đăng nhập".

## Danh sách kiểm tra

- [ ] Trước khi bật chính sách của trang web, xác nhận SMTP khả dụng hoặc có người dùng đã thiết lập TOTP
- [ ] Ít nhất một tài khoản quản trị viên đã thiết lập TOTP và lưu mã khôi phục
- [ ] Trang `/2fa/verify` hiển thị mã QR bình thường
- [ ] Mã khôi phục được lưu ngay sau khi tạo (chỉ hiển thị một lần)
- [ ] Tắt xác minh hai bước cần xác nhận danh tính
