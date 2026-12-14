<h1>GeoIP: tra cứu vị trí theo IP</h1>

Trang đăng ký tự điền quốc gia theo IP và nhật ký hoạt động hiển thị vị trí đăng nhập. Plugin dùng cơ sở dữ liệu GeoLite2 của MaxMind; **cả cơ sở dữ liệu lẫn dependency PHP đều phải tự cài**——chúng không có trong gói phát hành.

## Cài đặt

Đi kèm theo gói và bật mặc định, nhưng **nếu không có dependency thì nó chỉ chạy không**:

- `class_exists(\GeoIp2\Database\Reader::class)` trả về false → chỉ hiển thị «chưa cài cơ sở dữ liệu», không báo lỗi.
- file mmdb không tồn tại → tương tự.

Nên «đã cài nhưng không có gì xảy ra» là biểu hiện bình thường, không phải hỏng.

## Cài dependency

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **Đừng cài 2.x**: 2.x sẽ ném `TypeError` và fatal ngay khi `names` là null.
- Dùng mirror trong nước sẽ nhanh hơn nhiều: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Trang không có composer**: tải ba gói `geoip2/geoip2`, `maxmind-db/reader`, `maxmind/web-service-common` từ GitHub rồi tự đặt vào `vendor/`, hoặc cứ không cài plugin này——nó không bắt buộc.

Sau đó tải cơ sở dữ liệu (cần tài khoản MaxMind; GeoLite2 miễn phí):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Đặt vào `data/`** (mặc định là ở đó), đừng đặt vào `public/`——đó là dữ liệu trả phí, không nên công khai cho tải về.

## Xem trạng thái

Quản trị viên truy cập `/special/geoip`: trang sẽ liệt kê thư viện PHP có hay không, đường dẫn mmdb, kích thước file, phiên bản cơ sở dữ liệu và ngày bản quyền.

## Nó thay đổi cụ thể những gì

| Hành vi | Mô tả |
| --- | --- |
| Tự điền quốc gia ở trang đăng ký | Chỉ ảnh hưởng đến trang bật tính năng tùy chọn `country` (`features.country`) |
| Hiển thị vị trí trong nhật ký hoạt động | Bản ghi đăng nhập thêm một cột quốc gia / thành phố |
| Không chặn đăng nhập | Không tra được thì để trống; thư viện hỏng vẫn đăng nhập được |

**Nó không sửa trường quốc gia của tài khoản**——người dùng vẫn tự sửa được; tự điền chỉ để đỡ tốn công.

## Lưu ý

- **Cơ sở dữ liệu phải cập nhật định kỳ**. GeoLite2 cập nhật hằng tuần; để mặc nửa năm thì định vị cấp thành phố sẽ lệch. Viết một cron kéo về mỗi tháng.
- **Khi IP qua CDN thì toàn là địa chỉ CDN**. Nếu phía trước có Cloudflare, phải cấu hình `real_ip_header CF-Connecting-IP`; không thì mọi khách truy cập đều hiện thành vị trí trung tâm dữ liệu của Cloudflare.
- **IPv6**: mmdb hỗ trợ, nhưng trường `ip_address` của bảng nhật ký là `varchar(45)`; đừng đổi thành 15.
- **Quyền riêng tư**: định vị theo IP ở một số khu vực pháp lý được coi là dữ liệu cá nhân; nên nhắc đến trong chính sách quyền riêng tư.

## Danh sách kiểm tra

- [ ] Đã chạy `composer require geoip2/geoip2:^3.4`
- [ ] `data/GeoLite2-City.mmdb` tồn tại và không phải 0 byte
- [ ] `/special/geoip` hiển thị «sẵn sàng»
- [ ] CDN truyền IP thật
- [ ] Có cách cập nhật cơ sở dữ liệu định kỳ
