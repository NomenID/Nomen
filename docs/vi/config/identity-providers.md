# config/identity-providers.php

> Trang này được tạo bởi `code-scripts/docgen.php`; sau khi sửa mã, chỉ cần tạo lại là được — sửa tay sẽ bị ghi đè.
>
> Nguồn: `config/identity-providers.php`

Các cấu hình mặc định (preset) cho đăng nhập bên thứ ba. Tại phần「Phương thức đăng nhập」trong trang quản trị, từng trường có thể được ghi đè riêng; bảng này chỉ là giá trị khởi tạo khi tạo nhà cung cấp (provider) mới. Tên trường tương ứng với các khóa JSON mà userinfo của từng dịch vụ trả về.

Tổng cộng 56 mục.

## github

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | Địa chỉ biểu tượng trên nút; nếu để trống sẽ dùng chữ cái đầu tiên |
| `github.name` | — | GitHub | Tên hiển thị |
| `github.type` | — | oauth2 | Loại giao thức; hiện chỉ có `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | Địa chỉ trang cấp quyền (authorization), nơi trình duyệt chuyển hướng đến |
| `github.token_url` | — | https://github.com/login/oauth/access_token | Địa chỉ đổi token |
| `github.userinfo_url` | — | https://api.github.com/user | Địa chỉ lấy thông tin người dùng |
| `github.emails_url` | — | https://api.github.com/user/emails | Địa chỉ lấy danh sách email; nếu để trống sẽ không truy vấn |
| `github.scopes` | — | read:user user:email | Các scope được yêu cầu, phân tách bằng khoảng trắng |
| `github.subject_field` | — | id | Trường trong thông tin người dùng dùng làm ID duy nhất |
| `github.email_field` | — | email | Trường email |
| `github.name_field` | — | name | Trường biệt danh |
| `github.avatar_field` | — | avatar_url | Trường ảnh đại diện |
| `github.email_verified_field` | — | '' | Trường「email đã được xác minh hay chưa」; nếu để trống nghĩa là tin tưởng email do dịch vụ trả về |
| `github.token_auth` | — | post | Đặt thông tin xác thực (credentials) ở đâu khi đổi token: `post` đặt trong biểu mẫu, `basic` đặt trong header Authorization |

## google

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | Địa chỉ biểu tượng trên nút; nếu để trống sẽ dùng chữ cái đầu tiên |
| `google.name` | — | Google | Tên hiển thị |
| `google.type` | — | oidc | Loại giao thức; hiện chỉ có `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | Địa chỉ trang cấp quyền (authorization), nơi trình duyệt chuyển hướng đến |
| `google.token_url` | — | https://oauth2.googleapis.com/token | Địa chỉ đổi token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | Địa chỉ lấy thông tin người dùng |
| `google.emails_url` | — | '' | Địa chỉ lấy danh sách email; nếu để trống sẽ không truy vấn |
| `google.scopes` | — | openid profile email | Các scope được yêu cầu, phân tách bằng khoảng trắng |
| `google.subject_field` | — | sub | Trường trong thông tin người dùng dùng làm ID duy nhất |
| `google.email_field` | — | email | Trường email |
| `google.name_field` | — | name | Trường biệt danh |
| `google.avatar_field` | — | picture | Trường ảnh đại diện |
| `google.email_verified_field` | — | email_verified | Trường「email đã được xác minh hay chưa」; nếu để trống nghĩa là tin tưởng email do dịch vụ trả về |
| `google.token_auth` | — | post | Đặt thông tin xác thực (credentials) ở đâu khi đổi token: `post` đặt trong biểu mẫu, `basic` đặt trong header Authorization |

## microsoft

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | Địa chỉ biểu tượng trên nút; nếu để trống sẽ dùng chữ cái đầu tiên |
| `microsoft.name` | — | Microsoft | Tên hiển thị |
| `microsoft.type` | — | oidc | Loại giao thức; hiện chỉ có `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | Địa chỉ trang cấp quyền (authorization), nơi trình duyệt chuyển hướng đến |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | Địa chỉ đổi token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | Địa chỉ lấy thông tin người dùng |
| `microsoft.emails_url` | — | '' | Địa chỉ lấy danh sách email; nếu để trống sẽ không truy vấn |
| `microsoft.scopes` | — | openid profile email | Các scope được yêu cầu, phân tách bằng khoảng trắng |
| `microsoft.subject_field` | — | sub | Trường trong thông tin người dùng dùng làm ID duy nhất |
| `microsoft.email_field` | — | email | Trường email |
| `microsoft.name_field` | — | name | Trường biệt danh |
| `microsoft.avatar_field` | — | picture | Trường ảnh đại diện |
| `microsoft.email_verified_field` | — | '' | Trường「email đã được xác minh hay chưa」; nếu để trống nghĩa là tin tưởng email do dịch vụ trả về |
| `microsoft.token_auth` | — | post | Đặt thông tin xác thực (credentials) ở đâu khi đổi token: `post` đặt trong biểu mẫu, `basic` đặt trong header Authorization |

## caellabid

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | Địa chỉ biểu tượng trên nút; nếu để trống sẽ dùng chữ cái đầu tiên |
| `caellabid.name` | — | CaelLabID | Tên hiển thị |
| `caellabid.type` | — | oidc | Loại giao thức; hiện chỉ có `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | Địa chỉ trang cấp quyền (authorization), nơi trình duyệt chuyển hướng đến |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | Địa chỉ đổi token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | Địa chỉ lấy thông tin người dùng |
| `caellabid.emails_url` | — | '' | Địa chỉ lấy danh sách email; nếu để trống sẽ không truy vấn |
| `caellabid.scopes` | — | openid profile | Các scope được yêu cầu, phân tách bằng khoảng trắng |
| `caellabid.subject_field` | — | sub | Trường trong thông tin người dùng dùng làm ID duy nhất |
| `caellabid.email_field` | — | email | Trường email |
| `caellabid.name_field` | — | display_name | Trường biệt danh |
| `caellabid.avatar_field` | — | avatar | Trường ảnh đại diện |
| `caellabid.email_verified_field` | — | '' | Trường「email đã được xác minh hay chưa」; nếu để trống nghĩa là tin tưởng email do dịch vụ trả về |
| `caellabid.token_auth` | — | post | Đặt thông tin xác thực (credentials) ở đâu khi đổi token: `post` đặt trong biểu mẫu, `basic` đặt trong header Authorization |
