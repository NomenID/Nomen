# ฮุก: การดูแลระบบ

> หน้านี้สร้างโดย `code-scripts/docgen.php`; สร้างใหม่หลังจากแก้ไขโค้ด — การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `docs-internal/docmeta/hooks.json` และจุดเรียก `Hooks::filter` / `Hooks::emit` ในโค้ด

## ฮุกในกลุ่มนี้

| ฮุก | ประเภท | อาร์กิวเมนต์ | เมื่อใด |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | ก่อนที่จะส่งกลับรายละเอียดของแอป |
| `admin.apps.list` | filter | apps | ก่อนที่จะส่งกลับรายการแอป |
| `admin.dashboard.cards` | filter | cards, stats | คาร์ดสถิติของแดชบอร์ด |
| `admin.dashboard.data` | filter | data, admin | ก่อนที่จะส่งกลับข้อมูลทั้งชุดของแดชบอร์ด |
| `admin.dashboard.news` | filter | items, context | คาร์ดข่าวของแดชบอร์ด |
| `admin.dashboard.online` | filter | online | ผู้ใช้ออนไลน์ของแดชบอร์ด |
| `admin.dashboard.recent_logs` | filter | rows | กิจกรรมล่าสุดของแดชบอร์ด |
| `admin.dashboard.site` | filter | site | บล็อกข้อมูลเว็บไซต์ของแดชบอร์ด |
| `admin.dashboard.stats` | filter | stats, context | หลังจากประกอบสถิติของแดชบอร์ดแล้ว (context.today คือวันนี้ 00:00 UTC ในเขตเวลาของเว็บไซต์) |
| `admin.logs.rows` | filter | rows | ก่อนที่จะส่งกลับรายการบันทึกกิจกรรม |
| `admin.menu.items` | filter | items | หลังจากประกอบเมนูแถบข้างของการดูแลระบบแล้ว |
| `admin.mounts.list` | filter | mounts | ก่อนที่จะส่งกลับรายการจุด mount |
| `admin.permissions.grid` | filter | grid | หลังจากประกอบข้อมูลเมทริกซ์ของหน้า «สิทธิ์» ในส่วนดูแลระบบแล้ว; แถวลำดับที่ส่งกลับใช้เป็นคำตอบของ API โดยตรง |
| `admin.plugin.page.body` | filter | html, slug, page, tab | ก่อนที่จะแสดงหน้าเว็บดูแลระบบของปลั๊กอิน |
| `admin.recovery.detail` | filter | payload, request, user | ก่อนที่จะส่งกลับรายละเอียดของตั๋วการกู้คืน |
| `admin.settings.data` | filter | payload | ข้อมูลหน้าเว็บตั้งค่าของเว็บไซต์ |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | หลังจากบันทึกการตั้งค่าของเว็บไซต์แล้ว |
| `admin.shell.props` | filter | props, adminId | ข้อมูลเริ่มต้นของ SPA ในส่วนดูแลระบบ |
| `admin.site_health.tests` | filter | tests, context | รายการทดสอบสุขภาพของเว็บไซต์ |
| `admin.user.created` | run | userId, adminId | หลังจากที่ผู้ดูแลระบบสร้างบัญชีโดยตรงในพื้นที่ดูแลระบบ |
| `admin.user.detail` | filter | payload, userId, user, admin | ก่อนที่จะส่งกลับรายละเอียดของผู้ใช้ |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | หลังจากเปลี่ยนกลุ่มของผู้ใช้ในพื้นที่ดูแลระบบแล้ว; `groups` คือรายชื่อกลุ่มใหม่ และ `oldGroups` คือสิ่งที่เคยเป็นมาก่อน |
| `admin.user.role_changed` | run | userId, role, adminId | หลังจากที่ผู้ดูแลระบบให้หรือเพิกถอนบทบาทผู้ดูแลระบบ |
| `admin.user.status_changed` | run | userId, status, adminId | หลังจากที่ผู้ดูแลระบบเปิดหรือปิดใช้งานบัญชี |
| `admin.users.data` | filter | data, admin | ก่อนที่จะส่งกลับข้อมูลทั้งชุดของรายการผู้ใช้ |
| `admin.users.filters` | filter | filters, context | ตัวเลือกตัวกรองรายการผู้ใช้ |
| `admin.users.query` | filter | query, admin | ก่อนการค้นหารายการผู้ใช้ (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | ก่อนที่จะส่งกลับรายการผู้ใช้ |
| `admin.users.sorts` | filter | sorts, context | ตัวเลือกการเรียงลำดับรายการผู้ใช้ |

## จุดเรียก

### admin.apps.detail

- ประเภท: filter
- อาร์กิวเมนต์: app, clientId
- เมื่อใด: ก่อนที่จะส่งกลับรายละเอียดของแอป
- จุดเรียก:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- ประเภท: filter
- อาร์กิวเมนต์: apps
- เมื่อใด: ก่อนที่จะส่งกลับรายการแอป
- จุดเรียก:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- ประเภท: filter
- อาร์กิวเมนต์: cards, stats
- เมื่อใด: คาร์ดสถิติของแดชบอร์ด
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- ประเภท: filter
- อาร์กิวเมนต์: data, admin
- เมื่อใด: ก่อนที่จะส่งกลับข้อมูลทั้งชุดของแดชบอร์ด
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- ประเภท: filter
- อาร์กิวเมนต์: items, context
- เมื่อใด: คาร์ดข่าวของแดชบอร์ด
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- ประเภท: filter
- อาร์กิวเมนต์: online
- เมื่อใด: ผู้ใช้ออนไลน์ของแดชบอร์ด
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- ประเภท: filter
- อาร์กิวเมนต์: rows
- เมื่อใด: กิจกรรมล่าสุดของแดชบอร์ด
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- ประเภท: filter
- อาร์กิวเมนต์: site
- เมื่อใด: บล็อกข้อมูลเว็บไซต์ของแดชบอร์ด
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- ประเภท: filter
- อาร์กิวเมนต์: stats, context
- เมื่อใด: หลังจากประกอบสถิติของแดชบอร์ดแล้ว (context.today คือวันนี้ 00:00 UTC ในเขตเวลาของเว็บไซต์)
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- ประเภท: filter
- อาร์กิวเมนต์: rows
- เมื่อใด: ก่อนที่จะส่งกลับรายการบันทึกกิจกรรม
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- ประเภท: filter
- อาร์กิวเมนต์: items
- เมื่อใด: หลังจากประกอบเมนูแถบข้างของการดูแลระบบแล้ว
- จุดเรียก:
  - `src/Admin.php` (filter)

### admin.mounts.list

- ประเภท: filter
- อาร์กิวเมนต์: mounts
- เมื่อใด: ก่อนที่จะส่งกลับรายการจุด mount
- จุดเรียก:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- ประเภท: filter
- อาร์กิวเมนต์: grid
- เมื่อใด: หลังจากประกอบข้อมูลเมทริกซ์ของหน้า «สิทธิ์» ในส่วนดูแลระบบแล้ว; แถวลำดับที่ส่งกลับใช้เป็นคำตอบของ API โดยตรง
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- ประเภท: filter
- อาร์กิวเมนต์: html, slug, page, tab
- เมื่อใด: ก่อนที่จะแสดงหน้าเว็บดูแลระบบของปลั๊กอิน
- จุดเรียก:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- ประเภท: filter
- อาร์กิวเมนต์: payload, request, user
- เมื่อใด: ก่อนที่จะส่งกลับรายละเอียดของตั๋วการกู้คืน
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- ประเภท: filter
- อาร์กิวเมนต์: payload
- เมื่อใด: ข้อมูลหน้าเว็บตั้งค่าของเว็บไซต์
- จุดเรียก:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- ประเภท: run
- อาร์กิวเมนต์: policy, backend, adminId, apiEnabled
- เมื่อใด: หลังจากบันทึกการตั้งค่าของเว็บไซต์แล้ว
- จุดเรียก:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- ประเภท: filter
- อาร์กิวเมนต์: props, adminId
- เมื่อใด: ข้อมูลเริ่มต้นของ SPA ในส่วนดูแลระบบ
- จุดเรียก:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- ประเภท: filter
- อาร์กิวเมนต์: tests, context
- เมื่อใด: รายการทดสอบสุขภาพของเว็บไซต์
- จุดเรียก:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- ประเภท: run
- อาร์กิวเมนต์: userId, adminId
- เมื่อใด: หลังจากที่ผู้ดูแลระบบสร้างบัญชีโดยตรงในพื้นที่ดูแลระบบ
- จุดเรียก:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- ประเภท: filter
- อาร์กิวเมนต์: payload, userId, user, admin
- เมื่อใด: ก่อนที่จะส่งกลับรายละเอียดของผู้ใช้
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- ประเภท: run
- อาร์กิวเมนต์: userId, groups, oldGroups, actorId
- เมื่อใด: หลังจากเปลี่ยนกลุ่มของผู้ใช้ในพื้นที่ดูแลระบบแล้ว; `groups` คือรายชื่อกลุ่มใหม่ และ `oldGroups` คือสิ่งที่เคยเป็นมาก่อน
- จุดเรียก:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- ประเภท: run
- อาร์กิวเมนต์: userId, role, adminId
- เมื่อใด: หลังจากที่ผู้ดูแลระบบให้หรือเพิกถอนบทบาทผู้ดูแลระบบ
- จุดเรียก:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- ประเภท: run
- อาร์กิวเมนต์: userId, status, adminId
- เมื่อใด: หลังจากที่ผู้ดูแลระบบเปิดหรือปิดใช้งานบัญชี
- จุดเรียก:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- ประเภท: filter
- อาร์กิวเมนต์: data, admin
- เมื่อใด: ก่อนที่จะส่งกลับข้อมูลทั้งชุดของรายการผู้ใช้
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- ประเภท: filter
- อาร์กิวเมนต์: filters, context
- เมื่อใด: ตัวเลือกตัวกรองรายการผู้ใช้
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- ประเภท: filter
- อาร์กิวเมนต์: query, admin
- เมื่อใด: ก่อนการค้นหารายการผู้ใช้ (select / from / where / params / order / limit / offset)
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- ประเภท: filter
- อาร์กิวเมนต์: rows
- เมื่อใด: ก่อนที่จะส่งกลับรายการผู้ใช้
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- ประเภท: filter
- อาร์กิวเมนต์: sorts, context
- เมื่อใด: ตัวเลือกการเรียงลำดับรายการผู้ใช้
- จุดเรียก:
  - `controllers/AdminController.php` (filter)

