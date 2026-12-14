<h1>ฮุก</h1>

ฮุกคือจุดเชื่อมต่อที่แกนหลักเปิดไว้ให้ มีสองแบบ: `run` คือ "มีบางอย่างเกิดขึ้น แล้วแจ้งให้รู้" ส่วน `filter` คือ "ค่านี้คุณยังแก้ได้"

**การตรวจรหัสผ่าน การยืนยันตัวตนสองขั้นตอน และการตรวจสอบการกู้คืน — เรื่อง "จะผ่านหรือไม่ผ่าน" ยังคงเป็นหน้าที่ของแกนหลัก** ปลั๊กอินไม่สามารถให้ผู้ใช้ผ่านการยืนยันโดยไม่ต้องตรวจได้ เมื่อต้องการตัดสินใจตาม IP, อุปกรณ์ หรือคะแนนความเสี่ยงว่า "การเข้าสู่ระบบครั้งนี้ควรระงับไว้ก่อนหรือไม่" ให้ใช้ `auth.login.pre` / `auth.register.pre`: ฮุกเหล่านี้ทำได้เพียงปล่อยผ่าน, ปฏิเสธ หรือขอให้ทำการตรวจสอบว่าเป็นมนุษย์เพิ่มอีกหนึ่งครั้ง ไม่ได้เห็นรหัสผ่าน และไม่สามารถข้ามปัจจัยที่สองได้

## สองความหมาย

|  | คอลแบคได้รับอะไร | คอลแบคส่งกลับอะไร | ใครได้รับผลกระทบ |
| --- | --- | --- | --- |
| `run` | พารามิเตอร์อีเวนต์ | `null` / `true` ทำต่อไป, `false` ขัดจังหวะ | มีผลกับคอลแบคถัดไปเท่านั้น |
| `filter` | ค่าปัจจุบัน + พารามิเตอร์บริบท | `null` ไม่แก้, ค่าอื่นแทนที่ | ผลลัพธ์ที่แกนหลักได้ |

คอลแบคของ `run` **สามารถส่งกลับได้เพียง `null`, `true` หรือ `false`** หากส่งกลับค่าอื่นอย่างแอเรย์หรือสตริง จะทำให้เกิด `UnexpectedValueException` และทั้งรีเควสจะกลายเป็น 500 — นี่คือหลุมพรางที่ง่ายที่สุดที่จะไปสะดุด การเขียนแบบ `return $this->log(...)` จึงผิด

อีเวนต์ของ `run` ขัดจังหวะได้ตามค่าเริ่มต้น (คอลแบคแรกที่ส่งกลับ `false` จะหยุดคอลแบคที่เหลือทั้งหมด) ในอีเวนต์ที่ประกาศเป็น `abortable: false` การส่งกลับ `false` จะทำให้เกิด `RuntimeException` ทันที

## ลงทะเบียนในแมนเฟสต์

เขียนได้สามแบบ ความสำคัญ (priority) เป็น 10 โดยค่าเริ่มต้น เลขยิ่งน้อยยิ่งรันก่อน:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

หรือเขียนในโค้ด (ใน `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

สิ่งที่แมนเฟสต์เขียนได้ก็ไม่ต้องเขียนโค้ด: การลงทะเบียนในโค้ดหาได้ยากกว่า เวลาแก้ปัญหาต้องเปิดดูสองที่

## การเอาคอลแบคของคนอื่นออกและแทนที่

ปลั๊กอินไม่ต้องแก้โค้ดของกันและกัน ใคร load ทีหลังก็เอาของที่อีกฝ่ายติดไว้ (attach) ออกได้:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` ส่งกลับว่าการเอาออกสำเร็จจริงหรือไม่ ชื่อเก่าที่ลงทะเบียนด้วย alias (`Hooks::alias()`) จะถูกนับรวมไปด้วย ไม่ต้องเอาออกทั้งสองที่

การแทนที่พฤติกรรมของแกนหลักคือการลง implementation ของตัวเองที่ `Hooks::EARLY` แล้ว `remove()` คอลแบคของแกนหลักออก ต้นทางของคอลแบคแกนหลักจะถูกระบุเป็น `core` และ `php bin/nomen hooks` จะแสดงว่าอีเวนต์แต่ละตัวมีใครอยู่บ้าง

ค่าคงที่ของความสำคัญ: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20) จะเขียนเป็นตัวเลขก็ได้

