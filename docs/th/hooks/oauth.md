# ฮุก: OAuth และ OIDC

> หน้านี้สร้างโดย `code-scripts/docgen.php`; หลังจากแก้ไขโค้ดให้สร้างใหม่ก็พอ; การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `docs-internal/docmeta/hooks.json` และจุดเรียก `Hooks::filter` / `Hooks::emit` ในโค้ด

## ฮุกในกลุ่มนี้

| ฮุก | ชนิด | พารามิเตอร์ | จังหวะ |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | หลังจากออกโค้ดการอนุญาต; `silent` หมายถึงครั้งนี้ไม่ได้ผ่านหน้ายืนยัน (อนุญาตแล้ว, `prompt=none` หรือปลั๊กอินอนุมัติเส้นทางด่วน) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | ขั้นตอนการตัดสินคำขออนุญาต; คืนสตริงที่ไม่ว่าง = คำขอนั้นออกโค้ดทันทีโดยไม่ต้องยืนยัน และคอลแบ็กจะได้ `spicallogin=<返回值>` (คืน `null` ไปตามกระบวนการยืนยันปกติ) แอปที่อนุญาตแล้วจะถูกเปลี่ยนเส้นทางทันที; แอปที่ยังไม่อนุญาตจะผ่านหน้าตรงกลาง (แอนิเมชันเครื่องหมายถูก + ส่งอัตโนมัติ) นี่คือฮุกเชิงกลยุทธ์ของผลิตภัณฑ์; ข้ามการยืนยันหรือไม่ให้ปลั๊กอินตัดสินเอง |
| `oauth.authorize.quick.settings` | filter | '', userId, client | ทำงานเมื่อปลั๊กอินอนุมัติการเข้าสู่ระบบแบบด่วน แต่แอปยังไม่ได้รับอนุญาต และต้องแสดงหน้าตรงกลาง; คืนเส้นทางในเว็บไซต์ (ขึ้นต้นด้วย /) เป็นลิงก์ไปยัง «จะปิดการเข้าสู่ระบบแบบด่วนได้ที่ไหน»; คืนสตริงว่างหมายความว่าไม่แสดงลิงก์ (รับเฉพาะเส้นทางภายในเว็บไซต์; ที่อยู่ภายนอกจะถูกละเว้น) |
| `oauth.scopes` | filter | scopes | เมื่ออ่านตาราง OAuth scope ที่สามารถให้ได้ (หน้าอนุญาต, การลงทะเบียนแอป, เอกสารการค้นพบ OIDC); ปลั๊กอินเพิ่มรายการของตัวเองในรูปแบบ «scope => คำอธิบาย» และข้อมูลที่เกี่ยวข้องต้องเพิ่มเองใน `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | หลังจากออก access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | หลังจากเอนด์พอยต์การเพิกถอนประมวลผลเสร็จ |
| `oidc.claims` | filter | claims, user, scopes | หลังจากประกอบ claims ของ id_token เสร็จ; `/api/userinfo` ไม่ผ่านฮุกนี้ |
| `userinfo.claims` | filter | claims, user, scopes | หลังจาก `/api/userinfo` ประกอบ claims เสร็จ |

## จุดทำงาน

### oauth.authorize.approved

- ชนิด: run
- พารามิเตอร์: userId, clientId, scope, silent
- จังหวะ: หลังจากออกโค้ดการอนุญาต; `silent` หมายถึงครั้งนี้ไม่ได้ผ่านหน้ายืนยัน (อนุญาตแล้ว, `prompt=none` หรือปลั๊กอินอนุมัติเส้นทางด่วน)
- จุดทำงาน:
  - `controllers/OAuthController.php` (run, 2 ตำแหน่ง)

### oauth.authorize.quick

- ชนิด: filter
- พารามิเตอร์: null, userId, client, scopes
- จังหวะ: ขั้นตอนการตัดสินคำขออนุญาต; คืนสตริงที่ไม่ว่าง = คำขอนั้นออกโค้ดทันทีโดยไม่ต้องยืนยัน และคอลแบ็กจะได้ `spicallogin=<返回值>` (คืน `null` ไปตามกระบวนการยืนยันปกติ) แอปที่อนุญาตแล้วจะถูกเปลี่ยนเส้นทางทันที; แอปที่ยังไม่อนุญาตจะผ่านหน้าตรงกลาง (แอนิเมชันเครื่องหมายถูก + ส่งอัตโนมัติ) นี่คือฮุกเชิงกลยุทธ์ของผลิตภัณฑ์; ข้ามการยืนยันหรือไม่ให้ปลั๊กอินตัดสินเอง
- จุดทำงาน:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- ชนิด: filter
- พารามิเตอร์: '', userId, client
- จังหวะ: ทำงานเมื่อปลั๊กอินอนุมัติการเข้าสู่ระบบแบบด่วน แต่แอปยังไม่ได้รับอนุญาต และต้องแสดงหน้าตรงกลาง; คืนเส้นทางในเว็บไซต์ (ขึ้นต้นด้วย /) เป็นลิงก์ไปยัง «จะปิดการเข้าสู่ระบบแบบด่วนได้ที่ไหน»; คืนสตริงว่างหมายความว่าไม่แสดงลิงก์ (รับเฉพาะเส้นทางภายในเว็บไซต์; ที่อยู่ภายนอกจะถูกละเว้น)
- จุดทำงาน:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- ชนิด: filter
- พารามิเตอร์: scopes
- จังหวะ: เมื่ออ่านตาราง OAuth scope ที่สามารถให้ได้ (หน้าอนุญาต, การลงทะเบียนแอป, เอกสารการค้นพบ OIDC); ปลั๊กอินเพิ่มรายการของตัวเองในรูปแบบ «scope => คำอธิบาย» และข้อมูลที่เกี่ยวข้องต้องเพิ่มเองใน `userinfo.claims` / `oidc.claims`
- จุดทำงาน:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- ชนิด: run
- พารามิเตอร์: userId, clientId, scopes, grantType
- จังหวะ: หลังจากออก access token (`authorization_code` / `refresh_token`)
- จุดทำงาน:
  - `controllers/OAuthController.php` (run, 2 ตำแหน่ง)

### oauth.token.revoked

- ชนิด: run
- พารามิเตอร์: tokenTypeHint
- จังหวะ: หลังจากเอนด์พอยต์การเพิกถอนประมวลผลเสร็จ
- จุดทำงาน:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- ชนิด: filter
- พารามิเตอร์: claims, user, scopes
- จังหวะ: หลังจากประกอบ claims ของ id_token เสร็จ; `/api/userinfo` ไม่ผ่านฮุกนี้
- จุดทำงาน:
  - `src/Oidc.php` (filter)

### userinfo.claims

- ชนิด: filter
- พารามิเตอร์: claims, user, scopes
- จังหวะ: หลังจาก `/api/userinfo` ประกอบ claims เสร็จ
- จุดทำงาน:
  - `controllers/ApiController.php` (filter)
