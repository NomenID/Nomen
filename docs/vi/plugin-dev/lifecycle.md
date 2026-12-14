<h1>Bật, tắt, gỡ cài đặt, nâng cấp</h1>

Đặt thư mục plugin vào `plugins/` chỉ có nghĩa là "đã cài". Khi nào chạy logic cài đặt và khi nào dọn cấu hình do bốn lệnh dưới đây quyết định:

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` sẽ sửa mảng `enabled` trong `config/plugins.php` và trước khi sửa sẽ để lại một bản `config/plugins.php.bak`. Phần chú thích và các cấu hình khác trong tệp được giữ nguyên. Sửa tệp đó bằng tay cũng bật được plugin, nhưng sẽ bỏ qua migration và callback vòng đời.

## enable làm gì

1. Kiểm tra `requires`: phiên bản Nomen, phần mở rộng PHP và các phụ thuộc trong `requires.plugins` phải đã được bật.
1. Chạy `plugins/<slug>/database/migrations/*.sql`.
1. Lần đầu bật sẽ gọi `lifecycle.install` trong manifest, rồi gọi `lifecycle.enable`.
1. Ghi slug vào `config/plugins.php`.
1. Ghi lại phiên bản đã cài và thời gian trong `config/plugins/state.json`.

Bất kỳ bước nào thất bại đều dừng lại và `enabled` sẽ không được ghi vào. Nếu migration thất bại, lỗi SQL sẽ được in nguyên văn; hãy sửa SQL trước rồi thử lại.

## disable làm gì

Gọi `lifecycle.disable`, rồi gỡ slug khỏi `enabled`. **Dữ liệu và cài đặt đều được giữ lại**; `enable` lại sẽ không chạy lại `install` (số phiên bản vẫn còn trong `state.json`).

## uninstall làm gì

Phải `disable` trước, nếu không sẽ từ chối thực thi. Gọi `lifecycle.uninstall($purge)`. Lệnh này **không xóa thư mục plugin**; thư mục mã do chính bạn xóa (hoặc được dọn trong quy trình triển khai/đóng gói):

- Mặc định chỉ xóa mã plugin; `config/plugins/<slug>.json` và `<slug>.settings.json` đều được giữ lại.
- Chỉ khi thêm `--purge` thì hai tệp cấu hình của trang này mới bị xóa và bản ghi bị gỡ khỏi `state.json`.
- **Bảng dữ liệu không bao giờ bị xóa tự động.** Một lần thực thi nhầm không nên cuốn đi vài năm dữ liệu; muốn dọn bảng hãy tự viết SQL.

## upgrade làm gì

So sánh từng phiên bản ghi trong `state.json` với `version` trong `plugin.json`:

1. Chỉ xử lý khi phiên bản cao hơn; hạ cấp và cùng phiên bản sẽ bị bỏ qua.
1. Chạy các migration mới thêm.
1. Gọi `lifecycle.upgrade($from, $to)`.
1. Cập nhật `state.json` và kích hoạt `plugin.upgraded`.

Không kèm slug sẽ nâng cấp toàn bộ plugin đã bật. Cập nhật tự động của lõi cũng chạy luôn migration của plugin, nhưng không gọi callback `lifecycle.upgrade`; khi plugin cần chuyển dữ liệu giữa các phiên bản của chính nó, sau khi cập nhật hãy chạy thêm một lệnh `php bin/nomen plugins upgrade`.

## Tệp trạng thái

`config/plugins/state.json`:

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Tệp này đi theo trang, không nằm trong thư mục plugin; plugin bị ghi đè hay cài lại cũng không mất. Xóa tệp này đồng nghĩa với "quên đã cài gì"; lần `enable` sau sẽ chạy lại `install`.

## Hook vòng đời

Các thao tác như bật/tắt cũng là sự kiện với bên ngoài; plugin khác có thể làm theo:

| Hook | Thời điểm | Tham số |
| --- | --- | --- |
| `plugin.installed` | Sau lần bật đầu tiên và sau callback `install` | `slug, manifest` |
| `plugin.enabled` | Bật xong, `enabled` đã ghi lại | `slug, manifest, firstTime` |
| `plugin.disabled` | Tắt xong | `slug, manifest` |
| `plugin.uninstalled` | Sau khi gỡ cài đặt | `slug, purge` |
| `plugin.upgraded` | Nâng cấp phiên bản xong | `slug, from, to, manifest` |

Lưu ý khi viết callback: các hook này chỉ được kích hoạt trong dòng lệnh (hoặc các thao tác nền sẽ kết nối sau); đừng giả định có người dùng đã đăng nhập.

## Khôi phục

- Bật làm hỏng: chạy `php bin/nomen plugins disable <slug>`, hoặc ghi đè `plugins.php.bak` trở lại.
- Migration làm hỏng: tệp migration đã được ghi vào bảng `plugin_migrations`, sửa SQL sẽ không chạy lại; trước tiên hãy tự khôi phục cấu trúc bảng, rồi xóa dòng tương ứng trong `plugin_migrations` và `enable` lại.
- Nâng cấp làm hỏng: đổi lại thư mục plugin phiên bản cũ, sửa `installed_version` trong `state.json` về số phiên bản cũ, rồi chạy lại `plugins upgrade` (nếu bản cũ không có migration tương ứng sẽ bỏ qua luôn).
