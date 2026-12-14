<h1>Skin</h1>

Skin quyết định giao diện của trang; nó không đụng đến routing hay dữ liệu. Một skin là thư mục `skins/<slug>/` cộng một tệp `skin.json`.

## Bật và chọn

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: thứ khách chưa đăng nhập nhìn thấy; biến môi trường `DEFAULT_SKIN` được ưu tiên.
- `enabled`: những skin người dùng có thể chọn trong trang cài đặt. Bỏ trống toàn bộ khóa nghĩa là không giới hạn.
- Khi `default` trỏ đến skin không tồn tại, nó tự động rơi xuống skin dùng được đầu tiên trong danh sách.
- Lựa chọn của người dùng thắng: cài đặt tài khoản → cookie `nomen_skin` → mặc định của trang.

## Cả ba layout phải tồn tại

| Layout | Dùng cho |
| --- | --- |
| `default` | Mọi trang được render trực tiếp |
| `app` | Khu vực ứng dụng sau đăng nhập (vỏ Vue) |
| `admin-app` | Khu vực quản trị (vỏ Vue) |

**Lõi không có layout dự phòng**: layout thiếu chỉ rơi xuống layout cùng tên của skin mặc định; nếu chính skin này là skin mặc định thì trang đó trả về 500 ngay.

## Skin chính thức

| Skin | Định vị | Cài đặt |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Mặc định: nền bầu trời đầy sao, trang xác thực dạng thẻ | Kèm theo gói |
| [nomen-ssr](skins/nomen-ssr.nomen) | Nhẹ: không có bản đồ sao, ưu tiên chữ, cột hẹp | Cài thủ công |

Từ 2026-11-25, `nomen-ssr` không còn được phân phối kèm gói phát hành; nếu cần hãy tự clone vào `skins/nomen-ssr/`.

Cả hai đều dùng `public/css/style.css` của lõi; skin không mang stylesheet riêng — đổi màu qua biến CSS.

## Tự viết

Bắt đầu từ bộ khung: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Chủ đề | Tài liệu |
| --- | --- |
| Thư mục, cài đặt, thay đổi đầu tiên | [Viết một skin](skin-dev/index.nomen) |
| Trách nhiệm của layout và các lệnh gọi bắt buộc | [Layout](skin-dev/layouts.nomen) |
| Thứ tự tìm kiếm khi ghi đè template | [Ghi đè template](skin-dev/templates.nomen) |
| Biến CSS, sáng/tối, RTL, `?v=` | [Tài nguyên tĩnh](skin-dev/assets.nomen) |
| Quy tắc phát hành và bật | [Phát hành skin](skin-dev/release.nomen) |
