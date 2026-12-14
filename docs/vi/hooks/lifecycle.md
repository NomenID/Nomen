# Hook: Yêu cầu và định tuyến

> Trang này được tạo bởi `code-scripts/docgen.php`; hãy tạo lại sau khi thay đổi mã — các chỉnh sửa thủ công sẽ bị ghi đè.
>
> Nguồn: `docs-internal/docmeta/hooks.json` và các điểm gọi `Hooks::filter` / `Hooks::emit` trong mã

## Hook trong nhóm này

| Hook | Loại | Tham số | Thời điểm |
|---|---|---|---|
| `request.before` | run | method, path | trước khi khớp tuyến đường (đường dẫn cơ sở đã được bỏ, các mẫu `?page=` cũng đã được chuẩn hóa); trả về `false` nghĩa là plugin đã tự xuất phản hồi và việc khớp dừng lại. Phù hợp cho trang bảo trì, chặn IP, chuyển hướng toàn trang |
| `route.not_found` | run | method, path | trước 404 thống nhất khi không có tuyến đường nào khớp; trả về `false` nghĩa là plugin đã xử lý nó (liên kết tĩnh tùy chỉnh, chuyển hướng địa chỉ cũ, v.v.) |

## Điểm gọi

### request.before

- Loại: run
- Tham số: method, path
- Thời điểm: trước khi khớp tuyến đường (đường dẫn cơ sở đã được bỏ, các mẫu `?page=` cũng đã được chuẩn hóa); trả về `false` nghĩa là plugin đã tự xuất phản hồi và việc khớp dừng lại. Phù hợp cho trang bảo trì, chặn IP, chuyển hướng toàn trang
- Điểm gọi:
  - `src/Router.php` (run)

### route.not_found

- Loại: run
- Tham số: method, path
- Thời điểm: trước 404 thống nhất khi không có tuyến đường nào khớp; trả về `false` nghĩa là plugin đã xử lý nó (liên kết tĩnh tùy chỉnh, chuyển hướng địa chỉ cũ, v.v.)
- Điểm gọi:
  - `src/Router.php` (run)
