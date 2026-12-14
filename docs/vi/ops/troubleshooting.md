<h1>Khắc phục sự cố</h1>

Tra theo hiện tượng. Mỗi mục đều ghi rõ «xem gì trước» và «xác nhận thế nào», đừng vội khởi động lại ngay.

## Trang không mở được

Trước tiên phân biệt **tầng mạng** và **tầng ứng dụng**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Kết quả | Kết luận |
| --- | --- |
| TCP đều không thông | Là vấn đề của máy hoặc mạng, không phải Nomen |
| TCP thông, HTTP không phản hồi | Tầng ứng dụng tắc: PHP-FPM chạy hết tài nguyên, không kết nối được cơ sở dữ liệu |
| HTTP có phản hồi nhưng 5xx | Xem nhật ký lỗi, xem mục «500» bên dưới |

**TCP thông nhưng xác thực SSH kẹt**: máy có thể đã bị chạy hết tài nguyên (CPU không giành được, ngay cả sshd cũng không phản hồi được). Đừng thử lại, cách một hai phút xem một lần, đồng thời chuẩn bị vào qua bảng điều khiển / console.

## 500

1. Trên trang có một mã số 8 ký tự (`[3f9a1c7e]`); hãy `grep` nó.
1. Nhật ký sẽ có loại ngoại lệ, tên tệp và số dòng.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Nguyên nhân thường gặp:

| Thấy trong nhật ký | Nguyên nhân |
| --- | --- |
| `SQLSTATE` | Không kết nối được cơ sở dữ liệu / cơ sở dữ liệu không tồn tại / quyền |
| `Class "..." not found` | Tiền tố autoload của plugin không khớp với namespace |
| `Undefined variable` / gọi phương thức trên `null` | Thiếu biến của template (dễ gặp nhất khi giao diện ghi đè) |
| `Allowed memory size exhausted` | Không đủ bộ nhớ; xem có truy vấn nào kéo quá nhiều không |

Tạm thời bật báo lỗi chi tiết: đặt `APP_DEBUG=1` trong `.env`, **sau khi xác minh xong phải đổi ngay về 0**.

## 404

| Hiện tượng | Nguyên nhân |
| --- | --- |
| Chỉ mở được trang chủ, còn lại đều 404 | nginx thiếu `try_files` |
| Địa chỉ thư mục (`/w/`) 404 | `try_files` thiếu `$uri/` |
| Trang của plugin 404 | Plugin chưa bật, hoặc route chưa đăng ký (xem trạng thái bằng `plugins list`) |
| `/special/*` 404 | Slug viết sai, hoặc plugin chưa được nạp |
| Trang có nội dung nhưng trả về 404 | Quy tắc file nhạy cảm của bảng điều khiển chặn theo phần đuôi; xem quy tắc chặn của nginx |
| Dịch vụ còn sống mà đo ra 404 | Do dùng `curl -I` (HEAD) để đo: route chỉ đăng ký GET, HEAD luôn trả 404. Muốn kiểm tra còn sống thì dùng `curl -s -o /dev/null -w '%{http_code}'`; chỉ header bộ nhớ đệm của tài nguyên tĩnh mới dùng được `-I` |

## Mất hết style / script của plugin

Hiện tượng: trang mở được, nhưng CSS, JS của plugin đều không nạp (icon lệch vị trí, tương tác hỏng).

Nguyên nhân: trong vhost có khối regex như `location ~ .*\.(js|css)?$`, chạy trước PHP đi tìm `/plugin-assets/xxx.css` trên đĩa, không tìm thấy thì trả 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

Khớp tiền tố `^~` có ưu tiên cao hơn regex. Thêm xong chạy `nginx -t` rồi `reload`.

## Cứ bị 302 đến /activate

Tài khoản không có email nào đã xác minh.

- Tự đăng ký: đi nhận email kích hoạt, hoặc gửi lại.
- Đã đổi email nhưng chưa xác minh: bản ghi đó trong `user_emails` có `verified = 0`.
- Tài khoản trẻ em: xác nhận của phụ huynh (`consent_at`) cũng được tính là đạt; hãy kiểm tra `family_members`.

## Cứ bị 302 đến /recovery/secure

Tài khoản đang ở «chế độ khôi phục» (bản vá bảo mật chưa hoàn tất).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Chạy xong quy trình sửa chữa (`status = completed`) thì được gỡ. Nếu bị kẹt, xem có phải token đã dùng hết nhưng chưa chạy xong không.

