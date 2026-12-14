<h1>Bộ nhớ đệm</h1>

Bộ nhớ đệm là lớp tăng tốc, không phải nơi lưu trữ dữ liệu. **Khi bộ nhớ đệm hỏng, trang không nên báo lỗi, chỉ chậm hơn.**

## Bốn backend

Bảng quản trị «Cài đặt» → «Bộ nhớ đệm»:

| Giá trị | Mô tả |
| --- | --- |
| `auto` (mặc định) | Dùng Redis nếu có, không thì dùng tệp |
| `redis` | Bắt buộc Redis; khi không dùng được thì quay lui tệp |
| `file` | Tệp, lưu vào `data/cache/` |
| `db` | Bảng cơ sở dữ liệu `cache_items` |

Số cơ sở dữ liệu của Redis lấy từ `redis.db` trong `config/app.php`, có thể ghi đè bằng `REDIS_DB` trong `.env`. Khi chạy nhiều chương trình trên cùng một Redis, **hãy cấp cơ sở dữ liệu khác nhau cho từng trang**: nếu trùng số cơ sở dữ liệu, dù tên khóa có thêm tiền tố cũng chỉ tránh được xóa nhầm, không tránh được `SCAN`, `DBSIZE` và các thao tác khác nhìn thấy khóa của nhau.

Plugin có thể đăng ký driver của riêng mình:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Driver triển khai `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`, khi không trúng trả về `null`). Muốn hỗ trợ xóa sạch bằng một nút ở bảng quản trị, hãy triển khai thêm `flush()` của `Nomen\Src\Cache\Flushable`, **chỉ xóa khóa của mình**.

## Chuỗi quay lui

```
选中的后端 → file → none
```

Mỗi lần quay lui đều ghi một dòng `[cache] ... 不可用` vào nhật ký lỗi. `none` không phải trạng thái lỗi: mọi chức năng vẫn hoạt động bình thường, chỉ là mỗi lần đều thực sự truy vấn.

**Tại sao quay lui về tệp thay vì bỏ luôn**: bộ nhớ đệm tệp không phụ thuộc bên ngoài, gần như không bao giờ hỏng. Redis hỏng thì trang cũng không nên hỏng theo.

## Hiện đang đệm những gì

| Nội dung | Khóa | TTL |
| --- | --- | --- |
| Trang phiên bản `/special/version` | `special:version:<locale>` | 60 giây |
| Kiểm tra «bản chính thức mới nhất» | `update_check.latest` | 30 phút |
| Danh sách trang Pages | `pages:v<代次>:all:<public\\|drafts>` | 10 phút |
| HTML nội dung Pages + mục lục | `pages:md:v<版本>:<正文哈希>` | 7 ngày |
| Kết quả tìm kiếm (khi cài plugin search) | `search:<sha1>` | `cache_ttl`, mặc định 300 giây |

Trang phiên bản phải đọc danh sách plugin / skin và tệp giấy phép; đệm 60 giây là đủ để chặn các lần quét lặp lại. **Khóa có kèm locale**: trước đây thiếu nó, đổi ngôn ngữ là cả trang hiện tiếng Anh (đã sửa ở 1.3.5).

Bộ nhớ đệm nội dung của Pages lấy khóa theo **băm nội dung**: đổi một chữ là một khóa mới, mục cũ hết hạn tự biến mất.

## Cách làm mất hiệu lực khi sửa nội dung

Tạo mới, sửa, xóa, nhập, đổi menu mục lục của Pages đều gọi `Cache::bump('pages')`: số thế hệ +1, mọi khóa cũ dạng `pages:v<代次>:*` lập tức không còn trúng nữa, không cần tìm từng cái. TTL chỉ là lưới an toàn cuối.

