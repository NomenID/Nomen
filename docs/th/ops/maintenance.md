<h1>การดูแลระบบประจำวัน</h1>

จัดเรียงตามความถี่ ตรวจแต่ละข้อได้ด้วยคำสั่งเดียว ไม่ต้องอาศัยความจำ

## ทุกวัน (หรือเมื่อมีแจ้งเตือน)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## ทุกสัปดาห์

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

เกณฑ์ของสำรองข้อมูลคือ «กู้คืนได้» ไม่ใช่ «มีไฟล์อยู่» ควรซ้อมกู้คืนอย่างน้อยเดือนละครั้ง (ดู [สำรองข้อมูลและการกู้คืน](../integrate/backup-restore.nomen))

## ทุกเดือน

| ข้อ | ตรวจอย่างไร |
| --- | --- |
| อายุของใบรับรอง (certificate) | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| อัปเดตฐานข้อมูล GeoIP | ดาวน์โหลด mmdb ใหม่ (GeoLite2 อัปเดตทุกสัปดาห์ ถ้าไม่อัปเดต การระบุเมืองจะคลาดเคลื่อน) |
| การเติบโตของ log กิจกรรม | `SELECT COUNT(*) FROM activity_logs;` ถ้าใหญ่เกินไปให้เก็บถาวรตามช่วงเวลา |
| ความปลอดภัยของ dependencies | `composer audit` (ถ้ามี composer) |
| Slow query | ดูใน `slow_query_log` ว่ามีตัวใหม่เกิดขึ้นหรือไม่ |

## ทุกไตรมาส

- **ซ้อมกู้คืน**: กู้คืนจากสำรองในสภาพแวดล้อมทดสอบ ต้องเข้าใช้ได้ถึงจะถือว่าผ่าน
- **ตรวจสอบสิทธิ์**: `SELECT id, unid, username, role FROM users WHERE role='admin';` ใครที่ควรถอนก็ถอน
- **ทำความสะอาด token**: `oauth_access_tokens` / `oauth_refresh_tokens` ที่หมดอายุแล้วลบได้
- **อัปเดตปลั๊กอิน**: `php bin/nomen plugins list` ดูว่ามีตัวที่ถูกข้ามเพราะเงื่อนไขเวอร์ชันหรือไม่

## หมุนเวียน log

ถ้าไม่ตั้งหมุนเวียน log จะเต็ม disk ไม่ช้าก็เร็ว

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

ต้องครอบคลุมทั้ง log ข้อผิดพลาดของ PHP-FPM และ log ของ nginx **หลังแก้เสร็จให้รัน `logrotate -d` ในแบบ dry-run สักครั้ง** เพื่อยืนยันว่า match ถึงไฟล์แล้ว

## Monitoring ควรเฝ้าดูอะไรบ้าง

| เมตริก | ระดับปกติ | เกณฑ์เตือน |
| --- | --- | --- |
| HTTP status code | 2xx/3xx | 5xx ขึ้นติดต่อกัน |
| เวลา response | \< 500ms | \> 2s ต่อเนื่อง 1 นาที |
| ความดันของหน่วยความจำ `full avg300` | \< 5 | \> 10 |
| ความดันของ I/O `full avg300` | \< 10 | \> 20 |
| การใช้ disk | \< 80% | \> 90% |
| จำนวน connection ฐานข้อมูล | คงที่ | ใกล้ขีดจำกัด |

สำหรับ external probe แนะนำให้ ping ที่อยู่ที่** render PHP จริง** (เช่น `/special/version`) ซึ่งสะท้อนสถานะจริงได้ดีกว่าการ ping หน้าแรกแบบ static

## อัปเดตโปรแกรม

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

ขั้นตอนเต็มและข้อที่ต้องตัดออกดูได้ที่ [ติดตั้ง / อัปเกรด](../install.nomen) และ [ความเข้ากันได้และการอัปเกรด](../internals/compatibility.nomen)

## เรื่องตามฤดูกาล

- ก่อนเปิดเทอม / มีงานกิจกรรม ให้ดูความจุไว้ก่อน อย่าเพิ่งมาเพิ่มในวันงานเอง
- ใส่เวลาหมดอายุของ domain และ certificate ลงในปฏิทิน
- ก่อนเปลี่ยนผู้ดูแล (รวมถึงความจำของตัวเองอีกสามเดือนข้างหน้า) ให้เขียนว่า «เครื่องไหน, directory ไหน, สำรองไว้ที่ไหน»
