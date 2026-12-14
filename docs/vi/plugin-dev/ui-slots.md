<h1>Slot giao diện</h1>

Các trang đăng nhập / đăng ký / xác minh hai bước của phần lõi có để sẵn vài slot trống. Tiện ích chỉ cần gắn HTML vào đó là xong, không cần sửa trang Vue của phần lõi, cũng không cần duy trì một nhánh front-end riêng.

## Các slot có sẵn

| Tên | Vị trí |
| --- | --- |
| `auth.login.before_submit` | Phía trên nút chính của trang đăng nhập (dùng chung cho ba bảng: mật khẩu / mã xác minh qua email / sinh trắc học) |
| `auth.register.before_submit` | Phía trên bước cuối cùng "Hoàn tất đăng ký" của biểu mẫu đăng ký (chỉ bước cuối cùng được hiển thị) |
| `auth.2fa.before_submit` | Phía trên nút chính của xác minh hai bước |

## Hợp đồng

Phần lõi hiển thị một container trống trên trang:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Khi mount và unmount, hệ thống phát hai sự kiện trên `document`:

| Sự kiện | `detail` | Khi nào |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Sau khi slot vào DOM |
| `nomen:slot-unmount` | `{ name, element }` | Trước khi slot bị gỡ bỏ |

Script của tiện ích được tải bằng `Plugins::script('<slug>', 'js/your-slot.js')`. Trong script:

```js
(function () {
  'use strict';

  var mounted = new WeakMap();

  function mount(element) {
    if (mounted.has(element)) {
      return;
    }
    var box = document.createElement('div');
    box.textContent = '...';
    element.appendChild(box);
    mounted.set(element, function () {
      box.remove();
    });
  }

  function unmount(element) {
    var cleanup = mounted.get(element);
    if (cleanup) {
      cleanup();
      mounted.delete(element);
    }
  }

  function scan() {
    document.querySelectorAll('[data-nomen-slot="auth.login.before_submit"]').forEach(mount);
  }

  document.addEventListener('nomen:slot', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      mount(event.detail.element);
    }
  });
  document.addEventListener('nomen:slot-unmount', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      unmount(event.detail.element);
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scan);
  } else {
    scan();
  }
})();
```

## Lưu ý

- **Trang đăng nhập có ba phần tử cùng tên** (ba bảng: mật khẩu / mã xác minh qua email / sinh trắc học), nhưng chỉ có bảng hiện tại được mount Khi chuyển bảng, hệ thống phát `nomen:slot-unmount` trước, rồi phát `nomen:slot` cho bảng mới; nhớ dọn dẹp trong unmount.
- **Script có thể được tải sau phần lõi**: nếu tải sau, hãy `querySelectorAll('[data-nomen-slot="..."]')` quét các slot hiện có trước.
- **Slot trống theo mặc định**: đừng giả định rằng tiện ích chắc chắn tồn tại; phần lõi sẽ không báo lỗi chỉ vì slot trống.
- Lớp ngoài của slot là `display: contents`, nội dung của tiện ích tham gia trực tiếp vào bố cục của phần tử cha; đừng trông cậy vào việc nó là một hộp block.
- Chỉ gắn UI của riêng mình, đừng thay thế / xóa biểu mẫu và nút của phần lõi.

Các slot mới thêm sẽ được ghi vào bảng này; tiện ích đừng đoán tên `data-*`.