## ดูบริบทภายในคอลแบค

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: จำนวนครั้งที่ trigger ในรีเควสปัจจุบัน รวมครั้งที่ถูกขัดจังหวะ
- `Hooks::doing($event)`: กำลังอยู่ใน call stack ของอีเวนต์นี้หรือไม่ (มีประโยชน์ตอน trigger แบบ nested)
- `Hooks::current()`: ชื่ออีเวนต์ที่กำลังทำงานอยู่ ถ้าไม่ใช่ในคอลแบคจะส่งกลับ `null`

## all: ฮุกที่ดูทุกอีเวนต์

เวลา debug, ใส่จุด tracking หรือทำสถิติ ไม่ต้องลงฮุกทีละอีเวนต์:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

มันถูกเรียกก่อนที่ทุกอีเวนต์จะ trigger โดยได้ชื่ออีเวนต์และแอเรย์ของพารามิเตอร์ **ค่าที่ส่งกลับจะถูกเพิกเฉยเสมอ** และไม่สามารถขัดจังหวะได้ — ถ้าจะแก้ค่า ยังต้องลงฮุกที่อีเวนต์นั้นโดยเฉพาะ `all` เองจะไม่ trigger `all` ซ้ำ ไม่เกิด recursion

## วิธีเขียน filter

พารามิเตอร์ตัวแรกคือค่าปัจจุบัน พารามิเตอร์ที่เหลือคือบริบท:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

การส่งกลับ `null` หมายถึงไม่แก้ ถ้าอยาก "ให้คนอื่นแก้ก่อน แล้วฉันค่อยลงมือท้ายสุด" ก็ตั้ง `priority` ให้มากขึ้น

**ค่าที่ `filter` ส่งกลับจะถูกใช้ตามที่ส่งมา** ดังนั้นเวลาใส่สตริงลงในฮุกอย่าง `meta.tags`, `layout.head` ต้อง escape ข้อมูลที่ผู้ใช้ป้อนเข้าไปด้วยตัวเอง: `htmlspecialchars()`

## ฮุกที่ใช้บ่อย ๆ

### `auth.notice` / `homepage.sections`: ใส่ของลงในหน้า

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` อยู่ใต้ส่วนหัวของหน้าเข้าสู่ระบบและหน้าลงทะเบียน ใช้ได้ทั้งการแสดงผลแบบ PHP และ Vue เป็นตำแหน่งที่สะดวกที่สุดสำหรับ "ติดประกาศหนึ่งอัน" ส่วน `homepage.sections` เป็นแอเรย์ ส่งกลับเป็นแอเรย์ของ HTML snippet แล้วจะถูกต่อท้ายเนื้อหาหน้าแรกเริ่ม

### `nav.items`: เพิ่มลิงก์ในแถบนำทาง

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

ทั้ง PHP layout และ Vue shell ใช้ผลลัพธ์เดียวกันนี้ เพิ่มครั้งเดียวได้ทั้งสองฝั่ง `href` ต้องเป็นที่อยู่ในเว็บหรือ absolute URL ที่สมบูรณ์

### `user.registered` / `user.login.succeeded`: เก็บบันทึกของตัวเอง

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

คอลแบคของ `run` **ถ้าไม่มีค่าส่งกลับ**ก็เท่ากับส่งกลับ `null` อย่าเขียน expression อื่นนอกเหนือจาก `return true;`

### `meta.tags`: เพิ่มแท็ก meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

ที่ขึ้นต้นด้วย `og:` จะถูกส่งออกตาม `property` ส่วนที่เหลือตาม `name` ค่าจะถูก escape หนึ่งครั้ง

### `oauth.authorize.quick`: ข้ามหน้า confirm

นี่คือฮุกเชิงนโยบายของผลิตภัณฑ์ พารามิเตอร์ตัวแรกที่ได้คือ `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

สตริงที่ส่งกลับจะถูกส่งให้ผู้ให้บริการ (integrator) เป็นพารามิเตอร์ `spicallogin` ดังนั้นอย่าใส่ข้อมูลผู้ใช้ลงไป ตรรกะในการตัดสินต้องเขียนให้ชัดเจนเอง การส่งกลับ `null` เป็นค่าเริ่มต้นคือปลอดภัยที่สุด

