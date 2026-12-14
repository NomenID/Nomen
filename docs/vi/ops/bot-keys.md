<h1>Khóa Bot</h1>

Khóa bị giới hạn dành cho tập lệnh, công việc CI hoặc công cụ AI. Khóa chỉ được cấp tại trang này; khi một trang tài nguyên nhận được khóa, nó sẽ quay lại đây để xác minh. Trang này không thực hiện các thao tác thực tế thay cho trang tài nguyên.

Đây là tính năng tùy chọn, tắt theo mặc định. Cách bật: thêm `'botkeys' => true` vào `features` trong `config/installed.php`, hoặc đặt `FEATURE_BOTKEYS=1`. Các trang mới cài đặt có thể đánh dấu tính năng này ở bước «Tiện ích mở rộng» của trình hướng dẫn cài đặt.

## Khóa

- Định dạng: `clbk_` cộng chuỗi ngẫu nhiên 43 ký tự; chỉ hiển thị một lần khi tạo và cơ sở dữ liệu chỉ lưu băm SHA-256.
- Mỗi khóa thuộc về một người dùng và có thể bao phủ nhiều nền tảng cùng lúc (trang này / các trang trong hệ sinh thái); mỗi nền tảng mang bộ scope riêng và danh sách tài nguyên được phép tùy chọn.
- Thời hạn hiệu lực được cố định lúc cấp và sau đó chỉ xem được: theo ngày (mặc định 30, tùy chọn 1 / 7 / 30 / 90), theo ngày kết thúc cụ thể, hoặc không hết hạn (tùy chọn này biến mất khi cấu hình trang `ttl.allow_never` tắt). Giới hạn mặc định là 90 ngày; `ttl.max_days` có thể nâng lên tối đa 365.
- Khóa hết hạn được thu hồi tự động: bộ lập lịch (scheduler) mỗi giờ đánh dấu các khóa đã quá hạn là `expired`; điểm cuối xác minh vốn đã từ chối khóa hết hạn, nên bước này chỉ giữ trạng thái danh sách chính xác.
- Sau khi cấp có thể đổi tên, nền tảng, quyền, danh sách tài nguyên được phép và công tắc «Truy cập đầy đủ»; khóa đã thu hồi hoặc hết hạn chỉ đổi được tên.
- Truy cập đầy đủ là công tắc riêng của từng khóa: khi bật, các thao tác ghi trong phạm vi khóa được thực thi trực tiếp, không cần phê duyệt từng thao tác (kể cả hành động phá hủy destructive). Cả lúc cấp và lúc chỉnh sửa đều phải đọc hết cảnh báo rủi ro 5 giây; bộ đếm ngược chỉ tồn tại ở frontend.
- Việc thu hồi có hiệu lực ngay lập tức. Sau khi thu hồi hoặc hết hạn, có thể «xóa» khóa trên trang — chỉ xóa hàng của khóa; nhật ký hoạt động và bản ghi phê duyệt vẫn còn.
- Điểm vào: **Cài đặt → Bot keys** (`/settings/bot`). `/bot` chuyển hướng đến địa chỉ mới; trang phê duyệt vẫn ở `/bot/approvals/{uid}`.

Các trang web cấp và quản lý khóa yêu cầu `features.botkeys` được bật; để ứng dụng OAuth cấp khóa cho người dùng, `bot.keys` phải được đăng ký trong scope của máy khách ứng dụng và ánh xạ đến audience tương ứng trong `clients` của `config/botkeys.php` (plugin cũng có thể đăng ký qua hook `bot.clients` — xem «Điểm mở rộng» bên dưới). Khóa do một ứng dụng cấp chỉ có thể ở trên nền tảng của chính ứng dụng đó và người dùng cũng không thể chuyển chúng sang nền tảng khác từ trang.

`bot.keys` được xếp loại **rủi ro cao** trên trang ủy quyền: không được đánh dấu theo mặc định và đánh dấu nó cần thêm một xác nhận nữa trước khi gửi. Các bậc rủi ro nằm trong [OpenID Connect](oidc.nomen), mục «scope và rủi ro». Trên các trang cài plugin đăng nhập nhanh, ứng dụng bên thứ nhất bỏ qua toàn bộ trang xác nhận, nên người dùng không bao giờ thấy thông báo này.

## Người dùng sử dụng như thế nào

