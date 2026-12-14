<h1>Phát hành giao diện</h1>

Giao diện là một dự án độc lập: kho riêng, số phiên bản riêng, giấy phép riêng, không liên quan đến nhịp phát hành của lõi.

## Số phiên bản

`major.minor.patch`, ghi vào trường `version` trong `skin.json`:

| Vị trí | Khi nào tăng |
| --- | --- |
| `patch` | Đổi màu sắc, sửa bố cục, đổi nội dung chữ |
| `minor` | Thêm thứ mới: ghi đè template mới, mục cấu hình mới, partial mới |
| `major` | Cấu trúc bố cục thay đổi, hoặc một bố cục mà lõi cũ hỗ trợ không còn được hỗ trợ |

## Bản kê khai

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` chứa **câu tiếng Anh gốc**; khi hiển thị nó đi qua `t()`, còn bản dịch nằm trong `i18n/<ngôn ngữ>.json`.
- `license` là mã định danh SPDX, phải khớp với toàn bộ nội dung `LICENSE` trong thư mục.
- `slug` chỉ là tên thư mục; không cần viết vào bản kê khai.

## Quy tắc bật

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` là giao diện mặc định của trang; biến môi trường `DEFAULT_SKIN` được ưu tiên.
- `enabled` là danh sách giao diện được phép dùng; trang cài đặt của người dùng chỉ liệt kê các giao diện này. Không viết cả khóa nghĩa là không giới hạn.
- Khi **`default` trỏ đến một giao diện không tồn tại, nó tự động rơi xuống giao diện dùng được đầu tiên trong danh sách**, nên trang không bị trắng màn hình.
- Lựa chọn của chính người dùng được ưu tiên: cài đặt tài khoản → cookie → mặc định của trang. Vì vậy khi quản trị viên đổi giao diện mặc định, người dùng cũ vẫn thấy giao diện họ đã chọn.

## Cài đặt

Tải zip từ Release, giải nén vào `skins/` của trang, xác nhận `skins/example/skin.json` tồn tại; rồi ghi `example` vào `enabled`.

CSS / JS nằm trong `assets/` riêng của giao diện; lõi sẽ phục vụ chúng từ `/skin-assets/example/`, không cần sao chép vào `public/`. Trong bố cục, dùng `Skins::assetUrl($self, 'file.css')` để tạo địa chỉ.

## Trước khi phát hành

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Sau đó bấm qua danh sách kiểm tra này bằng tay:

- [ ] Trang chủ (mỗi chế độ trong ba chế độ một lần)
- [ ] `/login` `/register` (biểu mẫu gửi được)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` sau khi đăng nhập (bố cục `app`)
- [ ] `/admin` (bố cục `admin-app`)
- [ ] Xem chế độ sáng và chế độ tối mỗi chế độ một lần
- [ ] Xem RTL một lần bằng tiếng Ả Rập
- [ ] Xem một lần ở bề rộng màn hình điện thoại

## Commit và phát hành

```bash
git tag v1.0.0
git push origin main --tags
```

Viết ghi chú Release theo **những thay đổi nhìn thấy được** ("trang đăng nhập đổi thành hai cột, xếp chồng trên màn hình hẹp"), đừng viết tiêu đề commit. Giao diện không cần trang tải xuống riêng; `git clone` chính là cách cài đặt.

## Đi kèm với gói lõi

Trong các giao diện chính thức, hiện chỉ có `nomen-2026` đi kèm với gói phát hành (`nomen-ssr` chuyển sang cài đặt thủ công từ 2026-11-25). Giao diện của bên thứ ba muốn vào gói thì phải sửa `$bundledSkins` trong `code-scripts/build-dist.php` của lõi, và chấp nhận rằng "mọi trang mới sẽ mang theo nó". Nhìn chung không nên — giao diện là lựa chọn về hình thức; để chủ trang tự clone thì phù hợp hơn.

## Kiểm tra lại sau khi nâng cấp lõi

Khi lõi thêm biến bố cục, hook hoặc template mới, giao diện có thể phải thay đổi theo. Sau khi nâng cấp, chạy lại danh sách kiểm tra bằng tay ở trên, tập trung vào:

- Các thẻ meta ở đầu trang còn hay không (hook `layout.head` có bị sửa không)
- Trang plugin còn hiển thị bình thường không (chuỗi tìm template của plugin có đổi không)
- Khu vực quản trị còn vào được không (đường dẫn tài nguyên trong bố cục `admin-app`)

**Giao diện hỏng thường trông rất đáng sợ** (cả trang báo 500 hoặc mất sạch style), nên giao diện chính thức phải được kiểm thử cùng với lần nâng cấp lõi.