แอปที่เคยถูก authorize ไปแล้วจะ redirect ตรง ๆ (ผู้ใช้เคยกดยอมรับมาก่อน) ส่วนแอปที่ยังไม่เคย authorize จะแสดงหน้า intermediary (animation ของเครื่องหมายติ๊ก) ก่อน แล้วจึง submit อัตโนมัติ หน้า intermediary จะไม่ติด `spicallogin` เพื่อไม่ให้ผู้ให้บริการ popup ขึ้นเตือนอีกครั้ง

### `oauth.authorize.quick.settings`: ทางเข้าหน้าตั้งค่าในหน้า intermediary

หน้า intermediary มีข้อความ "สามารถปิดการเข้าสู่ระบบแบบเร็วได้ทุกเมื่อในหน้าตั้งค่า" ฮุกนี้กำหนดว่าลิงก์จะไปที่ไหน:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

ฮุกนี้จะ trigger ก็ต่อเมื่อ `oauth.authorize.quick` อนุมัติการเข้าสู่ระบบแบบเร็วแล้ว และกำลังจะแสดงหน้า intermediary เท่านั้น ภายในแกนหลักจะไม่ hardcode ที่อยู่หน้า settings ของปลั๊กอินใด ๆ

### `oauth.scopes`: ปลั๊กอินเพิ่ม scope ของตัวเอง

ส่งกลับตาราง "scope =\> คำอธิบายในหน้า authorize" ทั้งหมด แกนหลักมีในตัวอยู่แล้ว `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` ปลั๊กอินแค่เพิ่มรายการของตัวเองก็พอ หน้า authorize, การลงทะเบียนแอป และ OIDC discovery document จะอ่านค่าจากนี้พร้อมกัน:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope มีหน้าที่แค่ "ได้หรือไม่ได้" ส่วนข้อมูลต้องไปเพิ่มเองใน `userinfo.claims` (`/api/userinfo`) หรือ `oidc.claims` (id\_token) ฝั่งแอปยังต้องติ๊กเลือก scope นี้ตอนลงทะเบียนด้วย ไม่เช่นนั้นมันจะถูกทิ้งออกจากรีเควส authorize

## การควบคุมความเสี่ยงสำหรับการเข้าสู่ระบบ / การลงทะเบียน: `auth.login.pre` / `auth.register.pre`

ฮุกสองตัวนี้เป็นฮุก "ระงับไว้ก่อน" ส่งกลับเป็นแอเรย์:

| คีย์ | คำอธิบาย |
| --- | --- |
| `decision` | `allow` (ปล่อยผ่าน), `block` (ปฏิเสธ), `challenge` (ขอการตรวจสอบว่าเป็นมนุษย์), `degraded` (บริการที่พึ่งพาใช้การไม่ได้) |
| `message` | ข้อความสำเร็จรูปที่จะแสดงให้ผู้ใช้ ถ้าตั้งว่างไว้ แกนหลักจะใช้ข้อความสำรองในตัว |
| `payload` | รวมเฉพาะในรีสปอนส์ AJAX ที่ล้มเหลว ให้ฝั่ง frontend เอาไปจัดการเอง (เช่น trigger proof of work) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` ครอบคลุมการเข้าสู่ระบบด้วยรหัสผ่าน, รหัสยืนยันทางอีเมล และการเข้าสู่ระบบผ่านบุคคลที่สาม ส่วน `auth.register.pre` ครอบคลุมหน้าลงทะเบียนของแกนหลักและการสร้างบัญชีครั้งแรกผ่านบุคคลที่สาม ใน `context` จะมี `identifier`, `accounts` (มีแค่ `id` / `username` / `email`), `ip`, `user_agent` **โดยไม่มีรหัสผ่าน** การส่งกลับ `challenge` จะทำให้คลายเอนต์เครื่องนี้ต้องใส่ CAPTCHA แบบรูปภาพในการลองครั้งต่อไป

เมื่อบริการควบคุมความเสี่ยงเองใช้การไม่ได้ ต้องเลือกนโยบายให้ชัดเจน: ส่งกลับ `allow` (ปล่อยผ่าน) หรือ `degraded` (ปฏิเสธและแจ้งว่าบริการใช้การไม่ได้) อย่าให้ exception รั่วออกไปนอกฮุก — จะทำให้การเข้าสู่ระบบของทุกคนกลายเป็น 500

ถ้าจะบันทึกจำนวนครั้งที่ล้มเหลวหรือรายงานผลการควบคุมความเสี่ยง ให้ใช้ `auth.login.failed` (`message, userId, context`) เมื่อเข้าสู่ระบบสำเร็จใช้ `user.login.succeeded` เมื่อลงทะเบียนสำเร็จใช้ `user.registered`

`auth.page` (`page, context`) trigger ก่อนที่หน้าเข้าสู่ระบบ / ลงทะเบียน / คีย์ชั่วคราวจะถูกแสดงผล เหมาะสำหรับใส่ cookie ของอุปกรณ์ หรือเตรียมสถานะ challenge เอาไว้ มันจะรันเฉพาะตอนที่หน้าเหล่านี้ถูกแสดงผลจริง ไม่ได้รันทุก ๆ รีเควส

## การระงับขั้นตอนรหัสผ่าน / การกู้คืน: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

ฮุกสามตัวนี้ใช้รูปทรงการตัดสินใจ (decision) ชุดเดียวกับ risk control ของการเข้าสู่ระบบ แต่**ไม่มี `challenge`** — ขั้นตอนรหัสผ่านและการกู้คืนไม่มีทางเข้าสำหรับการตรวจสอบว่าเป็นมนุษย์ `decision` ทำได้เพียง `allow` (ปล่อยผ่าน), `block` (หยุดการทำงานครั้งนี้), `degraded` (บริการที่พึ่งพาใช้การไม่ได้) ส่วน `message` คือข้อความสำเร็จรูป และ `payload` รวมเฉพาะในรีสปอนส์ AJAX ที่ล้มเหลว

`user.password.change.pre` trigger ก่อนที่รหัสผ่านจะถูกเขียนเป็น hash ใหม่ ครอบคลุมสี่ทางเข้า ดูที่ `context.source` เพื่อแยก: `settings` (เปลี่ยนรหัสผ่านในหน้า settings), `recovery` (เปลี่ยนรหัสผ่านในขั้นตอนการกู้คืน), `email_code` (รีเซ็ตด้วยรหัสยืนยันทางอีเมล) `admin` (รีเซ็ตโดยผู้ดูแลระบบ ยังให้ `admin_id` / `admin_username` เพิ่มด้วย) `context.new_password` คือ**รหัสผ่านใหม่ในรูปแบบ plaintext** เหมาะสำหรับการตรวจรหัสผ่านที่อ่อนแอ / เทียบกับฐานข้อมูลที่รั่วไหล ปลั๊กอินต้องระวังอย่าเขียนมันลงใน log การตรวจความยาว, รหัสผ่านยืนยัน และรหัสผ่านเดิมของแกนหลักจะรันเสร็จก่อนหน้านี้ทั้งหมด ปลั๊กอินระงับเฉพาะกรณี "ตรวจผ่านแต่ policy ไม่ให้ผ่าน"

`recovery.submit.pre` trigger ก่อนที่คำร้องการกู้คืนจะถูกเขียนลงฐานข้อมูลและส่งการแจ้งเตือน ใน `context` มี `user_id`, `username` `account_email`, `contact_email`, `description`, `birth_match` / `gender_match` `attachments`, `ip`, `user_agent` หากถูกระงับ จะกลับไปที่หน้าคำร้องพร้อมกับเนื้อหาที่กรอกแล้วยังคงอยู่ และจะไม่เกิด ticket

`recovery.review.pre` trigger ก่อนที่ผู้ดูแลระบบจะอนุมัติ / ปฏิเสธ / ส่งลิงก์กู้คืนใหม่ `context.action` คือ `approve` / `reject` / `resend` ยังให้ `request` (แถวของ ticket), `user` (แถวของบัญชี) `admin_id`, `admin_username`, `note` ด้วย เหมาะสำหรับ policy แบบ "ticket ความเสี่ยงสูงต้องตรวจซ้ำโดยคนสองคน" ของไซต์

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## การตรวจสอบว่าเป็นมนุษย์: `auth.human_check`

หากไซต์ต้องการใช้วิธีอย่าง PoW หรือ challenge ของบุคคลที่สามแทน CAPTCHA คณิตศาสตร์ของแกนหลัก ให้ใช้ filter นี้:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: ครั้งนี้ต้องใช้ CAPTCHA หรือไม่ เมื่อเป็น `false` หน้าจะไม่แสดงช่องกรอก
- `verified`: ปลั๊กอินทำการตรวจสอบว่าเป็นมนุษย์เสร็จแล้ว เมื่อเป็น `true` แกนหลักจะไม่ตรวจ CAPTCHA อีก
- `context.page` คือ `login` / `register` ส่วน `context.stage` คือ `render` (แสดงผลหน้า) / `verify` (ตอน submit)
- ค่าเริ่มต้นคือพฤติกรรมเดิมของแกนหลัก: การเข้าสู่ระบบตัดสินตามความถี่ของ IP ส่วนการลงทะเบียนต้องใช้เสมอ หากส่งกลับค่าแบบไม่ใช่แอเรย์หรือเกิด exception จะถือตามค่าเริ่มต้น

## SEO และรีสปอนส์เฮดเดอร์

### `meta.robots`: ควบคุม noindex

ส่งกลับเป็นแอเรย์ของ directive หน้า admin มีค่า `noindex, nofollow` เป็นค่าเริ่มต้นอยู่แล้ว ส่วนหน้าเว็บอื่นตัดสินตาม path ได้:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

directive จะถูกประกอบเป็น `<meta name="robots" content="noindex, nofollow">` ถ้าแอเรย์ว่างหมายถึงไม่ส่งออก tag นี้ `meta.tags` ก็แก้ `robots` ได้ แต่ `meta.robots` ตรงประเด็นกว่า เวลาตัดสินตาม path ให้ใช้มันก่อน

### `http.headers`: รีสปอนส์เฮดเดอร์อย่าง CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` คือ `view` / `json` / `redirect` หากค่าเป็นแอเรย์จะถูกส่งเป็นเฮดเดอร์ชื่อเดียวกันหลายเส้น newline ในชื่อเฮดเดอร์และค่าจะถูกตัดออก

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): ก่อน HTML ทั้งหน้าจะถูกส่งออก เหมาะสำหรับ inject script วิเคราะห์หรือแก้ลิงก์ให้เป็นแบบเดียวกัน
- `robots.txt` (`body`): ส่งกลับเนื้อหาที่สมบูรณ์ สามารถต่อท้าย `Disallow` ได้
- `sitemap.xml` (`xml`): ส่งกลับ XML ที่สมบูรณ์

