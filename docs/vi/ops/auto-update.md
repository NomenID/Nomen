<h1>Tự động cập nhật</h1>

Tự động cập nhật được bật theo mặc định: nguồn cập nhật trỏ tới nguồn phát hành chính thức, công tắc tổng trong bảng điều khiển được bật sẵn, và sau khi bộ lập lịch chạy, cứ mỗi 12 giờ lại kiểm tra một lần. Theo mặc định chỉ tự động cài đặt phần cuối cùng (patch) của phiên bản; phần thứ hai / phần đầu tiên chỉ được thông báo. `config/autoupdate.php` thuộc về chính trang web — cả tự động cập nhật lẫn gói cập nhật đều không ghi đè lên phiên bản đã tồn tại.

> ⚠️ **Nếu có nhu cầu đặc biệt, hãy tắt tự động cập nhật trước.** Ví dụ trang web có thư mục tùy chỉnh, cơ sở dữ liệu không chuẩn, thư mục tải lên bổ sung, yêu cầu sao lưu đặc biệt: trước tiên tắt công tắc tổng trong bảng điều khiển, chỉnh xong `config/autoupdate.php`, chạy `php bin/nomen update check` để xác nhận đọc được nguồn phát hành, rồi mới quyết định có bật lại hay không, hoặc thay đổi quy trình cập nhật. Đừng vừa chạy tự động cập nhật vừa sửa cấu hình.

## Nguồn cập nhật

`feed` để trống sẽ dùng nguồn phát hành chính thức; chỉ khi điền `'off'` mới hoàn toàn không kiểm tra cập nhật:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Nếu trang web cũ trước khi nâng cấp vẫn còn `'feed' => ''` trong tệp, thì sau khi nâng cấp cũng sẽ kiểm tra theo nguồn chính thức, không cần sửa tay.

Cũng có thể ghi đè bằng biến môi trường:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` chỉ báo phiên bản thực sự đang chạy trên chính trang web này. Thông tin phát hành chính thức do plugin `official` cung cấp trên trang chính thức tại `/official-api/releases/latest`; nó đọc `data/releases.json` của trang chính thức. Trang web thường theo mặc định không có giao diện này — chỉ cần trỏ `feed` tới địa chỉ chính thức là được (cũng có thể trỏ tới bất kỳ JSON tĩnh nào cùng định dạng). Trang chính thức phải cài và bật plugin `official`; trang thường không cần. Plugin này **không được phân phối kèm gói phát hành của lõi**; giao diện và tệp trả về được viết tay trong `config/plugins/official.json` của chính trang chính thức:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Khi phát hành chỉ cần sửa `data/releases.json`; bản thân plugin không cần động vào.

## Phạm vi được phép tự động cập nhật

`scope` mặc định là `patch`: **chỉ cho phép đổi phần cuối cùng** (`1.7.0 → 1.7.1`).

| Giá trị | Được phép tự cài |
| --- | --- |
| `patch` (mặc định) | chỉ cho phép `x.y.z → x.y.z+1` |
| `minor` | phần thứ hai cũng được (`1.7 → 1.8`) |
| `major` | phần đầu tiên cũng được (`1.x → 2.0`) |

Thay đổi phần thứ hai / phần đầu tiên theo mặc định chỉ được thông báo, không tự cài; muốn nới lỏng thì sửa tường minh `scope` trong cấu hình, hoặc đặt biến môi trường `NOMEN_UPDATE_SCOPE`. Đây cùng tư duy với WordPress — «bản bảo mật / bản nhỏ tự cài theo mặc định, bản lớn thì opt-in» — chỉ là mặc định ở đây thận trọng hơn.

## Mức ưu tiên

Nguồn phát hành gắn cho mỗi bản phát hành một `priority`:

| Mức ưu tiên | Ý nghĩa | Hành vi |
| --- | --- | --- |
| `security` | Sửa lỗi bảo mật | Bỏ qua cửa sổ bảo trì, cài đặt ngay |
| `critical` | Sự cố nghiêm trọng | Bỏ qua cửa sổ bảo trì, cài đặt ngay |
| `normal` (mặc định) | Sửa lỗi thông thường | Cài trong cửa sổ bảo trì |
| `feature` | Cập nhật tính năng | Mặc định chỉ thông báo; chỉ tự cài khi `min_priority` đặt thành `feature` |

`min_priority` mặc định là `normal`, nên `feature` không tự cài.

## Lịch trình riêng của từng trang

Tất cả được ghi trong `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

