<h1>Mô hình quyền</h1>

Trong Nomen, «ai có thể làm gì» là một hệ thống **nhóm + khả năng**: việc xác định chỉ hỏi về khả năng, không hỏi về vai trò. Ai nhầm lẫn hai thứ này dễ nghĩ rằng «đăng nhập là đủ để xem» hoặc «trang quản trị có thể bị trình cắm đụng vào thoải mái».

Từ mỗi hệ thống tham chiếu, lấy một điểm: xác định khả năng theo WordPress (`current_user_can`), chồng nhóm theo MediaWiki (`$wgGroupPermissions`) và khai báo trình cắm theo Flarum (bản mở rộng tự đăng ký ability của mình).

## Cấu trúc ba lớp

| Lớp | Tồn tại ở đâu | Ai thay đổi |
| --- | --- | --- |
| Khả năng ability | được đăng ký trong mã, ví dụ `users.manage` | lõi và trình cắm |
| Nhóm group | Nhóm tích hợp được khai báo trong `config/permissions.php`, nhóm tạo ở trang quản trị lưu trong `permission_groups`; phần ghi đè quy tắc ghi vào bảng `group_rules` | Chủ trang |
| Nhóm của người dùng | bảng `user_groups` | trang chi tiết người dùng trong trang quản trị / CLI |

Một người dùng có thể ở nhiều nhóm cùng lúc; các khả năng được hợp nhất. Các nhóm mặc định nằm trong `config/permissions.php`:

- `*`: nhóm ngầm định, tất cả người yêu cầu (kể cả chưa đăng nhập). Đừng đặt khả năng nhạy cảm vào đây.
- `user`: nhóm ngầm định; mọi tài khoản đã đăng nhập và ở trạng thái bình thường đều tự động nằm trong đó.
- `administrator`: quản trị viên, mặc định là `*` (mọi khả năng, kể cả những khả năng trình cắm đăng ký sau này).

`users.role` vẫn còn, nhưng chỉ như ảnh chụp tương thích: việc xác định dựa trên nhóm; `role = 'admin'` trong cơ sở dữ liệu cũ chưa chạy migration được coi là thuộc nhóm `administrator`. `user:promote` / `user:demote` và «Cấp quyền quản trị viên» trong trang quản trị đều thay đổi cả hai phía cùng lúc.

## Xác định

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // chỉ cần một khả năng là đủ
```

Các quy tắc, theo thứ tự:

1. Hợp nhất tất cả nhóm của người dùng; **nếu bất kỳ nhóm nào từ chối rõ ràng khả năng đó thì bị từ chối**; nếu không, được phép khi bất kỳ nhóm nào cho phép.
1. Không nhóm nào nhắc đến khả năng này → từ chối theo mặc định.
1. Khả năng có checker đã đăng ký, sau khi vượt qua xác định nhóm, vẫn phải qua checker («bản ghi này có phải của tôi không?»).
1. Hook lọc `gate.check` cho trình cắm một phiếu cuối cùng.

Kết quả xác định được lưu cache theo yêu cầu, không vào phiên làm việc: **thay đổi nhóm hoặc quy tắc có hiệu lực ngay trong phiên hiện tại**, không cần đăng nhập lại.

## Xem và quyền riêng tư

Xem cũng tính là quyền; đọc và ghi được tách riêng:

| Khả năng | Xem được gì / làm được gì |
| --- | --- |
| `users.view` | Danh sách người dùng và thông tin cơ bản |
| `users.view.private` | Email, ngày sinh, quốc gia/khu vực, giới tính, IP đăng nhập / hoạt động, cùng phương thức đăng nhập, ứng dụng được cấp quyền, hồ sơ khôi phục và quan hệ gia đình |
| `users.manage` | Tạo tài khoản, bật/tắt, đặt lại mật khẩu, công tắc gửi thư, chính sách xác thực hai bước |
| `users.groups` | Thay đổi nhóm của người dùng và tư cách administrator |
| `permissions.manage` | Xem và sửa lưới quyền, nhóm tùy chỉnh |

Danh sách và chi tiết người dùng cần một trong `users.view`, `users.manage` hoặc `users.groups`; khi không có `users.view.private`, máy chủ loại bỏ thẳng các trường riêng tư và tìm kiếm bằng email cũng không dùng được. Nhật ký vẫn yêu cầu riêng `logs.view`; nhật ký, người dùng trực tuyến, tình trạng trang, Redis và thẻ thống kê ở trang tổng quan cũng hiển thị theo khả năng tương ứng.

## Middleware route

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Các tuyến không có middleware là công khai, có thể truy cập ẩn danh. Viết sai tên middleware sẽ gây lỗi 500, không mặc định cho qua. `can:pages.view|pages.manage` nghĩa là chỉ cần một trong các khả năng là đủ.

Các API riêng của trang quản trị đã được tách theo khả năng: danh sách và chi tiết người dùng cần `users.view`, `users.manage` hoặc `users.groups`; trang nhật ký cần `logs.view`; trang cài đặt cần `settings.manage`; trang quyền cần `permissions.manage`… Khung `/admin` chỉ cần `admin.access`. Nhóm `administrator` là `*`, nên quản trị viên thấy như trước đây.

## API của trang

Tham số thứ ba của `Api::action/list/meta/prop`:

| access | ai |
| --- | --- |
| `public` | đọc được khi ẩn danh |
| `admin` | `admin.access`: phiên quản trị viên, hoặc token OAuth Bearer của **quản trị viên** |
| tên khả năng, ví dụ `users.manage` | người dùng của phiên hoặc token sở hữu khả năng đó |

Viết sai tên access sẽ báo lỗi 500, không bao giờ được phép mặc định.

## Phạm vi OAuth / OIDC

| scope | cấp gì |
| --- | --- |
| `openid` | `sub` (định danh cấp ứng dụng) |
| `profile` | tên hiển thị, hình đại diện |
| `email` | email đã xác minh |

**Phạm vi dành cho ứng dụng xem, không phải quyền người dùng nhìn thấy**; nó là một chiều trực giao với hệ thống khả năng này. Trên trang xác nhận người dùng thấy đúng các mục này; những chuyện như «người dùng có đổi được mật khẩu không» không thuộc phạm vi.

`sub` được tạo theo từng ứng dụng (`user_app_subjects`), nên cùng một người dùng ở các ứng dụng khác nhau là danh tính khác nhau — các ứng dụng không thể dùng nó để nối tài khoản với nhau.

## Trình cắm: khai báo khả năng, đừng tự phán xét quản trị viên

Trình cắm đăng ký khả năng của mình (được gọi trong `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Để «chỉ thao tác trên nội dung của chính mình», hãy dùng `Permissions::owns()` có sẵn thay vì tự viết closure. Nó so sánh tác giả của tài nguyên theo trường và cũng có thể cho những người có quyền quản lý đi qua:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Khi tham số thứ hai điền tên khả năng quản lý, người sở hữu nó cũng được chỉnh sửa nội dung của người khác; nếu để trống thì chỉ nhận chính tác giả. `owns()` chấp nhận cả mảng lẫn đối tượng.