## วงจรชีวิตของรีเควส

ฮุกเหล่านี้ไม่เกี่ยวกับฟีเจอร์เฉพาะ แต่มอบรอยต่อของ**รีเควสเอง**:

| ฮุก | ประเภท | พารามิเตอร์ | การใช้งาน |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | ก่อนการ match route ส่งกลับ `false` หมายถึงคุณส่งรีสปอนส์ออกไปแล้ว จะไม่ match อีก |
| `route.not_found` | run | `method, path` | เมื่อไม่มี route ใด match, ก่อนหน้า 404 รวม ส่งกลับ `false` หมายถึงคุณจัดการแล้ว |
| `api.request` | filter | `params` | หลังจาก merge พารามิเตอร์ `/nomen-api` แล้ว, ก่อนการตรวจสอบ แก้พารามิเตอร์ได้ |
| `api.response` | filter | `data` | ก่อนที่รีสปอนส์ปกติของ `/nomen-api` จะถูก encode |

`request.before` เหมาะกับหน้า maintenance, การบล็อก IP, การ redirect ทั้งเว็บ ส่วน `route.not_found` เหมาะกับ permalink แบบกำหนดเอง, การ redirect จากที่อยู่เก่า เมื่อทั้งสองส่งกลับ `false` **ต้องส่งรีสปอนส์ออกไปด้วยตัวเอง** (`Response::redirect()` / `Response::view()` / `echo` ก็ได้) ไม่เช่นนั้นผู้เข้าชมจะเห็นหน้า 200 ที่ว่างเปล่า

## การแจ้งเตือนการเปลี่ยนแปลงบัญชี

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`) `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) `user.deleted` (`userId, username, email`) trigger หลังจากการทำงานที่เกี่ยวข้องสำเร็จ `source` คือ `settings` / `recovery` / `email_code` ใช้เมื่อต้องแยกต้นทางของการเปลี่ยนรหัสผ่าน ฮุกเรื่อง avatar ให้ชื่อไฟล์ โดยไม่มี prefix `/assets/avatars/` ฮุกเหล่านี้รันหลังจากเขียนลงฐานข้อมูล ส่วนฮุกการลบบัญชีรันก่อนการลบ

## ฮุกของปลั๊กอินเอง

