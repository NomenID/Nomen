<h1>Tài nguyên tĩnh</h1>

CSS/JS của giao diện nằm trong thư mục `assets/` riêng của nó, được phân phát qua route `/skin-assets/<slug>/` của lõi kèm mã băm nội dung và bộ nhớ đệm 7 ngày. Đừng copy tệp vào `public/assets/skins/` nữa.

CSS của lõi nằm trong `public/css/`, dùng chung cho mọi giao diện. **Giao diện đừng sửa tệp của lõi** — nâng cấp sẽ ghi đè mất.

## Đưa vào tệp

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

Trong bố cục, dùng `Skins::assetUrl()` để sinh địa chỉ:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` là 8 ký tự đầu của md5 nội dung tệp; sửa tệp là tự đổi, không cần viết tay. Tài nguyên chỉ được phân phát khi giao diện đã cài đặt (`skins/<slug>/skin.json` tồn tại); path traversal và phần mở rộng ngoài danh sách trắng đều bị từ chối. Tính năng này cần Nomen 1.14.3+.

Vài chục dòng tinh chỉnh cũng có thể nhúng thẳng vào bố cục, nhưng không cache được và mỗi lần sửa là cả trang nặng thêm; giao diện chính thức hãy dùng `assets/` như trên.

## Biến CSS

Muốn đổi bảng màu, giao diện chỉ cần ghi đè các biến này, đừng sửa màu trong selector. Lõi định nghĩa sẵn một bộ trong `public/css/style.css` (tối là mặc định, sáng nằm dưới `[data-theme="light"]`); giao diện chỉ cần ghi đè `:root` và `[data-theme="light"]` là đủ:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

Chế độ sáng viết `[data-theme="light"] { --color-bg: #ffffff; ... }` — **phải có đủ cả hai bộ**, nếu không khi người dùng đổi chế độ sẽ thấy nửa số màu không theo kịp.

Cách dùng trong thành phần:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Thêm giá trị dự phòng `var(--color-bg-secondary, #161b22)` cho chắc: nếu giao diện quên định nghĩa, màu sẽ không thành trong suốt.

## Tối / Sáng

- Chỉ viết một bộ màu = chỉ hỗ trợ một chế độ. Hoặc viết đủ cả hai bộ, hoặc đưa hết qua biến.
- Giá trị cuối của chế độ do bố cục ghi vào `<html data-theme>`: không có tùy chọn của người dùng thì theo hệ thống, người dùng cũng có thể cố định sáng / tối. CSS của thành phần chỉ nhận `[data-theme="light"]`; đừng tự lắng nghe `prefers-color-scheme`, nếu không sẽ xung đột với tùy chọn cục bộ của trang.
- Chống chớp màn hình lúc mở trang: trong bố cục, đặt `data-theme` bằng script nhúng trước CSS (phần này đã có sẵn trong khung).

## RTL

Tiếng Ả Rập, tiếng Do Thái, tiếng Ba Tư cần được phản chiếu. Lõi có `public/css/rtl.css`, tải khi ngôn ngữ RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Trong CSS riêng của giao diện đừng viết thuộc tính định hướng như `margin-left` / `padding-right`; dùng `margin-inline-start`, `padding-inline-end`, `text-align: start`. Viết thuộc tính định hướng thì phải phản chiếu lại trong `rtl.css`, rất dễ sót.

`<html dir="...">` do bố cục xuất ra (`I18n::dir()`), đừng ghi cứng thành `ltr`.

## Phông chữ

`--font` đã kèm phông dự phòng cho tiếng Trung (`Noto Sans SC`). Muốn đổi phông:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Tệp phông kèm theo đặt trong `assets/fonts/`, trong CSS dùng đường dẫn tương đối `url("fonts/foo.woff2")` — CSS được phát ra từ `/skin-assets/<slug>/skin.css` nên đường dẫn tương đối rơi vào `assets/` riêng của giao diện. Ưu tiên `.woff2`, dự phòng `.woff`. **Đừng trỏ đến CDN phông bên ngoài** — một số khu vực tải không ra, trang sẽ chớp một cái.

## Hình ảnh

- Biểu tượng giao diện dùng ưu tiên SVG, đặt trong `assets/`.
- Trong CSS dùng đường dẫn tương đối `url("images/foo.svg")`, hoặc sinh địa chỉ tuyệt đối trong PHP bằng `Skins::assetUrl($self, 'images/foo.svg')`.
- Ảnh trang trí thêm `alt=""`, ảnh có thông tin thì viết rõ `alt`.

## Danh sách kiểm tra

- [ ] Tài nguyên được sinh bằng `Skins::assetUrl()`, không có đường dẫn `/assets/skins/` viết tay
- [ ] Đã xem qua ở chế độ sáng (không chỉ test chế độ tối)
- [ ] Đã xem qua ở ngôn ngữ RTL
- [ ] Đã mở trên điện thoại, không có thanh cuộn ngang
- [ ] Không sửa tệp nào trong `public/css/`