Rồi:

```php
Gate::can('pages.edit', $page)
```

Cột này tự động xuất hiện trong trang «Quyền» của trang quản trị; quản trị viên trang cấp cho nhóm nào thì nhóm đó dùng được — **trình cắm không cần sửa lõi, cũng không cần thêm công tắc trong trang quản trị**.

Trình cắm vẫn phải tự kiểm tra quyền sở hữu tài nguyên của mình. `Gate` trả lời «có được đụng vào loại thứ này không», không phải «bản ghi này có phải của bạn không» — điều sau hoặc dùng checker, hoặc trong truy vấn dùng `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Cách vượt quyền phổ biến nhất** là lấy id rồi xóa mà không kiểm tra quyền sở hữu. Điểm mấu chốt của đoạn mã trên là dòng `$row['user_id'] !== $userId`.

Điểm vào để plugin kết nối với hệ thống quyền:

- Trang quản trị ghi `ability` (trong manifest `adminPages.<slug>.ability` hoặc `Admin::page()['ability']`); menu, tuyến API và bộ điều khiển đều bị chặn theo nó.
- `access` của trang đặc biệt có thể ghi `can:bookmarks.manage` (hoặc `can:a|b`), không cần tự viết phần kiểm tra đăng nhập và quản trị viên.
- Trong mã dùng `Gate::canAny()` / `Gate::userCanAny()` để xét «bất kỳ khả năng nào», dùng `Permissions::canManageTarget()` / `canGrantGroup()` để xét ranh giới thao tác.
- Hook lọc `gate.groups` thêm hoặc bỏ nhóm cho người dùng trước khi xét (ánh xạ SSO, thư mục bên ngoài); `permissions.changed` được kích hoạt sau khi quy tắc, vai trò, nhóm tùy chỉnh và tư cách thành viên thay đổi, dùng để xóa bộ nhớ đệm hoặc đồng bộ hệ thống bên ngoài.
- Nhóm và quy tắc tùy chỉnh có thể dùng API của trang quản trị hoặc gọi `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (truyền id người thao tác hiện tại; kiểm tra giống như trang quản trị).

## Vai trò đặt trước

Quản trị viên trang không cần đánh dấu khả năng từng ô. Phần `roles` trong `config/permissions.php` đặt tên cho các tổ hợp thường dùng (ví dụ `moderator` = quản lý người dùng + duyệt khôi phục + xem nhật ký); trong trang «Quyền» của trang quản trị, chọn nhóm + vai trò rồi áp dụng một cú nhấp.

Áp dụng nghĩa là ghi các khả năng của vai trò từng cái một thành quy tắc allow của nhóm đó, **chỉ thêm, không bao giờ xóa** — sau đó vẫn sửa được từng mục riêng. Nó trải qua cùng một kiểm tra với bảng: nhóm ngầm định và nhóm superadmin không áp dụng, khả năng được bảo vệ vẫn cần sudo để cấp. Thay đổi định nghĩa vai trò chỉ ảnh hưởng lần áp dụng sau, không sửa lại các nhóm đã áp dụng.

