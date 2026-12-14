<h1>Dòng lệnh</h1>

`php bin/nomen` là điểm vào duy nhất. Mọi lệnh đều chạy từ thư mục gốc của site và cần đọc được `config/installed.php`.

```bash
php bin/nomen help
```

## Tất cả lệnh

| Lệnh | Tác dụng |
| --- | --- |
| `install` | cài đặt qua dòng lệnh (tương tác) |
| `upgrade` | chạy migration lõi, bổ sung UNID, cập nhật bản ghi phiên bản |
| `migrate` | chỉ chạy migration lõi (không cập nhật số phiên bản) |
| `deploy <gói.zip> [--dry-run]` | triển khai thủ công: cài một gói cục bộ theo đúng bộ quy tắc của cập nhật tự động |
| `deploy:exclude` | in ra tham số loại trừ của rsync (quy tắc từ `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | cập nhật tự động: kiểm tra, cài đặt, xem trạng thái, xóa bản ghi lỗi |
| `doctor` | kiểm tra sức khỏe: cơ sở dữ liệu, quyền thư mục, pepper, phần mở rộng, thư mục giao diện/plugin |
| `plugins list` | liệt kê ba trạng thái của plugin và các lệnh chúng đăng ký |
| `plugins migrate [slug]` | chạy migration của plugin |
| `plugins <lệnh>` | chạy lệnh do plugin đăng ký (ví dụ `pages:import`) |
| `schedule run` | chạy các tác vụ định kỳ đến hạn trong phút này (crontab gọi mỗi phút) |
| `schedule list` | liệt kê tác vụ, thời gian lần trước / lần tới và dòng crontab cần thêm |
| `user:passwd <người dùng>` | đổi mật khẩu |
| `user:promote <người dùng>` | đặt làm quản trị viên |
| `user:demote <người dùng>` | gỡ quyền quản trị viên |
| `group:assign <người dùng> <nhóm>` | thêm người dùng vào nhóm quyền (có thể nhiều nhóm; quyền hạn lấy theo phép hợp) |
| `group:remove <người dùng> <nhóm>` | xóa khỏi nhóm |
| `group:list` | liệt kê nhóm, số thành viên và quyền hạn sau khi mở rộng |
| `perms:list` | liệt kê mọi quyền hạn đã đăng ký (kể cả do plugin đăng ký) |
| `auth:reset` | khôi phục cả năm phương thức đăng nhập về trạng thái bật (phương án cứu cánh khi đã tắt hết) |
| `backup [thư mục]` | sao lưu cơ sở dữ liệu |
| `restore <tệp> [--yes]` | khôi phục cơ sở dữ liệu |

## Các tình huống thường gặp

### Kiểm tra sức khỏe ngay sau khi cài đặt

```bash
php bin/nomen doctor
```

Nó báo: cơ sở dữ liệu kết nối được không, quyền thư mục, pepper có phải giá trị mặc định không, thuật toán băm mật khẩu (kể cả tự động hạ cấp), phần mở rộng tùy chọn và thư mục giao diện/plugin có đọc được không. **Chạy một lần sau khi đổi máy, sau khi nâng cấp và trước khi có sự cố lạ xảy ra.**

### Quản trị viên tự khóa mình ngoài cửa

```bash
# Quên mật khẩu nhưng có SSH
php bin/nomen user:passwd yunyun

# Mất quyền
php bin/nomen user:promote yunyun

# Cả năm phương thức đăng nhập đều bị tắt
php bin/nomen auth:reset
```

`user:passwd` sẽ hỏi mật khẩu mới và không hiển thị lại trên màn hình.

### Nâng cấp

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` là idempotent: migration đã chạy sẽ không chạy lại và UNID chỉ bổ sung chỗ trống.

### Triển khai thủ công (cài một gói cục bộ)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # xem trước: ghi đè gì, bỏ qua gì, xóa gì
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # chạy sau khi xác nhận; migration tự chạy
```

Nó đi qua cùng bộ `UpdatePackage` như cập nhật tự động: cùng bộ quy tắc "những tệp nào không được động vào" (`src/PackageRules.php`), cùng một lần diễn thử, cùng một bản sao lưu tệp. Danh sách "bỏ qua" mà `--dry-run` in ra chính là dữ liệu riêng của site (`config/`, `vendor/`, thư mục tải lên...).

Tùy chọn: `--yes` bỏ qua xác nhận (dành cho script), `--sha256=<giá trị>` xác minh nguồn, `--no-backup` / `--no-migrate` bỏ qua bước tương ứng (không khuyến khích).

Nếu bắt buộc phải dùng rsync, đừng tự gõ tay tham số loại trừ:

```bash
php bin/nomen deploy:exclude
```

Nó in ra một dòng tham số rsync sẵn dùng; quy tắc cùng một nguồn với logic cài gói. Quy tắc cốt lõi chỉ một dòng: loại trừ toàn bộ `config/`, chỉ cho phép `config/app.php` đi qua.

### Lệnh plugin

```bash
php bin/nomen plugins list                       # xem có những gì trước đã
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Tác vụ định kỳ

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Trên máy chủ, crontab gọi `schedule run` mỗi phút. Sau khi cấu hình, dùng `schedule list` để xem thời gian heartbeat; nếu không chạy thì kiểm tra theo dòng nó in ra. Chi tiết xem [tác vụ định kỳ](ops/schedule.nomen).

### Sao lưu

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Chỉ xử lý cơ sở dữ liệu. Các tệp (`config/installed.php`, `.env`, `data/`, thư mục tải lên) phải sao lưu riêng, xem [sao lưu và khôi phục](integrate/backup-restore.nomen).

## Mã thoát

| Mã | Ý nghĩa |
| --- | --- |
| 0 | thành công |
| 1 | thất bại (xem stderr) |

Trước khi nối chuỗi lệnh bằng `&&` trong script, hãy xác nhận lệnh trước thực sự trả về 0 — `doctor` cũng trả về 1 khi phát hiện vấn đề.

## Trong CI / container

```bash
php bin/nomen upgrade --yes     # không tương tác
php bin/nomen doctor || exit 1
```

`install` có tính tương tác; trong container, dùng biến môi trường + `installed.php` mà trình cài đặt đã viết sẽ tiện hơn.

## Cạm bẫy

- **Chạy ở thư mục sai**: `bin/nomen` tìm cấu hình qua `dirname(__DIR__)`; `php /path/bin/nomen` từ nơi khác cũng chạy được, nhưng phải đảm bảo `config/` nằm cạnh nó.
- **Không sao lưu trước `upgrade`**: nó thay đổi cấu trúc bảng; gặp sự cố chỉ có bản sao lưu cứu được.
- **`restore` ghi đè mà không xác nhận**: mặc định nó hỏi, `--yes` bỏ qua; dùng `--yes` trong script phải hết sức cẩn thận.
- **CLI và FPM dùng PHP khác nhau**: phần mở rộng và phiên bản có thể khác. Đối chiếu `which php` với phiên bản FPM trong bảng điều khiển.

## Danh sách kiểm tra

- [ ] Đã chạy `doctor` sau khi cài đặt
- [ ] Đã sao lưu trước khi nâng cấp
- [ ] Script có kiểm tra mã thoát
- [ ] Đăng nhập được sau `user:passwd`
