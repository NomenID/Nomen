<h1>Site Notice: thanh thông báo trang đăng nhập</h1>

Treo một dòng thông báo dưới phần đầu của trang đăng nhập và trang đăng ký. Trang demo chính thức dùng nó để nói rằng «tài khoản của trang này chỉ thuộc về trang này, không phải CaelLabID».

**Không được phân phối kèm gói phát hành**. Văn bản viết trong mã và dành cho trang demo; trang khác dùng thì đổi văn bản hoặc tự viết một cái.

## Cài đặt

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Yêu cầu lõi **≥ 1.5.0**.

## Nó làm gì

Gắn vào `auth.notice`: xuất một đoạn HTML dưới phần đầu của trang đăng nhập / đăng ký. Nếu đã có người viết nội dung thì không ghi đè (trả về giá trị gốc).

Nó cũng đăng ký hook `homepage.notice`, nhưng **hiện lõi không gửi sự kiện này**, tức là đang ngủ — thông báo trang chủ đi theo đường khác (mục cài đặt «Trang chủ» trong khu vực quản trị), đừng mong plugin này hiển thị gì ở trang chủ.

## Đổi văn bản

Văn bản nằm trong `src/Plugin.php`, là một khóa `t()`:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Đổi nó phải đổi luôn 25 mục trong `i18n/` (khóa chính là câu tiếng Anh đó). Sau khi đổi, chạy:

```bash
php docs-internal/i18n/extract.php --check
```

## Kiểu dáng

`assets/notice.css`, lấy màu từ biến của trang, theo cả chế độ sáng và tối. Muốn đổi giao diện thì sửa tệp này; muốn mỗi trang khác nhau thì class truyền vào là `site-notice` và `site-notice--plain`.

## Cạm bẫy

- **Đừng dùng nó làm hệ thống thông báo thật**. Nó chỉ xuất hiện ở trang đăng nhập / đăng ký, không có nút «đóng» và không theo dõi «đã đọc». Cần thông báo thì tự viết hook `auth.notice`, hoặc dùng mục cài đặt trang chủ trong khu vực quản trị.
- **Tắt plugin là thông báo biến mất ngay**, không cần xóa bộ đệm.
- **Tên miền trong văn bản** (`id.caellab.com`) được viết cứng; trang đổi tên miền phải sửa.

## Dùng làm mẫu

Muốn viết plugin thông báo của riêng mình: plugin này là ví dụ hoàn chỉnh nhỏ nhất — một hook + một CSS + 25 mục, không route, không bảng. Sao chép rồi đổi văn bản còn nhanh hơn bắt đầu từ khung sườn.