Mở **Cài đặt → Bot keys**, nhập tên, đánh dấu các nền tảng, chọn trong mỗi nền tảng quyền theo «tài nguyên → cấp độ» (không / đọc / ghi, ghi bao gồm đọc), đánh dấu danh sách trang được phép nếu cần, rồi chọn thời hạn hiệu lực. Để các thao tác ghi của khóa này miễn phê duyệt, hãy bật «Cho phép truy cập đầy đủ» và xác nhận sau khi đọc cảnh báo 5 giây. Khóa chỉ hiển thị một lần.

Dưới bảng quyền của mỗi nền tảng có một hàng cố định, «Nội dung được tạo bởi BotKey này», luôn được đánh dấu và không thể bỏ đánh dấu. Hàng đó chỉ mở rộng các tài nguyên khóa này có thể tiếp cận, không cấp thêm quyền: nếu chỉ chọn đọc, kể cả thứ bạn tự tạo cũng chỉ đọc được; có quyền ghi thì thứ bạn tự tạo không bị giới hạn bởi danh sách trang được phép.

Danh sách hiển thị trạng thái của mỗi khóa (hiệu lực / hết hạn / đã thu hồi), nền tảng, tóm tắt quyền, thời gian tạo, thời gian hết hạn và thời gian sử dụng cuối. Khóa hiệu lực có thể chỉnh sửa hoặc thu hồi; khóa hết hạn và đã thu hồi có thể xóa.

Theo mặc định, các lệnh ghi của bot không được thực thi trực tiếp: bot nhận `202` và một địa chỉ phê duyệt, người dùng xem tóm tắt tại `/bot/approvals/{uid}` và phê duyệt, sau đó máy chủ thực thi đầu vào đã lưu và bot hỏi vòng kết quả. Nếu khóa có truy cập đầy đủ, bước này được bỏ qua.

Phê duyệt yêu cầu người đó xác nhận danh tính: nếu bật 2FA, người đó phải đã xác minh trong 10 phút gần nhất; nếu không bật, phải đã đăng nhập lại trong 10 phút gần nhất.

## Scope mẫu của trang này

Lõi chỉ kèm một bộ «thao tác của trang này» — không có hoạt động của trang bên thứ ba:

| Scope | Nhóm tài nguyên | Cấp độ | Có thể làm gì |
| --- | --- | --- | --- |
| `site.authorizations.read` | Ứng dụng được ủy quyền | Đọc | Liệt kê các ứng dụng mà người dùng hiện tại đã ủy quyền |
| `site.authorizations.revoke` | Ứng dụng được ủy quyền | Ghi | Thu hồi ủy quyền và mã thông báo của một ứng dụng |
| `site.apps.read` | Ứng dụng nhà phát triển | Đọc | Liệt kê các ứng dụng nền tảng mở thuộc sở hữu của bạn |
| `site.apps.write` | Ứng dụng nhà phát triển | Ghi | Tạo / sửa / xóa các ứng dụng nền tảng mở thuộc sở hữu của bạn |

Mọi thao tác ghi đều qua phê duyệt: bot gọi `POST /bot-api/v1/actions`, nhận `202` và một địa chỉ phê duyệt; sau khi người dùng phê duyệt, máy chủ thực thi đầu vào đã lưu và bot hỏi vòng `GET /bot-api/v1/operations/{uid}`.

Các ứng dụng nền tảng mở được tạo qua khóa ghi uid của khóa vào `oauth_clients.created_by_bot_key`; trong phản hồi `apps.list`, `owned_by_key` đánh dấu ứng dụng nào do chính khóa này tạo.

## Điểm mở rộng

Lõi chừa hook cho cả bốn thứ — nền tảng, quyền, tài nguyên, phê duyệt — nên plugin không cần chạm vào mã lõi:

| Hook | Loại | Mục đích |
| --- | --- | --- |
| `bot.scopes` | filter | Thêm audience / scope cho nền tảng trong hệ sinh thái, hoặc đổi label / risk / group |
| `bot.clients` | filter | Thêm ánh xạ «máy khách OAuth → nền tảng có thể cấp» mà không chạm cấu hình trang |
| `bot.resources` | filter | Tiếp quản danh sách tài nguyên của một nền tảng; chỉ khi trả `null` mới rơi xuống provider trong cấu hình |
| `bot.resource.allowed` | filter | Xác thực loại tài nguyên khác `sites` (dự án / kho lưu trữ / kênh) |
| `bot.key.create` | filter | Xem / sửa `plan` trước khi tạo (tên, nền tảng, thời hạn, `full_access`), hoặc ném ngoại lệ để từ chối |
| `bot.action` | filter | Đăng ký, thay thế hoặc xóa các thao tác của trang này |
| `bot.action.approval` | filter | Quyết định thao tác có cần phê duyệt lần này không |
| `bot.approval.ttl` | filter | Điều chỉnh thời hạn phê duyệt (60–3600 giây) |
| `bot.verify` | filter | Đổi phán quyết trước khi phản hồi xác minh quay về trang tài nguyên |

