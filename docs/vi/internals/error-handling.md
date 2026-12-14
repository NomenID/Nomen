<h1>Xử lý lỗi</h1>

Chỉ có một nguyên tắc: **bước báo lỗi này tự nó không được phép gãy nữa**. Vì vậy trang lỗi không đọc gói ngôn ngữ, không đọc skin, không truy vấn cơ sở dữ liệu — nếu bất kỳ một trong ba thứ này hỏng, bạn vẫn thấy được một câu đọc được, thay vì màn hình trắng.

## Trang lỗi

`src/ErrorPage.php` phụ trách mọi ngõ ra:

| Điểm vào | Tác nhân kích hoạt |
| --- | --- |
| `Response::error($code, $message)` | Controller tự báo lỗi |
| `set_exception_handler` | Ngoại lệ không được bắt |
| `register_shutdown_function` | Lỗi nghiêm trọng thật sự (cạn bộ nhớ, lỗi phân tích cú pháp) |

Nó sẽ vứt bỏ toàn bộ HTML dở dang trong bộ đệm rồi mới render, nên sẽ không xảy ra cảnh "trang render được một nửa + phía dưới là chữ đỏ".

`Response::error()` hỗ trợ các mã: `400` `403` `404` `405` `429` `500` `503`. Gọi trực tiếp từ plugin là được:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Vượt quyền luôn trả 404, đừng dùng 403**: 403 đồng nghĩa với việc xác nhận "bản ghi này tồn tại", có thể bị lợi dụng để dò la.

## Số cho 500

Từ 500 trở lên sẽ sinh ra một số thập lục phân 8 chữ số, ghi đồng thời vào nhật ký lỗi và lên trang:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Bảo người dùng báo lại cho bạn số này, `grep 3f9a1c7e` là tìm được đúng lần đó. 4xx không sinh số (đó là từ chối bình thường, không phải sự cố).

## APP\_DEBUG

Khi `.env` có `APP_DEBUG=1`, trang 500 sẽ hiển thị loại ngoại lệ, thông báo, số dòng trong file và stack gọi; tắt đi thì chỉ hiện số.

**Đừng bao giờ bật trên môi trường production.** Nó sẽ lộ đường dẫn file và cấu trúc nội bộ. Bật lên sẽ tiện cho việc gỡ lỗi ở máy local, nhưng trước khi bàn giao hãy kiểm tra một lượt:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Nhật ký

Tất cả đi qua `error_log()`, ghi vào nhật ký lỗi của PHP-FPM (với 宝塔 là `/www/wwwlogs/<域名>.error.log`). Có tiền tố trong ngoặc vuông để dễ grep:

| Tiền tố | Nguồn |
| --- | --- |
| `[nomen]` | Lỗi lõi |
| `[Plugins]` | Tải plugin, đăng ký hook |
| `[SECURITY]` | Sự cố cấu hình như chưa đặt pepper |
| `[Session]` / `[redis]` | Fallback của backend phiên |

Gỡ lỗi trong plugin cũng viết theo đúng định dạng này:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Đừng ghi dữ liệu người dùng vào nhật ký**: email, thông tin riêng tư ngoài IP, token và hash mật khẩu — tất cả đều không được. Nhật ký sẽ bị người vận hành nhìn thấy, bị sao lưu và có thể bị phát tán.

## Các mã lỗi thường gặp

| Mã | Khi nào dùng |
| --- | --- |
| 400 | Tham số không hợp lệ (không phải thiếu CSRF; trường hợp đó tự định nghĩa ngữ nghĩa 419/403) |
| 403 | Biết rõ đối phương là ai, nhưng không có quyền |
| 404 | Tài nguyên không tồn tại, hoặc không muốn đối phương biết có tồn tại hay không |
| 405 | Sai phương thức (giao diện GET bị gọi bằng POST) |
| 429 | Giới hạn tần suất (header phản hồi kèm `Retry-After`) |
| 500 | Sự cố mã/cấu hình |
| 503 | Đang bảo trì, dependency không khả dụng |

## Màn hình trắng / trang dở dang

| Triệu chứng | Xem gì trước |
| --- | --- |
| Trắng toát, không có bất kỳ đầu ra nào | Lỗi nghiêm trọng PHP bị shutdown bắt được, nhưng trong nhật ký phải có `[nomen] [xxxx]` |
| Nửa trang + phía sau đứt đoạn | Template `require` file không tồn tại, hoặc `exit` thoát sớm |
| 500 nhưng nhật ký không có `[nomen]` | Có thể là lỗi ở lớp nginx / php-fpm (502, kết nối bị từ chối), không phải PHP |
| Chữ toàn biến thành dấu hỏi | Kết nối cơ sở dữ liệu chưa đặt utf8mb4, hoặc bản thân file không phải UTF-8 |

`php -l` chỉ kiểm tra được cú pháp; lỗi runtime (gọi phương thức không tồn tại, sai kiểu) phải dựa vào nhật ký. PHP 8 rất nghiêm về kiểu dữ liệu, nên fallback như `$x ?? ''` phải có ở những chỗ cần thiết.

## Tùy chỉnh trang lỗi

Kiểu dáng và nội dung của `ErrorPage` được tích hợp sẵn và **không đi qua skin** (skin hỏng vẫn hiển thị được). Muốn đổi thì chỉ có thể sửa `src/ErrorPage.php` — trong các dự án phát hành công khai điều này không được khuyến khích, vì khi nâng cấp sẽ bị ghi đè. Nếu thật sự muốn thương hiệu hóa, hãy sửa chuỗi tĩnh ở đó, đừng nối vào cơ sở dữ liệu.

## Danh sách kiểm tra

- [ ] Tắt `APP_DEBUG` trên môi trường production
- [ ] `Response::error()` mới thêm dùng mã phù hợp (đừng tất cả đều 500)
- [ ] Vượt quyền trả về 404
- [ ] Số 500 tìm được trong nhật ký
- [ ] Nhật ký không có mật khẩu, token hay khóa riêng