## Nhóm tùy chỉnh

Trang «Quyền» trong trang quản trị cho phép tạo, đổi tên, xóa nhóm tùy chỉnh (lưu trong `permission_groups`); nhóm tích hợp vẫn được khai báo trong cấu hình. Chỉ nhóm rỗng mới xóa được; nhóm tích hợp và `superadmin` không thể xóa; quy tắc vẫn ghi vào `group_rules` như thường.

## Ranh giới ủy quyền

Quản trị viên không mặc nhiên là người quản lý quyền; mỗi thao tác đều phải thỏa mãn đồng thời khả năng và phạm vi:

- Sửa lưới quyền cần `permissions.manage`. Chỉ được cấp những khả năng mình đã có (ký tự đại diện được mở rộng thành các khả năng đã đăng ký hiện tại và kiểm tra từng cái), và không được sửa quy tắc của khả năng vượt quá nhóm của mình; khả năng được bảo vệ vẫn chỉ chấp nhận `sudo.access`.
- Đổi nhóm cần `users.groups`. Chỉ được thêm nhóm mình bao phủ được, không được sửa tài khoản có khả năng cao hơn mình (trừ siêu quản trị viên), không được sửa nhóm của chính mình; root cuối cùng không thể bị gỡ.
- Tài khoản đích khi chỉnh sửa (đặt lại mật khẩu, chính sách xác thực hai bước, vô hiệu hóa, v.v.) không được có quyền cao hơn người thao tác; xóa quản trị viên vẫn cần `users.delete.any`.

## Người dùng thấy gì

Trong «Cài đặt → Tôi có thể làm gì», người dùng thấy danh sách khả năng nhận được theo nhóm và biết tài khoản của mình làm được gì trên trang này. Khả năng có kiểm tra quyền sở hữu được gắn nhãn «chỉ nội dung của bạn» mà không mở chi tiết xác định; khả năng được bảo vệ không hiển thị.

## Dòng lệnh

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
```

Bảng trong trang quản trị cho phép đặt nhóm `administrator` thành «không được phép gì» — đó là quyền tự do của quản trị viên trang. Nếu thực sự tự khóa mình bên ngoài, hãy dùng lệnh cuối cùng để cứu.

## Gia đình và trẻ vị thành niên

Bật tính năng `guardians` sẽ thêm một lớp **mối quan hệ**, không phải khả năng:

- Tài khoản trẻ vị thành niên thuộc một nhóm gia đình; phụ huynh có thể xem một phần thông tin của trẻ và đồng ý thay trẻ.
- Khi tài khoản của trẻ không có email xác minh riêng, xác nhận của cha mẹ (`consent_at`) cũng được tính là vượt qua cổng xác minh.
- Các mối quan hệ này nằm trong `family_members`; `FamilyHelper` có các hàm kiểm tra sẵn.

Cho thứ mà trình cắm muốn «chỉ phụ huynh xem được», hãy dùng `FamilyHelper`, đừng tự viết SQL để xác định mối quan hệ.

## Không phải là

- **Hook không phải quyền**. Hook `run` trả về `false` có thể ngắt các callback tiếp theo, nhưng không dùng để quyết định «người này có đăng nhập được không».
- **Giao diện không phải quyền**. Giao diện chỉ quyết định vẻ ngoài; dữ liệu trong mẫu do controller đưa; giao diện có thể giấu một nút, nhưng không giấu được endpoint.
- **Ẩn menu không phải quyền**. `menu => false` chỉ là không đưa vào thanh bên; địa chỉ vẫn truy cập được; muốn chặn phải thêm middleware hoặc `access`.
- **`users.role` không phải nguồn quyền**. Nó là ảnh chụp tương thích; việc xác định nhìn vào nhóm; khi hai bên không khớp, hợp nhất của nhóm và `role` là chuẩn.

## Danh sách kiểm tra

- [ ] Mọi route thay đổi dữ liệu đều có `auth` (hoặc nghiêm ngặt hơn)
- [ ] Mọi POST đều gọi `Csrf::verify()`
- [ ] Mỗi lần lấy dữ liệu theo id đều kiểm tra quyền sở hữu
- [ ] Endpoint quản trị dùng middleware (`can:xxx` / `admin`), không viết tay `if (!isAdmin()) return 404;` trong hàm
- [ ] API xem trường riêng tư yêu cầu riêng `users.view.private`, không phải «vào được trang quản trị là xem được»
- [ ] Thao tác cấp quyền kiểm tra người thao tác có khả năng này không và tài khoản đích có cao hơn không, không chỉ nhìn menu hay tên vai trò
- [ ] Tính năng mới của trình cắm đăng ký khả năng, thay vì để quản trị viên trang tự cấu hình
- [ ] Truy cập trái phép vào tài nguyên riêng tư trả về 404, không phải 403
