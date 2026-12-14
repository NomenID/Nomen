<h1>nomen-2026 (skin mặc định)</h1>

Nền bầu trời đầy sao + trang xác thực dạng thẻ. Đây là skin mặc định; các trang mới cài đặt sẽ có ngay skin này.

## Mục lục

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Đặc điểm

- **Nền bầu trời đầy sao**: `require Skins::template('_site_sky')` nạp partial của phần lõi và trải nó ở lớp dưới cùng của trang. Không muốn thì ghi đè `_site_sky` bằng một file rỗng — đây cũng là ví dụ về việc “skin có thể ghi đè các partial dùng chung”.
- **Sáng / tối**: `data-theme` nằm trên `<html>`, còn `style.css` chứa hai bộ biến. Có script nội tuyến ở màn hình đầu để chống nhấp nháy.
- **Trang xác thực dạng thẻ**: đăng nhập, đăng ký và xác minh hai yếu tố đều là các thẻ căn giữa; kiểu dáng lấy từ CSS của phần lõi, skin chỉ lo bố cục.
- **Ngăn kéo trên di động**: partial `_mobile_menu`, có huy hiệu thông báo sau khi đăng nhập.

## Người dùng sẽ thấy gì

- Trang chủ: tiêu đề + phụ đề + hai nút + các khối nội dung (các khối đến từ hook `homepage.sections`).
- Đầu trang: logo, điều hướng (`Nav::items()`), bộ chọn ngôn ngữ (khi được phép chuyển đổi), chuyển giao diện và biểu tượng thông báo.
- Chân trang: dòng bản quyền (hỗ trợ dạng `[văn bản](liên kết)`), liên kết chính sách và `Powered by Nomen`.

## Gợi ý tùy chỉnh

| Muốn đổi gì | Đổi ở đâu |
| --- | --- |
| Màu sắc | Ghi đè biến CSS ở cả hai chỗ `:root` và `[data-theme="light"]` |
| Văn bản / nút trang chủ | Mục “Trang chủ” trong bảng quản trị, không cần đụng đến skin |
| Bỏ nền bầu trời đầy sao | Ghi đè template `_site_sky` |
| Chân trang | Sao chép `config/footer.example.php` thành `config/footer.php` |
| Mục điều hướng ở đầu trang | Hook `nav.items`; đừng sửa bố cục |

## Cạm bẫy

- **Đừng nhầm `landing.php` với `home.php`**: cái trước là template trang đích của riêng skin này, cái sau là trang chủ mặc định của phần lõi. Khi bảng quản trị chuyển trang chủ sang “chế độ mặc định”, nó dùng `home.php`.
- **Đừng thêm phần đầu PHP vào `app.php` / `admin-app.php`**: các thành phần Vue tự vẽ điều hướng; thêm vào sẽ chồng thành hai lớp.
- **Sửa CSS xong nhớ đổi `?v=`**: số phiên bản của `style.css` được viết cứng trong bố cục; đổi file mà không đổi phiên bản thì trình duyệt và CDN vẫn lấy bản cũ.

## Mã nguồn

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026) (Apache-2.0)