Vài quy ước:

- **Danh sách tài nguyên**: giá trị ban đầu của `bot.resources` là `null`. Plugin trả về mảng sẽ tiếp quản (mảng rỗng nghĩa là nền tảng không có tài nguyên để chọn và provider sẽ không được hỏi); chỉ khi trả `null` mới rơi xuống `provider` trong `config/botkeys.php`. Nền tảng mới của plugin chỉ cần `resources.label` trong `bot.scopes` để trang cấp khóa hiển thị khối đó.
- **Tài nguyên không phải sites**: `bot.resource.allowed` nhận giá trị boolean do lõi tính và có thể cho phép hoặc từ chối. Trang tài nguyên vẫn chỉ truyền một chuỗi `resource` khi gọi `/bot-api/verify`; cách diễn giải do plugin và trang tài nguyên thỏa thuận.
- **Kiểm tra trước khi tạo**: `plan` do `bot.key.create` trả về được lõi xác thực lại — plugin không thể dùng nó để thêm scope không tồn tại, gắn nền tảng khác vào máy khách hoặc kéo dài thời hạn vượt giới hạn của trang.
- **Chính sách phê duyệt**: đối số thứ 6 của `BotActions::register()` có thể là `'always'` / `'never'` / một callback. Mặc định theo rủi ro (đọc thực thi trực tiếp; ghi và hành động phá hủy cần phê duyệt). `bot.action.approval` là cổng cuối — trả `false` khiến cả hành động phá hủy thực thi trực tiếp, nên hãy suy nghĩ trước khi nối nó.
- **Truy cập đầy đủ**: khi khóa có `full_access`, phê duyệt mặc định bị bỏ qua hoàn toàn (kể cả phá hủy); plugin vẫn có thể trả `true` từ `bot.action.approval` để đưa thao tác trở lại phê duyệt. Công tắc này không mở rộng scope của khóa — chỉ ngừng hỏi con người mỗi lần.
- **Giữ sự kiện**: bộ lập lịch mỗi giờ dọn `bot_events` theo `events.retention_days` (mặc định 90 ngày; `0` nghĩa là không bao giờ dọn).

## Cấu hình cho trang tài nguyên

Tệp riêng của trang, `config/botkeys.php` (không bị ghi đè khi nâng cấp):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- Các khóa của `scopes` là các scope mà trang tài nguyên hiểu; trang tài nguyên cũng giữ một danh mục tương ứng và cả hai bên đều dựa vào phản hồi `/bot-api/scopes?audience=...` của trang này.
- `group` / `level` là tùy chọn: nếu ghi, chúng gộp vào một hàng của bảng quyền, với `level` là `read` hoặc `write`; nếu không ghi, mỗi scope có một hàng riêng — bố cục cũ. `own` được lõi tự thêm, không cần khai báo ở đây.
- `resources` chỉ được ghi cho audience cần «chọn theo trang». `provider` là điểm cuối danh sách chỉ-đọc của trang tài nguyên; yêu cầu mang `X-Bot-Key` (giá trị lấy từ biến môi trường mà `provider_key_env` trỏ tới).
- `clients` quyết định ứng dụng OAuth nào có thể cấp khóa cho audience nào; máy khách chưa đăng ký không bao giờ nhận được `bot.keys`.

## Điểm cuối xác minh

