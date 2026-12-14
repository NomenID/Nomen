<h1>Vận hành hằng ngày</h1>

Sắp theo tần suất. Mỗi mục đều có thể xác nhận bằng một lệnh, không cần nhớ.

## Hằng ngày (hoặc khi cảnh báo kích hoạt)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Hằng tuần

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

Tiêu chuẩn của bản sao lưu là «khôi phục được», không phải «tồn tại file». Ít nhất mỗi tháng diễn tập một lần (xem [Sao lưu và khôi phục](../integrate/backup-restore.nomen)).

## Hằng tháng

| Mục | Cách kiểm tra |
| --- | --- |
| Thời hạn hiệu lực chứng chỉ | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| Cập nhật cơ sở dữ liệu GeoIP | Tải lại mmdb (GeoLite2 cập nhật hằng tuần; không cập nhật thì định vị thành phố sẽ lệch) |
| Mức tăng log hoạt động | `SELECT COUNT(*) FROM activity_logs;` nếu quá lớn thì lưu trữ theo thời gian |
| Bảo mật dependencies | `composer audit` (nếu có composer) |
| Truy vấn chậm | Xem trong `slow_query_log` có mục mới xuất hiện không |

## Hằng quý

- **Diễn tập khôi phục**: khôi phục bản sao lưu trong môi trường thử nghiệm, đăng nhập được mới tính là đạt.
- **Rà soát quyền**: `SELECT id, unid, username, role FROM users WHERE role='admin';` thu hồi những gì cần thu hồi.
- **Dọn token**: `oauth_access_tokens` / `oauth_refresh_tokens` hết hạn có thể xóa.
- **Cập nhật plugin**: `php bin/nomen plugins list` xem có plugin nào bị bỏ qua do yêu cầu phiên bản không.

## Xoay vòng log

Không cấu hình xoay vòng thì log sớm muộn cũng đầy ổ đĩa.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

Cần bao phủ cả log lỗi của PHP-FPM lẫn log của nginx. **Sau khi sửa, chạy thử `logrotate -d` một lần ở chế độ dry-run** để xác nhận đã khớp được file.

## Giám sát nên theo dõi những gì

| Chỉ số | Bình thường | Ngưỡng cảnh báo |
| --- | --- | --- |
| Mã trạng thái HTTP | 2xx/3xx | 5xx xuất hiện liên tiếp |
| Thời gian phản hồi | \< 500ms | \> 2s kéo dài 1 phút |
| Áp lực bộ nhớ `full avg300` | \< 5 | \> 10 |
| Áp lực I/O `full avg300` | \< 10 | \> 20 |
| Dung lượng ổ đĩa | \< 80% | \> 90% |
| Số kết nối cơ sở dữ liệu | ổn định | gần giới hạn |

Với probe bên ngoài, nên trỏ vào một địa chỉ **thực sự render PHP** (ví dụ `/special/version`), phản ánh trạng thái thực tế tốt hơn nhiều so với gõ vào trang chủ tĩnh.

## Cập nhật chương trình

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Quy trình đầy đủ và các trường hợp loại trừ xem tại [Cài đặt / nâng cấp](../install.nomen) và [Tương thích và nâng cấp](../internals/compatibility.nomen).

## Việc theo mùa

- Trước khi khai giảng / sự kiện, xem dung lượng trước, đừng đợi đến đúng ngày sự kiện mới mở rộng.
- Ghi thời hạn hết hạn của tên miền và chứng chỉ vào lịch.
- Trước khi bàn giao vận hành (kể cả cho trí nhớ của chính bạn ba tháng sau), hãy viết ra «máy nào, thư mục nào, bản sao lưu ở đâu».
