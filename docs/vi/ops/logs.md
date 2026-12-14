<h1>Nhật ký và giám sát</h1>

Khi có sự cố, thứ đáng giá nhất là nhật ký. Nhật ký của Nomen gồm ba tầng: nginx, PHP-FPM và ứng dụng.

## Nhật ký nằm ở đâu

| Nhật ký | Vị trí (bảng điều khiển BT) | Nội dung |
| --- | --- | --- |
| truy cập nginx | `/www/wwwlogs/<域名>.log` | Mỗi yêu cầu: IP, UA, mã trạng thái, thời gian |
| lỗi nginx | `/www/wwwlogs/<域名>.error.log` | Upstream hết thời gian, PHP sập |
| PHP-FPM | Như trên (`error_log` trỏ tới đó) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Ứng dụng | Như trên | Đầu ra của `error_log()` |

Không có bảng điều khiển BT: xem `error_log` trong `php.ini` và các chỉ thị `access_log` / `error_log` của nginx.

## Quy ước tiền tố

| Tiền tố | Nguồn | Có nên để ý? |
| --- | --- | --- |
| `[nomen]` | Lỗi lõi; 500 kèm mã 8 ký tự | Nên xem |
| `[Plugins]` | Tải plugin / đăng ký hook thất bại | Nên xem |
| `[SECURITY]` | Như chưa cấu hình pepper | **Phải xem** |
| `[Session]` / `[redis]` / `[cache]` | Dự phòng của backend | Thỉnh thoảng |
| `[GeoIP]` | Thiếu thư viện / phân tích thất bại | Bỏ qua |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Cách tra lỗi người dùng báo

Người dùng đưa cho bạn một mã 8 ký tự (mã hiển thị trên trang):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Mã chỉ tồn tại cho lỗi trên 500; 4xx không tạo mã (đó là từ chối bình thường).

Không có mã? Đưa một mốc thời gian cộng địa chỉ trang:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Nhật ký truy cập cho thấy gì

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Chú ý log\_format của nginx**: định dạng mặc định không có thời gian; bạn phải tự thêm `$request_time` trong vhost.

## Đừng trông chờ gì ở nhật ký

- **Nhật ký lỗi PHP có thể đang tắt**: khi `display_errors=Off` và `log_errors=Off` thì không ghi gì cả. Kiểm tra bằng `php -i | grep log_errors`
- **Nhật ký của CLI và FPM không phải cùng một chỗ**: lỗi của `php bin/nomen` đi vào stderr, không phải nhật ký nginx.
- **`error_log()` ghi vào error\_log của PHP**, không phải file riêng của ứng dụng. Muốn tách ra thì dùng `error_log($msg, 3, '/path')`.

## Giám sát

Nếu probe bên ngoài là đủ thì đừng cài cả đống agent. Tối thiểu nên có:

1. **Probe HTTP**: gõ vào một địa chỉ thực sự render PHP (`/special/version`), mỗi phút một lần, cảnh báo sau 3 lần thất bại liên tiếp.
1. **Ổ đĩa**: cảnh báo khi trên 85%.
1. **Chứng chỉ**: cảnh báo 14 ngày trước khi hết hạn.
1. **Sao lưu**: cảnh báo khi một file hơn 26 giờ chưa được cập nhật.

Nếu tự chạy Uptime Kuma, dữ liệu heartbeat nằm trong MySQL (không phải SQLite). Để xem trạng thái mới nhất:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Khi mất kết nối, hãy xem **dòng thời gian** trước (mấy giờ, những site nào, nguyên nhân gì) — chuẩn hơn việc tự lấy mẫu lặp đi lặp lại.

## Lưu giữ và quyền riêng tư

- Nhật ký truy cập chứa IP và UA — đó là thông tin cá nhân; hãy ghi thời hạn lưu giữ vào chính sách quyền riêng tư.
- **Đừng ghi token, mật khẩu hay mã xác nhận email vào nhật ký**. Gỡ lỗi xong nhớ xóa dòng `error_log`.
- Giữ nhật ký nén trong 14 ngày là đủ để tìm sự cố gần đây; xu hướng dài hạn thì xem giám sát, không phải nhật ký.

## Danh sách kiểm tra

- [ ] `log_errors` đang bật và lỗi có chỗ để ghi
- [ ] Đã cấu hình luân chuyển nhật ký và chạy thử `logrotate -d`
- [ ] Mã 500 tìm thấy được trong nhật ký
- [ ] Có probe HTTP và nó gõ vào trang động
- [ ] Không có giá trị nhạy cảm trong nhật ký
