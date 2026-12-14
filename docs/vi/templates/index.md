# Tham chiếu mẫu

Các mẫu cốt lõi nằm trong `templates/`; skin có thể ghi đè các tệp cùng tên (`skins/<slug>/templates/`). Cột biến chỉ đếm các điểm gọi `Response::view('<mẫu>', [...])` trong **mã cốt lõi**: khi plugin gọi cùng một mẫu, nó truyền các biến của riêng mình, không được đếm. Nếu thiếu một khóa trong danh sách, trang sẽ hiển thị nó là undefined.

| Nhóm | Mẫu |
|---|---|
| Đăng nhập và đăng ký | [login](auth.md) |
| Đăng nhập và đăng ký | [register](auth.md) |
| Đăng nhập và đăng ký | [register-verify](auth.md) |
| Đăng nhập và đăng ký | [activate](auth.md) |
| Đăng nhập và đăng ký | [2fa-verify](auth.md) |
| Đăng nhập và đăng ký | [authorize](auth.md) |
| Đăng nhập và đăng ký | [fast-pass](auth.md) |
| Khôi phục tài khoản | [recovery](recovery.md) |
| Khôi phục tài khoản | [recovery-family](recovery.md) |
| Khôi phục tài khoản | [recovery-secure](recovery.md) |
| Khôi phục tài khoản | [recovery-sent](recovery.md) |
| Vỏ trang | [app-shell](shell.md) |
| Vỏ trang | [admin-shell](shell.md) |
| Vỏ trang | [special](shell.md) |
| Trang chủ | [home](home.md) |
| Trang chủ | [home-page](home.md) |
| Trang chủ | [home-custom](home.md) |
| Phần dùng chung | [_email_list](partial.md) |
| Phần dùng chung | [_lang_picker](partial.md) |
| Phần dùng chung | [_mobile_menu](partial.md) |
| Phần dùng chung | [_site_sky](partial.md) |
