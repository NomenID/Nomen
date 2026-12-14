<h1>GeoIP</h1>

Tra cứu quốc gia và vị trí theo IP, dùng ở hai chỗ: điền sẵn quốc gia trên trang đăng ký (cần bật tính năng `country`) và hiển thị vị trí đăng nhập trong nhật ký hoạt động.

**Thư viện phụ thuộc và cơ sở dữ liệu không nằm trong gói phát hành** — bạn phải tự cài. Khi chưa cài, tính năng âm thầm giảm cấp; các trang vẫn hoạt động bình thường.

## Ba bước

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

Plugin nằm trong `enabled` theo mặc định. Đặt mmdb vào `data/`, **không đặt vào `public/`**.

## Hành vi khi giảm cấp

| Tình huống | Hành vi |
| --- | --- |
| Plugin chưa bật | không điền sẵn; nhật ký hiển thị «vị trí không xác định» |
| `geoip2` chưa cài | như trên; `/special/geoip` hiển thị thiếu thư viện |
| mmdb thiếu / hỏng | như trên; có `[GeoIP]` trong nhật ký |
| Mạng nội bộ / IP cục bộ | «cục bộ» hoặc «vị trí không xác định» |

**Không ảnh hưởng đến đăng ký và đăng nhập**, chỉ là thiếu một tính năng tiện lợi.

## Chi tiết

Phiên bản phụ thuộc, cập nhật mmdb, IP thật sau CDN, lưu ý về quyền riêng tư: xem [plugin chính thức / GeoIP](plugins/geoip.nomen).
