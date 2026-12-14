<h1>TOTP QR: vẽ mã QR tại chỗ</h1>

Mã QR ở trang cài đặt xác minh hai bước do plugin này vẽ **trong trình duyệt**. Không cài thì trang cài đặt chỉ hiện văn bản khóa, người dùng tự nhập tay.

Vì sao làm plugin riêng: trước đây địa chỉ `otpauth://` được ghép vào URL của dịch vụ QR bên thứ ba — tức là gửi khóa xác minh cho bên kia. Giờ khóa không rời khỏi trang.

## Cài đặt

Đi kèm gói và bật theo mặc định; **không cần cấu hình gì**, cũng không cần tạo bảng.

## Nó hoạt động thế nào

Plugin cung cấp một đối tượng toàn cục:

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

Trang cài đặt của lõi (component Vue `TotpSection`) vẽ `<svg>` khi nhận được `{size, path}`; không nhận được thì hạ cấp thành «không tải được mã QR, vui lòng nhập khóa thủ công». Vì vậy:

- Tắt plugin → chức năng hạ cấp, không lỗi.
- Plugin tải thất bại → như trên.
- Muốn đổi cách triển khai (ví dụ thư viện QR bằng WebAssembly) → chỉ cần giữ giao diện này.

Chỉ đăng ký tải ở hai trang `/settings` và `/recovery/secure`; nơi khác không tải.

## Ghi chú triển khai

Bộ mã hóa đi kèm (`assets/qr.js`): chế độ byte, mức sửa lỗi M, phiên bản 1–10, tự chọn mặt nạ. Không phụ thuộc bên ngoài, không gọi mạng, và không đọc gì ngoài `window`.

## Cạm bẫy

- **Đừng tự tải `qr.js` ở trang khác**: nó đăng ký đối tượng toàn cục; tải lặp lại vô nghĩa.
- **Đừng ghi khóa vào `console.log`**: lỗi dễ mắc nhất khi gỡ lỗi mã QR; console trình duyệt có thể bị chụp màn hình và bị plugin đọc.
- **Giao diện tối**: mã QR phải quét trên nền trắng; lõi đã xử lý màu nền; khi tự sửa kiểu dáng đừng làm nền tối.
- **Độ dài khóa quyết định phiên bản**: khóa rất dài (\>32 byte) dùng phiên bản cao hơn; `qr.js` hỗ trợ đến phiên bản 10; dài hơn không vẽ được.

## Danh sách kiểm tra

- [ ] Trong `/settings` ra được mã QR
- [ ] Quét bằng điện thoại thêm được vào ứng dụng xác thực
- [ ] Tắt plugin xong trang không lỗi (hạ cấp thành nhập tay)
- [ ] Khóa không bị in ra console từ trang
