<h1>API trang web</h1>

`/nomen-api` là giao diện chỉ đọc để chương trình đọc dữ liệu; tham số theo thói quen của MediaWiki: `action=query` cộng với `meta` / `list` / `titles`. Kết quả trả về luôn là JSON, hình dạng cố định là `{...}`, không thương lượng với header yêu cầu.

## Cách dùng cơ bản

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
```

| Tham số | Mô tả |
| --- | --- |
| `action` | `query` / `help` / action do plugin đăng ký; không truyền tương đương `help` |
| `format` | chỉ hỗ trợ `json` (giá trị khác trả về 400) |
| `meta` | mô-đun thông tin cấp trang web |
| `list` | mô-đun danh sách, hỗ trợ `limit` / `offset` |
| `titles` / `prop` | lấy trường theo tiêu đề; nhiều giá trị phân tách bằng `\|` |

**Các tham số mảng sẽ bị loại bỏ** (như `?x[]=1`); mọi giá trị đều được xử lý dưới dạng chuỗi.

## Mô-đun lõi

| Mô-đun | Hình dạng | Nội dung |
| --- | --- | --- |
| `meta=siteinfo` | query | tên trang web, địa chỉ, ngôn ngữ, phiên bản, giao diện, danh sách plugin |
| `meta=version` | query | phiên bản chương trình, phiên bản PHP, loại cơ sở dữ liệu |
| `list=allpages` | query | các trang Pages đã xuất bản (cần plugin Pages) |
| `prop=info` | titles | thông tin meta của trang |
| `prop=content` | titles | nội dung trang (Markdown) |

`allpages` / `info` / `content` do plugin Pages đăng ký; nếu chưa cài Pages thì không có ba thứ này.

## Giới hạn tần suất và quyền

- **120 lần / phút / IP cho toàn trang web**; vượt quá sẽ trả về 429 + `Retry-After`.
- Mô-đun có hai cấp quyền: `public` (ẩn danh) và `admin` (phiên quản trị viên hoặc token OAuth Bearer của quản trị viên).
- Mô-đun plugin viết sai tên quyền sẽ**trả về 500 ngay lập tức**, không được cho qua theo mặc định.

## Công tắc tổng

`api.nomen_api` trong "Cài đặt" ở phần hậu trường, được bật theo mặc định. Nếu tắt, toàn bộ `/nomen-api` sẽ trả về 404——kể cả các mô-đun do plugin đăng ký.

Nếu trang web đang dùng chương trình bên ngoài để tích hợp giao diện này, hãy xác nhận trước khi tắt.

## Lỗi

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Ý nghĩa |
| --- | --- |
| `badvalue` | tham số không hợp lệ (ví dụ `format=xml`) |
| `nosuchaction` | không có action này |
| `ratelimited` | đã vượt giới hạn tần suất |
| `api-disabled` | công tắc tổng đang tắt |
| `permissiondenied` | cần quản trị viên |

## Tự thêm mô-đun

Xem [Phát triển plugin / API trang web](plugin-dev/api.nomen).

## Trên các trang web không có rewrite URL

Địa chỉ trở thành:

```
/index.php?page=nomen-api&action=query&list=allpages
```

Phần `page=nomen-api` là route; các tham số phía sau giống như chế độ bình thường.

## Phiên bản và nguồn phát hành

Hai cái này là các giao diện nhỏ độc lập với `/nomen-api`:

| Điểm cuối | Mô tả |
| --- | --- |
| `GET /api/version` | phiên bản mà trang web này thực sự đang chạy (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | nguồn phát hành chính thức, do plugin `official` của trang web chính thức cung cấp; các trang web thông thường không có theo mặc định |

Nguồn phát hành trả về:

```json
{
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

`priority` là `security` / `critical` / `normal` / `feature`. Quy tắc cập nhật tự động xem tại [Cập nhật tự động](ops/auto-update.nomen).

## Lưu ý

- **`formatversion`**: hình dạng trả về luôn theo kiểu `formatversion=2` (mảng đối tượng) và không nhận tham số `formatversion`.
- **`continue`**: khi danh sách không vừa, sẽ kèm theo `continue`; máy khách dùng nó để phân trang——đừng tự tính offset.
- **truyền quá nhiều `titles` cùng lúc**: vài chục thì không sao, hàng nghìn sẽ hết thời gian chờ——hãy gửi theo từng đợt.
- **mô-đun `admin` dùng token OAuth**: token phải do tài khoản quản trị viên cấp; token của người dùng thường cũng bị 403.

## Danh sách kiểm tra

- [ ] `action=help` có thể liệt kê các mô-đun
- [ ] chương trình bên ngoài dùng `/nomen-api` thay vì đọc trực tiếp cơ sở dữ liệu
- [ ] giới hạn tần suất đủ dùng (120 lần / phút / IP)
- [ ] đã trao đổi trước khi tắt công tắc tổng
- [ ] các mô-đun có dữ liệu riêng tư đều được đánh dấu `admin`
