# config/email-policy.php

> Trang này do `code-scripts/docgen.php` tạo; sau khi đổi mã, chỉ cần tạo lại — chỉnh tay sẽ bị ghi đè.
>
> Nguồn: `config/email-policy.php`

Danh sách đen tên miền email. Đăng ký và đổi email bị chặn ở đây; mọi yêu cầu bị chặn đều nhận cùng một câu trả lời, không phân biệt lý do theo tên miền — phân biệt khác nào nói với đối phương rằng họ chỉ còn thiếu một tên miền nữa.

Tổng cộng 11 mục.

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## Khác

| Khóa | Biến môi trường | Giá trị mặc định | Mô tả |
|---|---|---|---|
| `blocked_domains` | — | mảng trống | Add extra blocked domains here; the message stays the same. |