`window` để trống thì cả hai chế độ đều không giới hạn thời gian cài đặt (mặc định là cài bất cứ lúc nào). `window_mode` mặc định là `allow`, muốn dùng ngược lại thì ghi `deny`, ví dụ `window => '09:00-18:00', window_mode => 'deny'` nghĩa là không cài trong giờ làm việc.

Thời gian tính theo múi giờ PHP (`date_default_timezone_get()`). `security` / `critical` không bị giới hạn bởi cửa sổ.

Bản thân bộ lập lịch mỗi giờ gọi một lần `update.check`, để nó quyết định lần này có thực sự nên kiểm tra hay không; không cấu hình cron thì sẽ không tự chạy, bảng điều khiển sẽ nhắc.

## Sao lưu: sao lưu thất bại thì không cập nhật

Trước khi cập nhật sẽ tạo hai bản sao lưu; bất kỳ bản nào thất bại đều dừng ngay, không đụng tới tệp của trang web:

- **Cơ sở dữ liệu**: dùng logic của `php bin/nomen backup` (SQLite dùng `VACUUM INTO`, MySQL dùng `mysqldump`), tệp nằm trong `data/backups/` với quyền `0600`. Quá thời gian chờ (mặc định 300 giây) cũng sẽ dừng.
- **Tệp**: `data/updates/backup-<旧版本>-<时间>.zip`, ít nhất chứa:
  - các tệp chương trình sẽ bị ghi đè / xóa;
  - toàn bộ `config/` (gồm `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - ảnh đại diện / tài liệu xác minh / biểu tượng nhà phát triển (có thể tắt qua `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json`, v.v.
- Gói sao lưu được mở lại để kiểm tra tính toàn vẹn — số mục và danh sách tệp phải khớp nhau; dung lượng vượt `backup.max_mb` (mặc định 512 MB) thì dừng, tránh làm đầy đĩa.
- Các tệp bổ sung riêng của trang web được thêm qua `backup.extra`, và loại trừ qua `backup.exclude`.

### Bảo vệ tệp riêng của trang: `protect`

Cập nhật chỉ nhận biết hai loại tệp: **tệp chương trình** đi theo phiên bản, **tệp riêng của trang web** thì không bao giờ đụng tới. Loại sau được định nghĩa trong `src/PackageRules.php`: gồm `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, thư mục tải lên và `public/.user.ini`. Tự động cập nhật và `bin/nomen deploy` dùng cùng một bộ quy tắc.

Ngoài ra, nếu bạn đặt trên trang web những thứ chương trình không biết — mẫu trang chủ tùy chỉnh `config/home-<slug>.php`, các phụ thuộc PHP cài tay, trang tĩnh tự viết — **hãy ghi vào `protect` trong `config/autoupdate.php`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Ghi thư mục thì toàn bộ cây con được bảo vệ. Các đường dẫn trong `protect` khi cập nhật sẽ không bị ghi đè cũng không bị xóa.

`vendor/`, `composer.json`, `composer.lock`, các tệp khác trong `config/` và `public/assets/brand/` thuộc loại «có sẵn thì giữ lại», thiếu mới bổ sung — vì vậy phụ thuộc cài tay không biến mất sau một lần cập nhật. Thứ duy nhất đi theo phiên bản mới là `config/app.php` (nhờ nó mà số phiên bản và khóa cấu hình mới được truyền xuống).

**Các quy tắc này dành cho logic cài gói.** Nếu bạn bỏ qua `bin/nomen deploy` mà dùng `rsync --delete`, nó không biết `protect`, tệp riêng của trang web vẫn sẽ bị xóa. Hoặc dùng `bin/nomen deploy`, hoặc dùng `php bin/nomen deploy:exclude` để sinh tham số rsync.

**Khôi phục chỉ phục hồi các tệp chương trình.** Di trú cơ sở dữ liệu là dạng tăng dần, không tự lùi lại; khi di trú thất bại, khôi phục từ bản sao lưu cơ sở dữ liệu trước khi cập nhật trong `data/backups/`. Bản sao lưu có thể chứa hash mật khẩu và khóa — đừng đặt vào web root, cũng đừng đưa ra ngoài. Bản sao lưu cơ sở dữ liệu không tự dọn, hãy định kỳ dọn `data/backups/` bằng tay.

## Một lần cập nhật làm những gì

1. Đọc `config/autoupdate.php` và nguồn phát hành, so sánh phiên bản, phạm vi, mức ưu tiên.
1. Tải một chính sách cập nhật (`policy_url`, mặc định là trang chính thức), xác nhận bản này có cần ký không và tin những khóa công khai nào.
1. Tải gói phát hành về `data/updates/`, kiểm tra SHA-256; không có hash khả dụng thì từ chối. Nếu cần chữ ký, tiếp đó lấy `.sig` cùng thư mục để xác minh; xác minh không qua thì dừng ở bước này.
1. Giải nén an toàn (từ chối `..`, đường dẫn tuyệt đối, dấu gạch chéo ngược, liên kết tượng trưng, gói quá lớn), đối chiếu phiên bản bên trong gói.
1. Tạo sao lưu tệp, xuất cơ sở dữ liệu; bất kỳ bước nào thất bại đều dừng ở đây.
1. Vào chế độ bảo trì, khách truy cập thấy 503; ghi đè tệp, chạy di trú của lõi và plugin, xóa bộ nhớ đệm.
1. Thoát chế độ bảo trì, gọi lại `/api/version` để xác nhận phiên bản mới đã có hiệu lực.
1. Thành công: ghi danh sách cập nhật, ghi nhật ký hoạt động, gửi email thành công; thất bại: tự động khôi phục tệp, gửi email thất bại.

Khi ghi đè sẽ bỏ qua những thứ thuộc về trang web. Danh sách đầy đủ nằm trong `src/PackageRules.php`; ở đây chỉ nêu khái quát — chép thêm một bản vào tài liệu chẳng khác nào tạo thêm một chỗ có thể lệch khỏi thực tế:

- **Không bao giờ ghi đè, không xóa**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, thư mục ảnh đại diện / tài liệu xác minh / biểu tượng nhà phát triển
- **Có sẵn thì giữ lại**: `vendor/`, `composer.json`, `composer.lock`, các tệp khác trong `config/` trừ `app.php`, `public/assets/brand/`
- **Đi theo phiên bản mới**: `config/app.php`, cùng các tệp chương trình còn lại ngoài những thứ kể trên

## Chữ ký của gói phát hành

Bên cạnh gói phát hành có thể đặt một tệp `<包名>.sig`, nội dung là chữ ký Ed25519:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

Chữ ký bao phủ bản tóm tắt SHA-256 của gói, không phải toàn bộ zip. Khóa công khai có hai nguồn: khóa công khai chính thức nhúng trong lõi, và `trusted_keys` trong `config/autoupdate.php` (khóa công khai 32 byte dạng `key_id => base64`).

Chính thức nhúng hai khóa: `nomen-2026` (chính, vân tay `9e806c401ddbb82a`), `nomen-2027` (dự phòng, vân tay `a03b4a1b6818728c`); vân tay là 16 ký tự đầu của SHA-256 khóa công khai. Khóa dự phòng bình thường không dùng; khi khóa chính bị lộ, làm theo mục «Đổi khóa / thu hồi» ở phần tiếp theo.

- Không cấu hình khóa công khai nào thì bỏ qua xác minh chữ ký, chỉ ghi một dòng nhật ký — nguồn tự dựng sẽ không bị kẹt.
- Đã cấu hình khóa công khai nhưng nguồn cập nhật không đưa `.sig`, hoặc xác minh không qua, lần cập nhật này dừng lại, không đụng tới tệp của trang web.
- Muốn tắt hẳn: đặt `verify_signature` thành `false` (hoặc biến môi trường `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Sau khi tắt chỉ còn xem SHA-256, nghĩa là giao toàn bộ niềm tin cho nguồn cập nhật.
- Những phiên bản nào bắt buộc phải ký, những khóa công khai nào có giá trị, còn có thể điều chỉnh qua «chính sách cập nhật» ở phần tiếp theo (chính sách cũng được ký — không đổi được thì là không đổi được).

Bên phát hành ký, hai cách:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

`build-dist.php` không nhận được `NOMEN_SIGNING_KEY` sẽ thông báo «chưa ký» và tiếp tục đóng gói; gói như vậy phát ra ngoài, trang web đã cấu hình khóa công khai sẽ từ chối cập nhật.

Khóa riêng đi qua tệp mà `NOMEN_SIGNING_KEY` chỉ tới (khóa riêng 64 byte dạng base64); đừng cho vào kho lưu trữ và CI. Để sinh một cặp khóa mới:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

Khóa công khai điền vào `trusted_keys` (hoặc nhúng vào lõi), khóa riêng lưu vào tệp mà `NOMEN_SIGNING_KEY` chỉ tới.

## Chính sách cập nhật: có cần ký không, tin những khóa nào

Có những việc không nên chờ người dùng nâng cấp mới sửa được: muốn nới lỏng một phiên bản nào đó thành «không yêu cầu chữ ký», hoặc một khóa riêng bị lộ cần ngừng dùng ngay. Vì vậy trước khi cập nhật sẽ tải một chính sách rất nhỏ, **cũng được ký**:

```
GET https://nomenid.org/api/update-policy
```

Trả về chính là tệp đã ký đó, kèm `Cache-Control: public, max-age=1800` và ETag; trang chưa từng ký chính sách thì trả về 404, máy khách xử lý theo mặc định cục bộ. Đổi địa chỉ thì sửa `policy_url` trong `config/autoupdate.php` (để trống hoặc `off` = không tải).

### Trong chính sách có gì

`php bin/nomen policy:sign` đọc `data/update-policy.source.json`, ghi `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Trường | Tác dụng |
| --- | --- |
| `signed_from` | Từ phiên bản này trở đi bắt buộc có `.sig`; các phiên bản cũ hơn không truy đòi |
| `unsigned` | Ngoại lệ: những phiên bản được phép rõ ràng không ký (ví dụ bản snapshot chưa kịp ký) |
| `revoked_keys` | Các `key_id` đã thu hồi — gói và chính sách do chúng ký không còn được chấp nhận |
| `add_keys` | Thêm khóa công khai `key_id => base64`, không cần phát hành bản mới vẫn thêm được |
| `expires_at` | Thời gian hết hạn; không ghi thì mặc định một năm; sau khi hết hạn xét theo mặc định cục bộ |

Chữ ký bao phủ `payload` (một đoạn JSON chuẩn hóa dạng base64), bên ngoài bọc `{"payload": "...", "sig": {...}}`. Xác minh chữ ký chỉ dùng **khóa công khai nhúng + `trusted_keys`**, không dùng khóa do chính sách tự thêm — niềm tin không thể tự cấp cho mình.

### Trang dùng nó như thế nào

- Tải được, xác minh qua, chưa hết hạn: xét theo `signed_from` / `unsigned` xem phiên bản này có cần ký không; khóa công khai thêm/bớt theo `add_keys` / `revoked_keys`.
- Không tải được, xác minh không qua, hết hạn: quay về mặc định cục bộ (đã cấu hình khóa công khai thì yêu cầu chữ ký), để lại một dòng nhật ký. **Giao diện chết không khiến việc kiểm tra bị tắt.**
- Bộ nhớ đệm cục bộ 6 giờ (`data/updates/policy.json`) — không phải lần kiểm tra nào cũng nối tới trang chính thức.

### Đổi khóa / thu hồi

1. Sinh khóa mới (xem phần trước), ghi khóa công khai mới vào `add_keys`, ký một chính sách mới bằng **khóa cũ chưa bị thu hồi**.
1. Sau khi trang tải được, khóa mới vào danh sách tin cậy; gói tiếp theo có thể ký bằng khóa mới.
1. Khi khóa cũ bị lộ, dùng khóa mới ký thêm một bản, ghi `key_id` cũ vào `revoked_keys`. Gói và chính sách do khóa cũ ký từ đó không được công nhận.

Thứ tự không được đảo: thêm khóa mới trước, rồi phát gói do khóa mới ký, cuối cùng thu hồi khóa cũ. Làm ngược lại sẽ khiến trang còn giữ chính sách cũ không xác minh được gói mới.

### Tự dựng nguồn

Máy nhân bản tự dựng dùng gói chính thức — khóa công khai nhúng sẵn là xác minh được, không cần đổi gì. Hoàn toàn tự đóng gói phát hành thì có hai cách:

- Tự ký chính sách: trỏ `policy_url` tới trang của mình, điền `trusted_keys` bằng khóa công khai của mình, ký bằng `php bin/nomen policy:sign`;
- Hoặc không tải luôn: đặt `policy_url` thành `off`, quay về phán đoán cục bộ «có khóa công khai thì yêu cầu chữ ký».

## Nhật ký và trạng thái

Tất cả nằm trong `data/updates/`:

| Tệp | Nội dung |
| --- | --- |
| `state.json` | Lần kiểm tra cuối, phiên bản chờ cài, ghi nhận thất bại, nhắc ngừng hỗ trợ, 10 kết quả gần nhất |
| `update.log` | Nhật ký từng dòng JSON của mỗi bước, quá 2 MB thì chuyển thành `.1` |
| `manifest.json` | Lần tự động cập nhật trước đã cài những tệp nào (lần sau dựa vào đó dọn tệp cũ) |
| `backup-*.zip` | Sao lưu tệp, mặc định giữ 5 bản gần nhất |
| `update.lock` | Mỗi thời điểm chỉ cho phép một tiến trình cập nhật |

«Cài đặt → Nhật ký cập nhật» trong bảng điều khiển là một thẻ riêng: lọc theo ERROR / WARNING / INFO (trên nhãn có số lượng), tìm theo từ khóa (tìm đồng thời cả tên bước và nội dung), mỗi trang 100 dòng, mới nhất ở trên cùng; nút «Download» lấy được bản gốc `update.log` (kể cả bản `.1` đã xoay vòng) — khi lọc không ra trên trang thì đem grep trực tiếp. Trong lúc cập nhật đang chạy, bảng điều khiển tự làm mới; nhật ký hai phút không ghi thêm thì dừng, không chạy rỗng.

CLI dùng `php bin/nomen update status` để xem 10 dòng gần nhất.

## Nhắc ngừng hỗ trợ

Nguồn phát hành có thể kèm `min_supported` (mức sàn toàn cục), `support` (theo nhánh) và `active_until` / `security_until` (hạn hỗ trợ tính năng, hạn hỗ trợ bảo mật). Khi phiên bản hiện tại thấp hơn `min_supported`, hoặc nhánh của nó đạt `eol`, cả thẻ cài đặt trong bảng điều khiển lẫn «Sức khỏe trang web» đều nhắc. Nhánh trong giai đoạn hỗ trợ bảo mật hiển thị màu vàng ở mục «Hỗ trợ Nomen» của «Sức khỏe trang web», kèm ngày hết hạn; giai đoạn hỗ trợ tính năng là màu xanh; khi không nối được nguồn cập nhật, bản tự dựng hoặc quản trị viên tắt nguồn cập nhật thì hiển thị «không xác định được», không đánh dấu đỏ.

Nhánh ngừng hỗ trợ không bị đẩy thẳng lên bản mới nhất:

- Nhánh hiện tại còn phiên bản cao hơn (thường là bản vá cuối) → cài bản đó trước, cài xong lần kiểm tra sau mới nhắc sang nhánh khác.
- Nâng cấp sang nhánh khác **không bao giờ tự cài**; bảng điều khiển sẽ đưa ra một lộ trình gợi ý, ví dụ `1.7.3 → 1.8.5`, để quản trị viên bấm «Cập nhật ngay» hoặc chạy `php bin/nomen update run`.

## Thất bại và thử lại

- **Tải xuống thất bại, hash sai, giải nén thất bại, đĩa đầy**: thất bại tức thời — lần đầu không gửi email, một giờ sau tự thử lại; thất bại liên tiếp hai lần mới gửi email thất bại.
- **Sao lưu thất bại / sao lưu quá lớn / xuất cơ sở dữ liệu thất bại**: dừng ngay, không đụng tới tệp.
- **Ghi đè thất bại, di trú thất bại, gọi lại phát hiện trang chưa lên**: tự giải nén bản sao lưu để khôi phục, gửi email thất bại.
- **Khôi phục cũng thất bại**: gửi email khẩn cấp, bảng điều khiển giữ ghi nhận thất bại và tạm dừng tự thử lại cùng phiên bản đó.
- Xử lý xong có thể bấm «Xóa ghi nhận thất bại» trong bảng điều khiển, hoặc chạy `php bin/nomen update reset`.

## Thao tác thủ công

«Cài đặt → Tự động cập nhật» trong bảng điều khiển khi phát hiện phiên bản mới sẽ hiển thị «Cập nhật ngay lên x.y.z». Bấm vào chỉ là **xếp hàng**: bộ lập lịch sẽ thực hiện vào phút tiếp theo (tác vụ lõi `update.manual`), trang sẽ thăm dò tiến trình. Quản trị viên cài tay sẽ bỏ qua công tắc tự động, `scope`, `min_priority` và cửa sổ bảo trì, nhưng vẫn đi qua preflight, sao lưu tệp / cơ sở dữ liệu và ghi nhớ thất bại; phiên bản từng thất bại lần trước phải «Xóa ghi nhận thất bại» trước. Yêu cầu xếp hàng quá 10 phút chưa được bộ lập lịch nhặt lên thì hết hiệu lực.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP thiếu CA / máy chủ không kết nối được nguồn cập nhật

Một số môi trường PHP không cài chứng chỉ CA, máy chủ tự gọi nguồn phát hành sẽ thất bại (trong `update.log` là `更新源不可达`). Mục «Kiểm tra bằng trình duyệt» trong «Cài đặt → Tự động cập nhật» của bảng điều khiển cho phép trình duyệt đọc trực tiếp nguồn phát hành: chỉ gửi một GET, hiển thị số phiên bản trên trang. **Kết quả chỉ nằm trong bộ nhớ của trang, không ghi lại gì về trang web này, cũng không bật «Cập nhật ngay»** — để cài đặt, máy chủ vẫn cần truy cập được nguồn cập nhật. Muốn trị tận gốc thì sửa CA của PHP: cập nhật gói `ca-certificates` của hệ thống, hoặc cấu hình `openssl.cafile` / `curl.cainfo` trong `php.ini`.

Nguồn phát hành (plugin `official` của trang chính thức) trả về cho GET này `Access-Control-Allow-Origin: *`; nguồn phát hành của bên thứ ba cũng phải cho phép truy cập chéo nguồn, trình duyệt mới đọc được.

## Định dạng nguồn phát hành

Cả hai dạng đều nhận; máy khách xem `support` có hay không để quyết định dùng bộ quy tắc nào.

**Một mục** (định dạng cũ, chỉ có một «phiên bản mới nhất»):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Theo nhánh** (dùng khi duy trì nhiều nhánh cùng lúc):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` chỉ có ba giá trị: `active` (phát hành bình thường), `maintenance` (chỉ nhận sửa lỗi bảo mật), `eol` (ngừng hỗ trợ, có thể kèm `last` trỏ tới phiên bản cuối). Từ 1.20 trở đi, nhánh có thể chỉ ghi `active_until` / `security_until` (`YYYY-MM-DD`), máy khách tự tính giai đoạn theo ngày: hết hạn bảo mật tính là `eol`, hết hạn tính năng tính là `maintenance`, đúng ngày hết hạn vẫn tính là còn hỗ trợ. Ghi tường minh `status: eol` có thể kết thúc sớm; chỉ khi không có ngày mới dùng `status`. `until` tương đương `security_until`, để cho máy khách cũ. Nhánh không được liệt kê xử lý theo `eol`.

Máy khách chọn thế nào:

| Tình huống hiện tại | Cài bản nào | Có tự cài không |
| --- | --- | --- |
| Nhánh hiện tại có phiên bản cao hơn | Cao nhất trong nhánh hiện tại | Xét theo `scope` (mặc định chỉ cài phần cuối) |
| Nhánh `active` / `maintenance`, không có phiên bản cao hơn | Không làm gì | — |
| Nhánh `eol` hoặc không nằm trong `support` | Nhánh được hỗ trợ cao hơn gần nhất, kèm lộ trình nâng cấp | **Không**, chỉ thông báo |
| Không có bảng `support` (định dạng cũ) | Phiên bản cao nhất toàn cục | Xét theo `scope` |

Khi phát hành dùng `build-dist.php --feed=<现有 releases.json>`: nó sẽ gộp mục này vào `releases`, giữ `support`, và gắn `min_supported` cho từng bản phát hành. Quá ngày không cần sửa tệp, máy khách tự hạ giai đoạn theo ngày; muốn kết thúc nhánh sớm thì viết tay `status: eol`.

Máy khách cũ (1.9.0 trở về trước) khi đọc danh sách chỉ lấy mục có phiên bản cao nhất, hành vi giống dạng một mục, không bị định dạng mới làm hỏng.

## Hai lưu ý về môi trường

- **cron chạy bằng root cũng được**: các tệp bị ghi đè sẽ tự trả về chủ sở hữu của `public/index.php`, không thành của root.
- **Khi opcache tắt kiểm tra dấu thời gian** (`opcache.validate_timestamps=0`), sau khi tệp được cập nhật FPM vẫn chạy mã cũ, gọi lại sẽ thấy phiên bản cũ và kích hoạt khôi phục. Hoặc bật kiểm tra dấu thời gian (khuyến nghị), hoặc thủ công reload PHP-FPM sau khi cập nhật.

## Xử lý sự cố

- **Bảng điều khiển nhắc kiểm tra cập nhật đã tắt**: `feed` trong `config/autoupdate.php` bị đặt thành `'off'`, hoặc địa chỉ điền không phải địa chỉ http(s). Đổi lại địa chỉ chính thức (hoặc xóa mục `feed`) là được.
- **Cứ báo «đã là mới nhất» nhưng phía chính thức đã phát hành**: kiểm tra feed có truy cập được không, hoặc chạy `update check` để xem lỗi cụ thể.
- **Máy chủ báo «nguồn cập nhật không truy cập được» nhưng trình duyệt mở được**: PHP thiếu CA, sửa CA trước; tạm thời có thể dùng «Kiểm tra bằng trình duyệt» trong bảng điều khiển để xem phiên bản, nhưng nó chỉ thông báo, không cài được.
- **Không nhận được email**: trạng thái email trong «Cài đặt» của bảng điều khiển sẽ hiển thị đã cấu hình hay chưa; trong `update.log` cũng có bước `email`.
- **Sau cập nhật trang báo 503**: trước tiên xem `data/maintenance.json` còn không (cập nhật kết thúc bình thường sẽ xóa, tối đa 15 phút tự hết hạn); rồi xem nhật ký lỗi PHP và `data/updates/update.log`.
- **Muốn tắt hẳn**: tắt công tắc tổng trong bảng điều khiển, hoặc đặt `feed` thành `'off'`; phiên bản đã cài không bị lùi lại.
