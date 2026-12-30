<h1>API سایت</h1>

`/nomen-api` یک رابط فقطخواندنی است که برنامهها برای خواندن دادهها از آن استفاده میکنند؛ پارامترها طبق قرارداد MediaWiki هستند: `action=query` بههمراه `meta` / `list` / `titles`. پاسخ همیشه JSON است با شکل ثابت `{...}`؛ هیچ مذاکرهای با هدرهای درخواست انجام نمیشود. همهٔ توضیحات راهنما، توضیحات ماژول‌ها و پیام‌های خطا همیشه انگلیسی هستند، فارغ از زبان سایت.

## استفادهٔ پایه

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| پارامتر | توضیح |
| --- | --- |
| `action` | `query` / `help` / actionهایی که افزونهها ثبت میکنند؛ بدون ارسال، معادل `help` است |
| `format` | فقط `json` پشتیبانی میشود (مقادیر دیگر 400 میدهند) |
| `meta` | ماژول اطلاعات در سطح سایت |
| `list` | ماژول فهرست؛ از `limit` / `offset` پشتیبانی میکند |
| `titles` / `prop` | دریافت فیلدها بر اساس عنوان؛ چند مقدار با `\|` جدا میشوند |

**پارامترهای آرایهای کنار گذاشته میشوند** (مثل `?x[]=1`)؛ همهٔ مقادیر بهصورت رشته پردازش میشوند.

## ماژولهای اصلی

| ماژول | شکل | محتوا |
| --- | --- | --- |
| `meta=siteinfo` | query | نام سایت، نشانی، زبان، نسخه، نشان |
| `meta=version` | query | نسخهٔ برنامه (`product` / `version` / `url`) |
| `list=allpages` | query | صفحات منتشرشدهٔ Pages (نیازمند افزونهٔ Pages) |
| `list=search` | query | جست‌وجوی صفحه‌های منتشرشده (افزونهٔ Search لازم است) |
| `prop=info` | titles | فرادادهٔ صفحه |
| `prop=content` | titles | متن صفحه همراه با `contentmodel` (`markdown` یا `nomencode`) |
| `prop=revisions` | titles | تاریخچهٔ صفحه (افزونهٔ Pages لازم است) |

`allpages` / `info` / `content` / `revisions` را افزونهٔ Pages و `search` را افزونهٔ Search ثبت می‌کند؛ بدون افزونه، ماژول‌هایش وجود ندارند. `meta=siteinfo` در `siprop` این‌ها را می‌پذیرد: `general` / `extensions` / `skins` / `rights`؛ `rights` مقدار `groups` را هم برمی‌گرداند.

هر مدخل صفحه در `allpages` و `info` شامل `slug`، `title`، `summary`، `url`، `status`، `sort_order`، `created_at` و `updated_at` است. `prop=revisions` نسخه‌ها را از تازه‌ترین برمی‌گرداند و `content=1` متن و قالب هر نسخه را می‌افزاید. عمومی‌بودن تاریخچه از تنظیم `history` در Pages پیروی می‌کند.

## محدودیت نرخ و مجوزها

- **120 درخواست در دقیقه برای هر IP در کل سایت**؛ پس از آن، 429 + `Retry-After`.
- دسترسی می‌تواند `public` (همه)، `admin` (نشست مدیر یا توکن OAuth Bearer مدیر)، یا نام یک توانایی مانند `users.manage` باشد (حساب نشست یا توکن OAuth باید آن توانایی را داشته باشد).
- ماژول افزونهای که نام مجوز را اشتباه بنویسد **مستقیماً 500** برمیگرداند و بهطور پیشفرض رد نمیشود.

## کلید اصلی

`api.nomen_api` در تنظیمات پنل مدیریت قرار دارد و بهطور پیشفرض فعال است. وقتی خاموش شود، کل `/nomen-api` پاسخ 404 میدهد — از جمله ماژولهایی که افزونهها ثبت کردهاند.

اگر سایت از برنامههای خارجی برای اتصال به این رابط استفاده میکند، قبل از خاموش کردن آن تأیید بگیرید.

## خطاها

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | معنی |
| --- | --- |
| `badvalue` | پارامتر نامعتبر (مثلاً `format=xml`) |
| `missingparam` | پارامتر لازم وجود ندارد |
| `nosuchaction` | چنین action وجود ندارد |
| `unknownmodule` | چنین ماژول meta / list / prop وجود ندارد |
| `toomanyvalues` | عنوان‌های بیش از حد در یک درخواست |
| `ratelimited` | به محدودیت نرخ رسیده‌اید |
| `api-disabled` | کلید اصلی خاموش است |
| `permissiondenied` | مجوز کافی نیست |
| `internalerror` | افزونه نام مجوز یا سطح دسترسی را اشتباه نوشته است |

## افزودن ماژولهای خودتان

ببینید: [توسعهٔ افزونه / API سایت](plugin-dev/api.nomen).

## در سایتهای بدون بازنویسی URL

آدرس به این شکل درمیآید:

```
/index.php?page=nomen-api&action=query&list=allpages
```

بخش `page=nomen-api` مسیر است؛ پارامترهای بعدی مثل حالت عادی کار میکنند.

## نسخه و فید انتشار

این دو رابط کوچک، مستقل از `/nomen-api` هستند:

| نقطهٔ پایانی | توضیح |
| --- | --- |
| `GET /api/version` | نسخهای که این سایت واقعاً روی آن اجرا میشود (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | فید انتشار رسمی که افزونهٔ `official` سایت رسمی ارائه میدهد؛ سایتهای عادی بهطور پیشفرض آن را ندارند |

فید انتشار این را برمیگرداند:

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

`releases` از تازه‌ترین مرتب است؛ `support` بر اساس نسخهٔ فرعی است.

`priority` یکی از `security` / `critical` / `normal` / `feature` است. قواعد بهروزرسانی خودکار در [بهروزرسانی خودکار](ops/auto-update.nomen) آمده است.

## تلهها

- **`formatversion`**: شکل پاسخ به سبک `formatversion=2` ثابت است (آرایهای از اشیا)؛ پارامتر `formatversion` شناخته نمیشود.
- **`continue`**: وقتی فهرست کامل جا نشود، `continue` همراه میشود؛ کلاینت با آن صفحهبندی میکند، خودتان offset را حساب نکنید.
- **عنوانهای خیلی زیاد در یک بار در `titles`**: چند دهتایی مشکلی نیست، اما بیش از هزار باعث تایماوت میشود — بهصورت دستهای بفرستید.
- **ماژولهای `admin` با توکن OAuth**: توکن باید توسط حساب مدیر صادر شده باشد؛ توکن کاربر عادی هم 403 میدهد.

## فهرست بررسی

- [ ] `action=help` میتواند ماژولها را فهرست کند
- [ ] برنامههای خارجی از `/nomen-api` استفاده میکنند نه از خواندن مستقیم پایگاه داده
- [ ] محدودیت نرخ کافی است (120 درخواست/دقیقه/IP)
- [ ] قبل از خاموش کردن کلید اصلی هماهنگی انجام شده
- [ ] ماژولهای دارای دادهٔ خصوصی همه با `admin` علامتگذاری شدهاند
