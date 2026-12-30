<h1>API ของเว็บไซต์</h1>

`/nomen-api` เป็นอินเทอร์เฟซแบบอ่านอย่างเดียวสำหรับให้โปรแกรมภายนอกดึงข้อมูล พารามิเตอร์เป็นไปตามธรรมเนียมของ MediaWiki: `action=query` บวกกับ `meta` / `list` / `titles` แกนมีโมดูลข้อมูลไซต์และเวอร์ชัน ส่วนโมดูลเกี่ยวกับหน้าจะลงทะเบียน توسطปลั๊กอิน Pages เอง — ปลั๊กอินอื่นก็สามารถแนบโมดูลของตัวเองใน `boot` ได้แบบเดียวกัน

## การลงทะเบียน

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

เมธอดลงทะเบียนทั้งสี่มีลายเซ็นเดียวกัน: `(name, callback, access, description, parameters)` `parameters` จับคู่ชื่อพารามิเตอร์กับคำอธิบายภาษาอังกฤษและแสดงตามนั้นใน `action=help`; เขียนคำอธิบายและข้อความข้อผิดพลาดเป็นภาษาอังกฤษ — ผลลัพธ์ของ API ไม่ถูกแปล สิทธิ์การเข้าถึงมีสามค่า:

| ค่า | ใครอ่านได้ |
| --- | --- |
| `public` | ผู้ไม่ระบุตัวตนก็อ่านได้ |
| `admin` | เซสชันผู้ดูแลระบบ หรือ `Authorization: Bearer` ที่มีโทเคน OAuth ของผู้ดูแลระบบ |
| ชื่อความสามารถ เช่น `users.manage` | บัญชีที่ตรงกับเซสชันหรือโทเคนมีความสามารถนี้ (จดทะเบียนด้วย `Permissions::register()` ก่อน) |

**เขียนชื่อสิทธิ์ผิดจะกลายเป็น 500 ทันที** จะไม่ถูกปล่อยผ่านเป็น public นี่คือความตั้งใจ: ข้อผิดพลาดในการตรวจสิทธิ์ต้องส่งเสียงดัง

ชื่อความสามารถจดทะเบียนใน `boot()` ของปลั๊กอิน หน้า «สิทธิ์» ในแผงผู้ดูแลระบบจะมีคอลัมน์เพิ่มขึ้นมา และผู้ดูแลเว็บไซต์เป็นผู้ตัดสินใจให้กลุ่มไหน:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## โมดูลสี่ประเภท

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

อาร์เรย์ที่ส่งกลับถูกใช้เป็น response body โดยตรง

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

อาร์เรย์ที่ส่งกลับถูกผสานเข้า `query` ถ้ามีคีย์ `continue` จะถูกย้ายขึ้นไปชั้นบนสุด (เหมือน MediaWiki) เพื่อให้ไคลเอ็นต์ใช้แบ่งหน้า

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

แกนกลางประกอบ `query.pages` ตามลำดับของ `titles` และรายการที่ไม่มีในผลลัพธ์จะถูกทำเครื่องหมาย `missing` **ลำดับถูกรับประกันโดยแกนกลาง** คุณแค่ส่งอาร์เรย์มา

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

ถูกผสานเข้าในชั้นเดียวกันกับ `query` เหมาะกับ «สถิติเล็ก ๆ ระดับไซต์»

## พารามิเตอร์

`$params` เก็บพารามิเตอร์สตริงดิบที่รวมแล้ว (`$_GET` + `$_POST`); `limit`, `offset` ฯลฯ ต้องแยกวิเคราะห์และจำกัดขอบเขตเอง **อย่าสมมติว่าคีย์ที่ไม่ได้ส่งมามีอยู่** — กำหนดค่าเริ่มต้นให้ทุกตัว เฉพาะ callback ของ `prop` ที่ได้รับอาร์เรย์ `titles` ที่แยกแล้ว (ด้วย `|`) `titles` เป็นอาร์เรย์ (คั่นด้วย `|`) **อย่าผูกขาดว่าคีย์ที่ไม่ได้ส่งมาจะมีอยู่** ให้ค่าเริ่มต้นไว้ทั้งหมด

`limit` กำหนดขีดสูงสุดเอง อย่าให้คำขอครั้งเดียวดึงทั้งตารางออกมา — API เป็นแบบสาธารณะ จะถูกสแกน

## ข้อผิดพลาด

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

ผลลัพธ์มีรูปแบบเดียวกัน:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` จะเรียก `exit` ทันที จึงไม่ต้อง `return` อีก

## การเขียน

แกนกลางจัดการเฉพาะสิทธิ์**อ่าน**เท่านั้น ถ้าต้องการให้อินเทอร์เฟซแบบเขียน ให้ตรวจสอบสิทธิ์ด้วยตัวเอง:

- เซสชัน + CSRF: `Api::requireAdmin()` ดูแลสิทธิ์ CSRF ตรวจเองด้วย `Csrf::verify()`
- โทเคน Bearer: ออกแบบเอง อย่าใช้โทเคนของคนอื่นใน `oauth_access_tokens` ซ้ำ

วางอินเทอร์เฟซแบบเขียนบน `/nomen-api` ต้องระมัดระวัง: สวิตช์หลักของมันถูกออกแบบมาสำหรับ «ข้อมูลอ่านอย่างเดียว» เมื่อผู้ดูแลเว็บไซต์ปิดมัน อินเทอร์เฟซแบบเขียนของคุณก็หายไปด้วย ถ้าต้องการเขียนออปชั่น โดยทั่วไปเปิด route ธรรมดาแยกอีกเส้นหนึ่งจะชัดเจนกว่า

## สวิตช์หลัก

ใน «การตั้งค่า» ของแผงผู้ดูแลระบบมี `api.nomen_api` เปิดอยู่ตามค่าเริ่มต้น เมื่อปิดแล้วทั้ง `/nomen-api` จะคืนค่า 404 รวมถึงโมดูลที่คุณจดทะเบียนไว้

`action=help` แสดงโมดูลที่ติดตั้งทั้งหมดพร้อมคำอธิบาย สิทธิ์ และคำอธิบายพารามิเตอร์ — **เขียนคำอธิบาย (อาร์กิวเมนต์ที่สี่) และคำอธิบายพารามิเตอร์ (อาร์กิวเมนต์ที่ห้า) เป็นภาษาอังกฤษ**; คำอธิบายและข้อความข้อผิดพลาดไม่ผ่าน `t()`

## ลองใช้

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

เมื่อเว็บไซต์ในเครื่องไม่มี pretty URL เส้นทางคือ `/index.php?page=nomen-api&action=...` (ดู [โหมดไม่มี pretty URL](../config.nomen))

## รายการตรวจสอบ

- [ ] โมดูลทุกตัวมีคำอธิบาย อ่านแล้วเข้าใจได้ใน `action=help`
- [ ] `limit` มีขีดสูงสุด
- [ ] `titles` ส่ง 200 ค่าครั้งเดียวไม่พัง (สอบถามเป็นชุด)
- [ ] โมดูลสาธารณะไม่มีข้อมูลส่วนตัวของผู้ใช้ (อย่าเปิดเผยอีเมล, IP หรือ id ภายใน)
