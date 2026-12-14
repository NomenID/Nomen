<h1>Danh sách kiểm tra nâng cấp và phát hành</h1>

Sửa code xong, đóng gói xong, nhưng bước thực sự dễ xảy ra sự cố là «deploy» (triển khai). Làm theo danh sách này theo đúng thứ tự sẽ chặn được phần lớn các sự cố.

## 1. Trước khi phát hành

- [ ] `git status` sạch, không có tệp tạm lạ (`.tmp_*`, script debug)
- [ ] Số phiên bản chỉ sửa ở một chỗ: `version` trong `config/app.php`
- [ ] `php code-scripts/docgen.php --check` đạt
- [ ] `php docs-internal/i18n/extract.php --check` đạt
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` không có lỗi cú pháp
- [ ] Nếu đã sửa frontend thì đã build (`npm run build`), kết quả nằm trong `public/assets/dist/`
- [ ] Đóng gói: `php code-scripts/build-dist.php --priority=normal --min-supported=<最低支持版本>` (nếu frontend không đổi có thể thêm `--skip-frontend`)
- [ ] `dist/release.json` đã đưa lên `data/releases.json` trên web chính thức (nguồn phát hành của auto-update đọc nó)
- [ ] Trong gói có `vendor/` và `public/assets/dist/` (thiếu thì gói nhỏ hơn hẳn — nhìn là thấy)
- [ ] Trong gói có `.nomen-package.json` (auto-update dùng nó để đối chiếu danh sách tệp)
- [ ] Kích thước gói xấp xỉ bản trước (chênh nhiều nghĩa là thiếu thứ gì đó)

## 2. Tải lên

### Lựa chọn đầu tiên: để chương trình tự cài (khuyên dùng)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Nó dùng chung `UpdatePackage` với auto-update: cùng một bộ quy tắc «những tệp nào không được đụng», cùng bản xem trước, cùng bản sao lưu và rollback. Danh sách «skip» mà `--dry-run` in ra chính là những thứ thuộc về site (`config/`, `vendor/`, thư mục upload…), không đụng một byte nào. Đường này **không cần bạn nhớ danh sách loại trừ**.

Thêm `--sha256=<值>` để kiểm tra luôn nguồn gốc gói; không thêm thì dùng giá trị tính tại chỗ, chỉ đảm bảo gói nguyên vẹn.

### Phương án dự phòng: rsync (chỉ dùng khi cần kiểm soát chi tiết)

Điểm bẫy duy nhất của rsync thủ công là `--delete` sẽ xử lý luôn cả «có trong gói và có trên site nhưng khác phiên bản» lẫn «có trên site nhưng không có trong gói». **Đừng chép tay danh sách loại trừ**, hãy tạo bằng lệnh:

```bash
php bin/nomen deploy:exclude
```

Trong kết quả có một dòng tham số rsync dùng được ngay. Quy tắc lấy từ `src/PackageRules.php`, dùng chung một bản với auto-update nên không bị lệch. Cốt lõi chỉ một điều: loại trừ toàn bộ `config/`, chỉ cho qua `config/app.php` (nhờ nó mà số phiên bản và khóa cấu hình mới được phân phối).

Dù đi đường nào, trước khi tải lên phải:

- [ ] Sao lưu site: database + tệp, **để bản sao lưu trong `/tmp`, không để trong web root**
- [ ] Nếu site bật auto-update, kiểm tra trước trong `data/updates/` không có bản cập nhật đang chạy (`update.lock` / `maintenance.json`) hoặc tạm tắt công tắc tổng, tránh deploy tay va chạm với auto-update
- [ ] So sánh md5 của tệp trên site, xác nhận không có ai khác đang sửa (sửa song song rất thường gặp)

## 3. Thứ tự tải lên

1. **Tài nguyên trước, template sau**. Tải hết CSS/JS, cuối cùng mới tải template tham chiếu `?v=` mới. Làm ngược lại sẽ xảy ra «template tham chiếu bản mới mà tài nguyên vẫn là bản cũ», khách truy cập sẽ nhận byte cũ.
1. Tệp giải nén ra có quyền 666, tải xong thì đổi đồng loạt:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Tải xong kiểm tra md5 từng tệp, đừng chỉ nhìn exit code của rsync.

## 4. Sau khi deploy

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` là số phiên bản mới
- [ ] Trang chủ / đăng nhập / tài liệu / trang phiên bản đều 200
- [ ] Tài nguyên plugin 200 (`/plugin-assets/<slug>/...`)
- [ ] Log lỗi không có `[nomen]` / `[Plugins]` mới
- [ ] Đăng nhập một lần (đăng nhập thật sự), không chỉ xem trang mở được
- [ ] Vào được admin, dữ liệu trang tổng quan bình thường

## 5. CDN

- [ ] `?v=` của tài nguyên tĩnh đã đổi, `cf-cache-status` không còn là `HIT` cũ
- [ ] Trang HTML là `DYNAMIC` (không cache)
- [ ] Sau khi ghi đè tệp trùng tên (ví dụ `nomen-x.y.z.zip`), sha256 công khai phải khớp với máy chủ gốc; không khớp thì bảo người dùng vào bảng điều khiển CF xóa URL đó

## 6. Rollback

Phải nghĩ trước khi bắt tay:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Migration không phải lúc nào cũng rollback được** (thêm cột thì chịu được, xóa cột thì không). Vì vậy migration phá hoại phải để riêng một phiên bản — phát hành trước một đợt «chỉ thêm, không xóa».
- Sau rollback nhớ chạy `php bin/nomen upgrade` để đồng bộ bản ghi phiên bản, không thì `/api/version` sẽ báo sai số.

## 7. Ghi chú phát hành

Changelog cho người dùng xem nhóm theo «Thêm mới / Cải thiện / Sửa lỗi», mỗi mục một câu đơn giản nói rõ **thay đổi mà họ cảm nhận được**, không viết tiêu đề commit, không viết tên module nội bộ.

Cuối cùng kèm thông tin thực tế của artifact: tên tệp, kích thước, SHA-256, địa chỉ tải.

## Sự cố thường gặp và cách phòng tránh

| Sự cố | Cách phòng tránh |
| --- | --- |
| Tệp riêng của site bị xóa (`config/home-*.php`, dependency cài tay trong `vendor/`) | Xem trước bằng `php bin/nomen deploy --dry-run`; đừng dùng `rsync --delete` với danh sách chép tay |
| Thư mục upload bị `--delete` xóa | Nếu bắt buộc dùng rsync: tạo tham số bằng `php bin/nomen deploy:exclude`, xem trước "would delete" trong `--dry-run` |
| `config/installed.php` / `config/plugins.php` bị ghi đè | Hai tệp này nằm trong `PackageRules::PROTECTED_FILES`, khi cài gói không bao giờ bị đụng |
| Sau deploy mất hết style | Tài nguyên trước, template sau; kiểm tra `/plugin-assets/` được cho qua |
| Migration chạy giữa chừng thì lỗi | Sao lưu trước; viết migration có thể chạy lại (reentrant) |
| Chỉ thấy bản mới trong trình duyệt của mình | Kiểm tra CDN và `?v=` |
| Quên chạy migration | `bin/nomen deploy` tự chạy; tải tay thì nhớ thêm bước này, xong việc curl số phiên bản |