Plugin muốn đệm một nhóm dữ liệu «sửa một cái là mất hiệu lực toàn bộ», cũng làm theo cách này:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// 数据改动后
Cache::bump('bookmarks');
```

## Xóa bộ nhớ đệm

Bảng quản trị «Cài đặt» → «Bộ nhớ đệm» → «Xóa cache». Chỉ xóa các khóa dưới **tiền tố của trang này**:

- Tệp: xóa `data/cache/*.cache`
- Cơ sở dữ liệu: xóa sạch `cache_items`
- Redis: `SCAN` ra `nomen:cache:<站点哈希>:*` rồi xóa, **không phải `FLUSHDB`**——trong cùng cơ sở dữ liệu có thể còn chương trình khác

Backend do plugin cung cấp mà chưa triển khai `Flushable` thì bảng quản trị sẽ báo không hỗ trợ, không giả vờ là đã xóa.

Thao tác tương đương bằng dòng lệnh:

```bash
# 文件缓存
rm -rf data/cache/*

# Redis：只清本站前缀（库编号在 .env 的 REDIS_DB）
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<站点哈希>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Khi nào cần xóa:

- Sau khi nâng cấp chương trình, trang phiên bản vẫn hiện số cũ (chờ 60 giây cũng được).
- Sửa danh sách plugin / skin nhưng trang phiên bản không đổi.
- Đổi backend bộ nhớ đệm, bộ nhớ đệm tệp cũ không còn được đọc (có thể tự xóa `data/cache/`).

## Dung lượng và thu hồi

Bộ nhớ đệm không nên kéo sập trang vì «bị viết đầy». Ba tầng mỗi tầng có giới hạn riêng:

| Backend | Cách thu hồi |
| --- | --- |
| `file` | Mỗi lần ghi có xác suất 1/50 dọn dẹp: xóa tệp hết hạn trước; vượt `file_max_mb` thì xóa theo thứ tự cũ nhất cho đến khi còn 80% |
| `db` | Khi ghi thì xóa các dòng hết hạn; mục quá 8 MB thì không đệm |
| `redis` | Mỗi mục đều có TTL, do Redis tự hết hạn; mục quá 8 MB thì không đệm |

**`maxmemory-policy` của Redis là tham số cấp thể hiện, không nhìn tiền tố cũng không nhìn cơ sở dữ liệu.** Nếu thể hiện đặt `noeviction`, khi bộ nhớ đầy mọi lần ghi đều thất bại (đệm không ghi được chỉ là không trúng; phiên không ghi được là rớt đăng nhập). Tiền tố đảm bảo «khi chúng ta dọn chỉ xóa của mình», nhưng không đảm bảo «khi đầy chỉ loại bỏ của mình». Khi dùng chung thể hiện, hãy đặt chiến lược `volatile-lru` (chỉ loại bỏ các khóa có TTL), hoặc khởi riêng một thể hiện Redis cho trang này.

## Các mục cấu hình

| Mục | Vị trí |
| --- | --- |
| Chọn backend | `site_settings.cache.backend`, trong «Cài đặt» của bảng quản trị |
| Giới hạn bộ nhớ đệm tệp | `cache.file_max_mb` trong `config/app.php` (mặc định 64), hoặc biến môi trường `CACHE_FILE_MAX_MB` |
| Kết nối Redis | Đoạn `redis` trong `config/app.php`, `REDIS_*` trong `.env` |
| Thư mục bộ nhớ đệm tệp | `data/cache/` |

Khi kết nối Redis thất bại, phiên cũng quay lui (`[Session] Redis 不可用，回退文件存储`), hai điều này được xét độc lập.

## Dùng trong plugin

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Bốn quy tắc:

- **Khóa cần đủ tiền tố và chiều** (`bookmarks:top` thay vì `top`). Nhiều plugin dùng chung một không gian bộ nhớ đệm.
- **TTL đặt theo «chấp nhận dữ liệu cũ bao lâu»**, không phải càng dài càng tốt.
- **Đừng đưa thứ «bắt buộc phải tức thời» vào bộ nhớ đệm**: số dư, xét quyền, bộ đếm giới hạn tần suất đều không nên đi qua bộ nhớ đệm.
- **Khi một nhóm dữ liệu cùng mất hiệu lực, hãy dùng `generation` / `bump`**, đừng lần lượt `forget` khi lưu——lỡ một cái là dữ liệu bẩn lâu dài.

## Cạm bẫy

- **Khóa thiếu locale**: trang đa ngôn ngữ sẽ xuất hiện «cả trang tiếng Anh», loại bug này rất khó tái hiện (phải đổi ngôn ngữ mới thấy được).
- **Trộn Redis với tệp**: sau khi đổi backend, các khóa cũ không được đọc, đừng mong «đổi lại là trúng tiếp».
- **Coi bộ nhớ đệm là nơi lưu trữ**: thứ xóa một lần là mất, đừng lấy làm nguồn dữ liệu.
- **Hai bộ nhớ đệm mỗi nơi ghi một bản**: cùng một dữ liệu đừng đệm một lần ở lõi và một lần trong plugin, logic mất hiệu lực sớm muộn sẽ lệch nhau.

## Danh sách kiểm tra

- [ ] Môi trường sản xuất dùng Redis hoặc `auto`
- [ ] Trên cùng một Redis, mỗi chương trình dùng một cơ sở dữ liệu khác nhau
- [ ] Khi dùng chung thể hiện Redis, chiến lược không phải `noeviction`
- [ ] Khi xóa bộ nhớ đệm chỉ xóa tiền tố của trang này
- [ ] Khóa do plugin ghi đều có tiền tố và TTL
- [ ] Thư mục bộ nhớ đệm có giám sát (bộ nhớ đệm tệp có giới hạn, nhưng bản thân ổ đĩa cũng phải để ý)
