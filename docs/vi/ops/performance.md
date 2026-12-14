<h1>Hiệu suất và dung lượng</h1>

Chi phí của một yêu cầu chủ yếu dồn vào bốn việc: khởi động PHP và nạp framework, truy vấn cơ sở dữ liệu, template và hook, dịch vụ bên ngoài (Redis / tìm kiếm / SMTP). Tối ưu theo đúng thứ tự này, lợi ích thu được từ cao xuống thấp.

## Đo trước đã

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Nhật ký truy vấn chậm của cơ sở dữ liệu (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP phải phân tích toàn bộ file trong mỗi yêu cầu. opcache giữ kết quả biên dịch trong bộ nhớ, **đây là hạng mục đáng đầu tư nhất**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` nghĩa là file đổi xong tối đa 2 giây là có hiệu lực, **không cần reload khi triển khai**. Tắt nó đi (`=0`) hiệu suất nhỉnh hơn một chút, nhưng mỗi lần đổi code đều phải reload PHP-FPM — quên là thành «sửa rồi mà không thấy tác dụng».

```bash
php -i | grep opcache
```

## Redis

Phiên và cache đều có thể đưa vào Redis. Redis sập thì sẽ quay về dùng file, nhưng các luồng ghi đồng thời vào cache file sẽ giằng khóa lẫn nhau, khi tải cao thì khác biệt rất rõ.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Tỷ lệ trúng cache thấp dưới 80% kéo dài nghĩa là thiết kế khóa cache có vấn đề (TTL quá ngắn, khóa quá vụn), thêm cache cũng vô ích.

Khi dùng chung một instance Redis, hãy đặt `maxmemory-policy` thành `volatile-lru`. `noeviction` sẽ từ chối ghi ngay khi bộ nhớ đầy: cache ghi không vào chỉ là trượt cache, **còn phiên ghi không vào là mất đăng nhập**. Mỗi site dùng một `REDIS_DB` khác nhau, đừng chen chúc chung một db.

## Cơ sở dữ liệu

| Vấn đề | Biểu hiện | Xử lý |
| --- | --- | --- |
| Thiếu chỉ mục | Trang danh sách lướt về sau càng lúc càng chậm | Dựng chỉ mục theo `WHERE` / `ORDER BY` |
| `LIKE '%词%'` | Tìm kiếm chậm (engine mặc định của plugin tìm kiếm) | Trang lên hàng chục nghìn thì chuyển sang Meilisearch |
| `COUNT(*)` trên bảng lớn | Đếm tổng phân trang chậm | Cache số tổng, hoặc đổi thành «còn nữa» |
| Truy vấn N+1 | Trang danh sách phát sinh hàng trăm truy vấn | Lấy hết một lượt bằng một `IN (...)` |

Kiểm tra xem chỉ mục có được dùng tới không:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

`type` là `ALL` tức là đang quét toàn bộ bảng.

## Ổ đĩa: đọc ngẫu nhiên và đọc ghi tuần tự là hai chuyện khác nhau

Hai ổ trên cùng một máy có thể ghi tuần tự đều rất nhanh, **nhưng đọc ngẫu nhiên có thể chênh hàng chục lần**:

| Tình huống | Nên để ở đâu |
| --- | --- |
| Nhật ký, sao lưu, lưu trữ | Ổ chậm không sao (ghi tuần tự) |
| Cơ sở dữ liệu, chỉ mục tìm kiếm | Bắt buộc ổ nhanh (đọc ngẫu nhiên dày đặc) |

Số liệu thực tế: đưa chỉ mục Meilisearch sang ổ chậm, cùng một truy vấn từ **60ms thành 9645ms**; chuyển về ổ nhanh lập tức quay lại 46ms.

Đo tốc độ thật của một ổ (**phải có `iflag=direct`**, nếu không thì đọc vào page cache, hai ổ đều nhanh như gió):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Đừng tin `/sys/block/*/queue/rotational`: trên máy ảo giá trị này thường bị đảo ngược.

## Bộ nhớ

**Đừng phán xét bằng `used` của `free` hay tổng RSS của `ps`**: thư viện dùng chung và opcache bị tính lặp, phình lên hai ba lần.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` vượt quá 10 mới thực sự căng. Swap dùng nhiều mà `so` trong `vmstat` là 0, đó chỉ là các trang nguội còn lại sau đỉnh lịch sử, **đừng dọn nó bằng `swapoff -a`** — khi bộ nhớ khả dụng không chứa nổi những trang đó thì OOM ngay lập tức.

## Đồng thời

`pm.max_children` của PHP-FPM quyết định giới hạn đồng thời. Giá trị kinh nghiệm:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

Mức chiếm thực tế của một tiến trình tính theo Pss (không phải RSS). Đặt quá lớn → cạn bộ nhớ; đặt quá nhỏ → yêu cầu xếp hàng (502 / 504).

## Sản phẩm frontend

`public/assets/dist/` là JS/CSS đã build sẵn. Gói phát hành kèm sẵn, không cần build tại chỗ.

- Sửa mã nguồn trong `frontend/` thì phải `npm run build`.
- Tài nguyên tĩnh mang theo `?v=`, sửa rồi phải đổi số phiên bản.
- Đừng loại `dist/` khỏi sao lưu với lý do «build lại được nên khỏi lo» — trên máy chủ không cài node, build lại không nổi.

## Tham chiếu dung lượng

| Quy mô | Đề xuất |
| --- | --- |
| Vài trăm người dùng, vài nghìn trang | Một máy 2C4G + SQLite hoặc MySQL, cache file là đủ |
| Hàng chục nghìn người dùng, trăm nghìn trang | 4C8G + MySQL + Redis, tìm kiếm dùng Meilisearch (để ổ nhanh) |
| Cao hơn nữa | Cơ sở dữ liệu và tìm kiếm tách máy, phía trước thêm CDN |

**Đo trước rồi mới mở rộng**. Thêm bộ nhớ và thay ổ nhanh thường hiệu quả hơn thay kiến trúc, còn «đi microservice» ở quy mô này chẳng được lợi gì.
