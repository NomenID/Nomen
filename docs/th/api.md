<h1>API ของเว็บไซต์</h1>

`/nomen-api` คืออินเทอร์เฟซแบบอ่านอย่างเดียวสำหรับให้โปรแกรมอ่านข้อมูล พารามิเตอร์ตามแบบแผนของ MediaWiki: `action=query` บวก `meta` / `list` / `titles` ผลลัพธ์ที่ส่งคืนเป็น JSON เสมอ โดยรูปแบบตายตัวคือ `{...}` ไม่มีการเจรจากับ header ของคำขอ คำอธิบายใน help คำอธิบายโมดูล และข้อความข้อผิดพลาดเป็นภาษาอังกฤษเสมอ ไม่ว่าภาษาของไซต์จะเป็นอะไร

## การใช้งานพื้นฐาน

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| พารามิเตอร์ | คำอธิบาย |
| --- | --- |
| `action` | `query` / `help` / action ที่ปลั๊กอินลงทะเบียนไว้ ไม่ส่งเท่ากับ `help` |
| `format` | สนับสนุนเฉพาะ `json` (ค่าอื่นให้ 400) |
| `meta` | โมดูลข้อมูลระดับเว็บไซต์ |
| `list` | โมดูลรายการ สนับสนุน `limit` / `offset` |
| `titles` / `prop` | ดึงข้อมูลตามชื่อเรื่อง หลายค่าคั่นด้วย `\|` |

**พารามิเตอร์แบบอาร์เรย์จะถูกละทิ้ง** (เช่น `?x[]=1`) ค่าทั้งหมดจะถูกจัดการเป็น string

## โมดูลหลัก

| โมดูล | รูปแบบ | เนื้อหา |
| --- | --- | --- |
| `meta=siteinfo` | query | ชื่อไซต์ ที่อยู่ ภาษา เวอร์ชัน โลโก้ |
| `meta=version` | query | เวอร์ชันโปรแกรม (`product` / `version` / `url`) |
| `list=allpages` | query | หน้า Pages ที่เผยแพร่แล้ว (ต้องใช้ปลั๊กอิน Pages) |
| `list=search` | query | ค้นหาหน้าที่เผยแพร่แล้ว (ต้องใช้ปลั๊กอิน Search) |
| `prop=info` | titles | ข้อมูลเมตาของหน้า |
| `prop=content` | titles | เนื้อหาหน้า พร้อม `contentmodel` (`markdown` หรือ `nomencode`) |
| `prop=revisions` | titles | ประวัติหน้า (ต้องใช้ปลั๊กอิน Pages) |

`allpages` / `info` / `content` / `revisions` ลงทะเบียนโดยปลั๊กอิน Pages ส่วน `search` ลงทะเบียนโดยปลั๊กอิน Search ถ้าไม่มีปลั๊กอิน โมดูลนั้นก็ไม่มี `meta=siteinfo` รับ `siprop` เป็น `general` / `extensions` / `skins` / `rights`; `rights` คืน `groups` ด้วย

รายการหน้าจาก `allpages` และ `info` มี `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` และ `updated_at` `prop=revisions` คืนเวอร์ชันจากใหม่ไปเก่า และ `content=1` จะแนบเนื้อหาและรูปแบบของแต่ละเวอร์ชัน การเปิดเผยประวัติเป็นไปตามการตั้งค่า `history` ของ Pages

## การจำกัดอัตราและการอนุญาต

- **120 ครั้ง / นาที / IP ทั้งเว็บไซต์** หากเกินจะได้ 429 + `Retry-After`.
- สิทธิ์การเข้าถึงเป็น `public` (ทุกคน), `admin` (เซสชันผู้ดูแลหรือโทเคน OAuth Bearer ของผู้ดูแล) หรือชื่อความสามารถเช่น `users.manage` (บัญชีของเซสชันหรือโทเคน OAuth ต้องมีความสามารถนั้น)
- โมดูลปลั๊กอินที่เขียนชื่อสิทธิ์ผิดจะ**กลายเป็น 500 ทันที** ไม่ปล่อยผ่านโดยค่าเริ่มต้น

## สวิตช์หลัก

