<h1>Tìm kiếm</h1>

Tìm kiếm là plugin đi kèm gói (`plugins/search/`) và **không bật theo mặc định**. Nó tìm trong các trang đã xuất bản của plugin Pages; bản nháp không xuất hiện.

## Bật

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` là điểm gắn kết; cũng có thể đổi từ «Điểm truy cập» trong khu vực quản trị.

## Bộ máy

| `engine` | Mô tả |
| --- | --- |
| `db` (mặc định) | Chạy `LIKE` trên bảng `pages`; kết quả khớp tiêu đề đứng trước. Không cần cài gì |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Giống OpenSearch, cấu hình viết trong phần `elasticsearch` |

Khi không kết nối được bộ máy ngoài, **tự động quay về `db`**, chỉ ghi một dòng vào nhật ký; ô tìm kiếm không trả 500.

## Xây dựng chỉ mục

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` không cần xây chỉ mục. `--fresh` có cửa sổ thời gian (xóa trước rồi mới điền); cách trang lớn đạt gián đoạn bằng không, xem [Backend tìm kiếm](integrate/search-backends.nomen).

## Giao diện

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Trả về `total`, `engine`, `results` từ `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Chi tiết

Mục cấu hình, bộ đệm, tách từ tiếng Trung, cửa sổ xây lại: xem [Plugin chính thức / Search](plugins/search.nomen) và [Backend tìm kiếm](integrate/search-backends.nomen).
