<h1>Search：Tìm kiếm trong trang</h1>

Tìm kiếm các trang tài liệu đã xuất bản theo từ khóa. Mặc định truy vấn cơ sở dữ liệu, cài xong là dùng được; khi có nhiều trang có thể nối Meilisearch / OpenSearch / Elasticsearch.

**Đi kèm trong gói nhưng tắt theo mặc định**——không phải trang nào cũng cần ô tìm kiếm trên trang chủ.

## Cài đặt

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Không có plugin Pages thì nó không tìm được gì (thứ nó tìm chính là bảng `pages`).

## Cấu hình

`config/plugins/search.json` (không tạo file này thì dùng engine cơ sở dữ liệu):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

Cấu hình đầy đủ để chuyển sang engine ngoài xem tại [các backend tìm kiếm](../integrate/search-backends.nomen).

## Các địa chỉ được mở

| Địa chỉ | Dùng để làm gì |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Trang tìm kiếm |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | Dạng API |

Điểm gắn kết mặc định là `/search`, có thể đổi trong mục «Điểm kết nối» ở bảng điều khiển.

## Lệnh

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Khi engine là `db`, lệnh này không làm gì cả (cơ sở dữ liệu không cần xây chỉ mục).

## Nó tìm kiếm thế nào

| Engine | Hành vi |
| --- | --- |
| `db` | dùng `LIKE '%词%'` tìm trong tiêu đề và nội dung của `pages`, có chỉ mục và phân trang |
| `meilisearch` | đẩy tài liệu vào, sắp xếp theo mức độ liên quan của Meilisearch |
| `opensearch` / `elasticsearch` | tương tự, qua HTTP API của từng loại |

**Khi không kết nối được engine ngoài sẽ tự động quay về cơ sở dữ liệu**, trang tìm kiếm không báo lỗi, chỉ là kết quả và tốc độ tính theo cơ sở dữ liệu. Nên nếu «cấu hình Meili rồi mà thấy không có tác dụng» thì xem nhật ký lỗi trước.

## Bộ nhớ đệm

Kết quả được đệm theo «engine + từ khóa + số trang + số mục mỗi trang» trong `cache_ttl` giây (mặc định 300). Đổi nội dung trang thì tối đa 5 phút sau tìm kiếm mới phản ánh. Đặt `0` để tắt đệm.

## Cạm bẫy

- **Bản nháp không vào chỉ mục**. Chỉ đẩy các trang `published`, nên nội dung vừa viết không tìm thấy là bình thường.
- **Tách từ tiếng Trung**: engine cơ sở dữ liệu dùng `LIKE`, tiếng Trung khớp theo ký tự, không cần tách từ; với Meilisearch phải chọn đúng bộ tách từ cho tiếng Trung,

không thì hiệu quả còn tệ hơn.

- **`--fresh` có khoảng trống**: xóa sạch trước rồi mới đổ vào, trong lúc đó tìm kiếm trống rỗng. Trang lớn cần không gián đoạn thì đừng dùng `--fresh`, xem [các backend tìm kiếm](../integrate/search-backends.nomen) cách đổi chỉ mục.
- **Phải tự đưa trang tìm kiếm vào điều hướng**. Plugin không nhét lối vào vào thanh điều hướng chính; thêm bằng hook `nav.items`, hoặc không đặt trong menu bảng điều khiển cũng hoàn toàn được.

## Danh sách kiểm tra

- [ ] đã thêm vào `enabled`
- [ ] plugin Pages cũng đang bật
- [ ] `/search?q=测试` có kết quả
- [ ] engine ngoài đã chạy `search:reindex` và số lượng khớp
- [ ] có lối vào trong điều hướng (nếu muốn)