ปลั๊กอินก็เปิดฮุกของตัวเองได้ ให้ปลั๊กอินอื่นมาเชื่อมต่อ โดยประกาศใน `plugin.json` ก่อน:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

การเขียนค่าเป็นสตริงก็คือข้อความอธิบายหนึ่งประโยค การเขียนเป็นออบเจกต์สามารถใส่ `type` (`run` / `filter`), `args`, `since` ได้

กฎ:

- ชื่อฮุกต้องขึ้นต้นด้วย slug ของปลั๊กอินตามด้วยจุด (`bookmarks.`) หากชื่อไม่เป็นไปตามกฎ แกนหลักจะบันทึก log หนึ่งรายการแล้วข้ามไป
- การประกาศเป็นแค่การลงทะเบียน การ trigger จริงยังเป็นการเรียก `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- หรือจะลงทะเบียนด้วยโค้ดใน `boot` ก็ได้ ผลเหมือนกัน:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- ปลั๊กอินอื่น subscribe ตามฮุกปกติ จะเขียนในแมนเฟสต์ `hooks` หรือใน `boot` ก็ได้
- `php bin/nomen hooks` จะแสดงคาตาล็อกฮุกของแกนหลัก (ประเภท, พารามิเตอร์), ผู้ฟัง (listener) ใน**ขณะรันไทม์**, ปลั๊กอินประกาศฮุกตัวไหนบ้าง, และตัวไหนถูกประกาศเลิกใช้แล้ว ส่วน `php bin/nomen hooks bookmarks.saved` ดูประเภท, พารามิเตอร์ และผู้ฟังของฮุกตัวเดียว คาตาล็อกของแกนหลักมาจาก `src/HookCatalog.php` ส่วน docgen generate จาก `hooks.json` และ CI จะตรวจว่ามันล้าสมัยหรือไม่

### การเปลี่ยนชื่อและประกาศเลิกใช้: `Hooks::alias()`

เมื่อต้องเปลี่ยนชื่อฮุก อย่าแค่ลบชื่อเก่าทิ้งตรง ๆ — ปลั๊กอินเก่าจะใช้การไม่ได้แบบเงียบ ๆ ให้เพิ่ม alias หนึ่งอัน:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

มีผลทั้งสองทาง: เมื่อ trigger ด้วยชื่อใหม่ ผู้ฟังเก่าก็ยังรันตามปกติ และเมื่อ trigger ด้วยชื่อเก่า ผู้ฟังใหม่ก็รันตามปกติเช่นกัน ครั้งแรกที่ใช้ชื่อเก่าจะเขียน `error_log` หนึ่งรายการเป็นข้อความประกาศเลิกใช้ **พารามิเตอร์ต้องคงความเข้ากันได้** alias แค่เปลี่ยนชื่อ ไม่เปลี่ยนลำดับและความหมายของพารามิเตอร์

## ฮุกทั้งหมด

รายการทั้งหมดที่จัดกลุ่มตาม domain (ประเภท, พารามิเตอร์, จังหวะเวลา, ไฟล์ที่ trigger) อยู่ที่ [เอกสารอ้างอิงฮุก](../hooks/index.nomen) เอกสารนั้นถูก generate ขึ้นมา เมื่อโค้ดลบฮุกออกแต่เอกสารไม่ตาม CI จะรายงานข้อผิดพลาด

## การ debug

ขั้นแรกให้ตรวจสอบว่าปลั๊กอินถูก load แล้ว:

```bash
php bin/nomen plugins list
```

จากนั้นดูว่าฮุกถูกลงทะเบียนแล้วหรือยัง วิธีที่เร็วที่สุดคือเขียนชั่วคราวในบรรทัดแรกของคอลแบคตัวเอง:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` จะเขียนลง error log ของเซิร์ฟเวอร์ ไม่ปรากฏบนหน้าเว็บ หลัง debug เสร็จอย่าลืมลบทิ้ง

หากฮุกไม่ทำงานบนหน้าที่แสดงผลด้วย Vue ให้แยกก่อนว่ามันเป็นเส้นทางการแสดงผลเส้นไหน: `auth.notice` ใช้ทั้งสองเส้นทาง `admin.*` มีผลกับข้อมูลที่ `/api/admin/*` ส่งกลับเท่านั้น cache บนหน้าหรือ state ของ frontend อาจทำให้คุณเห็นว่ามันไม่ทำงาน