## Không đăng nhập được

| Hiện tượng | Nguyên nhân |
| --- | --- |
| Đúng mật khẩu vẫn báo lỗi | pepper đã đổi (cơ sở dữ liệu và `installed.php` không cùng một bộ) |
| Đúng mật khẩu nhưng cứ bị quay lại trang đăng nhập | cookie bị xóa, `session_name` đổi, khác tên miền |
| Nhập đúng mã xác thực hai lớp vẫn bị quay lại | `two_factor_pending_ttl` quá ngắn, hoặc nơi lưu phiên không ghi được |
| Quản trị viên không vào được trang quản trị | `users.role` không phải `admin`; chạy `php bin/nomen user:promote <người dùng>` |
| Năm cách đăng nhập đều bị tắt | chạy `php bin/nomen auth:reset` |

## Không nhận được email

1. `smtp.host` có đang để trống không (trống = không gửi thư, mà **trang vẫn báo thành công**).
1. Tìm `SMTP` trong nhật ký lỗi.
1. Thử riêng bằng dòng lệnh: `swaks ...` (xem [SMTP](../integrate/smtp.nomen)).
1. Hộp thư rác phía người nhận: kiểm tra SPF / DKIM / DMARC.

## Đã sửa nội dung nhưng trang vẫn hiện bản cũ

Xử lý theo thứ tự này:

1. **Tầng PHP**: opcache đang bật và tắt kiểm tra timestamp → reload PHP-FPM.
1. **Bộ nhớ đệm**: `data/cache/` hoặc Redis (trang phiên bản 60 giây, kiểm tra cập nhật 30 phút).
1. **CDN**: chạy `curl -skI -A 'Mozilla/5.0' <url>` xem `cf-cache-status`. `HIT` nghĩa là đang bị bộ nhớ đệm; thêm một `?v=1` vô dụng vào để vòng qua xác minh thử.
1. **Trình duyệt**: làm mới mạnh (Ctrl+F5).

Tài nguyên tĩnh (CSS/JS) đổi rồi thì phải đổi luôn `?v=`, nếu không trình duyệt và CDN đều không tải bản mới.

## Tải lên thất bại

| Hiện tượng | Nguyên nhân |
| --- | --- |
| Báo thành công nhưng tệp không đổi | `public/assets/...` không ghi được (chủ sở hữu không phải `www`) |
| 413 | `client_max_body_size` của nginx quá nhỏ |
| Chỉ ảnh đại diện bị lỗi | Thiếu GD / fileinfo; tải lên tự hạ cấp thành «điền liên kết» |
| Tải lên tài liệu chứng minh bị lỗi | Giới hạn mỗi ảnh 1MB, tối đa 5 ảnh |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Đột nhiên rất chậm

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Chỉ số | Bình thường | Báo động |
| --- | --- | --- |
| `full avg300` của `pressure/memory` | \< 5 | \> 10 |
| `full avg300` của `pressure/io` | \< 10 | \> 20 |
| `si` / `so` của swap | 0 | Liên tục khác 0 |

**Đừng dùng used của `free` hoặc tổng RSS để đánh giá bộ nhớ**: các trang dùng chung sẽ bị tính trùng. Muốn xem mức chiếm thực tế thì cộng dồn `Pss` trong `/proc/*/smaps_rollup`.

## Ổ đĩa đầy

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Phân loại trước rồi mới xóa: rác dùng một lần (nhật ký cũ, bản sao lưu cũ), bộ nhớ đệm tăng dần (nhật ký, tệp tạm), dữ liệu thật. **Đừng chạy kiểm tra toàn bộ trên các tệp cỡ GB**, trên ổ đĩa chậm sẽ rất lâu.

Không cấu hình xoay vòng nhật ký là nguyên nhân phổ biến nhất của «ổ đĩa đầy dần».

## Trình tự cơ bản khi xử lý sự cố

1. **Chỉ đọc**: nhật ký, mã trạng thái, `df`/`free`/`uptime`.
1. **Xác nhận**: có tái hiện được không, có phải ai cũng gặp không.
1. **Thay đổi tối thiểu**: thử reload trước, rồi mới cân nhắc khởi động lại.
1. **Phương án rollback**: trước khi động tay, nghĩ sẵn cách lùi lại.

«Tôi đoán nó sắp sập» không phải lý do để tự ý động tay — muốn dừng dịch vụ, đổi cấu hình, di dời dữ liệu, trước tiên phải nói rõ đổi gì, tại sao, và cách rollback.
