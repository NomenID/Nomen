<h1>Đăng nhập bằng mã qua API</h1>

Đăng nhập bằng mã qua API là plugin đi kèm gói (`plugins/api-code/`) và **không được bật theo mặc định**. Plugin đăng ký một cách đăng nhập mới: người dùng liên kết một định danh (số điện thoại, email hoặc bất kỳ thứ gì mà API của bạn có thể gửi tới); khi đăng nhập, trang web gửi mã xác minh qua HTTP endpoint bạn đã cấu hình, nhập mã là vào được. Cổng SMS, dịch vụ gửi tin nhắn qua API và webhook tự xây dựng đều có thể kết nối.

## Bật

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Khi plugin được cài nhưng chưa cấu hình endpoint gửi, cách này **sẽ không xuất hiện** trên trang đăng nhập — nó chỉ chiếm một trang `/api-code`. Cấu hình nằm trong `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Khóa | Mô tả |
| --- | --- |
| `url` | **Bắt buộc**. Cách này chỉ xuất hiện trên trang đăng nhập khi trường không rỗng; xóa trống là tắt |
| `method` | `POST` (mặc định) hoặc `GET`. Ở chế độ GET, tự đặt `{{identifier}}` / `{{code}}` vào URL; giá trị sẽ được mã hóa cho URL |
| `headers` | Gửi nguyên vẹn; đặt khóa bí mật ở đây và đừng commit vào kho chứa |
| `body` | Mẫu nội dung POST; `{{identifier}}` và `{{code}}` được thay thế nguyên vẹn; Content-Type do bạn khai báo trong headers |
| `timeout` | Giây, 1–15, mặc định 5 |
| `label` | Tên hiển thị trên trang đăng nhập; mặc định dùng chuỗi "Mã xác minh API" trong từ điển |
| `base_path` | Địa chỉ trang plugin, mặc định `/api-code`; cũng có thể đổi ở mục "điểm truy cập" trong trang quản trị |

Phản hồi 2xx được coi là gửi thành công; plugin không phân tích nội dung phản hồi của cổng. **API của nhà cung cấp đám mây có chữ ký yêu cầu** (như SMS của Alibaba Cloud hay Tencent Cloud, có chữ ký HMAC) không hợp với mẫu chung này — hãy bọc chúng bằng dịch vụ chuyển tiếp của riêng bạn.

## Liên kết

Sau khi đăng nhập, người dùng truy cập `/api-code`: thêm định danh → nhận mã và xác nhận → liên kết thành công. Bản thân việc liên kết cũng phải qua một mã xác minh, nên chỉ những định danh thực sự nhận được mã mới được liên kết. Mỗi tài khoản liên kết tối đa 5; cái đầu tiên tự động trở thành định danh chính; định danh chính có thể đổi, và khi bị xóa, định danh sớm nhất còn lại sẽ tự động thay thế.

Một định danh là duy nhất trên toàn hệ thống và chỉ trỏ tới một tài khoản, nên khi đăng nhập không có sự mơ hồ "chọn tài khoản".

## Đăng nhập

Tùy chọn "Mã xác minh API" (hoặc tên bạn đã cấu hình) xuất hiện trên trang đăng nhập; vào đó: nhập định danh → nhận mã → nhập mã → đăng nhập. Quy trình giống hệt đăng nhập bằng mã qua email: ai cần xác minh hai bước thì phải qua; tài khoản chưa kích hoạt vẫn vào trang kích hoạt.

## Hành vi bảo mật

- Mã xác minh chỉ được lưu dạng băm, hiệu lực 10 phút, nhập sai 5 lần là vô hiệu; gửi lại sẽ thay thế mã cũ.
- Giới hạn gửi: cùng một định danh 1 mã mỗi 60 giây, cùng một IP 10 mã mỗi giờ (phụ thuộc Redis; khi Redis không khả dụng thì cho phép gửi, nhất quán với tiêu chí của lõi).
- Trang đăng nhập không phân biệt "định danh có tồn tại hay không"; định danh chưa liên kết cũng nhận cùng thông báo "đã gửi" — tránh dò tìm tài khoản.
- Lỗi gửi chỉ được ghi log; giao diện không lộ trạng thái của cổng.

## License

Apache-2.0, xem [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) trong kho của plugin.
