# config/assets.php

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `config/assets.php`

Tiền tố URL cho tài nguyên tải lên (ảnh đại diện, biểu tượng ứng dụng, biểu tượng đăng nhập, tệp đính kèm khôi phục tài khoản). Mặc định trả về đường dẫn tương đối của trang /assets/...; khi cấu hình tên miền ngoài, chỉ các liên kết do Nomen xuất ra thay đổi — tệp vẫn nằm trong public/assets/ trên trang này và chủ trang phải tự đồng bộ hoặc proxy tới tên miền đó. Các loại trong `buckets` lưu tệp tải lên mới vào thư mục con băm hai ký tự (hiện là avatars); tệp hiện có giữ nguyên vị trí.

Tổng cộng 3 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `base_url` | — | '' | URL gốc cho mọi loại tải lên, giữ đường dẫn /assets/<type>/. Ví dụ: https://static.example.com -> https://static.example.com/assets/avatars/a.png Trống = URL tương đối trên trang này. |
| `types` | — | mảng rỗng | Tiền tố URL theo từng loại; thay thế /assets/<type>/ cho loại đó. Ví dụ: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Loại tệp tải lên được lưu trong thư mục con băm hai ký tự (hiện hỗ trợ avatars). Ví dụ: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Trống = thư mục /assets/<type>/ phẳng; không di chuyển tệp hiện có. |
