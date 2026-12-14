<h1>Sao lưu và phục hồi</h1>

Sao lưu gồm hai phần: **cơ sở dữ liệu** và **tệp tin**. Chỉ có một trong hai vẫn phục hồi được, nhưng sẽ mất thứ gì đó — không có cơ sở dữ liệu thì mất hết tài khoản; không có tệp tin thì mất hết ảnh đại diện, tài liệu chứng minh và cấu hình trang.

## Trong cơ sở dữ liệu có gì

Các bảng bắt buộc phải sao lưu: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Có thể dựng lại: `cache_items` (bộ nhớ đệm) và `plugin_migrations` (bản ghi migration; nếu mất, các migration sẽ chạy lại).

## Trong tệp tin có gì

| Đường dẫn | Mất thì sẽ ra sao |
| --- | --- |
| `config/installed.php` | Thông tin cài đặt, thông tin xác thực DB và pepper đều mất; trang không dùng được ngay lập tức |
| `.env` | Các ghi đè môi trường mất và quay về giá trị mặc định (có thể trông như "cấu hình đã bị đặt lại") |
| `data/` | Khóa riêng OIDC, bản sao lưu và tệp bộ nhớ đệm; **mất khóa riêng OIDC cũng giống như thay khóa** — mọi id\_token đã cấp đều không qua được xác minh |
| `public/assets/avatars/` | Ảnh đại diện người dùng |
| `public/assets/recovery/` | Tài liệu chứng minh của ticket phục hồi |
| `public/assets/develops/` | Biểu tượng trang và biểu tượng nhà cung cấp |
| `config/plugins/*.json` | Cấu hình plugin (đường dẫn điểm mount, v.v.) |
| `config/skins.php` | Chọn skin |

`vendor/` và `public/assets/dist/` không cần sao lưu — chúng có sẵn trong gói phát hành.

## Dùng CLI

```bash
php bin/nomen backup                  # mặc định: ghi vào data/backups/
php bin/nomen backup /tmp/nomen-bak    # chỉ định thư mục
```

Chỉ xuất cơ sở dữ liệu: MySQL tạo tệp `.sql`, SQLite tạo tệp `.sqlite`. Tệp sẽ cảnh báo rằng "bên trong chứa mọi tài khoản và mã băm mật khẩu của toàn trang — đừng đặt vào thư mục web".

Phục hồi:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <tệp> --yes      # không hỏi xác nhận nữa
```

Phục hồi sẽ**ghi đè dữ liệu hiện có**, nên hãy dừng trang trước — hoặc ít nhất dừng việc ghi.

## Sao lưu thủ công (an toàn hơn)

CLI chỉ xử lý cơ sở dữ liệu; trên máy chủ, cách này thường dùng hơn:

```bash
# 1. cơ sở dữ liệu
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<người dùng> -p<pw> <tên cơ sở dữ liệu> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. tệp tin (loại trừ những thứ không cần sao lưu)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` giúp InnoDB xuất một snapshot nhất quán mà không khóa bảng — **đừng bỏ nó đi**.
- Tệp sao lưu**tuyệt đối không được đặt trong web root** — tệp `.sql` có thể bị tải trực tiếp.
- Ngay sau khi xuất, hãy xem kích thước: tệp `.sql` chỉ vài KB về cơ bản là rỗng (sai thông tin xác thực hoặc tên cơ sở dữ liệu).

## Trang dùng SQLite

`database/nomen.sqlite` là**một tệp duy nhất** — cứ copy là được, nhưng phải đảm bảo không có ghi nào đang diễn ra:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Dùng `.backup` thay vì `cp` — copy bằng `cp` một cơ sở dữ liệu đang được ghi có thể cho kết quả không nhất quán.

## Diễn tập phục hồi

Sao lưu mà không diễn tập thì khác gì không sao lưu. **Mỗi quý hãy chạy một lần trên một môi trường kiểm thử**:

1. Tạo một cơ sở dữ liệu trống mới và nhập tệp `.sql`.
1. Trỏ phần `db` trong `config/installed.php` sang đó (hoặc copy toàn bộ trang).
1. Mở trang chủ và xác nhận mở được.
1. Đăng nhập một lần bằng một tài khoản đã biết — **bước này cho biết pepper có khớp hay không**. Pepper không khớp thì mọi mật khẩu đều không qua được xác minh.
1. Mở `/special/version` và xem số phiên bản có khớp với ngày sao lưu không.

Bước 4 là bước dễ bị bỏ qua nhất: sao lưu được cơ sở dữ liệu nhưng không sao lưu tệp, hoặc pepper trong `installed.php` không phải cái dùng cho mã băm mật khẩu trong cơ sở dữ liệu — trang mở được nhưng không ai đăng nhập được.

## Thứ tự phục hồi

```
1. Dừng trang (hoặc chế độ bảo trì)
2. Phục hồi tệp tin (đừng đụng config/installed.php trước, trừ khi nó cũng được phục hồi từ bản sao lưu)
3. Phục hồi cơ sở dữ liệu
4. Xóa bộ nhớ đệm (data/cache/ hoặc từ khu quản trị)
5. php bin/nomen upgrade        # bản sao lưu có thể cũ hơn mã nguồn; chạy migration
6. Khởi động trang; kiểm tra trang chủ / đăng nhập / trang phiên bản
```

Bước 5 không thể bỏ: bản sao lưu là của tuần trước, mã nguồn là của hôm nay, giữa chừng có thể có migration mới. `upgrade` sẽ bổ sung.

## Bản sao ngoài trang và giữ lại

- Giữ ít nhất ba bản: ở máy local, trên một máy khác và trong bộ lưu trữ đối tượng.
- Đặt chính sách giữ lại theo "trong trường hợp xấu nhất mất bao lâu mới phát hiện ra"; cách phổ biến là 7 bản sao lưu hằng ngày + 4 hằng tuần + 12 hằng tháng.
- **Bản sao lưu phải được mã hóa**. Bên trong chứa mọi tài khoản và mã băm mật khẩu của toàn trang; mã băm mật khẩu dù là mã băm, nhưng rò rỉ cùng với pepper là thảm họa.
- Đưa ngày tháng vào tên tệp sao lưu; đừng ghi đè lên cùng một bản.

## Danh sách kiểm tra

- [ ] Đã sao lưu cả cơ sở dữ liệu lẫn tệp tin
- [ ] `config/installed.php` và `.env` có trong bản sao lưu
- [ ] `data/` (gồm khóa riêng OIDC) có trong bản sao lưu
- [ ] Các thư mục tải lên có trong bản sao lưu
- [ ] Bản sao lưu không nằm trong web root
- [ ] Đã diễn tập phục hồi và đăng nhập được
- [ ] Bản sao lưu có bản sao ở nơi khác
