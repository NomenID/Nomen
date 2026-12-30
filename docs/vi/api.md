<h1>API trang web</h1>

`/nomen-api` là giao diện chỉ đọc để chương trình đọc dữ liệu; tham số theo thói quen của MediaWiki: `action=query` cộng với `meta` / `list` / `titles`. Kết quả trả về luôn là JSON, hình dạng cố định là `{...}`, không thương lượng với header yêu cầu. Mọi mô tả trong trợ giúp, mô tả mô-đun và thông báo lỗi luôn bằng tiếng Anh, bất kể ngôn ngữ của trang.

## Cách dùng cơ bản

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | tên trang, địa chỉ, ngôn ngữ, phiên bản, logo |
| `meta=version` | query | phiên bản chương trình (`product` / `version` / `url`) |
| `list=allpages` | query | các trang Pages đã xuất bản (cần plugin Pages) |
| `list=search` | query | tìm trang đã xuất bản (cần plugin Search) |
| `prop=info` | titles | thông tin meta của trang |
| `prop=content` | titles | nội dung trang cùng `contentmodel` (`markdown` hoặc `nomencode`) |
| `prop=revisions` | titles | lịch sử trang (cần plugin Pages) |

`allpages` / `info` / `content` / `revisions` do plugin Pages đăng ký, `search` do plugin Search đăng ký; không có plugin thì không có các mô-đun đó. `meta=siteinfo` nhận `siprop` là `general` / `extensions` / `skins` / `rights`; `rights` cũng trả về `groups`.

Mục trang từ `allpages` và `info` gồm `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` và `updated_at`. `prop=revisions` trả về các phiên bản từ mới đến cũ; `content=1` thêm nội dung và định dạng từng phiên bản. Việc lịch sử có công khai hay không theo cài đặt `history` của Pages.

## Giới hạn tần suất và quyền

- **120 lần / phút / IP cho toàn trang web**; vượt quá sẽ trả về 429 + `Retry-After`.
- Quyền truy cập có thể là `public` (mọi người), `admin` (phiên quản trị viên hoặc token OAuth Bearer của quản trị viên), hoặc tên năng lực như `users.manage` (tài khoản của phiên hoặc token OAuth phải có năng lực đó).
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
| `missingparam` | thiếu tham số bắt buộc |
| `nosuchaction` | không có action đó |
| `unknownmodule` | không có mô-đun meta / list / prop đó |
| `toomanyvalues` | quá nhiều tiêu đề trong một yêu cầu |
| `ratelimited` | đã chạm giới hạn tốc độ |
| `api-disabled` | công tắc chính đang tắt |
| `permissiondenied` | không đủ quyền |
| `internalerror` | plugin đã ghi sai tên quyền hoặc cấp truy cập |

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
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` xếp từ mới đến cũ; `support` theo phiên bản nhỏ.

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
