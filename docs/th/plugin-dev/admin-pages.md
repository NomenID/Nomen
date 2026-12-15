<h1>หน้าแอดมิน</h1>

เชลล์ของแอดมินเป็นแอปพลิเคชัน Vue แบบหน้าเดียว ส่วนหน้าเพจของปลั๊กอินยังเป็น**HTML ที่เซิร์ฟเวอร์ส่งกลับ**: ฟรอนต์เอนด์ดึง `{title, description, tabs, body}` จาก `/api/admin/plugin/<slug>` แล้วใส่ `body` ลงในแผงควบคุม ดังนั้นปลั๊กอินไม่ต้องเข้าใจ Vue แค่ส่ง HTML ออกมาก็พอ

## การลงทะเบียน

เขียนในไฟล์ manifest:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

หรือเขียนโค้ดใน `boot` (เทียบเท่า):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| ฟิลด์ | คำอธิบาย |
| --- | --- |
| `title` | ชื่อหน้า เขียนเป็นประโยคภาษาอังกฤษต้นฉบับ ตอนเรนเดอร์ผ่าน `t()` |
| `description` | บรรทัดคำอธิบายใต้ชื่อหน้า ผ่าน `t()` เช่นกัน |
| `handler` | คืนค่า string HTML |
| `menu` | string = ข้อความเมนู; `false` = ไม่เข้าเมนู เข้าถึงได้โดยตรงที่ `/admin/<slug>` เท่านั้น |
| `ability` | ไม่บังคับ ความสามารถที่ต้องใช้เพื่อดูหน้าและเรียก API ข้อมูล (เช่น `bookmarks.manage`) หากไม่ระบุจะต้องการเพียง `admin.access` เมนู `/api/admin/plugin/<slug>` และคอนโทรลเลอร์จะถูกกั้นตามค่านี้ |
| `group` | ชื่อกลุ่มแถบด้านข้าง ถ้าไม่เขียนจะเรียงราบไปกับหน้าแกนกลาง |
| `order` | ยิ่งน้อยยิ่งอยู่หน้า หน้าแกนกลางใช้ 10–30 |

slug ใช้ได้เฉพาะ `a-z` `0-9` และยัติภังค์ หากเขียนผิดจะมีบันทึกในล็อกและหน้าจะไม่ถูกลงทะเบียน เมื่อลงทะเบียนเส้นทางของปลายทาง POST ที่ส่งจากฟอร์มเอง ต้องใส่มิดเดิลแวร์ความสามารถเดียวกันด้วย อย่ากั้นเฉพาะ API ของหน้า

## แท็บ

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

เมื่อมี `tabs` จะไม่ใช้ `handler` อีกต่อไป ฟรอนต์เอนด์สลับแท็บด้วยการเปลี่ยน `?tab=<id>` แล้วดึง JSON ใหม่ ดังนั้น handler ของแต่ละแท็บต้องเรนเดอร์ได้อย่างอิสระ

## ฟอร์ม

เพิ่ม `data-admin-ajax` ให้ฟอร์ม การส่งจะถูกจัดการโดยเชลล์: ส่ง POST ไปที่ `action` ของฟอร์ม แล้วเมื่อสำเร็จแผงควบคุมจะรีเฟรชอัตโนมัติ

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- ถ้าอยากให้มีกล่องยืนยันขึ้นมาก่อน: `data-admin-confirm="Delete this bookmark?"` (ข้อความจะถูก escape จึงเขียนข้อความตรงๆ ได้เลย)
- ถ้าอยากกลับไปหน้าแอดมินหลังประมวลผล: ใส่ `<input type="hidden" name="_return" value="admin">` ในฟอร์ม แล้วจัดการเองในคอนโทรลเลอร์
- **ต้องมี CSRF**: `Csrf::field()` จะส่งออกฟิลด์ที่ซ่อนอยู่ ในฟังก์ชันประมวลผลใช้ `Csrf::verify()`
- ลิงก์ที่ชี้ไป `/admin/...` จะถูก SPA จัดการ ลิงก์ภายนอกเพิ่ม `target="_blank"`

## สไตล์

แอดมินมีชุดคลาสมาให้ ใช้ตรงๆ ได้เลย อย่าเขียนชุดใหม่

| คลาส | ใช้ทำอะไร |
| --- | --- |
| `a-card` | คอนเทนเนอร์การ์ดสีขาว |
| `a-table` | ตาราง |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | ปุ่ม |
| `a-input` / `a-select` / `a-textarea` | คอมโพเนนต์ฟอร์ม |
| `a-field` | ตัวห่อเลเบล + คอมโพเนนต์ |
| `a-tabs` | แถบแท็บ |
| `a-empty` | สถานะว่าง |

ต้องใช้ CSS / JS เพิ่มเติม:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

ทั้งสองอย่างส่งออกเฉพาะในเลย์เอาต์ของแอดมินเท่านั้น พาธเป็นที่อยู่สัมพันธ์กับรากของไซต์ ไม่ใช่ไดเรกทอรีของปลั๊กอิน

## แก้หน้าแอดมินของแกนกลาง

ทุกรายการในแอดมินเปิด `filter` ไว้ ปลั๊กอินเพิ่มข้อมูลได้ (แต่ลบความหมายของฟิลด์แกนกลางไม่ได้):