`api.nomen_api` ใน "การตั้งค่า" ของส่วนหลัง โดยเปิดอยู่ตามค่าเริ่มต้น หากปิด ทั้ง `/nomen-api` จะส่งคืน 404—รวมถึงโมดูลที่ปลั๊กอินลงทะเบียนไว้ด้วย

หากเว็บไซต์เชื่อมต่ออินเทอร์เฟซนี้กับโปรแกรมภายนอก ให้ยืนยันก่อนปิด

## ข้อผิดพลาด

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | ความหมาย |
| --- | --- |
| `badvalue` | พารามิเตอร์ไม่ถูกต้อง (เช่น `format=xml`) |
| `missingparam` | ขาดพารามิเตอร์ที่จำเป็น |
| `nosuchaction` | ไม่มี action นี้ |
| `unknownmodule` | ไม่มีโมดูล meta / list / prop นี้ |
| `toomanyvalues` | หัวเรื่องมากเกินไปในطلبเดียว |
| `ratelimited` | เกินขีดจำกัดอัตรา |
| `api-disabled` | สวิตช์หลักปิดอยู่ |
| `permissiondenied` | สิทธิ์ไม่พอ |
| `internalerror` | ปลั๊กอินเขียนชื่อสิทธิ์หรือระดับการเข้าถึงผิด |

## เพิ่มโมดูลของคุณเอง

ดู [การพัฒนาปลั๊กอิน / API ของเว็บไซต์](plugin-dev/api.nomen).

## บนเว็บไซต์ที่ไม่มี URL rewriting

ที่อยู่จะเปลี่ยนเป็น:

```
/index.php?page=nomen-api&action=query&list=allpages
```

ส่วน `page=nomen-api` คือเส้นทาง ส่วนพารามิเตอร์ที่ตามมาเหมือนกับโหมดปกติ

## เวอร์ชันและแหล่งเผยแพร่

ทั้งสองนี้เป็นอินเทอร์เฟซเล็ก ๆ ที่แยกจาก `/nomen-api`:

| เอนด์พอยต์ | คำอธิบาย |
| --- | --- |
| `GET /api/version` | เวอร์ชันที่เว็บไซต์นี้ใช้งานจริง (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | แหล่งเผยแพร่ทางการ โดยปลั๊กอิน `official` ของเว็บไซต์ทางการเป็นผู้ให้บริการ เว็บไซต์ทั่วไปไม่มีโดยค่าเริ่มต้น |

แหล่งเผยแพร่ส่งคืน:

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` เรียงจากใหม่ไปเก่า ส่วน `support` แยกตามเวอร์ชันรอง

`priority` คือ `security` / `critical` / `normal` / `feature` ดูกฎการอัปเดตอัตโนมัติได้ที่ [การอัปเดตอัตโนมัติ](ops/auto-update.nomen)

## ข้อควรระวัง

- **`formatversion`**: รูปแบบที่ส่งคืนจะเป็นแบบ `formatversion=2` (อาร์เรย์ของวัตถุ) เสมอ และไม่รู้จักพารามิเตอร์ `formatversion`
- **`continue`**: เมื่อรายการไม่พอดี จะมี `continue` รวมอยู่ด้วย ไคลเอนต์ใช้เพื่อเปลี่ยนหน้า——อย่าคำนวณ offset เอง
- **ส่ง `titles` จำนวนมากในครั้งเดียว**: หลักสิบไม่มีปัญหา หลักพันจะหมดเวลา——ให้แบ่งส่ง
- **โมดูล `admin` ใช้โทเคน OAuth**: โทเคนต้องออกโดยบัญชีผู้ดูแลระบบ โทเคนของผู้ใช้ทั่วไปก็จะได้ 403 เช่นกัน

## รายการตรวจสอบ

- [ ] `action=help` สามารถแสดงรายการโมดูลได้
- [ ] โปรแกรมภายนอกใช้ `/nomen-api` แทนการอ่านฐานข้อมูลโดยตรง
- [ ] ขีดจำกัดอัตราเพียงพอ (120 ครั้ง / นาที / IP)
- [ ] ได้แจ้งให้ทราบก่อนปิดสวิตช์หลัก
- [ ] โมดูลที่มีข้อมูลส่วนตัวทั้งหมดระบุเป็น `admin`
