<h1>หน้าและเส้นทาง</h1>

ปลั๊กอินสามารถเปิดเผยที่อยู่สู่ภายนอกได้ 3 วิธี โดยแต่ละวิธีมีจุดประสงค์ต่างกัน:

| วิธี | ที่อยู่ | เหมาะกับ |
| --- | --- | --- |
| หน้าพิเศษ | `/special/<slug>` | หน้าสถานะ หน้าอธิบาย หน้าที่ใช้ตรวจสอบสำหรับผู้ดูแลระบบ |
| จุดเมานต์ + เส้นทาง | คุณกำหนดเอง ค่าเริ่มต้นคือ `/example` | ทางเข้าหลักของปลั๊กอิน ผู้ดูแลเว็บไซต์อาจเปลี่ยนเส้นทางได้ |
| เฉพาะเส้นทาง | เส้นทางตายตัว | ระบบภายใน การส่งออกทรัพยากร ที่อยู่ callback |

## หน้าพิเศษ

ลงทะเบียนใน manifest ก็เพียงพอ ไม่ต้องเขียนเส้นทาง:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

slug สามารถมีเครื่องหมายทับได้: `"pages/allpages"` หมายถึง `/special/pages/allpages` ไม่จำเป็นต้องใช้คำนำหน้าของปลั๊กอินเอง

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- ฟังก์ชันจัดการคืนค่า **สตริง HTML** ระบบหลักจะวางมันไว้ในเปลือก `templates/special.php` (เปลือกเป็นผู้ดูแลหัวข้อและ breadcrumbs)
- `access` เป็น `public` `auth` `admin` หรือ `can:bookmarks.manage` (หลายรายการให้เขียน `can:a|b`) `auth` หากยังไม่ล็อกอินจะ 302 ไปหน้าเข้าสู่ระบบพร้อมที่อยู่กลับ `admin` ยังกั้นผู้ที่ไม่ใช่ผู้ดูแลระบบ `can:` ต้องล็อกอินแล้วและมีความสามารถที่ตรงกัน
- `styles` คือรายการ URL ของสไตล์ชีตเพิ่มเติมที่จะปรากฏใน head ของหน้า; เซิร์ฟไฟล์สไตล์ชีตด้วยตัวเองผ่านเส้นทางหรือจุดเมานต์
- `title` ให้เขียนเป็นประโยคต้นฉบับภาษาอังกฤษ เมื่อเรนเดอร์จะผ่าน `t()`

ข้อดีของหน้าพิเศษคือไม่มีอะไรต้องดูแล: ที่อยู่ตายตัว ไม่กินพื้นที่ในเมนูนำทาง และเปลือกเข้ากับสกินของเว็บไซต์ **ใช้หน้าพิเศษเมื่อทำได้ ดีกว่าสร้างเส้นทางเอง**

## จุดเมานต์ + เส้นทาง

จุดเมานต์ประกาศว่าปลั๊กอินนี้ครอบครองที่อยู่สาธารณะใด ผู้ดูแลเว็บไซต์เห็นและแก้ไขได้ที่หน้า 'จุดเมานต์' ในแผงผู้ดูแล:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` หมายถึงคีย์ใน `config/plugins/<slug>.json` เมื่อผู้ดูแลเว็บไซต์เปลี่ยนเส้นทาง จะถูกเขียนลงในไฟล์นั้น และปลั๊กอินจะอ่านใหม่:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` คืนค่า `null` เมื่อปลั๊กอินยังไม่ติดตั้ง; สำหรับใช้ในเว็บไซต์ของคุณเอง ก็แค่ย้อนกลับไปใช้ค่าเริ่มต้น

