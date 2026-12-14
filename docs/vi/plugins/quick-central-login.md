<h1>Quick Central Login: bên thứ nhất miễn xác nhận</h1>

Yêu cầu cấp quyền từ ứng dụng bên thứ nhất (`developer_id = 1`) phát code trực tiếp, không hiện trang xác nhận; địa chỉ callback có kèm dấu `spicallogin`, bên tích hợp dựa vào đó để hiện thông báo "đăng nhập nhanh thành công".

**Không được phân phối kèm gói phát hành**, cần thì tự clone. Bản chất plugin này là phần triển khai của "hệ thống đăng nhập trung tâm" của CaelLabID, cài lên site khác không có ý nghĩa.

## Cài đặt

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Yêu cầu phần lõi **≥ 1.10.2** (`oauth.authorize.quick` có từ 1.3.2; `oauth.authorize.quick.settings` mà plugin dùng từ 1.1.0 có từ 1.10.2).

## Nó làm gì

1. Gắn vào `oauth.authorize.quick`: xác định yêu cầu này có phải từ ứng dụng bên thứ nhất + người dùng có tắt đăng nhập nhanh hay không.
1. Nếu có, trả về một chuỗi dấu hiệu, phần lõi bỏ qua việc tích từng quyền:
  - Ứng dụng **đã được cấp quyền**: phát code trực tiếp, callback kèm `spicallogin=<dấu hiệu>`;
  - **Chưa được cấp quyền**: hiện trang trung gian (hiệu ứng dấu tick + tự động gửi), người dùng xem xong quay về ngay, callback **không kèm** `spicallogin`.
1. Gắn vào `oauth.authorize.quick.settings`: báo cho trang trung gian biết lối vào "tắt đăng nhập nhanh" là `/special/quick-login`.
1. Đưa cho người dùng một trang bật/tắt tại `/special/quick-login`.

Tùy chọn của người dùng được lưu trong bảng riêng của plugin `quick_login_prefs`, **không có bản ghi = đang bật** (bật mặc định).

## Người dùng thấy gì

- Đang bật, ứng dụng đã được cấp quyền: bấm đăng nhập từ ứng dụng bên thứ nhất, quay về ngay, trang không nhấp nháy.
- Đang bật, dùng lần đầu: thấy trang trung gian có dấu tick trước, sau 1,2 giây tự động quay về ứng dụng.
- Đã tắt: hiện trang xác nhận bình thường.
- Người dùng đổi được tại `/special/quick-login`, trang trung gian cũng có lối vào.

## Bên tích hợp cần làm gì

Thấy `spicallogin` trong callback thì hiện thông báo "đăng nhập nhanh thành công" — vì trên đường này **trang cấp quyền có thể chưa từng được hiển thị**, người dùng quay về mà không hề hay biết, không thông báo sẽ tưởng chưa có hiệu lực.

```php
$quick = isset($_GET['spicallogin']);
```

**Chỉ kiểm tra tham số có tồn tại hay không, tuyệt đối không so sánh giá trị**: giá trị là một dấu hiệu sản phẩm (`caellab-launch-plan-sister-project-quick-login`), sẽ thay đổi và khác nhau giữa các instance.

## Cạm bẫy

- **`developer_id = 1` là cách xác định bên thứ nhất cứng (hardcode)**. Nếu ứng dụng của chính site không phải id 1, phải sửa `developer_id` trong bảng điều khiển trước, nếu không sẽ luôn chạy quy trình xác nhận.
- **Phần lõi đã bỏ tính năng đăng nhập nhanh tích hợp sẵn** (từ 1.3.2). Phần lõi bản cũ có sẵn khả năng này, đừng bật plugin và nó cùng lúc.
- **Hiện trang xác nhận là mặc định an toàn**. Đừng cài plugin này lên mọi site chỉ để luồng "mượt mà" — tiền đề của nó là "ứng dụng này thuộc về chính site".
- **Sau khi người dùng tắt đi** sẽ có một dòng `0` trong `quick_login_prefs`, xóa dòng đó tương đương với bật lại.

## Danh sách kiểm tra

- [ ] Phần lõi ≥ 1.3.2
- [ ] `developer_id` của ứng dụng bên thứ nhất là 1
- [ ] `/special/quick-login` mở được, nút bật/tắt lưu được
- [ ] Đăng nhập từ ứng dụng bên thứ nhất: không hiện trang xác nhận, callback kèm `spicallogin`
- [ ] Sau khi tắt sẽ hiện trang xác nhận
