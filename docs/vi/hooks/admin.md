# Hook: Quản trị

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã

## Hook trong nhóm này

| Hook | Loại | Tham số | Thời điểm |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | trước khi trả về chi tiết ứng dụng |
| `admin.apps.list` | filter | apps | trước khi trả về danh sách ứng dụng |
| `admin.dashboard.cards` | filter | cards, stats | thẻ thống kê bảng điều khiển |
| `admin.dashboard.data` | filter | data, admin | trước khi trả về toàn bộ dữ liệu bảng điều khiển |
| `admin.dashboard.news` | filter | items, context | thẻ tin tức bảng điều khiển |
| `admin.dashboard.online` | filter | online | người dùng trực tuyến trên bảng điều khiển |
| `admin.dashboard.recent_logs` | filter | rows | hoạt động gần đây trên bảng điều khiển |
| `admin.dashboard.site` | filter | site | khối thông tin trang web trên bảng điều khiển |
| `admin.dashboard.stats` | filter | stats, context | sau khi tổng hợp số liệu thống kê bảng điều khiển (context.today là hôm nay 00:00 UTC theo múi giờ của trang web) |
| `admin.logs.rows` | filter | rows | trước khi trả về danh sách nhật ký hoạt động |
| `admin.menu.items` | filter | items | sau khi tổng hợp menu thanh bên quản trị |
| `admin.mounts.list` | filter | mounts | trước khi trả về danh sách điểm gắn kết |
| `admin.permissions.grid` | filter | grid | sau khi tổng hợp dữ liệu ma trận của trang «Quyền» trong phần quản trị; mảng trả về được dùng trực tiếp làm phản hồi API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | trước khi hiển thị trang quản trị của plugin |
| `admin.recovery.detail` | filter | payload, request, user | trước khi trả về chi tiết phiếu khôi phục |
| `admin.settings.data` | filter | payload | dữ liệu trang cài đặt trang web |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | sau khi lưu cài đặt trang web |
| `admin.shell.props` | filter | props, adminId | dữ liệu ban đầu của SPA quản trị |
| `admin.site_health.tests` | filter | tests, context | danh sách kiểm tra sức khỏe trang web |
| `admin.user.created` | run | userId, adminId | sau khi quản trị viên tạo tài khoản trực tiếp trong khu vực quản trị |
| `admin.user.detail` | filter | payload, userId, user, admin | trước khi trả về chi tiết người dùng |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | sau khi thay đổi nhóm của một người dùng trong khu vực quản trị; `groups` là danh sách tên nhóm mới, `oldGroups` là trạng thái trước khi thay đổi |
| `admin.user.role_changed` | run | userId, role, adminId | sau khi quản trị viên cấp hoặc thu hồi vai trò quản trị viên |
| `admin.user.status_changed` | run | userId, status, adminId | sau khi quản trị viên kích hoạt hoặc vô hiệu hóa tài khoản |
| `admin.users.data` | filter | data, admin | trước khi trả về toàn bộ dữ liệu danh sách người dùng |
| `admin.users.filters` | filter | filters, context | tùy chọn bộ lọc danh sách người dùng |
| `admin.users.query` | filter | query, admin | trước khi truy vấn danh sách người dùng (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | trước khi trả về danh sách người dùng |
| `admin.users.sorts` | filter | sorts, context | tùy chọn sắp xếp danh sách người dùng |

## Điểm gọi

### admin.apps.detail

- Loại: filter
- Tham số: app, clientId
- Thời điểm: trước khi trả về chi tiết ứng dụng
- Điểm gọi:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Loại: filter
- Tham số: apps
- Thời điểm: trước khi trả về danh sách ứng dụng
- Điểm gọi:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Loại: filter
- Tham số: cards, stats
- Thời điểm: thẻ thống kê bảng điều khiển
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Loại: filter
- Tham số: data, admin
- Thời điểm: trước khi trả về toàn bộ dữ liệu bảng điều khiển
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Loại: filter
- Tham số: items, context
- Thời điểm: thẻ tin tức bảng điều khiển
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Loại: filter
- Tham số: online
- Thời điểm: người dùng trực tuyến trên bảng điều khiển
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Loại: filter
- Tham số: rows
- Thời điểm: hoạt động gần đây trên bảng điều khiển
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Loại: filter
- Tham số: site
- Thời điểm: khối thông tin trang web trên bảng điều khiển
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Loại: filter
- Tham số: stats, context
- Thời điểm: sau khi tổng hợp số liệu thống kê bảng điều khiển (context.today là hôm nay 00:00 UTC theo múi giờ của trang web)
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Loại: filter
- Tham số: rows
- Thời điểm: trước khi trả về danh sách nhật ký hoạt động
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Loại: filter
- Tham số: items
- Thời điểm: sau khi tổng hợp menu thanh bên quản trị
- Điểm gọi:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Loại: filter
- Tham số: mounts
- Thời điểm: trước khi trả về danh sách điểm gắn kết
- Điểm gọi:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Loại: filter
- Tham số: grid
- Thời điểm: sau khi tổng hợp dữ liệu ma trận của trang «Quyền» trong phần quản trị; mảng trả về được dùng trực tiếp làm phản hồi API
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Loại: filter
- Tham số: html, slug, page, tab
- Thời điểm: trước khi hiển thị trang quản trị của plugin
- Điểm gọi:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Loại: filter
- Tham số: payload, request, user
- Thời điểm: trước khi trả về chi tiết phiếu khôi phục
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Loại: filter
- Tham số: payload
- Thời điểm: dữ liệu trang cài đặt trang web
- Điểm gọi:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Loại: run
- Tham số: policy, backend, adminId, apiEnabled
- Thời điểm: sau khi lưu cài đặt trang web
- Điểm gọi:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Loại: filter
- Tham số: props, adminId
- Thời điểm: dữ liệu ban đầu của SPA quản trị
- Điểm gọi:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Loại: filter
- Tham số: tests, context
- Thời điểm: danh sách kiểm tra sức khỏe trang web
- Điểm gọi:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Loại: run
- Tham số: userId, adminId
- Thời điểm: sau khi quản trị viên tạo tài khoản trực tiếp trong khu vực quản trị
- Điểm gọi:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Loại: filter
- Tham số: payload, userId, user, admin
- Thời điểm: trước khi trả về chi tiết người dùng
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Loại: run
- Tham số: userId, groups, oldGroups, actorId
- Thời điểm: sau khi thay đổi nhóm của một người dùng trong khu vực quản trị; `groups` là danh sách tên nhóm mới, `oldGroups` là trạng thái trước khi thay đổi
- Điểm gọi:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Loại: run
- Tham số: userId, role, adminId
- Thời điểm: sau khi quản trị viên cấp hoặc thu hồi vai trò quản trị viên
- Điểm gọi:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Loại: run
- Tham số: userId, status, adminId
- Thời điểm: sau khi quản trị viên kích hoạt hoặc vô hiệu hóa tài khoản
- Điểm gọi:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Loại: filter
- Tham số: data, admin
- Thời điểm: trước khi trả về toàn bộ dữ liệu danh sách người dùng
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Loại: filter
- Tham số: filters, context
- Thời điểm: tùy chọn bộ lọc danh sách người dùng
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Loại: filter
- Tham số: query, admin
- Thời điểm: trước khi truy vấn danh sách người dùng (select / from / where / params / order / limit / offset)
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Loại: filter
- Tham số: rows
- Thời điểm: trước khi trả về danh sách người dùng
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Loại: filter
- Tham số: sorts, context
- Thời điểm: tùy chọn sắp xếp danh sách người dùng
- Điểm gọi:
  - `controllers/AdminController.php` (filter)

