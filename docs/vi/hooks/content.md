# Hook: nội dung và API trang web

> Trang này do `code-scripts/docgen.php` sinh ra; sau khi đổi mã nguồn chỉ cần sinh lại — sửa tay sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã nguồn

## Các hook trong nhóm này

| Hook | Loại | Tham số | Thời điểm |
|---|---|---|---|
| `activity.levels` | filter | levels | Trước khi ghi / hiển thị nhật ký hoạt động; plugin thêm màu riêng theo dạng «tên hành động => white\|blue\|amber\|red» |
| `api.request` | filter | params | Sau khi gộp và lọc theo kiểu các tham số của `/nomen-api` (`$_GET` + `$_POST`), trước khi kiểm tra format / action; có thể sửa tham số hoặc rẽ nhánh theo action |
| `api.response` | filter | data | Trước khi mã hóa phản hồi bình thường của `/nomen-api` thành JSON; phản hồi lỗi (`api.error`) không đi qua đây |
| `api.siteinfo` | filter | info, siprops, params | Sau khi lắp ráp xong siteinfo của `/nomen-api` |
| `app.shell.props` | filter | props, userId, page | Sau khi khung SPA của vùng ứng dụng lắp ráp đầy đủ props (viewer / brand / footerHtml / csrf / locales / page); dùng chung cho `/api/app/*` và lần tải đầu tiên; `page` là mảng page / data của trang hiện tại. Trả về giá trị không null sẽ thay thế toàn bộ props |
| `asset.base_url` | filter | base, kind, config | khi `Assets::url()` xác định gốc cho một loại tài nguyên; `base` là tiền tố tính từ `config/assets.php` và `asset.kinds` (chuỗi rỗng = đường dẫn tương đối của trang), `config` là mảng cấu hình đã nạp. Trả về non-null để ghi đè gốc |
| `asset.deleted` | run | kind, file, context | sau khi tệp cũ trên máy thực sự bị xóa; hiện được kích hoạt khi đổi ảnh đại diện, `context` có user_id |
| `asset.kinds` | filter | kinds | khi đọc bảng loại tài nguyên tải lên; `kinds` ánh xạ loại => tiền tố mặc định của trang (mặc định avatars / develops / recovery); plugin có thể thêm loại hoặc đổi tiền tố |
| `asset.stored` | run | kind, file, context | sau khi tệp tải lên được ghi; `file` tương đối với `/assets/<kind>/` (tệp đính kèm khôi phục dùng `id yêu cầu/tên tệp`), `context` mang thông tin nguồn (ảnh đại diện có user_id / previous; tệp đính kèm có request_id / name) |
| `asset.url` | filter | url, kind, path, context | khi tạo URL tài nguyên tải lên (ảnh đại diện, biểu tượng ứng dụng / đăng nhập, tệp đính kèm khôi phục tài khoản); `url` là địa chỉ cuối đã ghép, `kind` là `avatars` / `develops` / `recovery`, `path` tương đối với `/assets/<kind>/`, `context` chứa `base` (tiền tố ngoài, chuỗi rỗng = tương đối của trang). Trả về non-null để thay thế URL cuối |
| `bot.action` | filter | actions | Sau khi lắp ráp xong danh sách hành động BotKey của trang; plugin có thể đăng ký, thay thế hoặc gỡ bỏ hành động |
| `bot.action.approval` | filter | needs, action, key, input | Trước khi quyết định một hành động có cần phê duyệt hay không; trả về true thì buộc phê duyệt, false thì thực thi ngay (kể cả hành động destructive) |
| `bot.approval.decide` | run | approval, approved | Sau khi người dùng phê duyệt hoặc từ chối một yêu cầu phê duyệt BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | Khi tạo sự kiện phê duyệt; điều chỉnh thời hạn hiệu lực, lõi giới hạn trong 60–3600 giây |
| `bot.clients` | filter | clients | Khi đọc ánh xạ «OAuth client → nền tảng được cấp khóa»; plugin có thể thêm client riêng mà không cần sửa cấu hình trang |
| `bot.event` | run | event | Sau khi ghi sự kiện BotKey; `event` là mảng thô (không chứa khóa gốc) |
| `bot.key.create` | filter | plan, user, clientId | Trước khi tạo BotKey; `plan` chứa name / platforms / expires_at / full_access; plugin có thể thắt chặt hoặc từ chối bằng cách ném ngoại lệ, sau khi sửa lõi vẫn kiểm tra lại |
| `bot.key.created` | run | key, user | Sau khi ghi BotKey vào cơ sở dữ liệu; `key` là dòng dữ liệu (không chứa khóa gốc); plugin có thể gửi thông báo hoặc đồng bộ ở bước này |
| `bot.key.deleted` | run | key, userId | Sau khi xóa BotKey đã thu hồi / hết hạn; nhật ký hoạt động và bản ghi phê duyệt vẫn được giữ |
| `bot.key.revoked` | run | key | Sau khi BotKey bị thu hồi |
| `bot.key.updated` | run | key, before, userId | Sau khi đổi tên / nền tảng / quyền của BotKey; `before` là publicRow trước khi đổi |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | Khi kiểm tra khóa có thể thao tác trên một tài nguyên nào đó hay không; các loại tài nguyên không phải sites (project / kho lưu trữ / kênh) dùng hook này để mở rộng |
| `bot.resources` | filter | items, audience, user, meta | Khi lắp ráp danh sách tài nguyên của một nền tảng ở trang cấp khóa; trả về mảng (có thể rỗng) thì plugin nắm quyền xử lý, chỉ trả về null mới chuyển cho provider trong cấu hình trang |
| `bot.scopes` | filter | audiences | Sau khi lắp ráp xong danh mục audience / scope của BotKey; plugin có thể thêm scope của các trang trong hệ sinh thái, hoặc sửa label / risk |
| `bot.verify` | filter | result, key, client | Sau khi lắp ráp xong và trước khi trả về phản hồi của trang tài nguyên về việc xác minh BotKey; plugin có thể đổi phán quyết (theo dải IP, theo mức rủi ro) |
| `brand.data` | filter | data | Sau khi `Brand::all()` tải `config/brand.php` lần đầu; `data` là mảng cấu hình thương hiệu đầy đủ; trả về mảng sẽ thay thế; chỉ lọc một lần và lưu bộ nhớ đệm |
| `error.page` | filter | html, code, message, id | Sau khi trang lỗi riêng tạo xong HTML và trước khi xuất ra (`ErrorPage::show()` / ngoại lệ không được bắt / lỗi nghiêm trọng); `id` chỉ có ở chế độ không gỡ lỗi với 5xx. Trả về chuỗi sẽ thay thế toàn bộ HTML trang |
| `gate.check` | filter | allowed, ability, userId, context | Sau khi `Gate::userCan()` tính xong phán quyết cho nhóm; plugin có thể đổi phán quyết (theo dải IP, theo công tắc của trang), trả về giá trị boolean để ghi đè kết quả |
| `gate.groups` | filter | groups, userId | Sau khi `Gate::userGroups()` đọc xong nhóm từ cơ sở dữ liệu và trước khi xét quyền; `groups` là danh sách tên nhóm (ẩn danh chỉ có `*`); plugin có thể thêm hoặc bỏ nhóm theo nguồn bên ngoài (ánh xạ SSO doanh nghiệp, danh tính theo dải IP, v.v.); trả về mảng sẽ thay thế; tên nhóm không hợp lệ sẽ bị bỏ qua |
| `http.headers` | filter | headers, kind | Trước khi xuất phản hồi; `kind` là `view` / `json` / `redirect`. Trả về mảng «tên => giá trị»; nếu giá trị lại là mảng thì gửi nhiều header trùng tên. Chỉ thêm header, không đổi mã trạng thái |
| `login.methods` | filter | methods | Khi lắp ráp các phương thức đăng nhập ở trang đăng nhập; plugin trả về một mục để đăng ký phương thức riêng (id / label là văn bản hoàn chỉnh / url là điểm vào / logo tùy chọn / by là tên hiển thị của plugin); trang đăng nhập render thành lựa chọn riêng, có thể đặt làm phương thức mặc định |
| `nomencode.cache.key` | filter | key, text, context | Trước khi phân tích NomenCode; trả về khóa cache tùy chỉnh, mặc định sinh từ bảng chỉ thị và hash của nội dung |
| `nomencode.cache.ttl` | filter | ttl, context | Trước khi phân tích NomenCode; trả về số giây cache, 0 nghĩa là lần này không cache. `context` là ngữ cảnh do bên gọi truyền vào |
| `nomencode.directives` | filter | directives | Khi lắp ráp bảng chỉ thị NomenCode; trả về `name => ['bare' => bool, 'strip' => bool]` hoặc danh sách name; chỉ những chỉ thị đã đăng ký mới được phân tích |
| `nomencode.functions` | filter | functions | Khi lắp ráp bảng hàm NomenCode; trả về `name => callable`; plugin có thể bổ sung hàm gốc `{name:arg\|arg}` |
| `nomencode.link` | filter | url, target, context | Khi phân tích liên kết nội bộ gốc `{link:mục tiêu}`; trả về chuỗi URL; trả về null nghĩa là không phân tích được (render thành liên kết đỏ) |
| `nomencode.link.cache.key` | filter | key, target, context | Khóa cache phân tích liên kết nội bộ; nếu ngữ cảnh ảnh hưởng đến kết quả thì thêm nó vào khóa |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | Cache phân tích liên kết nội bộ; trả về số giây, 0 nghĩa là lần này không cache |
| `nomencode.parse` | filter | parsed, context | Sau khi phân tích NomenCode xong hoặc trúng cache; trả về cấu trúc `text` / `directives`, có thể sửa đổi kết quả |
| `nomencode.render` | filter | html, context | Sau khi render NomenCode thành HTML, trước khi trả về; có thể sửa toàn bộ kết quả |
| `nomencode.render.cache.key` | filter | key, text, context | Khóa cache render NomenCode; nếu ngữ cảnh ảnh hưởng đến đầu ra thì thêm nó vào khóa |
| `nomencode.render.cache.ttl` | filter | ttl, context | Cache render NomenCode; trả về số giây, 0 nghĩa là lần này không cache |
| `nomencode.tags` | filter | tags | Khi lắp ráp bảng thẻ NomenCode; trả về `name => callable`; plugin có thể bổ sung thẻ gốc `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | Khi khai triển `{{tên\|tham số}}` thì lấy nội dung template; tham số là tên template và ngữ cảnh; trả về chuỗi làm nguồn nội dung, trả về null nghĩa là không có template này (giữ nguyên bản gốc) |
| `nomencode.template.signature` | filter | signature | Sau khi nội dung template đổi, làm mất hiệu lực các cache phân tích / render cũ; trả về chuỗi đại diện cho phiên bản template hiện tại |
| `pages.admin.editor.extras` | filter | html, page | Bên dưới trình soạn thảo Markdown trong trang quản trị của plugin Pages; giá trị trả về được xuất nguyên văn, dùng để thêm các mảnh biểu mẫu bổ sung cho trình soạn thảo |
| `pages.content.before_save` | filter | data, existing, isNew | Trước khi plugin Pages ghi vào cơ sở dữ liệu; có thể sửa các trường |
| `pages.content.deleted` | run | pageId, page, userId | Trước khi plugin Pages xóa |
| `pages.content.saved` | run | pageId, data, isNew, userId | Sau khi plugin Pages lưu |
| `permissions.changed` | run | event, context | Sau khi thay đổi quy tắc quyền / áp dụng vai trò / nhóm tùy chỉnh / tư cách thành viên nhóm người dùng được ghi vào cơ sở dữ liệu; `event` là `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, và `context` mang các trường tương ứng group, ability, allowed, label, user_id, actor_id, v.v.; plugin có thể dựa vào đó để xóa bộ nhớ đệm hoặc đồng bộ hệ thống bên ngoài |
| `plugin.disabled` | run | slug, manifest | Sau khi tắt plugin xong và danh sách enabled đã ghi lại; dữ liệu và cài đặt vẫn còn |
| `plugin.enabled` | run | slug, manifest, firstTime | Sau khi bật plugin xong và danh sách enabled đã ghi lại; `firstTime` cho biết có phải lần cài đầu tiên không |
| `plugin.installed` | run | slug, manifest | Sau khi plugin bật lần đầu và callback install chạy xong (`plugins enable`; không phải mỗi lần yêu cầu) |
| `plugin.settings.saved` | run | slug, changed, before | Sau khi ghi cài đặt plugin thành công; `changed` chỉ chứa các khóa thực sự đổi, `before` là giá trị đầy đủ trước khi lưu |
| `plugin.uninstalled` | run | slug, purge | Sau khi gỡ plugin; `purge` bằng true nghĩa là tệp cấu hình của trang đã bị xóa |
| `plugin.upgraded` | run | slug, from, to, manifest | Sau khi số phiên bản plugin đổi, migration và callback upgrade chạy xong (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | Trước khi thực hiện hành động khi quản trị viên duyệt yêu cầu khôi phục (duyệt / từ chối / gửi lại liên kết); `context` có action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | Trước khi ghi đơn khiếu nại khôi phục vào cơ sở dữ liệu và gửi thông báo; `context` có user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block sẽ quay lại trang khiếu nại và giữ lại nội dung đã điền |
| `response.html` | filter | html, layout | Sau khi render xong bố cục trang và `Url::filterHtml`, trước khi xuất; phù hợp cho xử lý cả trang như chèn script phân tích, đổi liên kết toàn trang |
| `response.json` | filter | data, status, context | `Response::json()` trước khi mã hóa và xuất ra; mọi API JSON đi qua Response (gồm /api/app/*, API quản trị, phản hồi tải lên, mã xác minh) đều đi qua đây. `context` là method / path / ajax; trả về giá trị không null sẽ thay thế dữ liệu phản hồi; mã trạng thái không đổi ở đây |
| `response.minify` | filter | enabled, layout | Trước khi xuất HTML của trang; trả về false để bỏ qua nén khoảng trắng và thụt lề giữa các thẻ, nội dung bên trong `pre` / `textarea` / `script` / `style` không bị ảnh hưởng |
| `response.redirect` | filter | url, status, context | `Response::redirect()` trước khi gửi header Location; `url` đã qua `Url::to()`, còn `context` là method / path / ajax. Trả về chuỗi không rỗng sẽ thay thế địa chỉ chuyển hướng cuối cùng |
| `robots.txt` | filter | body | Trước khi xuất `/robots.txt`; trả về toàn bộ nội dung |
| `schedule.budget` | filter | budget | Khi bắt đầu `schedule run`; trả về số giây lần heartbeat này được phép chiếm, tối thiểu 5 giây |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | Sau khi `Schedule::soon()` ghi tác vụ vào bảng hàng đợi; `rowId` là id của dòng hàng đợi |
| `schedule.handlers` | filter | handlers | Trước khi thực thi các tác vụ hàng đợi một lần; trả về `id => callable(payload)`; chỉ những tác vụ đã đăng ký mới có thể dùng `Schedule::soon()` để xếp vào phút tiếp theo |
| `schedule.run.after` | run | lines | Khi kết thúc `schedule run`; `lines` là các dòng nhật ký sẽ in ra lần này |
| `schedule.run.before` | run | budget | Khi bắt đầu `schedule run`, trước khi thực thi bất kỳ tác vụ nào; `budget` là ngân sách thời gian của lần chạy này |
| `schedule.task.after` | run | id, source, status, error, seconds | Sau khi thực thi tác vụ thường hoặc tác vụ hàng đợi; `status` là `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | Trước khi thực thi tác vụ thường hoặc tác vụ hàng đợi; `source` là `task` / `queue`; trả về false để bỏ qua tác vụ này |
| `schedule.tasks` | filter | tasks | Khi lắp ráp danh sách tác vụ định kỳ (`schedule run`, trang cài đặt trong trang quản trị); trả về mục để đăng ký tác vụ riêng của plugin, id dùng `slug.name`, khoảng cách ghi trong `every` (giây) hoặc `daily_at` (HH:MM), `run` là callback |
| `site.settings.get` | filter | value, key, default | Khi `Settings::get()` đọc một cài đặt trang riêng lẻ; `value` là giá trị trong cơ sở dữ liệu hoặc mặc định, `key` là tên cài đặt, `default` là giá trị mặc định được truyền vào; trả về giá trị không null sẽ thay thế kết quả |
| `sitemap.xml` | filter | xml | Trước khi xuất `/sitemap.xml`; trả về toàn bộ XML |
| `sudo.commands` | filter | commands, actorId | Khi lắp ráp bảng lệnh của terminal sudo (terminal trong trang quản trị, `php bin/nomen sudo`); trả về «tên lệnh => mục» để bổ sung lệnh riêng, `run` của mục là `(Commander $shell, array $args, array $flags)`, `actorId` là tài khoản hiện tại |
| `update.completed` | run | from, to, info | Lần yêu cầu trang bình thường đầu tiên sau khi cập nhật tự động thành công (plugin đã chạy theo mã mới); không kích hoạt trong quá trình cập nhật, một lần cập nhật chỉ kích hoạt một lần |
| `update.preflight` | filter | reason, offer, current | Sau khi cập nhật tự động tải xuống và xác minh xong gói, trước khi ghi đè tệp; trả về chuỗi không rỗng sẽ hủy lần cập nhật này (lúc đó plugin vẫn chạy mã cũ, tệp và cơ sở dữ liệu đều nguyên vẹn, hủy là an toàn) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Trước khi việc kiểm tra tải lên xác thực MIME thật diễn ra (ảnh đại diện kind=avatars, biểu tượng ứng dụng / đăng nhập kind=develops, tệp đính kèm khôi phục kind=recovery); trả về mảng MIME được phép; mảng rỗng hoặc không phải mảng sẽ dùng mặc định |
| `upload.max_bytes` | filter | bytes, kind, context | Trước khi kiểm tra giới hạn kích thước tệp tải lên; `bytes` là giới hạn mặc định / từ cấu hình (ảnh đại diện và biểu tượng 2MB, tệp đính kèm khôi phục đọc `config/recovery.php`); trả về số nguyên dương để ghi đè; 0 hoặc không phải số sẽ dùng mặc định |
| `view.data` | filter | data, template, layout | Trước khi `Response::view()` kết xuất mẫu; `data` là mảng biến của mẫu, có thể thêm/xóa/sửa; nếu giá trị trả về không phải mảng thì kết xuất với dữ liệu gốc |

## Các điểm kích hoạt

### activity.levels

- Loại: filter
- Tham số: levels
- Thời điểm: trước khi ghi / hiển thị nhật ký hoạt động; plugin thêm màu riêng theo dạng «tên hành động => white|blue|amber|red»
- Điểm kích hoạt:
  - `src/ActivityLog.php` (filter)

### api.request

- Loại: filter
- Tham số: params
- Thời điểm: sau khi gộp và lọc theo kiểu các tham số của `/nomen-api` (`$_GET` + `$_POST`), trước khi kiểm tra format / action; có thể sửa tham số hoặc rẽ nhánh theo action
- Điểm kích hoạt:
  - `src/Api.php` (filter)

### api.response

- Loại: filter
- Tham số: data
- Thời điểm: trước khi mã hóa phản hồi bình thường của `/nomen-api` thành JSON; phản hồi lỗi (`api.error`) không đi qua đây
- Điểm kích hoạt:
  - `src/Api.php` (filter)

### api.siteinfo

- Loại: filter
- Tham số: info, siprops, params
- Thời điểm: sau khi lắp ráp xong siteinfo của `/nomen-api`
- Điểm kích hoạt:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Loại: filter
- Tham số: props, userId, page
- Thời điểm: Sau khi khung SPA của vùng ứng dụng lắp ráp đầy đủ props (viewer / brand / footerHtml / csrf / locales / page); dùng chung cho `/api/app/*` và lần tải đầu tiên; `page` là mảng page / data của trang hiện tại. Trả về giá trị không null sẽ thay thế toàn bộ props
- Điểm kích hoạt:
  - `src/AppData.php` (filter)

### asset.base_url

- Loại: filter
- Tham số: base, kind, config
- Thời điểm: khi `Assets::url()` xác định gốc cho một loại tài nguyên; `base` là tiền tố tính từ `config/assets.php` và `asset.kinds` (chuỗi rỗng = đường dẫn tương đối của trang), `config` là mảng cấu hình đã nạp. Trả về non-null để ghi đè gốc
- Điểm kích hoạt:
  - `src/Assets.php` (filter)

### asset.deleted

- Loại: run
- Tham số: kind, file, context
- Thời điểm: sau khi tệp cũ trên máy thực sự bị xóa; hiện được kích hoạt khi đổi ảnh đại diện, `context` có user_id
- Điểm kích hoạt:
  - `src/Assets.php` (run)

### asset.kinds

- Loại: filter
- Tham số: kinds
- Thời điểm: khi đọc bảng loại tài nguyên tải lên; `kinds` ánh xạ loại => tiền tố mặc định của trang (mặc định avatars / develops / recovery); plugin có thể thêm loại hoặc đổi tiền tố
- Điểm kích hoạt:
  - `src/Assets.php` (filter)

### asset.stored

- Loại: run
- Tham số: kind, file, context
- Thời điểm: sau khi tệp tải lên được ghi; `file` tương đối với `/assets/<kind>/` (tệp đính kèm khôi phục dùng `id yêu cầu/tên tệp`), `context` mang thông tin nguồn (ảnh đại diện có user_id / previous; tệp đính kèm có request_id / name)
- Điểm kích hoạt:
  - `src/Assets.php` (run)

### asset.url

- Loại: filter
- Tham số: url, kind, path, context
- Thời điểm: khi tạo URL tài nguyên tải lên (ảnh đại diện, biểu tượng ứng dụng / đăng nhập, tệp đính kèm khôi phục tài khoản); `url` là địa chỉ cuối đã ghép, `kind` là `avatars` / `develops` / `recovery`, `path` tương đối với `/assets/<kind>/`, `context` chứa `base` (tiền tố ngoài, chuỗi rỗng = tương đối của trang). Trả về non-null để thay thế URL cuối
- Điểm kích hoạt:
  - `src/Assets.php` (filter)

### bot.action

- Loại: filter
- Tham số: actions
- Thời điểm: sau khi lắp ráp xong danh sách hành động BotKey của trang; plugin có thể đăng ký, thay thế hoặc gỡ bỏ hành động
- Điểm kích hoạt:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Loại: filter
- Tham số: needs, action, key, input
- Thời điểm: trước khi quyết định một hành động có cần phê duyệt hay không; trả về true thì buộc phê duyệt, false thì thực thi ngay (kể cả hành động destructive)
- Điểm kích hoạt:
  - `src/BotActions.php` (filter, 2 nơi)

### bot.approval.decide

- Loại: run
- Tham số: approval, approved
- Thời điểm: sau khi người dùng phê duyệt hoặc từ chối một yêu cầu phê duyệt BotKey
- Điểm kích hoạt:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Loại: filter
- Tham số: seconds, key, scope, action
- Thời điểm: khi tạo sự kiện phê duyệt; điều chỉnh thời hạn hiệu lực, lõi giới hạn trong 60–3600 giây
- Điểm kích hoạt:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Loại: filter
- Tham số: clients
- Thời điểm: khi đọc ánh xạ «OAuth client → nền tảng được cấp khóa»; plugin có thể thêm client riêng mà không cần sửa cấu hình trang
- Điểm kích hoạt:
  - `src/BotScopes.php` (filter)

### bot.event

- Loại: run
- Tham số: event
- Thời điểm: sau khi ghi sự kiện BotKey; `event` là mảng thô (không chứa khóa gốc)
- Điểm kích hoạt:
  - `src/BotEvents.php` (run)

### bot.key.create

- Loại: filter
- Tham số: plan, user, clientId
- Thời điểm: trước khi tạo BotKey; `plan` chứa name / platforms / expires_at / full_access; plugin có thể thắt chặt hoặc từ chối bằng cách ném ngoại lệ, sau khi sửa lõi vẫn kiểm tra lại
- Điểm kích hoạt:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Loại: run
- Tham số: key, user
- Thời điểm: sau khi ghi BotKey vào cơ sở dữ liệu; `key` là dòng dữ liệu (không chứa khóa gốc); plugin có thể gửi thông báo hoặc đồng bộ ở bước này
- Điểm kích hoạt:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Loại: run
- Tham số: key, userId
- Thời điểm: sau khi xóa BotKey đã thu hồi / hết hạn; nhật ký hoạt động và bản ghi phê duyệt vẫn được giữ
- Điểm kích hoạt:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Loại: run
- Tham số: key
- Thời điểm: sau khi BotKey bị thu hồi
- Điểm kích hoạt:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Loại: run
- Tham số: key, before, userId
- Thời điểm: sau khi đổi tên / nền tảng / quyền của BotKey; `before` là publicRow trước khi đổi
- Điểm kích hoạt:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Loại: filter
- Tham số: allowed, key, resource, audience
- Thời điểm: khi kiểm tra khóa có thể thao tác trên một tài nguyên nào đó hay không; các loại tài nguyên không phải sites (project / kho lưu trữ / kênh) dùng hook này để mở rộng
- Điểm kích hoạt:
  - `src/BotScopes.php` (filter)

### bot.resources

- Loại: filter
- Tham số: items, audience, user, meta
- Thời điểm: khi lắp ráp danh sách tài nguyên của một nền tảng ở trang cấp khóa; trả về mảng (có thể rỗng) thì plugin nắm quyền xử lý, chỉ trả về null mới chuyển cho provider trong cấu hình trang
- Điểm kích hoạt:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Loại: filter
- Tham số: audiences
- Thời điểm: sau khi lắp ráp xong danh mục audience / scope của BotKey; plugin có thể thêm scope của các trang trong hệ sinh thái, hoặc sửa label / risk
- Điểm kích hoạt:
  - `src/BotScopes.php` (filter)

### bot.verify

- Loại: filter
- Tham số: result, key, client
- Thời điểm: sau khi lắp ráp xong và trước khi trả về phản hồi của trang tài nguyên về việc xác minh BotKey; plugin có thể đổi phán quyết (theo dải IP, theo mức rủi ro)
- Điểm kích hoạt:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Loại: filter
- Tham số: data
- Thời điểm: Sau khi `Brand::all()` tải `config/brand.php` lần đầu; `data` là mảng cấu hình thương hiệu đầy đủ; trả về mảng sẽ thay thế; chỉ lọc một lần và lưu bộ nhớ đệm
- Điểm kích hoạt:
  - `src/Brand.php` (filter)

### error.page

- Loại: filter
- Tham số: html, code, message, id
- Thời điểm: Sau khi trang lỗi riêng tạo xong HTML và trước khi xuất ra (`ErrorPage::show()` / ngoại lệ không được bắt / lỗi nghiêm trọng); `id` chỉ có ở chế độ không gỡ lỗi với 5xx. Trả về chuỗi sẽ thay thế toàn bộ HTML trang
- Điểm kích hoạt:
  - `src/ErrorPage.php` (filter)

### gate.check

- Loại: filter
- Tham số: allowed, ability, userId, context
- Thời điểm: sau khi `Gate::userCan()` tính xong phán quyết cho nhóm; plugin có thể đổi phán quyết (theo dải IP, theo công tắc của trang), trả về giá trị boolean để ghi đè kết quả
- Điểm kích hoạt:
  - `src/Gate.php` (filter)

### gate.groups

- Loại: filter
- Tham số: groups, userId
- Thời điểm: Sau khi `Gate::userGroups()` đọc xong nhóm từ cơ sở dữ liệu và trước khi xét quyền; `groups` là danh sách tên nhóm (ẩn danh chỉ có `*`); plugin có thể thêm hoặc bỏ nhóm theo nguồn bên ngoài (ánh xạ SSO doanh nghiệp, danh tính theo dải IP, v.v.); trả về mảng sẽ thay thế; tên nhóm không hợp lệ sẽ bị bỏ qua
- Điểm kích hoạt:
  - `src/Gate.php` (filter)

### http.headers

- Loại: filter
- Tham số: headers, kind
- Thời điểm: trước khi xuất phản hồi; `kind` là `view` / `json` / `redirect`. Trả về mảng «tên => giá trị»; nếu giá trị lại là mảng thì gửi nhiều header trùng tên. Chỉ thêm header, không đổi mã trạng thái
- Điểm kích hoạt:
  - `src/Response.php` (filter)

### login.methods

- Loại: filter
- Tham số: methods
- Thời điểm: khi lắp ráp các phương thức đăng nhập ở trang đăng nhập; plugin trả về một mục để đăng ký phương thức riêng (id / label là văn bản hoàn chỉnh / url là điểm vào / logo tùy chọn / by là tên hiển thị của plugin); trang đăng nhập render thành lựa chọn riêng, có thể đặt làm phương thức mặc định
- Điểm kích hoạt:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Loại: filter
- Tham số: key, text, context
- Thời điểm: trước khi phân tích NomenCode; trả về khóa cache tùy chỉnh, mặc định sinh từ bảng chỉ thị và hash của nội dung
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Loại: filter
- Tham số: ttl, context
- Thời điểm: trước khi phân tích NomenCode; trả về số giây cache, 0 nghĩa là lần này không cache. `context` là ngữ cảnh do bên gọi truyền vào
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Loại: filter
- Tham số: directives
- Thời điểm: khi lắp ráp bảng chỉ thị NomenCode; trả về `name => ['bare' => bool, 'strip' => bool]` hoặc danh sách name; chỉ những chỉ thị đã đăng ký mới được phân tích
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Loại: filter
- Tham số: functions
- Thời điểm: khi lắp ráp bảng hàm NomenCode; trả về `name => callable`; plugin có thể bổ sung hàm gốc `{name:arg|arg}`
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Loại: filter
- Tham số: url, target, context
- Thời điểm: khi phân tích liên kết nội bộ gốc `{link:mục tiêu}`; trả về chuỗi URL; trả về null nghĩa là không phân tích được (render thành liên kết đỏ)
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Loại: filter
- Tham số: key, target, context
- Thời điểm: khóa cache phân tích liên kết nội bộ; nếu ngữ cảnh ảnh hưởng đến kết quả thì thêm nó vào khóa
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Loại: filter
- Tham số: ttl, target, context
- Thời điểm: cache phân tích liên kết nội bộ; trả về số giây, 0 nghĩa là lần này không cache
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Loại: filter
- Tham số: parsed, context
- Thời điểm: sau khi phân tích NomenCode xong hoặc trúng cache; trả về cấu trúc `text` / `directives`, có thể sửa đổi kết quả
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Loại: filter
- Tham số: html, context
- Thời điểm: sau khi render NomenCode thành HTML, trước khi trả về; có thể sửa toàn bộ kết quả
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Loại: filter
- Tham số: key, text, context
- Thời điểm: khóa cache render NomenCode; nếu ngữ cảnh ảnh hưởng đến đầu ra thì thêm nó vào khóa
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Loại: filter
- Tham số: ttl, context
- Thời điểm: cache render NomenCode; trả về số giây, 0 nghĩa là lần này không cache
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Loại: filter
- Tham số: tags
- Thời điểm: khi lắp ráp bảng thẻ NomenCode; trả về `name => callable`; plugin có thể bổ sung thẻ gốc `{name}...{/name}`
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Loại: filter
- Tham số: template, name, context
- Thời điểm: khi khai triển `{{tên|tham số}}` thì lấy nội dung template; tham số là tên template và ngữ cảnh; trả về chuỗi làm nguồn nội dung, trả về null nghĩa là không có template này (giữ nguyên bản gốc)
- Điểm kích hoạt:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Loại: filter
- Tham số: signature
- Thời điểm: sau khi nội dung template đổi, làm mất hiệu lực các cache phân tích / render cũ; trả về chuỗi đại diện cho phiên bản template hiện tại
- Điểm kích hoạt:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Loại: filter
- Tham số: html, page
- Thời điểm: bên dưới trình soạn thảo Markdown trong trang quản trị của plugin Pages; giá trị trả về được xuất nguyên văn, dùng để thêm các mảnh biểu mẫu bổ sung cho trình soạn thảo
- Lưu ý: đây là hook riêng của plugin Pages, lõi không kích hoạt; nếu chưa bật Pages thì không có hook này.
- Điểm kích hoạt: kích hoạt ở phía plugin Pages; mã nguồn nằm trong kho riêng của nó

### pages.content.before_save

- Loại: filter
- Tham số: data, existing, isNew
- Thời điểm: trước khi plugin Pages ghi vào cơ sở dữ liệu; có thể sửa các trường
- Điểm kích hoạt: kích hoạt ở phía plugin Pages; mã nguồn nằm trong kho riêng của nó

### pages.content.deleted

- Loại: run
- Tham số: pageId, page, userId
- Thời điểm: trước khi plugin Pages xóa
- Điểm kích hoạt: kích hoạt ở phía plugin Pages; mã nguồn nằm trong kho riêng của nó

### pages.content.saved

- Loại: run
- Tham số: pageId, data, isNew, userId
- Thời điểm: sau khi plugin Pages lưu
- Điểm kích hoạt: kích hoạt ở phía plugin Pages; mã nguồn nằm trong kho riêng của nó

### permissions.changed

- Loại: run
- Tham số: event, context
- Thời điểm: Sau khi thay đổi quy tắc quyền / áp dụng vai trò / nhóm tùy chỉnh / tư cách thành viên nhóm người dùng được ghi vào cơ sở dữ liệu; `event` là `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, và `context` mang các trường tương ứng group, ability, allowed, label, user_id, actor_id, v.v.; plugin có thể dựa vào đó để xóa bộ nhớ đệm hoặc đồng bộ hệ thống bên ngoài
- Điểm kích hoạt:
  - `src/Permissions.php` (run, 8 vị trí)

### plugin.disabled

- Loại: run
- Tham số: slug, manifest
- Thời điểm: sau khi tắt plugin xong và danh sách enabled đã ghi lại; dữ liệu và cài đặt vẫn còn
- Điểm kích hoạt:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Loại: run
- Tham số: slug, manifest, firstTime
- Thời điểm: sau khi bật plugin xong và danh sách enabled đã ghi lại; `firstTime` cho biết có phải lần cài đầu tiên không
- Điểm kích hoạt:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Loại: run
- Tham số: slug, manifest
- Thời điểm: sau khi plugin bật lần đầu và callback install chạy xong (`plugins enable`; không phải mỗi lần yêu cầu)
- Điểm kích hoạt:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Loại: run
- Tham số: slug, changed, before
- Thời điểm: sau khi ghi cài đặt plugin thành công; `changed` chỉ chứa các khóa thực sự đổi, `before` là giá trị đầy đủ trước khi lưu
- Điểm kích hoạt:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Loại: run
- Tham số: slug, purge
- Thời điểm: sau khi gỡ plugin; `purge` bằng true nghĩa là tệp cấu hình của trang đã bị xóa
- Điểm kích hoạt:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Loại: run
- Tham số: slug, from, to, manifest
- Thời điểm: sau khi số phiên bản plugin đổi, migration và callback upgrade chạy xong (`plugins upgrade`)
- Điểm kích hoạt:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Loại: filter
- Tham số: screen, context
- Thời điểm: trước khi thực hiện hành động khi quản trị viên duyệt yêu cầu khôi phục (duyệt / từ chối / gửi lại liên kết); `context` có action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Điểm kích hoạt:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Loại: filter
- Tham số: screen, context
- Thời điểm: trước khi ghi đơn khiếu nại khôi phục vào cơ sở dữ liệu và gửi thông báo; `context` có user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block sẽ quay lại trang khiếu nại và giữ lại nội dung đã điền
- Điểm kích hoạt:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Loại: filter
- Tham số: html, layout
- Thời điểm: sau khi render xong bố cục trang và `Url::filterHtml`, trước khi xuất; phù hợp cho xử lý cả trang như chèn script phân tích, đổi liên kết toàn trang
- Điểm kích hoạt:
  - `src/Response.php` (filter)

### response.json

- Loại: filter
- Tham số: data, status, context
- Thời điểm: `Response::json()` trước khi mã hóa và xuất ra; mọi API JSON đi qua Response (gồm /api/app/*, API quản trị, phản hồi tải lên, mã xác minh) đều đi qua đây. `context` là method / path / ajax; trả về giá trị không null sẽ thay thế dữ liệu phản hồi; mã trạng thái không đổi ở đây
- Điểm kích hoạt:
  - `src/Response.php` (filter)

### response.minify

- Loại: filter
- Tham số: enabled, layout
- Thời điểm: trước khi xuất HTML của trang; trả về false để bỏ qua nén khoảng trắng và thụt lề giữa các thẻ, nội dung bên trong `pre` / `textarea` / `script` / `style` không bị ảnh hưởng
- Điểm kích hoạt:
  - `src/Response.php` (filter)

### response.redirect

- Loại: filter
- Tham số: url, status, context
- Thời điểm: `Response::redirect()` trước khi gửi header Location; `url` đã qua `Url::to()`, còn `context` là method / path / ajax. Trả về chuỗi không rỗng sẽ thay thế địa chỉ chuyển hướng cuối cùng
- Điểm kích hoạt:
  - `src/Response.php` (filter)

### robots.txt

- Loại: filter
- Tham số: body
- Thời điểm: trước khi xuất `/robots.txt`; trả về toàn bộ nội dung
- Điểm kích hoạt:
  - `public/index.php` (filter)

### schedule.budget

- Loại: filter
- Tham số: budget
- Thời điểm: khi bắt đầu `schedule run`; trả về số giây lần heartbeat này được phép chiếm, tối thiểu 5 giây
- Điểm kích hoạt:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Loại: run
- Tham số: id, payload, dueAt, rowId
- Thời điểm: sau khi `Schedule::soon()` ghi tác vụ vào bảng hàng đợi; `rowId` là id của dòng hàng đợi
- Điểm kích hoạt:
  - `src/Schedule.php` (run)

### schedule.handlers

- Loại: filter
- Tham số: handlers
- Thời điểm: trước khi thực thi các tác vụ hàng đợi một lần; trả về `id => callable(payload)`; chỉ những tác vụ đã đăng ký mới có thể dùng `Schedule::soon()` để xếp vào phút tiếp theo
- Điểm kích hoạt:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Loại: run
- Tham số: lines
- Thời điểm: khi kết thúc `schedule run`; `lines` là các dòng nhật ký sẽ in ra lần này
- Điểm kích hoạt:
  - `src/Schedule.php` (run)

### schedule.run.before

- Loại: run
- Tham số: budget
- Thời điểm: khi bắt đầu `schedule run`, trước khi thực thi bất kỳ tác vụ nào; `budget` là ngân sách thời gian của lần chạy này
- Điểm kích hoạt:
  - `src/Schedule.php` (run)

### schedule.task.after

- Loại: run
- Tham số: id, source, status, error, seconds
- Thời điểm: sau khi thực thi tác vụ thường hoặc tác vụ hàng đợi; `status` là `ok` / `skipped` / `error`
- Điểm kích hoạt:
  - `src/Schedule.php` (run, 2 nơi)

### schedule.task.before

- Loại: run
- Tham số: id, source, payload
- Thời điểm: trước khi thực thi tác vụ thường hoặc tác vụ hàng đợi; `source` là `task` / `queue`; trả về false để bỏ qua tác vụ này
- Điểm kích hoạt:
  - `src/Schedule.php` (run, 2 nơi)

### schedule.tasks

- Loại: filter
- Tham số: tasks
- Thời điểm: khi lắp ráp danh sách tác vụ định kỳ (`schedule run`, trang cài đặt trong trang quản trị); trả về mục để đăng ký tác vụ riêng của plugin, id dùng `slug.name`, khoảng cách ghi trong `every` (giây) hoặc `daily_at` (HH:MM), `run` là callback
- Điểm kích hoạt:
  - `src/Schedule.php` (filter)

### site.settings.get

- Loại: filter
- Tham số: value, key, default
- Thời điểm: Khi `Settings::get()` đọc một cài đặt trang riêng lẻ; `value` là giá trị trong cơ sở dữ liệu hoặc mặc định, `key` là tên cài đặt, `default` là giá trị mặc định được truyền vào; trả về giá trị không null sẽ thay thế kết quả
- Điểm kích hoạt:
  - `src/Settings.php` (filter)

### sitemap.xml

- Loại: filter
- Tham số: xml
- Thời điểm: trước khi xuất `/sitemap.xml`; trả về toàn bộ XML
- Điểm kích hoạt:
  - `public/index.php` (filter)

### sudo.commands

- Loại: filter
- Tham số: commands, actorId
- Thời điểm: khi lắp ráp bảng lệnh của terminal sudo (terminal trong trang quản trị, `php bin/nomen sudo`); trả về «tên lệnh => mục» để bổ sung lệnh riêng, `run` của mục là `(Commander $shell, array $args, array $flags)`, `actorId` là tài khoản hiện tại
- Điểm kích hoạt:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Loại: run
- Tham số: from, to, info
- Thời điểm: lần yêu cầu trang bình thường đầu tiên sau khi cập nhật tự động thành công (plugin đã chạy theo mã mới); không kích hoạt trong quá trình cập nhật, một lần cập nhật chỉ kích hoạt một lần
- Điểm kích hoạt:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Loại: filter
- Tham số: reason, offer, current
- Thời điểm: sau khi cập nhật tự động tải xuống và xác minh xong gói, trước khi ghi đè tệp; trả về chuỗi không rỗng sẽ hủy lần cập nhật này (lúc đó plugin vẫn chạy mã cũ, tệp và cơ sở dữ liệu đều nguyên vẹn, hủy là an toàn)
- Điểm kích hoạt:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Loại: filter
- Tham số: mimes, kind, context
- Thời điểm: Trước khi việc kiểm tra tải lên xác thực MIME thật diễn ra (ảnh đại diện kind=avatars, biểu tượng ứng dụng / đăng nhập kind=develops, tệp đính kèm khôi phục kind=recovery); trả về mảng MIME được phép; mảng rỗng hoặc không phải mảng sẽ dùng mặc định
- Điểm kích hoạt:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Loại: filter
- Tham số: bytes, kind, context
- Thời điểm: Trước khi kiểm tra giới hạn kích thước tệp tải lên; `bytes` là giới hạn mặc định / từ cấu hình (ảnh đại diện và biểu tượng 2MB, tệp đính kèm khôi phục đọc `config/recovery.php`); trả về số nguyên dương để ghi đè; 0 hoặc không phải số sẽ dùng mặc định
- Điểm kích hoạt:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Loại: filter
- Tham số: data, template, layout
- Thời điểm: Trước khi `Response::view()` kết xuất mẫu; `data` là mảng biến của mẫu, có thể thêm/xóa/sửa; nếu giá trị trả về không phải mảng thì kết xuất với dữ liệu gốc
- Điểm kích hoạt:
  - `src/Response.php` (filter)
