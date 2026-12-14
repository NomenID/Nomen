<h1>รายการตรวจสอบการอัปเกรดและการเผยแพร่</h1>

แก้โค้ดเสร็จแล้ว พับแพ็กเกจเสร็จแล้ว แต่ขั้นตอนที่มักเกิดปัญหาเป็นประจำคือ «การ deploy» ถ้าทำตามรายการนี้เรียงตามลำดับ จะกันปัญหาเกือบทั้งหมดได้

## 1. ก่อนเผยแพร่

- [ ] `git status` เตรียมพร้อม ไม่มีไฟล์ชั่วคราวที่ไม่รู้จัก (`.tmp_*`, สคริปต์ debug)
- [ ] เลขเวอร์ชันแก้ที่ที่เดียวเท่านั้น: `version` ใน `config/app.php`
- [ ] `php code-scripts/docgen.php --check` ผ่าน
- [ ] `php docs-internal/i18n/extract.php --check` ผ่าน
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` ไม่มีข้อผิดพลาดทาง syntax
- [ ] ถ้าแก้ frontend ให้ build ด้วย (`npm run build`) ไฟล์ผลลัพธ์อยู่ใน `public/assets/dist/`
- [ ] แพ็กเกจ: `php code-scripts/build-dist.php --priority=normal --min-supported=<最低支持版本>` (ถ้าไม่ได้แก้ frontend จะเพิ่ม `--skip-frontend` ได้)
- [ ] `dist/release.json` วางไว้ที่ `data/releases.json` บนเว็บทางการ (แหล่งเผยแพร่ของ auto-update จะอ่านไฟล์นี้)
- [ ] ในแพ็กเกจมี `vendor/` และ `public/assets/dist/` (ถ้าไม่มีแพ็กเกจจะเล็กกว่าปกติมาก — ดูออกได้ในพริบตา)
- [ ] ในแพ็กเกจมี `.nomen-package.json` (auto-update ใช้ไฟล์นี้ตรวจรายการไฟล์)
- [ ] ขนาดแพ็กเกจใกล้เคียงกับเวอร์ชันก่อนหน้า (ต่างกันมาก = มีของตกหล่น)

## 2. อัปโหลด

### ตัวเลือกแรก: ให้โปรแกรมติดตั้งเอง (แนะนำ)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

มันใช้ `UpdatePackage` ชุดเดียวกับ auto-update: กฎ «ไฟล์ไหนห้ามแตะต้อง» ชุดเดียวกัน, preview ชุดเดียวกัน, backup และ rollback ชุดเดียวกัน รายการ «skip» ที่ `--dry-run` พิมพ์ออกมาคือของของเว็บไซต์เอง (`config/`, `vendor/`, โฟลเดอร์ upload…) ไม่ได้แตะต้องแม้แต่ byte เดียว ทางนี้**ไม่ต้องจำรายการ exclude**

ใส่ `--sha256=<值>` เพิ่มได้เพื่อตรวจสอบที่มาของแพ็กเกจด้วย; ถ้าไม่ใส่ก็จะใช้ค่าที่คำนวณในเครื่อง ซึ่งรับประกันแค่ความครบถ้วนของแพ็กเกจ

### ตัวเลือกสำรอง: rsync (ใช้เมื่อต้องการควบคุมละเอียดเท่านั้น)

หลุมพรางเดียวของ rsync ที่ทำมือคือ `--delete` จะจัดการทั้ง «มีในแพ็กเกจและในเว็บไซต์แต่คนละเวอร์ชัน» และ «มีในเว็บไซต์แต่ไม่มีในแพ็กเกจ» ไปพร้อมกัน **อย่าคัดลอก list exclude ด้วยมือ** ให้ใช้คำสั่งสร้าง:

```bash
php bin/nomen deploy:exclude
```

ในผลลัพธ์จะมีบรรทัดหนึ่งที่นำไปใช้เป็นพารามิเตอร์ rsync ได้ทันที กฎมาจาก `src/PackageRules.php` ใช้ร่วมกับ auto-update ชุดเดียว ไม่คลาดเคลื่อน ใจความสำคัญคืออย่างเดียว: exclude `config/` ทั้งโฟลเดอร์, ปล่อยผ่านเฉพาะ `config/app.php` (ใช้ส่งเลขเวอร์ชันและ config key ใหม่)

ไม่ว่าจะใช้ทางไหน ก่อนอัปโหลดต้อง:

- [ ] backup ฝั่งเว็บ: database + ไฟล์, **เก็บ backup ใน `/tmp` อย่าไว้ใน web root**
- [ ] ถ้าเว็บเปิด auto-update ให้ตรวจก่อนว่า `data/updates/` ไม่มี update ที่กำลังทำงานอยู่ (`update.lock` / `maintenance.json`) หรือปิดสวิตช์ใหญ่ชั่วคราว กันการ deploy ด้วยมือชนกับ auto-update
- [ ] เทียบ md5 ของไฟล์ฝั่งเว็บ เพื่อยืนยันว่าไม่มีคนอื่นกำลังแก้ (การแก้พร้อมกันเกิดขึ้นบ่อย)

## 3. ลำดับการอัปโหลด

1. **ทรัพยากรก่อน, template หลัง** อัปโหลด CSS/JS ทั้งหมดก่อน แล้วค่อยส่ง template ที่อ้างอิง `?v=` ใหม่เป็นลำดับสุดท้าย ถ้าสลับกันจะเกิด «template อ้างอิงเวอร์ชันใหม่ แต่ทรัพยากรยังเป็นของเก่า» ผู้เข้าชมจะได้ byte ของเดิม
1. ไฟล์ที่ unzip ออกมามี permission 666 เมื่ออัปโหลดเสร็จให้เปลี่ยนให้เป็นแบบเดียวกัน:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. อัปโหลดเสร็จตรวจ md5 ทีละไฟล์ อย่าดูแค่ exit code ของ rsync

## 4. หลัง deploy

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` เป็นเลขเวอร์ชันใหม่
- [ ] หน้าแรก / login / เอกสาร / หน้าเวอร์ชัน เป็น 200 ทั้งหมด
- [ ] ทรัพยากรของ plugin เป็น 200 (`/plugin-assets/<slug>/...`)
- [ ] log ข้อผิดพลาดไม่มี `[nomen]` / `[Plugins]` เพิ่มใหม่
- [ ] login สักครั้ง (login เข้าไปจริง ๆ) ไม่ใช่แค่ดูว่าหน้าเปิดได้
- [ ] เข้า admin ได้ ข้อมูลหน้า overview ปกติ

