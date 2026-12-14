<h1>ค้นหา</h1>

การค้นหาเป็นปลั๊กอินที่มาพร้อมแพ็กเกจ (`plugins/search/`) และ**ไม่ได้เปิดใช้งานโดยค่าเริ่มต้น** ค้นหาในหน้าที่เผยแพร่แล้วของปลั๊กอิน Pages; ฉบับร่างจะไม่ปรากฏ

## เปิดใช้งาน

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` คือจุดเชื่อมต่อ; เปลี่ยนได้จาก «จุดเข้าถึง» ในส่วนผู้ดูแลด้วย

## เอนจิน

| `engine` | คำอธิบาย |
| --- | --- |
| `db` (ค่าเริ่มต้น) | ทำงาน `LIKE` บนตาราง `pages`; รายการที่ตรงกับชื่อเรื่องจะอยู่ข้างหน้า ไม่ต้องติดตั้งอะไร |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | เหมือน OpenSearch; เขียนการกำหนดค่าในส่วน `elasticsearch` |

เมื่อเชื่อมต่อเอนจินภายนอกไม่ได้ **จะย้อนกลับไปใช้ `db` โดยอัตโนมัติ** และเขียนเพียงหนึ่งบรรทัดในล็อก; กล่องค้นหาจะไม่ให้ 500

## สร้างดัชนี

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` ไม่ต้องสร้างดัชนี `--fresh` มีช่วงเวลา (ล้างก่อนแล้วค่อยเติม); ไซต์ใหญ่ทำอย่างไรให้หยุดชะงักเป็นศูนย์ ดู [แบ็กเอนด์ค้นหา](integrate/search-backends.nomen)

## อินเทอร์เฟซ

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

ส่งคืน `total`, `engine`, `results` จาก `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`)

## รายละเอียด

รายการกำหนดค่า แคช การแบ่งคำภาษาจีน ช่วงเวลาสร้างใหม่: ดู [ปลั๊กอินทางการ / Search](plugins/search.nomen) และ [แบ็กเอนด์ค้นหา](integrate/search-backends.nomen)
