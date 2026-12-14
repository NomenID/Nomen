# config/recovery.php

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `config/recovery.php`

Tổng cộng 3 mục.

## Mục cấu hình

| Khóa | Biến môi trường | Mặc định | Mô tả |
|---|---|---|---|
| `require_reset` | — | true | Yêu cầu đổi mật khẩu, hoặc một email mới thêm và đã xác minh, sau khi khôi phục. false sẽ tắt yêu cầu này. |
| `extra_methods` | — | off | Yêu cầu về các phương thức đăng nhập bổ sung; xem ở trên. |
| `min_methods` | — | 3 | Số lượng tối thiểu các phương thức đăng nhập trong require (mật khẩu / email / mã khôi phục / ứng dụng xác thực). |