Trang tài nguyên xác thực bằng `client_id` / `client_secret` OAuth của chính mình qua xác thực Basic:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Phản hồi:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` và `key.resources` chỉ chứa nền tảng của bên gọi; `key.uid` là cơ sở để trang tài nguyên ghi nhận «khóa nào đã tạo thứ này», và `can_manage_own` đơn giản là `own` có trong danh sách hay không. Khóa không hợp lệ / hết hạn / đã thu hồi trả về `200` + `{"active": false}`; thông tin xác thực máy khách sai trả về `401`. Cả `sub` và `id` đều là chủ thể trong phạm vi ứng dụng, được tạo cho từng máy khách gọi, nhất quán với `/api/userinfo`.

## Danh sách kiểm tra tích hợp trang tài nguyên

1. Trong trang quản trị Nomen / ID, thêm `bot.keys` vào máy khách OAuth của trang tài nguyên.
1. Định nghĩa danh mục scope trong `audiences` của `config/botkeys.php` và ánh xạ máy khách đến một audience trong `clients`.
1. Trang tài nguyên lưu `client_id` / `client_secret` chỉ trong cấu hình phía máy chủ.
1. Mỗi yêu cầu hãy gọi `/bot-api/verify` trước, kèm cả scope và resource.
1. Ánh xạ `user.sub` đến tài khoản cục bộ của trang tài nguyên; nếu không có tài khoản cục bộ, yêu cầu người dùng đăng nhập một lần.
1. Khi tạo tài nguyên, lưu `key.uid` làm người tạo; khi quyết định có thể sửa / xóa hay không, bên cạnh `scope_ok` hãy xem «có phải khóa này tạo ra không».
1. Xếp hàng các thao tác ghi, trả về `202` + địa chỉ phê duyệt; xác thực lại khóa và băm payload trước khi thực thi.
1. Trang phê duyệt hiển thị tóm tắt thao tác, IP nguồn và tiền tố khóa; yêu cầu đăng nhập gần đây trước khi phê duyệt.
1. Ghi nhật ký sự kiện, nhưng không bao giờ ghi khóa thô.

## Xử lý sự cố

| Hiện tượng | Xem trước |
| --- | --- |
| `active:false` | Khóa hết hạn hoặc đã thu hồi, hoặc nền tảng này không nằm trong khóa |
| `scope_ok:false` | Scope được yêu cầu không nằm trong quyền của khóa cho nền tảng đó |
| `resource_ok:false` | Tài nguyên không nằm trong danh sách được phép đã đánh dấu lúc cấp, và không do khóa này tạo |
| 401 | `client_id` / `client_secret` của trang tài nguyên sai |
| 503 | Trang tài nguyên không kết nối được điểm cuối xác minh, hoặc cấu hình của chính nó chưa đầy đủ |
| Người dùng không khớp | Người dùng chưa từng đăng nhập vào trang tài nguyên, hoặc thiếu ánh xạ `sub` |
| Trạng thái trong danh sách sai | Bộ lập lịch không chạy: crontab nên gọi `php bin/nomen schedule run` mỗi phút |

## Hook của plugin

- `bot.scopes`: thêm hoặc sửa audience / scope.
- `bot.clients`: thêm ánh xạ máy khách OAuth → nền tảng.
- `bot.resources`: tiếp quản danh sách tài nguyên của trang cấp khóa; trả `null` sẽ rơi xuống provider.
- `bot.resource.allowed`: xác thực loại tài nguyên khác `sites`.
- `bot.key.create`: xác thực / siết chặt trước khi tạo; có thể ném ngoại lệ để từ chối.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: sau khi cấp, sửa, thu hồi hoặc xóa.
- `bot.verify`: có thể đổi phán quyết trước khi phản hồi xác minh được trả về.
- `bot.action`: đăng ký hoặc thay thế các thao tác của trang này.
- `bot.action.approval`: quyết định thao tác này có cần phê duyệt không.
- `bot.approval.ttl`: điều chỉnh thời hạn phê duyệt.
- `bot.approval.decide`: sau khi người dùng phê duyệt hoặc từ chối.
- `bot.event`: sau khi một sự kiện được ghi.

## Ranh giới bảo mật

- Khóa thô xuất hiện đúng một lần; không bao giờ được ghi trong nhật ký hoặc bản ghi hoạt động.
- BotKey không phải mã thông báo OAuth; `/api/userinfo`, đổi mật khẩu, 2FA và các điểm cuối quản trị không chấp nhận nó.
- Nền tảng, quyền và danh sách tài nguyên được phép có thể siết chặt sau khi cấp; thời hạn không thể kéo dài — hãy cấp khóa mới.
- Mọi thao tác ghi đều cần phê duyệt, và phê duyệt gắn với băm SHA-256 của đầu vào; đổi nội dung sau khi phê duyệt không có tác dụng.
- Hãy cho mỗi công cụ AI một khóa riêng, cấp với scope nhỏ nhất và thời hạn ngắn nhất, và thu hồi khi xong việc.
