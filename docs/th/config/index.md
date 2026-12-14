# เอกสารอ้างอิงการตั้งค่า

แต่ละไฟล์การตั้งค่ามีหนึ่งหน้า ลำดับความสำคัญในการอ่านการตั้งค่าคือ **`.env` → `config/installed.php` → ค่าตามตัวอักษรในไฟล์** «ค่าเริ่มต้น» ในตารางหมายถึงระดับสุดท้ายนั้น ถ้าคอลัมน์ «ตัวแปรสภาพแวดล้อม» มีค่า แปลว่า `.env` สามารถเขียนทับได้

| ไฟล์ | รายการ |
|---|---|
| [activity.php](activity.md) | 3 |
| [app.php](app.md) | 59 |
| [assets.php](assets.md) | 2 |
| [autoupdate.php](autoupdate.md) | 25 |
| [brand.php](brand.md) | 18 |
| [consent-age.php](consent-age.md) | 46 |
| [csp.php](csp.md) | 2 |
| [email-policy.php](email-policy.md) | 11 |
| [email.php](email.md) | 7 |
| [identity-providers.php](identity-providers.md) | 56 |
| [nomencode.php](nomencode.md) | 9 |
| [passwords.php](passwords.md) | 3 |
| [permissions.php](permissions.md) | 17 |
| [plugins.php](plugins.md) | 1 |
| [profile.php](profile.md) | 2 |
| [recovery.php](recovery.md) | 3 |
| [report.php](report.md) | 1 |
| [skins.php](skins.md) | 2 |
| [sudo.php](sudo.md) | 4 |
| [time.php](time.md) | 4 |

ไฟล์ประเภทข้อมูล (`countries.php` / `genders.php` / `consent-age-sources.php`) เป็นค่าคงที่ของรายการ ไม่ใช่รายการที่ปรับได้ — ดูได้โดยตรงใน `config/` ส่วน `home-nomenid.php` ใช้เฉพาะเว็บไซต์ทางการ และไม่รวมอยู่ในแพ็กเกจเผยแพร่