## 5. CDN

- [ ] `?v=` ของ static resource เปลี่ยนแล้ว, `cf-cache-status` ไม่ใช่ `HIT` ของเดิมอีกต่อไป
- [ ] หน้า HTML เป็น `DYNAMIC` (ไม่ cache)
- [ ] หลัง overwrite ไฟล์ชื่อเดียวกัน (เช่น `nomen-x.y.z.zip`) sha256 ภายนอกต้องตรงกับต้นทาง; ถ้าไม่ตรง ให้ผู้ใช้ไป clear URL นั้นในแผง CF

## 6. Rollback

ต้องคิดไว้ก่อนเริ่ม:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Migration ไม่ได้ rollback ได้เสมอ** (เพิ่ม column ทนได้, ลบ column ไม่ได้) ดังนั้น destructive migration ต้องแยกเป็นเวอร์ชันหนึ่งต่างหาก — ปล่อยรอบแรกแบบ «เพิ่มอย่างเดียวไม่ลบ»
- หลัง rollback อย่าลืมรัน `php bin/nomen upgrade` เพื่อให้ record เวอร์ชันตรงกัน ไม่งั้น `/api/version` จะขึ้นเลขผิด

## 7. หมายเหตุการเผยแพร่

changelog ที่ให้ผู้ใช้ดูแบ่งกลุ่มตาม «เพิ่ม / อัปเกรด / แก้ไข» โดยแต่ละข้อเป็นประโยคเดียวแบบภาษาคนที่บอก**สิ่งที่ผู้ใช้สัมผัสได้** ไม่เขียนชื่อ commit ไม่เขียนชื่อโมดูลภายใน

ท้ายสุดใส่ข้อเท็จจริงของ artifact: ชื่อไฟล์, ขนาด, SHA-256, ลิงก์ดาวน์โหลด

## อุบัติเหตุที่พบบ่อยและวิธีป้องกัน

| อุบัติเหตุ | วิธีป้องกัน |
| --- | --- |
| ไฟล์ส่วนตัวของเว็บถูก delete (`config/home-*.php`, dependency ที่ติดตั้งมือใน `vendor/`) | ดูด้วย `php bin/nomen deploy --dry-run` ก่อน; อย่าใช้ `rsync --delete` กับ list ที่คัดลอกมือ |
| โฟลเดอร์ upload ถูกลบโดย `--delete` | ถ้าจำเป็นต้องใช้ rsync: สร้างพารามิเตอร์ด้วย `php bin/nomen deploy:exclude` แล้วดู "would delete" ใน `--dry-run` ก่อน |
| `config/installed.php` / `config/plugins.php` ถูก overwrite | ไฟล์สองไฟล์นี้อยู่ใน `PackageRules::PROTECTED_FILES` การติดตั้งแพ็กเกจจะไม่แตะต้องเลย |
| หลัง deploy style หายหมด | ทรัพยากรก่อน template หลัง; ตรวจว่า `/plugin-assets/` ปล่อยผ่าน |
| Migration ไปกลางทางแล้ว fail | backup ก่อน; เขียน migration ให้ re-entrant |
| เห็นของใหม่ได้เฉพาะในเบราว์เซอร์ตัวเอง | ตรวจ CDN และ `?v=` |
| ลืมรัน migration | `bin/nomen deploy` รันให้เอง; กรณีอัปโหลดมือให้ใส่ขั้นตอนนี้เสมอ แล้ว curl เลขเวอร์ชันหลังทำเสร็จ |
