<h1>Gia đình và giám hộ</h1>

Được thiết kế cho tài khoản của người chưa thành niên: một nhóm gia đình, nhiều người giám hộ và các tài khoản được giám hộ. **Tắt theo mặc định**; muốn dùng, hãy bật `guardians` trong `app.features` tại `config/installed.php` (hoặc `FEATURE_GUARDIANS=1`).

## Có gì thêm sau khi bật

| Khả năng | Mô tả |
| --- | --- |
| Xác định độ tuổi đồng ý | khi đăng ký, xét theo quốc gia xem tài khoản có phải của người chưa thành niên không (`config/consent-age.php`) |
| Phụ huynh đồng ý | tài khoản chưa thành niên phải có email đã xác minh hoặc được phụ huynh xác nhận (`consent_at`) |
| Email của phụ huynh | địa chỉ của phụ huynh có thể nhận thư xác nhận thay cho trẻ |
| Trang gia đình | `/family`: quản lý thành viên, lời mời và việc chấm dứt quan hệ |

Bảng độ tuổi theo từng quốc gia; quốc gia không có trong bảng dùng `default` (16). Giá trị là quyết định sản phẩm; căn cứ pháp lý được ghi trong `config/consent-age-sources.php`.

## Dữ liệu

```
family_groups    nhóm gia đình (có unid)
family_members   thành viên: ai là người giám hộ của ai, trạng thái lời mời, quan hệ đã chấm dứt hay chưa
```

Một tài khoản chưa thành niên thuộc về một nhóm gia đình; một người giám hộ có thể ở trong nhiều nhóm. **Chấm dứt quan hệ không phải là xóa dòng** — chỉ đánh dấu thời điểm, để lại dấu vết cho việc kiểm toán.

## Trang và endpoint

| Đường dẫn | Vai trò |
| --- | --- |
| `/family` | trang gia đình: danh sách thành viên, lời mời đang chờ |
| `POST /family/invite-parent` | mời phụ huynh |
| `POST /family/accept` | chấp nhận lời mời |
| `POST /family/guardian/add` | thêm người giám hộ |
| `POST /family/child/create` | tạo tài khoản trẻ em |
| `POST /family/child/profile` | phụ huynh đổi giới tính / ngày sinh của trẻ |
| `POST /family/claim`, `/claim/send` | nhận quyền (gắn tài khoản trẻ vào gia đình hiện tại) |
| `POST /family/leave` | rời nhóm gia đình |
| `POST /family/release` | chấm dứt quan hệ giám hộ |
| `POST /family/child/reset`, `/reset/send` | đặt lại mật khẩu của trẻ |
| `GET /family/child/status` | trạng thái tài khoản trẻ |

## Mối quan hệ với cổng xác minh

Sau khi đăng nhập, “cổng xác minh email” cho phép hai trường hợp đi qua:

1. `users.email_verified = 1` (email của chính tài khoản đã được xác minh);
1. `FamilyHelper::guardianConfirmed($userId)` là đúng (phụ huynh đã xác nhận).

Vì vậy tài khoản trẻ có thể không có email nào cả và vẫn vào sử dụng bình thường qua đường của phụ huynh. **Điều này cũng có nghĩa là tài khoản được phụ huynh xác nhận có thể bỏ qua xác minh email** — đây là chủ ý, nếu không trẻ vị thành niên sẽ không dùng được dịch vụ.

## Kiểm tra quan hệ giám hộ trong plugin

Đừng tự viết SQL:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` còn có `childMembership()`, `guardianConfirmed()` và `createUnclaimedGroup()`.

## Cạm bẫy

- **Công tắc tính năng chỉ quyết định bật hay tắt, không thay đổi kết quả xét duyệt**: sau khi bật, độ tuổi đồng ý vẫn tính theo `consent-age.php`; bật tính năng không làm nới lỏng điều kiện.
- **Tài khoản trẻ “không có email” là trạng thái bình thường**: đừng giả định trong plugin rằng mọi tài khoản đều có email.
- **Email của phụ huynh và tài khoản của phụ huynh không phải là một**: phụ huynh có thể không có tài khoản, chỉ là một địa chỉ nhận thư.
- **Chấm dứt giám hộ có hiệu lực ngay lập tức**: sau khi chấm dứt, tài khoản trẻ quay lại trạng thái “phải tự xác minh email” và có thể bị đưa đến trang kích hoạt.
- **Bảng độ tuổi đồng ý cần được bảo trì**: luật thay đổi thì phải sửa theo, và sau khi sửa phải khởi động lại (PHP đọc lại các tệp cấu hình).

## Danh sách kiểm tra

- [ ] `features.guardians` đã được bật
- [ ] trong `consent-age.php` có độ tuổi của các quốc gia mục tiêu
- [ ] phụ huynh nhận được thư mời (SMTP hoạt động)
- [ ] tài khoản trẻ được phụ huynh xác nhận, sau đó dùng bình thường được
- [ ] hành vi sau khi chấm dứt giám hộ đúng như mong đợi
