<h1>API الموقع</h1>

`/nomen-api` واجهة للقراءة فقط تسمح للبرامج بقراءة البيانات؛ وتتبع المعاملات اصطلاح MediaWiki: `action=query` مع `meta` / `list` / `titles`. الاستجابة دائمًا بصيغة JSON بشكل ثابت `{...}`، ولا تُتفاوض مع ترويسات الطلب. جميع الأوصاف في المساعدة وأوصاف الوحدات ورسائل الخطأ تكون دائمًا بالإنجليزية، بصرف النظر عن لغة الموقع.

## الاستخدام الأساسي

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| المعامل | الوصف |
| --- | --- |
| `action` | `query` / `help` / actions تُسجِّلها الإضافات؛ في حال عدم الإرسال يعادل `help` |
| `format` | يدعم `json` فقط (القيم الأخرى تعطي 400) |
| `meta` | وحدة معلومات على مستوى الموقع |
| `list` | وحدة قوائم؛ تدعم `limit` / `offset` |
| `titles` / `prop` | جلب الحقول حسب العنوان؛ تُفصل القيم المتعددة بـ `\|` |

**تُهمَل معاملات المصفوفات** (مثل `?x[]=1`)؛ وتُعامل جميع القيم كنصوص.

## الوحدات الأساسية

| الوحدة | الشكل | المحتوى |
| --- | --- | --- |
| `meta=siteinfo` | query | اسم الموقع والعنوان واللغة والإصدار والشعار |
| `meta=version` | query | إصدار البرنامج (`product` / `version` / `url`) |
| `list=allpages` | query | صفحات Pages المنشورة (يتطلب إضافة Pages) |
| `list=search` | query | البحث في الصفحات المنشورة (يتطلب إضافة Search) |
| `prop=info` | titles | بيانات وصفية للصفحة |
| `prop=content` | titles | نص الصفحة مع `contentmodel` (`markdown` أو `nomencode`) |
| `prop=revisions` | titles | سجل الصفحة (يتطلب إضافة Pages) |

`allpages` / `info` / `content` / `revisions` تسجّلها إضافة Pages، و`search` تسجّلها إضافة Search؛ بدون الإضافة لا توجد وحداتها. `meta=siteinfo` يقبل في `siprop`: `general` / `extensions` / `skins` / `rights`؛ و`rights` يعيد أيضًا `groups`.

تتضمن مدخلات الصفحات من `allpages` و`info` الحقول `slug` و`title` و`summary` و`url` و`status` و`sort_order` و`created_at` و`updated_at`. يعيد `prop=revisions` الإصدارات من الأحدث إلى الأقدم، ويضيف `content=1` نص كل إصدار وصيغته. خضوع السجل للعامة يتبع إعداد `history` في Pages.

## حدود الطلبات والأذونات

- **120 طلبًا في الدقيقة لكل IP على مستوى الموقع كله**؛ عند تجاوزها، 429 + `Retry-After`.
- يمكن أن يكون الوصول `public` (للجميع)، أو `admin` (جلسة مسؤول أو رمز OAuth Bearer لمسؤول)، أو اسم صلاحية مثل `users.manage` (يجب أن يمتلكها الحساب المرتبط بالجلسة أو بالرمز).
- وحدة إضافة باسم إذن مكتوب خطأً تُرجع **500 مباشرةً**، ولا يُسمح بمرورها افتراضيًا.

## المفتاح الرئيسي

يوجد `api.nomen_api` في الإعدادات بلوحة الإدارة، مفعَّل افتراضيًا. عند إيقافه، يعود كل `/nomen-api` بـ 404 — بما في ذلك الوحدات التي تسجِّلها الإضافات.

إذا كان الموقع يتصل بهذه الواجهة عبر برامج خارجية، فتأكد قبل الإيقاف.

## الأخطاء

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | المعنى |
| --- | --- |
| `badvalue` | معامل غير صالح (مثل `format=xml`) |
| `missingparam` | معامل مطلوب مفقود |
| `nosuchaction` | لا يوجد هذا الإجراء |
| `unknownmodule` | لا توجد وحدة meta / list / prop بهذا الاسم |
| `toomanyvalues` | عناوين كثيرة جدًا في طلب واحد |
| `ratelimited` | تم بلوغ حد المعدل |
| `api-disabled` | المفتاح الرئيسي مُطفأ |
| `permissiondenied` | الصلاحية غير كافية |
| `internalerror` | كتبت إضافة اسم صلاحية أو مستوى وصول خاطئًا |

## إضافة وحدات خاصة بك

انظر [تطوير الإضافات / API الموقع](plugin-dev/api.nomen).

## على المواقع دون إعادة كتابة عناوين URL

يصبح العنوان:

```
/index.php?page=nomen-api&action=query&list=allpages
```

الجزء `page=nomen-api` هو المسار؛ والمعاملات بعده تعمل كما في الوضع العادي.

## الإصدار ومصدر الإصدارات

هاتان واجهتان صغيرتان مستقلتان عن `/nomen-api`:

| نقطة الوصول | الوصف |
| --- | --- |
| `GET /api/version` | الإصدار الذي يعمل عليه الموقع فعليًا (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | مصدر الإصدارات الرسمي، تقدمه إضافة `official` الخاصة بالموقع الرسمي؛ المواقع العادية لا تحصل عليه افتراضيًا |

يعيد مصدر الإصدارات:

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

`releases` مرتبة من الأحدث إلى الأقدم؛ و`support` مفهرسة حسب الفرع الثانوي.

`priority` هو `security` / `critical` / `normal` / `feature`. قواعد التحديث التلقائي مذكورة في [التحديث التلقائي](ops/auto-update.nomen).

## المزالق

- **`formatversion`**: شكل الاستجابة ثابت على نمط `formatversion=2` (مصفوفة كائنات)؛ ولا يُعرَف معامل `formatversion`.
- **`continue`**: عندما لا تتسع القائمة كاملةً، يُضمَّن `continue`؛ يستخدمه العميل للتنقل بين الصفحات، فلا تحسب offset بنفسك.
- **عدد كبير جدًا من العناوين في `titles` دفعة واحدة**: العشرات لا مشكلة فيها، أما الآلاف فستؤدي إلى انتهاء المهلة — أرسلها على دفعات.
- **وحدات `admin` برمز OAuth**: يجب أن يكون الرمز صادرًا عن حساب مدير؛ رمز مستخدم عادي يعطي 403 أيضًا.

## قائمة التحقق

- [ ] يستطيع `action=help` سرد الوحدات
- [ ] البرامج الخارجية تستخدم `/nomen-api` بدل قراءة قاعدة البيانات مباشرة
- [ ] حد الطلبات كافٍ (120 طلبًا/دقيقة/IP)
- [ ] تم التواصل قبل إيقاف المفتاح الرئيسي
- [ ] الوحدات التي تحوي بيانات خاصة كلها موسومة بـ `admin`
