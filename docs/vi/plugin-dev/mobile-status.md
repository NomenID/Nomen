<h1>Trạng thái di động và xác nhận trên điện thoại</h1>

Trạng thái mà ứng dụng di động thăm dò (ví dụ các yêu cầu đăng nhập đang chờ xác nhận) đến từ một endpoint duy nhất, `GET /api/mobile/status`. Plugin thêm phần của riêng mình qua hook `mobile.status`. Lõi chỉ định nghĩa phần vỏ và không phụ thuộc vào plugin nào.

## Endpoint

| Endpoint | Mục đích |
| --- | --- |
| `GET /api/mobile/status` | Tổng hợp trạng thái di động; plugin trả về các phần |
| `POST /api/mobile/device-token` | Máy chủ ứng dụng đổi token truy cập OAuth của nó lấy token thiết bị sống lâu |

`/api/mobile/status` chấp nhận hai kiểu xác thực:

- `Authorization: Bearer <access token>`: token truy cập OAuth hoặc token thiết bị có phạm vi `mobile.status`.
- Phiên trình duyệt cùng origin: dùng cho trang xác nhận; chỉ được kiểm tra khi không có token Bearer.

Tham số truy vấn `access_token` không được chấp nhận. Thiếu token trả 401; token không có `mobile.status` trả 403 kèm `missing_scope: ["mobile.status"]` để ứng dụng cấp quyền lại. Phản hồi mang `Cache-Control: no-store` và được giới hạn tần suất theo token/phiên; vượt giới hạn trả 429 kèm `poll_after`.

## Phản hồi

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` tính bằng giây. Giá trị cấp cao nhất là gợi ý khi rảnh (mặc định 15); một phần có thể yêu cầu giá trị nhỏ hơn khi có việc (ví dụ 1–2 khi còn yêu cầu đang chờ), và ứng dụng dùng giá trị nhỏ nhất hiện có. Plugin bỏ phần của mình khi không có gì để báo; khi không có listener `mobile.status`, phản hồi vẫn có `ok` và `sections` rỗng. Nếu một callback ném ngoại lệ, chỉ phần của nó bị thiếu. Nếu toàn bộ phản hồi vượt quá 64 KB, các phần bị bỏ từ cuối và thêm `truncated: true`.

## Phạm vi

Bảng phạm vi của lõi có `mobile.status` (rủi ro trung bình). Plugin đăng ký phạm vi riêng qua `oauth.scopes`; phần đọc dữ liệu nhạy cảm phải kiểm tra `context.scopes` theo phạm vi riêng của nó, không chỉ phạm vi cơ bản `mobile.status` — nếu không, token phát hành trước khi cài plugin sẽ tự động thấy dữ liệu mới.

## Hook mobile.status

Với `Hooks::filter` thông thường, một callback ném ngoại lệ sẽ làm hỏng toàn bộ chuỗi; việc tổng hợp trạng thái cô lập từng callback. Nó tương đương với `Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` gồm `user_id`, `scopes` (các phạm vi đã cấp cho token; khi xác thực bằng phiên là tất cả phạm vi), `via` (`token` / `session`), `client_id`, `user_agent` và `ip`. Quy tắc:

- Chỉ đọc, không có tác dụng phụ, có thể tuần tự hóa JSON; khóa của phần là slug của plugin.
- Không đặt thao tác ghi vào endpoint trạng thái (phê duyệt/hủy vẫn dùng POST riêng của plugin).
- Phản hồi trạng thái không bao giờ được cache giữa các yêu cầu.

## Token thiết bị

Ứng dụng di động thường không thể gọi trực tiếp trang ID sau khi đăng nhập. Máy chủ của ứng dụng có thể đổi token truy cập của mình lấy token thiết bị sống lâu hơn với các phạm vi cụ thể:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Trả về `token` (dùng theo cách tương tự trong `Authorization: Bearer`), `token_type`, `expires_in` và `scope`. Nếu bỏ qua `scope`, toàn bộ phạm vi của token cha được dùng; phạm vi yêu cầu phải đã thuộc token cha, thiếu thì trả 403 + `missing_scope`. Thời hạn do `device_token_ttl` trong `config/app.php` kiểm soát (mặc định 30 ngày); token thiết bị nằm cùng bảng với token truy cập thường và có thể thu hồi tương tự.

## Kỷ luật polling

- Chỉ polling khi ở tiền cảnh; dừng khi trang bị ẩn hoặc ứng dụng chuyển ra nền, và kiểm tra một lần khi quay lại.
- Khi rảnh, dùng `poll_after` cấp cao nhất (mặc định 15 giây). Khi còn yêu cầu đang chờ, dùng giá trị của phần (thường 1–2 giây).
- Khi gặp 429, lùi theo `poll_after` / `Retry-After`; khi thất bại cũng lùi lại.
- Không có push. Điện thoại không mở trang cũng như ứng dụng sẽ không nhận được gì; hãy giữ đăng nhập bằng mã QR hoặc phương án khác trên trang đăng nhập của máy tính.

## Cài đặt tham chiếu

Plugin `device-login` đi kèm là ví dụ đầy đủ: trên máy tính, `/device-login/start` nhập tài khoản và hiển thị mã hai chữ số; trên điện thoại, `/device-login/confirm` hoặc ứng dụng polling bằng token có phạm vi `mobile.status` + `device-login` và phê duyệt hoặc hủy qua `POST /device-login/approve` / `deny`.
