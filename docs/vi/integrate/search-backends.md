<h1>Backend tìm kiếm</h1>

Plugin tìm kiếm (`search`) mặc định truy vấn thẳng cơ sở dữ liệu, cài xong là dùng được. Khi trang nhiều lên, có thể chuyển sang Meilisearch, OpenSearch hoặc Elasticsearch.

**Trước khi đổi bộ máy, hãy chắc chắn là thật sự cần**: bộ máy cơ sở dữ liệu vẫn dùng tốt ở mức vài chục nghìn trang (`LIKE` + chỉ mục), còn bộ máy ngoài nghĩa là thêm một dịch vụ phải bảo trì, sao lưu và có thể sập.

## Cấu hình

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<搜索密钥>",
        "index": "nomen_pages"
    }
}
```

| Khóa | Mô tả |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Số kết quả mỗi trang, 1–50, mặc định 10 |
| `cache_ttl` | Số giây lưu bộ nhớ đệm kết quả, mặc định 300; `0` tắt bộ nhớ đệm |
| `<engine>` | Tham số kết nối của bộ máy tương ứng |

Tham số của từng bộ máy:

| Bộ máy | Khóa |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` có thể bỏ dấu gạch chéo cuối, mã sẽ tự xử lý. `index` mặc định là `nomen_pages`.

**Nếu ghi sai bộ máy hoặc không kết nối được, sẽ tự động quay về cơ sở dữ liệu**; trang tìm kiếm không báo lỗi, chỉ chậm hơn chút. Vì thế nếu “cấu hình Meili rồi mà như không có tác dụng”, hãy xem nhật ký lỗi trước.

## Tạo chỉ mục

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Không có `--fresh`: chỉ bổ sung tài liệu mới (ghi đè theo slug).
- Có `--fresh`: **xóa sạch mọi tài liệu trong chỉ mục cùng tên trước**, rồi mới đẩy toàn bộ.

Khi `engine` là `db`, lệnh này không làm gì cả, chỉ báo rằng không cần tạo chỉ mục.

## Cửa sổ xây dựng lại toàn bộ

`--fresh` là “xóa ngay tại chỗ rồi đổ lại”: từ lúc xóa đến lúc đổ xong, tìm kiếm trống rỗng. Chỉ vài trăm trang thì mất vài giây, còn vài chục nghìn trang có thể mất vài chục giây.

**Nếu trang lớn và không muốn gián đoạn**, đừng dùng `--fresh`, mà làm theo hai bước:

1. Tạo thủ công một chỉ mục mới trong Meilisearch (ví dụ `nomen_pages_new`), trỏ `index` trong `config/plugins/search.json` sang chỉ mục đó, rồi chạy `search:reindex` không có `--fresh` (chỉ mục mới vốn đã trống).
1. Đẩy xong thì đổi `index` về tên chính thức, dùng `POST /swap-indexes` của Meilisearch để hoán đổi nguyên tử, rồi xóa chỉ mục cũ.

**Trang nào không đủ chỗ chứa cả hai bản “cũ + mới” phải tự cân nhắc**: `--fresh` có khoảng trống không tìm được, còn swap cần thêm một bản dung lượng.

## Cài Meilisearch ở đâu

Nếu máy dùng ổ cơ (HDD) thì **chỉ mục phải đặt trên ổ nhanh**. Đo thực tế: đặt chỉ mục LMDB của Meilisearch lên ổ chậm, độ trễ tìm kiếm tăng từ 60ms lên 9,6 giây. Nhật ký và bản sao lưu đọc/ghi tuần tự thì để trên ổ chậm không sao, còn thứ đọc ngẫu nhiên nhiều thì không được.

```bash
# 确认数据目录
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

Trong môi trường production, hãy cho Meilisearch một tiến trình riêng và một `master_key`; `api_key` dùng khóa tìm kiếm chỉ đọc, đừng điền admin key vào cấu hình plugin — plugin chỉ cần ghi tài liệu và tìm kiếm.

## Chỉ mục chứa gì

Plugin đẩy lên **các trang Pages đã xuất bản**: tiêu đề, tóm tắt, nội dung dạng văn bản thuần, slug, thời gian cập nhật. Nếu sau `--fresh` mà trang tìm kiếm không thấy kết quả nào, kiểm tra theo thứ tự này:

1. Trang có phải `published` không (bản nháp không vào chỉ mục).
1. Số dòng đầu ra của `search:reindex` có khớp với số trang trong bảng điều khiển không.
1. Tên `index` trong bộ máy có khớp với cấu hình không (chữ hoa/thường, có thừa khoảng trắng không).

## Trang tìm kiếm

Điểm gắn mặc định là `/search`, có thể đổi trong mục “Điểm cuối” ở bảng điều khiển. Chuỗi truy vấn là `?q=`, số trang là `?page=`.

Cũng có thể dùng API của trang:

```
GET /nomen-api?action=query&list=search&srsearch=<关键词>
```

Kết quả trả về có trường `engine`, cho biết lần này bộ máy nào trả lời — hữu ích khi gỡ lỗi.

## Bộ nhớ đệm

`cache_ttl` mặc định là 300 giây. Kết quả tìm kiếm được lưu đệm theo “bộ máy + từ khóa + số trang + số kết quả mỗi trang”, vì vậy:

- Đổi nội dung trang thì tìm kiếm phải chờ tối đa 5 phút mới phản ánh; muốn có ngay thì xóa bộ nhớ đệm.
- Backend bộ nhớ đệm dùng chung với toàn trang (Redis / tệp / cơ sở dữ liệu); chưa cấu hình Redis thì rơi vào tệp.

## Danh sách kiểm tra

- [ ] `engine` viết đúng chính tả
- [ ] `host` kết nối được từ trang này (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` là khóa tìm kiếm, không phải master key
- [ ] Đã chạy `search:reindex`, số lượng khớp nhau
- [ ] Với trang lớn, đã kiểm tra dung lượng ổ đĩa còn trống và chấp nhận được khoảng trống không tìm được
- [ ] Đã chỉnh thời gian bộ nhớ đệm theo “tần suất cập nhật nội dung”
