<h1>สล็อตส่วนหน้า</h1>

หน้าเข้าสู่ระบบ / ลงทะเบียน / ยืนยันสองขั้นตอนของระบบหลักเปิดสล็อตว่างไว้หลายช่อง ปลั๊กอินแค่เสียบ HTML เข้าไปก็ใช้งานได้ ไม่ต้องแก้หน้า Vue ของระบบหลัก และ ไม่ต้องดูแลฟรอนต์เอนด์แยกอีกชุด

## สล็อตที่ใช้งานได้

| ชื่อ | ตำแหน่ง |
| --- | --- |
| `auth.login.before_submit` | เหนือปุ่มหลักของหน้าล็อกอิน (ใช้ร่วมกันทั้งสามแผง: รหัสผ่าน / รหัสยืนยันทางอีเมล / ไบโอเมตริก) |
| `auth.register.before_submit` | เหนือขั้นตอนสุดท้ายของฟอร์มลงทะเบียน "เสร็จสิ้นการลงทะเบียน" (เฉพาะขั้นตอนสุดท้ายเท่านั้นที่แสดงผล) |
| `auth.2fa.before_submit` | เหนือปุ่มหลักของการยืนยันสองขั้นตอน |

## สัญญา

ระบบหลักแสดงคอนเทนเนอร์ว่างหนึ่งตัวบนหน้า:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

เมื่อ mount และ unmount จะส่งอีเวนต์สองตัวบน `document`:

| อีเวนต์ | `detail` | เมื่อใด |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | หลังจากสล็อตเข้า DOM |
| `nomen:slot-unmount` | `{ name, element }` | ก่อนสล็อตจะถูกนำออก |

สคริปต์ของปลั๊กอินโหลดด้วย `Plugins::script('<slug>', 'js/your-slot.js')` ในสคริปต์:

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

## หมายเหตุ

- **หน้าล็อกอินมีสามอิลิเมนต์ใช้ชื่อเดียวกัน** (สามแผง: รหัสผ่าน / รหัสยืนยันทางอีเมล / ไบโอเมตริก) แต่จะ mount เฉพาะแผงที่แสดงอยู่เท่านั้น การสลับแผงจะส่ง `nomen:slot-unmount` ก่อน แล้วจึงส่ง `nomen:slot` ให้แผงใหม่ อย่าลืมทำความสะอาดใน unmount
- **สคริปต์อาจโหลดช้ากว่าระบบหลัก**: หากโหลดทีหลัง ให้ `querySelectorAll('[data-nomen-slot="..."]')` สแกนสล็อตที่มีอยู่ก่อน
- **สล็อตว่างเปล่าโดยค่าเริ่มต้น**: อย่าสมมติว่าปลั๊กอินต้องมีอยู่ ระบบหลักจะไม่เกิด error เพราะสล็อตว่าง
- ชั้นนอกของสล็อตคือ `display: contents` เนื้อหาของปลั๊กอินเข้าร่วมเลย์เอาต์ของอิลิเมนต์แม่โดยตรง อย่าพึ่งว่ามันเป็นกล่องระดับบล็อก
- ใส่เฉพาะ UI ของตัวเอง อย่าแทนที่ / ลบฟอร์มและปุ่มของระบบหลัก

สล็อตที่เพิ่มใหม่จะถูกบันทึกลงในตารางนี้ ปลั๊กอินอย่าเดาชื่อ `data-*`
