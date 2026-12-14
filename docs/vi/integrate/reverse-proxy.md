<h1>Reverse proxy và CDN</h1>

Đặt sau nginx + Cloudflare là cách triển khai phổ biến nhất. Trang này là về "những chỗ bắt buộc phải khớp" và "kiểm tra ở đâu khi gặp sự cố lạ".

## root phải trỏ tới public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**`root` phải là `public/`**, không phải thư mục gốc của dự án. Dưới thư mục gốc của dự án có `config/`, `docs/`, `data/`; trỏ sai thì mật khẩu và cấu hình của toàn bộ trang web đều có thể bị tải về.

## Giả tĩnh (rewrite URL)

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Thiếu `try_files`: chỉ mở được trang chủ, `/login` đều 404.
- Thiếu `$uri/`: địa chỉ kiểu thư mục (`/w/`) sẽ 404.
- BaoTa: Cài đặt trang web → Giả tĩnh, dán đoạn này vào.

Trang web không dùng giả tĩnh thì đặt `app.pretty_urls` trong `config/installed.php` thành `false` và dùng `index.php?page=` thay thế.

## Hai đường dẫn bắt buộc phải cho qua

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: vhost của nhiều bảng điều khiển có sẵn quy tắc `location ~ .*\.(js|css)?$`, chạy trước PHP và tìm trên đĩa `/plugin-assets/xxx/portal.css`, không thấy thì 404. Biểu hiện là "trang mở được nhưng style và script của plugin mất sạch". So khớp tiền tố `^~` được ưu tiên hơn biểu thức chính quy, đảm bảo yêu cầu luôn vào được PHP.

**`/.well-known/`**: tài liệu discovery của OIDC. Nếu không cho qua, biểu hiện là "tài liệu discovery 404, các endpoint OAuth khác đều bình thường" — bên tích hợp kẹt ngay ở bước đầu tiên, trông như chưa triển khai OIDC.

## IP thật

Phiên (session), giới hạn tốc độ và bảo vệ đăng nhập đều tính theo IP. Khi phía trước có CDN, PHP chỉ thấy IP của CDN, nghĩa là cả trang web dùng chung một "thùng" giới hạn tốc độ.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

Sau khi cấu hình xong, lấy ngẫu nhiên một dòng trong log để xác nhận ghi đúng IP khách truy cập. **Đừng tin đoạn đầu của `X-Forwarded-For`**, đó là thứ client có thể tự do ghi; Cloudflare đặt IP thật trong `CF-Connecting-IP`.

Cái bẫy liên quan đến giới hạn tốc độ: `login_ip_hard_limit` là 20 lần mỗi phút. Khi CDN không truyền IP thật, những người trong cùng một văn phòng đăng nhập cùng lúc có thể kích hoạt nó.

## Bộ nhớ đệm (cache)

| Nội dung | Có nên cache không? |
| --- | --- |
| Trang HTML | Không cache (động, mang trạng thái phiên) |
| `/css/*` `/js/*` `/assets/*` | Cache, đổi phiên bản bằng `?v=` |
| `/plugin-assets/*` | Cache, phiên bản là thời gian sửa file |
| `/.well-known/*` | Cache ngắn (5 phút) là đủ |
| `/oauth/*` `/api/*` | Tuyệt đối không cache |

Cloudflare mặc định cache các phản hồi có đuôi mở rộng giống tài nguyên tĩnh. **Cách xác định một địa chỉ đang được cache hay về nguồn (origin)**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` không phải lỗi, nghĩa là lần này không đi qua cache mà về nguồn; `DYNAMIC` là nội dung động không cache.

**404 cũng bị cache** (khi nguồn trả 404 kèm `Cache-Control`). Sau khi sửa xong mà địa chỉ cũ vẫn 404, hãy xem `cf-cache-status` trước. Cách né là đổi `?v=` để URL thay đổi.

Nếu tài nguyên tĩnh mang `Set-Cookie` (một số WAF thêm vào) thì CF không cache — đó là hành vi của WAF trên bảng điều khiển, không phải lỗi của Nomen.

## HTTPS

- Toàn bộ trang web dùng HTTPS, HTTP chuyển hướng 301 sang. `base_url` điền `https://`.
- `webauthn_origin` phải khớp với thanh địa chỉ trình duyệt, nếu không đăng ký sinh trắc học sẽ thất bại (`SecurityError`).
- `redirect_uri` của OAuth cũng phải là https (trừ `localhost`).

## Triển khai ở đường dẫn con

**Không khuyến khích**, nhưng chạy được:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Đồng thời phải sửa `base_url` trong `config/brand.php` để thêm `/nomen`, nếu không các liên kết được tạo, canonical và callback OAuth đều trỏ về đường dẫn gốc. Nhiều chỗ nối đường dẫn tuyệt đối, dưới đường dẫn con rất dễ sót một chỗ; dùng được subdomain thì hãy dùng subdomain.

## Quyền file

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Các thư mục cần ghi: `data/`, `public/assets/{avatars,recovery,develops}/`, `public/assets/skins/`. File giải nén từ gói phát hành thường là 666, trước khi lên môi trường chính thức hãy đổi đồng loạt thành 644.

## Các chặn thường gặp từ bảng điều khiển

- **`.user.ini` bị khóa bằng `chattr +i`**: `rsync --delete` sẽ báo lỗi số 23, hãy loại trừ nó khi triển khai.
- **Quy tắc file nhạy cảm chặn theo phần cuối**: các địa chỉ như `/license`, `/w/changelog` có thể bị quy tắc trúng, trang có nội dung nhưng mã trạng thái là 404. Phần cho qua ghi trong extension conf của trang web.
- **Bảng điều khiển ghi đè vhost**: sau khi đổi cài đặt trang web trong bảng điều khiển, hãy `grep` kiểm tra xem các đoạn trên còn hay không.

## Danh sách kiểm tra

- [ ] root trỏ tới `public/`
- [ ] `try_files` có `$uri/`
- [ ] Cho qua `/plugin-assets/` và `/.well-known/`
- [ ] CDN truyền IP thật
- [ ] HTML không cache, tài nguyên tĩnh có `?v=`
- [ ] `base_url` / `webauthn_origin` khớp với địa chỉ thực tế
- [ ] Chủ sở hữu file `www:www`, file 644, thư mục 755