เส้นทางจะลงทะเบียนใน `boot` โดยนำเส้นทางจาก `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### พารามิเตอร์เส้นทาง

`{name}` จับคู่หนึ่งส่วน (ไม่มี `/`); `{path:.*}` จับคู่หลายส่วน อาร์กิวเมนต์ถูกส่งเข้าฟังก์ชันจัดการตาม**ชื่อ**:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

ชื่อต้องตรงกับสิ่งที่อยู่ภายใน `{}` อย่างแม่นยำ หากเขียน `$name` แต่ในเส้นทางบอกว่า `{slug}` จะเกิดข้อผิดพลาดอาร์กิวเมนต์

มีสองรูปแบบ:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### มิดเดิลแวร์

พารามิเตอร์ที่สามคืออาร์เรย์มิดเดิลแวร์:

| ชื่อ | ผล |
| --- | --- |
| `auth` | ผู้เข้าชมที่ยังไม่ได้เข้าสู่ระบบได้รับ 302 ไปยัง `/login` พร้อมลิงก์กลับ |
| `admin` | นอกเหนือจาก `auth` ยังต้องเป็นผู้ดูแลระบบด้วย มิฉะนั้น 403 |
| `can:<ความสามารถ>` | ต้องให้ผู้ใช้ปัจจุบันมีความสามารถนั้น มิฉะนั้น 403; หลายรายการให้เขียน `can:a\|b` ผ่านได้หากมีความสามารถใดก็ได้ |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

ฟังก์ชันจัดการ POST ต้องตรวจสอบ CSRF ด้วยตัวเอง (`Csrf::verify()`) ชั้นเส้นทางไม่ทำสิ่งนี้

## ด่านระดับโลกสองด่าน

ด่านสองด่าน — อีเมลที่ไม่ผ่านการยืนยันและ "โหมดกู้คืน" — ทำงานก่อนเส้นทาง:

- บัญชีที่มีอีเมลไม่ผ่านการยืนยันจะได้รับ 302 ไปยัง `/activate` หน้าของปลั๊กอินไม่ได้อยู่ในบัญชีขาว **จึงอย่าคาดหวังว่าจะให้บริการหน้าต่างๆ กับผู้ใช้ที่ไม่ผ่านการยืนยัน**
- เมื่อโหมดกู้คืนทำงานอยู่ หน้าทั่วไปจะถูกบล็อก แต่ endpoint POST ของปลั๊กอินยังเข้าถึงได้ ที่ต้องบล็อกจริง ให้ตัดสินใจด้วยตัวเอง:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## ลำดับของเส้นทาง

เส้นทางของปลั๊กอินจะลงทะเบียน**ก่อน**เส้นทางของระบบหลัก ดังนั้นเส้นทางตรงที่มีชื่อเดียวกันจะถูกระบบหลักทับ ดังนั้น:

- ปลั๊กอินไม่สามารถทับที่อยู่ได้ (เป็นเจตนา);
- เส้นทาง wildcard ที่กว้างมาก (เช่น `/{path:.*}`) จะดักทุกที่อยู่ของระบบหลัก — อย่าทำแบบนี้

## ทรัพยากรแบบคงที่

มีสองแบบ:

1. โฟลเดอร์ `assets/` + `/plugin-assets/<slug>/<path>`; ระบบหลักลงทะเบียนไว้แล้ว คุณเพียงประกาศสไตล์:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. ลงทะเบียนเส้นทางเองเพื่อเซิร์ฟไฟล์ (เมื่อต้องตรวจสอบสิทธิ์ หรือไฟล์ไม่ได้อยู่ใน `assets/`) `/plugin-assets/` ของระบบหลักเซิร์ฟเฉพาะประเภทในบัญชีขาว (css, js, รูปภาพ, ฟอนต์, json) เส้นทางไม่สามารถออกนอก `assets/` ได้

รายละเอียดใน [เทมเพลตและทรัพยากร](templates-and-assets.nomen)

## ตัวอย่างที่สมบูรณ์

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` ใช้เลย์เอาต์เริ่มต้นของเว็บไซต์; หากต้องการส่งเลย์เอาต์ไปกับปลั๊กอิน ให้เขียน `'@<slug>/<布局名>'` — สกินยังคงสามารถทับมันได้