| ฮุก | ได้รับอะไร | เพิ่มอะไร |
| --- | --- | --- |
| `admin.menu.items` | รายการเมนูแถบด้านข้าง | รายการเมนูแบบกำหนดเอง (แบบที่ไม่เข้ารีจิสทรี `pages`) |
| `admin.dashboard.stats` | ตัวเลขสถิติของหน้าภาพรวม | ตัดบัญชีพิเศษออกตามเกณฑ์ของไซต์ |
| `admin.dashboard.cards` | การ์ดสถิติของหน้าภาพรวม | การ์ดตัวนับของปลั๊กอินเอง |
| `admin.dashboard.online` | ผู้ใช้ออนไลน์ | กรองรายการออนไลน์ |
| `admin.dashboard.recent_logs` | กิจกรรมล่าสุด | กรองล็อกล่าสุด |
| `admin.dashboard.site` | บล็อกข้อมูลไซต์ในหน้าภาพรวม | ส่วนเสริมเช่นสถานะการทำงาน เวอร์ชัน |
| `admin.dashboard.news` | การ์ดข่าวของหน้าภาพรวม | ประกาศ / ข่าวของปลั๊กอินเอง |
| `admin.dashboard.data` | ข้อมูลทั้งหมดของหน้าภาพรวม | ทางเลือกสุดท้าย: แก้ฟิลด์หรือแบ่งหน้า |
| `admin.site_health.tests` | รายการทดสอบสุขภาพไซต์ | การตรวจสุขภาพของปลั๊กอินเอง |
| `admin.users.query` | คิวรีรายการผู้ใช้ | เพิ่ม `where` / `from` / `order` |
| `admin.users.filters` | ตัวเลือกตัวกรองของรายการผู้ใช้ | เพิ่มตัวเลือกตัวกรอง |
| `admin.users.sorts` | ตัวเลือกการเรียงของรายการผู้ใช้ | เพิ่มวิธีเรียงลำดับ |
| `admin.users.rows` | แถวของรายการผู้ใช้ | เพิ่มคอลัมน์ข้อมูลให้ผู้ใช้แต่ละคน |
| `admin.users.data` | ข้อมูลทั้งหมดของรายการผู้ใช้ | ทางเลือกสุดท้าย: แก้ฟิลด์หรือแบ่งหน้า |
| `admin.user.detail` | payload รายละเอียดผู้ใช้ | เพิ่มบล็อกในหน้าดูรายละเอียด |
| `admin.apps.list` / `admin.apps.detail` | รายการ / รายละเอียดแอป | เหมือนข้างบน |
| `admin.logs.rows` | แถวของล็อกกิจกรรม | เหมือนข้างบน |
| `admin.settings.data` | ข้อมูลหน้าตั้งค่า | เพิ่มส่วนในหน้าตั้งค่า |
| `admin.settings.saved` | ค่าตั้งค่าที่บันทึกแล้ว | บันทึกลงฐานข้อมูลหรือล้างแคชตามนั้น |
| `admin.plugin.page.body` | HTML ของหน้าแอดมินปลั๊กอิน | เพิ่มอะไรบางอย่างในหน้าของปลั๊กอินอื่น (ใช้น้อย) |

### คิวรีรายการผู้ใช้

`admin.users.query` รับ `select`, `from`, `where`, `params`, `order`, `limit`, `offset` และ `search` / `filter` / `sort` / `page` แล้วคืนโครงสร้างเดียวกัน `where` เป็นอาร์เรย์ของเศษ SQL และ `params` เป็นตัวยึดตำแหน่งแบบมีชื่อ `from` กับ `order` ถูกแปะลงใน SQL ตามเดิม ปลั๊กอินต้องรับผิดชอบความปลอดภัยเอง เวลากรองด้วยตารางที่เกี่ยวข้องใช้ `EXISTS` อย่า JOIN แบบหนึ่ง-ต่อ-หลาย เพราะยอดรวมของการแบ่งหน้าจะซ้ำ เพิ่มตัวเลือกตัวกรองใน `admin.users.filters` และในคิวรีให้เพิ่ม `where` ที่ตรงกันตาม `filter`

### รูปแบบการทดสอบสุขภาพไซต์

แต่ละรายการที่เพิ่มเข้า `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` ปลั๊กอินแปลเอง แกนกลางแค่จัดหมวดหมู่และแสดงผล

รายการข่าวในหน้าภาพรวม (`admin.dashboard.news`) ใช้ `{id, title, date, url, priority, summary}` `priority` ใช้ `security` / `critical` / `normal` / `feature` ซึ่งมีผลกับสีป้ายเท่านั้น

เวลเพิ่มฟิลด์ใน `admin.users.rows` ระวัง: **อย่าใส่ค่าที่อ่อนไหว** เพราะรายการในแอดมินจะถูกส่งออกเป็น CSV

## ตัวอย่างที่สมบูรณ์

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

ที่อยู่ของ `save` ไม่ใช่หน้า `/admin/...` แต่เป็น route POST ธรรมดา ลงทะเบียนใน `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

เป้าหมาย POST ของฟอร์มแอดมินเป็นที่อยู่ใดก็ได้ `data-admin-ajax` แค่ต้องการให้คืน JSON
