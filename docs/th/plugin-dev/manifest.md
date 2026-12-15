<h1>ฟิลด์ของ manifest</h1>

`plugin.json` คือ JSON แบบเข้มงวด (ไม่สามารถเขียนคอมเมนต์ `//` ได้ — แค่หนึ่งบรรทัดที่ผิดก็จะทำให้ปลั๊กอินทั้งตัวไม่โหลด) อย่างน้อยคุณต้องมี `name`, `version` และ อย่างน้อยหนึ่งรายการจาก `autoload` / `boot` ที่เหลือเพิ่มตามความจำเป็น

manifest ของโครงร่าง (skeleton):

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## ภาพรวมฟิลด์

| ฟิลด์ | ประเภท | คำอธิบาย |
| --- | --- | --- |
| `name` | สตริง | ชื่อที่แสดง อยู่ในรายการของ `/special/version` |
| `version` | สตริง | หมายเลขเวอร์ชันของปลั๊กอินเอง ไม่เกี่ยวข้องกับเวอร์ชันคอร์ |
| `description` | สตริง | **เขียนเป็นประโยคต้นฉบับภาษาอังกฤษ** เมื่อเรนเดอร์จะผ่าน `t()` คำแปลวางไว้ใน `i18n/<ภาษา>.json` |
| `license` | สตริง | ตัวระบุ SPDX เช่น `Apache-2.0`, `GPL-3.0-only` |
| `author` | อาร์เรย์ | ชื่อผู้เขียน หนึ่งคนหรือมากกว่า |
| `homepage` | สตริง | URL ของหน้าแนะนำปลั๊กอิน เชื่อมโยงจาก `/special/version` |
| `requires.Nomen` | สตริง | ข้อจำกัดเวอร์ชัน เช่น `>=1.2.0`, `>=1.5` ถ้าไม่เป็นไปตาม จะข้ามปลั๊กอินทั้งตัว |
| `requires.php` | อาร์เรย์ | เอ็กซ์เทนชัน PHP ที่ต้องการ ถ้าขาดหนึ่งก็ข้าม เช่น `["curl", "fileinfo"]` |
| `autoload` | ออบเจกต์ | PSR-4: คำนำหน้าเนมสเปซ → ไดเรกทอรี เทียบกับรากของปลั๊กอิน |
| `boot` | อาร์เรย์ | `[คลาส, เมธอด]` เรียกหนึ่งครั้งหลังจากลงทะเบียนทั้งหมดเสร็จ |
| `hooks` | ออบเจกต์ | ชื่ออีเวนต์ → คอลแบ็ก ดู [ฮุก](hooks.nomen) |
| `nomenCode` | ออบเจกต์ | ลงทะเบียนแท็ก / ฟังก์ชัน / ไดเรกทีฟของ NomenCode ใน manifest |
| `provides` | ออบเจกต์ | ฮุกที่คุณจะเรียก → คำอธิบาย ต้องเริ่มต้นด้วย slug ของปลั๊กอินบวกจุด ดู [ฮุกของตัวเอง](hooks.md#ฮุกของตัวเอง) |
| `specialPages` | ออบเจกต์ | หน้า `/special/<slug>` |
| `adminPages` | ออบเจกต์ | หน้า `/admin/<slug>` |
| `mounts` | ออบเจกต์ | การประกาศจุดเชื่อมต่อสาธารณะ หน้า «จุดเมานต์ปลั๊กอิน» ในแผงผู้ดูแลสามารถดูและเปลี่ยนพาธได้ |
| `requires.plugins` | ออบเจกต์ | ปลั๊กอินอื่นที่คุณพึ่งพา กำหนดลำดับการโหลด ถ้าไม่มีก็ไม่โหลด |
| `requires.message` | สตริง | อธิบายเงื่อนไขก่อนหน้าด้วย NomenCode ถ้าไม่เขียน แผงผู้ดูแลจะแสดงสถานะโดยอัตโนมัติตามความสัมพันธ์ |
| `permissions` | ออบเจกต์ | ประกาศความสามารถ (ability) และการอนุญาตเริ่มต้น |
| `settings` | ออบเจกต์ | ประกาศฟิลด์การตั้งค่า คอร์รับผิดชอบการตรวจสอบและจัดเก็บ |
| `assets` | ออบเจกต์ | ประกาศสไตล์ / สคริปต์ พร้อมความสัมพันธ์และเงื่อนไขหน้า |
| `schedule` | ออบเจกต์ | ประกาศงานตามกำหนดเวลา |
| `lifecycle` | ออบเจกต์ | คอลแบ็กเปิดใช้งาน / ปิดใช้งาน / อัปเกรด / ถอนการติดตั้ง |

## requires สองประเภท

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

การเปรียบเทียบเวอร์ชันใช้ `version_compare` ของ PHP ทุกรูปแบบ เช่น `>=`, `<`, `^` เป็นที่ยอมรับ ในหมายเลขเวอร์ชัน quick-build (`1.5.0+qb.20261112`) ส่วนหลัง `+` จะถูกตัดออกก่อนเปรียบเทียบ ดังนั้นการพัฒนากับเวอร์ชัน qb ไม่ต้องเปลี่ยนข้อจำกัด

**เงื่อนไขที่ไม่เป็นไปตามจะไม่แสดงหน้า error** — แค่หนึ่งบรรทัดใน `error_log` และ `php bin/nomen plugins list` แสดง `ไม่ได้เปิดใช้งาน` หรือ `เปิดใช้งานแล้วแต่โหลดล้มเหลว` ถ้าสงสัยว่าทำไมปลั๊กอินไม่ตอบสนอง ให้เริ่มจากที่นี่

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

คำนำหน้าต้องลงท้ายด้วย `\\` (แบ็กสแลชที่ escape ใน JSON) คลาส `Nomen\Plugin\Example\Hooks` ตรงกับ `src/Hooks.php` ชื่อไฟล์และชื่อคลาสต้องตรงกันทุกตัวอักษร รวมถึงตัวพิมพ์ใหญ่/เล็ก — Linux ไวต่อตัวพิมพ์ และการทดสอบด้วยตัวพิมพ์เล็กบน Windows จะหลอกคุณ

ปลั๊กอินหนึ่งตัวสามารถลงทะเบียนหลายคำนำหน้า หรือเขียนแบบที่ไม่ต้องใช้ไดเรกทอรี `src/` เลย (ฟังก์ชันฮุกแท้ ๆ เขียนไว้ใน `boot`)

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

ลำดับการลงทะเบียน: `autoload` → `hooks` → `provides` (แค่ลงทะเบียน) → `specialPages` → `adminPages` → `mounts` → **`boot`** ดังนั้น `boot` สามารถใช้ทุกอย่างที่ลงทะเบียนไว้แล้วได้โดยตรง แต่โค้ดในฮุกไม่สามารถถือว่า `boot` ได้ทำงานแล้ว (`boot` ทำงานเป็นรายสุดท้าย)

`boot` เหมาะสำหรับ: ลงทะเบียนเส้นทาง (`Plugins::route()`) ลงทะเบียนหน้าแอดมิน (`Admin::page()`) ลงทะเบียนคำสั่ง (`Plugins::command()`) และลงทะเบียนไดรเวอร์แคช (`Cache::registerDriver()`)

ไม่เหมาะสำหรับ: คิวรีฐานข้อมูล การส่งอีเมล การเขียนล็อก `boot` ทำงานทุกครั้งที่มีคำขอ

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- ที่อยู่คือ `/special/<slug>` โดย slug คือคีย์ตรงนี้
- `title` เขียนเป็นประโยคต้นฉบับภาษาอังกฤษและผ่าน `t()` เมื่อเรนเดอร์
- `access` เป็น `public` `auth` `admin` หรือ `can:bookmarks.manage` (หากต้องการให้ผ่านได้แบบใดแบบหนึ่ง ให้เขียน `can:a|b`) `admin` ต้องล็อกอินแล้วและเป็นผู้ดูแลระบบ `can:` ต้องล็อกอินแล้วและมีความสามารถนั้น มิฉะนั้น 302 ไปหน้าเข้าสู่ระบบหรือ 403
- `handler` คืนสตริง HTML คอร์วางมันลงในโครงของหน้าพิเศษ (`templates/special.php`)

รายละเอียดใน [หน้าและเส้นทาง](pages-and-routes.nomen)

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` ถ้าเป็นสตริงคือข้อความเมนู ถ้าเป็น `false` หน้าจะไม่เข้าเมนู (เข้าถึงได้โดยตรงที่ `/admin/<slug>` เท่านั้น)
- `ability` คือความสามารถที่ต้องใช้เพื่อดูหน้าและเรียก API ข้อมูล หากไม่ระบุจะต้องการเพียง `admin.access` เมนู API ของหน้า และคอนโทรลเลอร์จะถูกกั้นตามค่านี้
- `group` คือชื่อกลุ่มในแถบข้าง ถ้าไม่เขียน หน้าจะเรียงราบติดกับหน้าของคอร์
- ยิ่ง `order` เล็กลงเท่าไร ปรากฏยิ่งข้างหน้า

รายละเอียดใน [หน้าผู้ดูแลระบบ](admin-pages.nomen)

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

จุดเชื่อมต่อคือ **การประกาศจุดเข้าสาธารณะ** ไม่ใช่เส้นทาง หน้าที่ของมัน: หน้า «จุดเมานต์ปลั๊กอิน» ในแผงผู้ดูแลแสดงว่าปลั๊กอินครอบครองที่อยู่ใด และเจ้าของเว็บไซต์สามารถเปลี่ยนพาธได้ หลังเปลี่ยนจะเขียนกลับไปที่ `config/plugins/<slug>.json` และปลั๊กอินอ่านใหม่ด้วย `Plugins::config()`

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

เส้นทางจริงยังต้องลงทะเบียนใน `boot` ด้วย `Plugins::route()` โดยพาธนำมาจาก `mountUrl()` — อย่าเขียนตายตัว

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- ตอนเริ่มต้น ลำดับจะจัดเรียงตามตารางนี้ ปลั๊กอินที่ถูกพึ่งพาจะโหลดก่อน
- ความสัมพันธ์ที่ไม่ได้ติดตั้ง ไม่ได้เปิดใช้งาน หรือไม่ตรงตามเวอร์ชัน หมายความว่า **ปลั๊กอินนี้ไม่โหลดเลย** เหตุผลเห็นได้ใน `error_log` และ `plugins list`
- รูปแบบข้อจำกัดเหมือน `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2` สตริงว่างหมายถึงเวอร์ชันใดก็ได้
- การผสานรวมแบบ «มีก็ใช้ ไม่มีก็ทำงานได้» ไม่ควรเขียนตรงนี้ ตัดสินใจด้วย `class_exists` / ฮุก

## requires.message

ไม่บังคับ ชิ้นส่วน NomenCode ที่อธิบายว่าทำไมต้องใช้ปลั๊กอินเหล่านี้ หน้า `/special/plugins` ในแผงผู้ดูแลเรนเดอร์มันเป็นข้อความอธิบาย ถ้าไม่เขียน: ถ้ามีความสัมพันธ์ จะแสดงป้ายสถานะ (เปิดใช้งานแล้ว / ยังไม่ติดตั้ง / เวอร์ชันเก่าเกินไป / โหลดล้มเหลว) ถ้าไม่มีความสัมพันธ์ จะแสดง «ไม่มีปลั๊กอินที่ต้องมีก่อน»

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` เขียนเป็นประโยคต้นฉบับภาษาอังกฤษและผ่าน `t()` ก่อนเรนเดอร์ เพื่อแปล ให้คัดลอกทั้งประโยค (รวมถึงไวยากรณ์ `{}`) ลงใน `i18n/<ภาษา>.json` ของปลั๊กอินเอง ไวยากรณ์ดูใน [NomenCode](../nomencode.nomen)

## nomenCode

ปลั๊กอินสามารถลงทะเบียนไวยากรณ์ NomenCode ของตัวเองได้โดยไม่ต้องแตะคอร์ เมื่อติดตั้ง เปิดใช้งาน และเชื่อมต่อ autoload แล้ว คอร์จะลงทะเบียนจากตารางนี้:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}` คอลแบ็ก `($inner, $context)`
- `functions`: `{references}` / `{references:อาร์กิวเมนต์|อาร์กิวเมนต์}` คอลแบ็ก `($args, $context)`
- `directives`: `@cite|...` ค่าเหมือนกับตัวเลือกของ `NomenCode::registerDirective()` ถ้าต้องการใช้งานแบบเปลือย เขียน `"bare": true`
- คอลแบ็กที่คืนสตริงจะถูก escape เป็นข้อความธรรมดา การคืน `['html' => ...]` จะส่งออกตามเดิม
- คุณยังสามารถเรียก `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` โดยตรงใน `boot` ได้ ผลเหมือนกัน ไวยากรณ์ดูใน [NomenCode](../nomencode.nomen)

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- ชื่อความสามารถใช้ตัวอักษรพิมพ์เล็ก ตัวเลข และจุด แนะนำให้มีคำนำหน้าปลั๊กอิน (`bookmarks.`) เพื่อไม่ให้ชนกับคอร์หรือปลั๊กอินอื่น
- `label` / `description` คือคีย์พจนานุกรม ผ่าน `t()` เมื่อเรนเดอร์
- `defaults` เติมเฉพาะช่องว่างที่ไม่มีใครกำหนด กฎที่เขียนในแผงผู้ดูแลและ `config/permissions.php` ต่างก็ชนะมันได้ อัปเกรดปลั๊กอินที่เปลี่ยนค่าเริ่มต้นจะไม่ย้อนกลับการเปลี่ยนแปลงของเจ้าของเว็บไซต์อย่างเงียบ ๆ
- การตัดสินยังคงดูเฉพาะความสามารถ: มิดเดิลแวร์เส้นทางเขียน `['can:bookmarks.manage']` หรือในโค้ด `Gate::can('bookmarks.manage')` หากต้องการความสามารถใดก็ได้ ใช้ `Gate::canAny()` / `Gate::userCanAny()` หรือมิดเดิลแวร์ `can:a|b`
- การตรวจสอบความเป็นเจ้าของลงทะเบียนใน `boot` โดยเรียก `Permissions::register('bookmarks.edit', [...], $checker)` หรือใช้ `Permissions::owns()` โดยตรง
- ฮุกตัวกรอง `gate.groups` เพิ่มหรือลบกลุ่มให้ผู้ใช้ตามแหล่งภายนอกได้; `permissions.changed` ทำงานหลังกฎ บทบาท กลุ่มที่กำหนดเอง และสมาชิกภาพเปลี่ยน ใช้ล้างแคชหรือซิงก์ระบบภายนอก ทั้งคู่ใช้เฉพาะในโค้ดปลั๊กอินฝั่งเซิร์ฟเวอร์

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| คีย์ | คำอธิบาย |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | ใช้เมื่อยังไม่มีค่าที่จัดเก็บ ค่าไม่ถูกต้องจะย้อนกลับเป็นค่าเริ่มต้นของประเภทและบันทึกในล็อก |
| `label` / `description` | คีย์พจนานุกรม |
| `required` | ปฏิเสธการบันทึกเมื่อส่งค่าว่าง |
| `secret` | ไม่แสดงย้อนกลับเมื่อส่งออกจากแผงผู้ดูแล แสดงแค่มาสก์ |
| `min` / `max` | ช่วงสำหรับฟิลด์ตัวเลข |
| `max_length` | ความยาวตัดทอนสำหรับสตริง |
| `pattern` | regex ที่สตริงต้องตรงตาม เช่น `/^[a-z0-9-]+$/` |
| `options` | ค่าตัวเลือกสำหรับ `enum` |

ค่าอยู่ใน `config/plugins/<slug>.settings.json` ไม่ใช่ในไดเรกทอรีของปลั๊กอิน ดังนั้นการอัปเกรดปลั๊กอินจะไม่เขียนทับ อ่านและเขียน:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

บรรทัดคำสั่งก็สามารถเปลี่ยนได้:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- พาธสัมพันธ์กับไดเรกทอรี `assets/` ของปลั๊กอิน `styles` รับเฉพาะ `.css` และ `scripts` รับเฉพาะ `.js`
- `deps` รับประกันลำดับโดยชี้ไปที่ไฟล์อื่นประเภทเดียวกัน พิมพ์ผิดก็แค่บันทึกในล็อก ทรัพยากรไม่หาย
- `when` คือตัวแทนพาธ `*` ตรงกับอักขระใดก็ได้ ถ้าไม่เขียน จะโหลดทั่วทั้งเว็บไซต์ `/admin*` ตรงกับทั้ง `/admin` และ `/admin/users`
- ยิ่ง `priority` เล็กลงเท่าไร จะถูกส่งออกก่อน เปรียบเทียบเฉพาะระหว่างทรัพยากรที่ไม่มีความสัมพันธ์กัน
- คุณยังสามารถลงทะเบียนแบบไดนามิกใน `boot` ด้วย `Plugins::style()` / `Plugins::script()` ทั้งสองแบบจะรวมกันและลบรายการซ้ำ

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- id งานที่ไม่มีจุดจะได้รับคำนำหน้า `<slug>.` อัตโนมัติ `every` เป็นวินาที ขั้นต่ำ 30
- `daily_at` ใช้ `HH:MM` ของเขตเวลาของเว็บไซต์ เลือกอย่างใดอย่างหนึ่งระหว่างมันกับ `every`
- งานจะปรากฏในรายการงานบนหน้าตั้งค่าของแผงผู้ดูแล และจะถูกเรียกใช้ด้วย `php bin/nomen schedule run` ด้วย
- ถ้าต้องการควบคุมมากขึ้น (ลงทะเบียนแบบไดนามิก เพิ่มงานตามเงื่อนไข) ฮุก `schedule.tasks` ยังใช้ได้

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- ทำงานเฉพาะจาก `php bin/nomen plugins enable/disable/upgrade/uninstall` คำขอปกติไม่แตะมัน
- ลำดับ: ไมเกรชัน → `install` (ครั้งแรกเท่านั้น) → `enable` `enable` รับอาร์กิวเมนต์หนึ่งตัวบอกว่าเป็นการติดตั้งครั้งแรกหรือไม่
- `upgrade($from, $to)` ถูกเรียกเฉพาะเมื่อหมายเลขเวอร์ชันของ manifest เปลี่ยน `$purge` ใน `uninstall($purge)` หมายความว่าเจ้าของเว็บไซต์ขอให้ล้างการตั้งค่าเว็บไซต์
- ถ้าคอลแบ็กขว้าง exception การเปิดใช้งาน / ปิดใช้งานจะหยุด รายการ `enabled` จะไม่ถูกเขียน
- รายละเอียดและวิธีย้อนกลับดูใน [วงจรชีวิต](lifecycle.nomen)

## ข้อผิดพลาดทั่วไป

| อาการ | สาเหตุ |
| --- | --- |
| รายการปลั๊กอินแสดง `เปิดใช้งานแล้วแต่โหลดล้มเหลว` และล็อกบอก «ไม่สามารถเรียกใช้» | ชื่อคลาสหรือเมธอดใน `hooks` พิมพ์ผิด หรือคำนำหน้า `autoload` ไม่ตรงกับ `namespace` |
| เปลี่ยนแล้วไม่เห็นผล | ไฟล์มีอยู่ แต่ไม่ได้เพิ่มใน `enabled` หรือ opcache ยังไม่รีเฟรช |
| `plugin.json` เขียน `specialPages` ไว้แต่ 404 | ถ้าตัวพิมพ์ของคีย์ถูกต้อง ให้ดูว่า `handler` เรียกใช้ได้หรือไม่ slug ของหน้าพิเศษตรงกันด้วยตัวพิมพ์เล็ก |
| คำอธิบายบนเว็บไซต์จีนยังเป็นภาษาอังกฤษ | `i18n/zh-hans.json` ขาดรายการนี้ คีย์ของ `description` คือประโยคต้นฉบับภาษาอังกฤษเอง |

เมื่ออ่านการตั้งค่า / ตัวแปรสภาพแวดล้อม สำหรับคีย์ที่ 0 เป็นค่าที่ถูกต้อง (เช่น ขีดจำกัดบนของสวิตช์) **อย่าใช้ `?:` เป็น fallback** — ใน PHP `"0"` คือ falsy ดังนั้น 0 ที่ผู้ใช้ตั้งไว้จะย้อนกลับเป็นค่าเริ่มต้นอย่างเงียบ ๆ โดยไม่เห็น error ใด ๆ ใช้ `??` สำหรับอาร์เรย์ และสำหรับตัวแปรสภาพแวดล้อมใช้การตรวจสอบค่าว่างอย่างชัดเจน:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
