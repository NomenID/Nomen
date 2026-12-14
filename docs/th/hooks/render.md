# ฮุก: การเรนเดอร์หน้าและการนำทาง

> หน้านี้สร้างโดย `code-scripts/docgen.php`; เพียงแค่สร้างใหม่หลังจากแก้ไขโค้ด การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `docs-internal/docmeta/hooks.json` และจุดเรียก `Hooks::filter` / `Hooks::emit` ในโค้ด

## ฮุกในกลุ่มนี้

| ฮุก | ประเภท | พารามิเตอร์ | ช่วงเวลา |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML ปลายทางของส่วนท้าย (หลังการเรนเดอร์ config/footer.php หรือ partial ของสกิน) |
| `footer.links` | filter | links, brand, layout | แถวลำดับลิงก์ของส่วนท้าย |
| `layout.body.end` | filter | html, layout | ก่อน `</body>` ของเลย์เอาต์ |
| `layout.body.start` | filter | html, layout | หลัง `<body>` ของเลย์เอาต์ |
| `layout.head` | filter | html, layout | ก่อน `</head>` ของเลย์เอาต์; ค่าที่ส่งกลับจะถูกนำออกมาเหมือนเดิม (แกนกลางจะให้ meta ของ generator / เวอร์ชัน / สกิน / ภาษา ที่นี่ก่อน) |
| `meta.robots` | filter | directives, layout, path | เมื่อประกอบ meta robots ใน head; ส่งคืนแถวลำดับของคำสั่ง (เช่น `['noindex']`); แถวลำดับว่างหมายความว่าไม่แสดงผล เลย์เอาต์ของหลังบ้านใช้ `noindex, nofollow` เป็นค่าเริ่มต้น; ปลั๊กอินสามารถปลดล็อกตามเส้นทางหรือเพิ่มคำสั่งอย่าง `noarchive` |
| `meta.tags` | filter | tags, layout | หลังประกอบ meta ใน head ของหน้าสำเร็จ; ที่ขึ้นต้นด้วย `og:` ให้แสดงเป็น `property`, ที่เหลือเป็น `name` |
| `nav.items` | filter | items, userId | หลังประกอบเมนูนำทางของไซต์สำเร็จ (ใช้ร่วมกันระหว่างเลย์เอาต์ PHP และ shell Vue) |
| `viewer.props` | filter | viewer, userId, user | หลังประกอบข้อมูล viewer ของ SPA สำเร็จ |

## จุดที่เรียกทำงาน

### footer.html

- ประเภท: filter
- พารามิเตอร์: html, layout, brand, links
- ช่วงเวลา: HTML ปลายทางของส่วนท้าย (หลังการเรนเดอร์ config/footer.php หรือ partial ของสกิน)
- จุดที่เรียกทำงาน:
  - `src/Footer.php`（filter）

### footer.links

- ประเภท: filter
- พารามิเตอร์: links, brand, layout
- ช่วงเวลา: แถวลำดับลิงก์ของส่วนท้าย
- จุดที่เรียกทำงาน:
  - `src/Footer.php`（filter）

### layout.body.end

- ประเภท: filter
- พารามิเตอร์: html, layout
- ช่วงเวลา: ก่อน `</body>` ของเลย์เอาต์
- จุดที่เรียกทำงาน: เรียกจากฝั่งเลย์เอาต์ของสกิน; โค้ดต้นฉบับอยู่ใน repository ของมันเอง

### layout.body.start

- ประเภท: filter
- พารามิเตอร์: html, layout
- ช่วงเวลา: หลัง `<body>` ของเลย์เอาต์
- จุดที่เรียกทำงาน: เรียกจากฝั่งเลย์เอาต์ของสกิน; โค้ดต้นฉบับอยู่ใน repository ของมันเอง

### layout.head

- ประเภท: filter
- พารามิเตอร์: html, layout
- ช่วงเวลา: ก่อน `</head>` ของเลย์เอาต์; ค่าที่ส่งกลับจะถูกนำออกมาเหมือนเดิม (แกนกลางจะให้ meta ของ generator / เวอร์ชัน / สกิน / ภาษา ที่นี่ก่อน)
- จุดที่เรียกทำงาน: เรียกจากฝั่งเลย์เอาต์ของสกิน; โค้ดต้นฉบับอยู่ใน repository ของมันเอง

### meta.robots

- ประเภท: filter
- พารามิเตอร์: directives, layout, path
- ช่วงเวลา: เมื่อประกอบ meta robots ใน head; ส่งคืนแถวลำดับของคำสั่ง (เช่น `['noindex']`); แถวลำดับว่างหมายความว่าไม่แสดงผล เลย์เอาต์ของหลังบ้านใช้ `noindex, nofollow` เป็นค่าเริ่มต้น; ปลั๊กอินสามารถปลดล็อกตามเส้นทางหรือเพิ่มคำสั่งอย่าง `noarchive`
- จุดที่เรียกทำงาน:
  - `src/Meta.php`（filter）

### meta.tags

- ประเภท: filter
- พารามิเตอร์: tags, layout
- ช่วงเวลา: หลังประกอบ meta ใน head ของหน้าสำเร็จ; ที่ขึ้นต้นด้วย `og:` ให้แสดงเป็น `property`, ที่เหลือเป็น `name`
- จุดที่เรียกทำงาน:
  - `src/Meta.php`（filter）

### nav.items

- ประเภท: filter
- พารามิเตอร์: items, userId
- ช่วงเวลา: หลังประกอบเมนูนำทางของไซต์สำเร็จ (ใช้ร่วมกันระหว่างเลย์เอาต์ PHP และ shell Vue)
- จุดที่เรียกทำงาน:
  - `src/Nav.php`（filter）

### viewer.props

- ประเภท: filter
- พารามิเตอร์: viewer, userId, user
- ช่วงเวลา: หลังประกอบข้อมูล viewer ของ SPA สำเร็จ
- จุดที่เรียกทำงาน:
  - `src/AppData.php`（filter）
