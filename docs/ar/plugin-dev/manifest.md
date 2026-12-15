<h1>حقول المانيفست</h1>

`plugin.json` ملف JSON صارم (لا يمكن كتابة تعليقات `//` — سطر واحد شاذ وكل الإضافة لن تُحمَّل). الحد الأدنى هو `name` و`version` و عنصر واحد على الأقل من `autoload` و`boot`؛ أضف الباقي حسب الحاجة.

مانيفست القالب (Skeleton):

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

## نظرة عامة على الحقول

| الحقل | النوع | الوصف |
| --- | --- | --- |
| `name` | سلسلة | الاسم المعروض، مُدرج في `/special/version` |
| `version` | سلسلة | رقم إصدار الإضافة نفسها، لا علاقة له بإصدار النواة |
| `description` | سلسلة | **اكتبها جملة مصدرية بالإنجليزية**؛ عند العرض تمر عبر `t()`؛ الترجمات في `i18n/<اللغة>.json` |
| `license` | سلسلة | معرّف SPDX، مثل `Apache-2.0` أو `GPL-3.0-only` |
| `author` | مصفوفة | اسم المؤلف أو أسماؤه، واحد أو أكثر |
| `homepage` | سلسلة | عنوان صفحة تقديم الإضافة، يُربط منه في `/special/version` |
| `requires.Nomen` | سلسلة | قيد إصدار مثل `>=1.2.0` أو `>=1.5`؛ إذا لم يتحقق، تُتخطى الإضافة كلها |
| `requires.php` | مصفوفة | امتدادات PHP المطلوبة؛ نقص واحد يعني التخطي، مثل `["curl", "fileinfo"]` |
| `autoload` | كائن | PSR-4: بادئة مساحة الاسم ← دليل، نسبة إلى جذر الإضافة |
| `boot` | مصفوفة | `[صنف, دالة]`، يُستدعى مرة واحدة بعد اكتمال كل التسجيلات |
| `hooks` | كائن | اسم الحدث ← استدعاء، انظر [الخطافات](hooks.nomen) |
| `nomenCode` | كائن | تسجيل وسوم / دوال / توجيهات NomenCode في المانيفست |
| `provides` | كائن | خطافات ستُطلقها أنت ← وصف؛ يجب أن تبدأ بمعرّف الإضافة (slug) متبوعًا بنقطة؛ انظر [الخطافات الخاصة بك](hooks.md#خطافاتك-الخاصة) |
| `specialPages` | كائن | صفحات `/special/<slug>` |
| `adminPages` | كائن | صفحات `/admin/<slug>` |
| `mounts` | كائن | إعلانات نقاط التوصيل العامة؛ صفحة «نقاط تثبيت الإضافات» في لوحة الإدارة تعرض المسارات وتعدّلها |
| `requires.plugins` | كائن | إضافات أخرى تعتمد عليها، تحدد ترتيب التحميل؛ نقصها يمنع التحميل |
| `requires.message` | سلسلة | شرح المتطلبات المسبقة بـ NomenCode؛ عند عدم كتابتها تعرض لوحة الإدارة الحالة تلقائيًا حسب الاعتماديات |
| `permissions` | كائن | إعلان القدرات (abilities) والمنح الافتراضية |
| `settings` | كائن | إعلان حقول الإعدادات؛ النواة تتولى التحقق والحفظ |
| `assets` | كائن | إعلان الأنماط / البرامج النصية مع الاعتماديات وشروط الصفحات |
| `schedule` | كائن | إعلان المهام المجدولة |
| `lifecycle` | كائن | استدعاءات التفعيل / إلغاء التفعيل / الترقية / إزالة التثبيت |

## نوعا requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

مقارنة الإصدارات تستخدم `version_compare` في PHP؛ كل الصيغ مثل `>=` و`<` و`^` مقبولة. في أرقام إصدار quick-build (`1.5.0+qb.20261112`) يُحذف الجزء بعد `+` قبل المقارنة، لذلك لا يحتاج التطوير مقابل إصدار qb إلى تغيير القيود.

**عدم تحقق المتطلب لا يُظهر صفحة خطأ** — فقط سطر في `error_log`، ويعرض `php bin/nomen plugins list` `غير مفعّل` أو `مفعّل لكن فشل التحميل`. إذا تساءلت لماذا لا تستجيب إضافة، ابدأ من هنا.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

يجب أن تنتهي البادئة بـ `\\` (شرطة مائلة معكوسة مُهرَّبة في JSON). الصنف `Nomen\Plugin\Example\Hooks` يقابل `src/Hooks.php`. يجب أن يتطابق اسم الملف واسم الصنف تمامًا، بما في ذلك حالة الأحرف — لينكس حساس لحالة الأحرف، والاختبارات بالأحرف الصغيرة على ويندوز خادعة.

يمكن للإضافة تسجيل عدة بادئات، أو كتابة إضافة لا تحتاج دليل `src/` أصلًا (دوال خطاف خالصة مكتوبة داخل `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

ترتيب التسجيل: `autoload` ← `hooks` ← `provides` (تسجيل فقط) ← `specialPages` ← `adminPages` ← `mounts` ← **`boot`**. لذلك يستطيع `boot` استخدام كل ما سُجِّل مسبقًا مباشرة، لكن الكود داخل الخطافات لا يمكنه افتراض أن `boot` قد عمل (يعمل أخيرًا).

`boot` مناسب لـ: تسجيل المسارات (`Plugins::route()`)، تسجيل صفحات الإدارة (`Admin::page()`)، تسجيل الأوامر (`Plugins::command()`)، تسجيل مشغّلات التخزين المؤقت (`Cache::registerDriver()`).

غير مناسب لـ: استعلامات قاعدة البيانات، إرسال البريد، كتابة السجلات. `boot` يُنفَّذ في كل طلب.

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

- العنوان هو `/special/<slug>`؛ slug هو المفتاح هنا.
- `title` يُكتب جملة مصدرية بالإنجليزية ويمر عبر `t()` عند العرض.
- يمكن أن يكون `access` هو `public` أو `auth` أو `admin`، أو `can:bookmarks.manage` (وللعناصر المتعددة يُكتب `can:a|b`). `admin` يتطلب تسجيل الدخول وكونه مسؤولًا؛ و`can:` يتطلب تسجيل الدخول وامتلاك القدرة؛ وإلا فـ 302 إلى صفحة الدخول أو 403.
- `handler` يعيد سلسلة HTML؛ النواة تضعها داخل غلاف الصفحة الخاصة (`templates/special.php`).

التفاصيل في [الصفحات والمسارات](pages-and-routes.nomen).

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

- `menu` إذا كُتبت سلسلة فهي نص القائمة؛ إذا كُتبت `false` فلا تظهر في القائمة (يمكن الوصول إليها مباشرة فقط عبر `/admin/<slug>`).
- `ability` هي القدرة المطلوبة لعرض الصفحة واستدعاء واجهات البيانات؛ وإذا لم تُكتب فلا يُطلب سوى `admin.access`. تُحتسب القوائم وواجهات الصفحة والمتحكمات وفقها.
- `group` هو اسم مجموعة الشريط الجانبي؛ إذا لم يُكتب، تُعرض الصفحة مسطحة بجانب صفحات النواة.
- كلما كان `order` أصغر، ظهرت أكثر في المقدمة.

التفاصيل في [صفحات الإدارة](admin-pages.nomen).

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

نقطة التوصيل هي **إعلان مدخل عام**، وليست مسارًا (route). وظيفتها: صفحة «نقاط تثبيت الإضافات» في لوحة الإدارة تعرض العنوان الذي تشغله الإضافة ويستطيع مالك الموقع تغيير المسار؛ بعد التغيير يُكتب مرة أخرى إلى `config/plugins/<slug>.json` وتعيد الإضافة قراءته عبر `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

المسارات الفعلية تُسجَّل مع ذلك في `boot` عبر `Plugins::route()`، مأخوذة من `mountUrl()` — لا تكتبها ثابتة.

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

- عند التشغيل يُرتَّب الترتيب حسب هذا الجدول؛ الإضافات المُعتمَد عليها تُحمَّل أولًا.
- اعتمادية غير مثبّتة أو غير مفعّلة أو لا تفي بالإصدار تعني: **هذه الإضافة لا تُحمَّل إطلاقًا**؛ السبب يظهر في `error_log` و`plugins list`.
- صيغة القيد مثل `requires.Nomen`: `>=1.4` أو `^1.4` أو `~1.4.2`؛ السلسلة الفارغة تعني أي إصدار.
- التكاملات التي «تعمل عند وجودها وتعمل جيدًا بدونها» لا مكان لها هنا؛ قرّر باستخدام `class_exists` / الخطافات.

## requires.message

اختياري، قطعة NomenCode تشرح لماذا هذه الإضافات مطلوبة. صفحة الإدارة `/special/plugins` تعرضها كنص وصفي؛ عند عدم كتابتها: مع الاعتماديات تُعرض وسوم حالة (مفعّل / غير مثبّت / الإصدار قديم جدًا / فشل التحميل)، وبدون اعتماديات يُعرض «لا توجد متطلبات إضافية».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` تُكتب جملة مصدرية بالإنجليزية وتمر عبر `t()` قبل العرض؛ للترجمة انسخ الجملة كاملة (بما في ذلك صيغة `{}`) إلى `i18n/<اللغة>.json` الخاص بالإضافة. الصيغة في [NomenCode](../nomencode.nomen).

## nomenCode

يمكن للإضافة تسجيل صيغة NomenCode خاصة بها دون تعديل النواة. بعد التثبيت والتفعيل وربط التحميل التلقائي، تسجّلها النواة من هذا الجدول:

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

- `tags`: `{ref}...{/ref}`، الاستدعاء `($inner, $context)`.
- `functions`: `{references}` / `{references:وسيط|وسيط}`، الاستدعاء `($args, $context)`.
- `directives`: `@cite|...`، القيم مثل خيارات `NomenCode::registerDirective()`؛ للكتابة المجرّدة اكتب `"bare": true`.
- الاستدعاء الذي يعيد سلسلة يُهرَّب كنص عادي؛ إعادة `['html' => ...]` تُخرج كما هي.
- يمكنك أيضًا استدعاء `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` مباشرة في `boot`؛ النتيجة نفسها. الصيغة في [NomenCode](../nomencode.nomen).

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

- أسماء القدرات تستخدم أحرفًا صغيرة وأرقامًا ونقاطًا؛ يُنصح ببادئة إضافة (`bookmarks.`) حتى لا تتصادم مع النواة أو إضافات أخرى.
- `label` / `description` مفتاحان في القاموس، يمران عبر `t()` عند العرض.
- `defaults` يملأ فقط الفجوات التي لم يحكم فيها أحد: القواعد المكتوبة في لوحة الإدارة و`config/permissions.php` تتغلب عليه كلتاهما. ترقية إضافة تغيّر القيم الافتراضية لن تعيد بصمت تغييرات مالك الموقع.
- لا يزال الحكم يعتمد على القدرة فقط: اكتب في وسيط المسار `['can:bookmarks.manage']`، أو في الكود `Gate::can('bookmarks.manage')`. ولأي قدرة استخدم `Gate::canAny()` / `Gate::userCanAny()` أو الوسيط `can:a|b`.
- حكم الملكية يُستدعى في `boot` عبر `Permissions::register('bookmarks.edit', [...], $checker)`، أو مباشرة عبر `Permissions::owns()`.
- خطاف التصفية `gate.groups` يمكنه إضافة المجموعات للمستخدم أو إزالتها حسب مصدر خارجي؛ ويُفعَّل `permissions.changed` بعد تغيير القواعد أو الأدوار أو المجموعات المخصصة أو عضويات المستخدمين، لمسح الذاكرة المؤقتة أو المزامنة مع الأنظمة الخارجية. وكلاهما يُستخدم فقط في كود إضافات الخادم.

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

| المفتاح | الوصف |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | يُستخدم عندما لا توجد قيمة مخزنة؛ القيمة غير الصالحة ترجع إلى القيمة الافتراضية للنوع وتُسجَّل |
| `label` / `description` | مفتاحان في القاموس |
| `required` | يرفض الحفظ عند إرسال قيمة فارغة |
| `secret` | لا يُعاد عرضه عند التصدير من لوحة الإدارة؛ يظهر قناع فقط |
| `min` / `max` | نطاق الحقول الرقمية |
| `max_length` | طول اقتطاع السلاسل |
| `pattern` | التعبير النمطي الذي يجب أن تطابقه السلسلة، مثل `/^[a-z0-9-]+$/` |
| `options` | القيم المرشحة لـ `enum` |

القيم محفوظة في `config/plugins/<slug>.settings.json`، وليس داخل دليل الإضافة، لذلك لا تكتب ترقية الإضافة فوقها. القراءة والكتابة:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

يمكن لسطر الأوامر تغييرها أيضًا:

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

- المسارات نسبية إلى دليل `assets/` الخاص بالإضافة؛ `styles` يقبل `.css` فقط و`scripts` يقبل `.js` فقط.
- `deps` يضمن الترتيب بالإشارة إلى ملف آخر من النوع نفسه؛ الخطأ المطبعي يُسجَّل فقط ولا يُفقد المورد.
- `when` حرف بدل للمسار، `*` يطابق أي أحرف؛ عدم كتابته يعني التحميل في كل الموقع. `/admin*` يطابق كلا من `/admin` و`/admin/users`.
- `priority` الأصغر يُخرج أولًا؛ تُقارَن فقط بين الموارد التي لا توجد بينها علاقة اعتمادية.
- يمكنك أيضًا التسجيل ديناميكيًا في `boot` عبر `Plugins::style()` / `Plugins::script()`؛ الطريقتان تُدمجان وتُزال المكررات.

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

- معرّفات المهام التي لا تحتوي نقطة تحصل تلقائيًا على بادئة `<slug>.`؛ `every` بالثواني، الحد الأدنى 30.
- `daily_at` يستخدم `HH:MM` بمنطقة زمنية للموقع؛ اختر إما هذا أو `every`.
- تظهر المهام في قائمة المهام بصفحة إعدادات الإدارة وتُنفَّذ أيضًا عبر `php bin/nomen schedule run`.
- عند الحاجة إلى تحكم أكبر (تسجيل ديناميكي، مهام مشروطة)، يبقى خطاف `schedule.tasks` متاحًا.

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

- تعمل فقط عند `php bin/nomen plugins enable/disable/upgrade/uninstall`؛ الطلبات العادية لا تلمسها.
- الترتيب: الترحيلات ← `install` (المرة الأولى فقط) ← `enable`. يستقبل `enable` وسيطًا يخبر ما إذا كان هذا أول تثبيت.
- `upgrade($from, $to)` يُستدعى فقط عندما يتغير رقم إصدار المانيفست؛ `$purge` في `uninstall($purge)` يعني أن مالك الموقع طلب مسح إعدادات الموقع.
- إذا ألقى استدعاء استثناءً، يتوقف التفعيل / إلغاء التفعيل؛ لا تُكتب قائمة `enabled`.
- التفاصيل وطريقة التراجع في [دورة الحياة](lifecycle.nomen).

## أخطاء شائعة

| العرض | السبب |
| --- | --- |
| تعرض قائمة الإضافات `مفعّل لكن فشل التحميل` ويقول السجل «غير قابل للاستدعاء» | اسم صنف أو دالة في `hooks` مكتوب خطأ، أو بادئة `autoload` لا تطابق `namespace` |
| التغييرات لا تسري | الملفات موجودة لكنها لم تُضف إلى `enabled`؛ أو opcache لم يُحدَّث |
| `plugin.json` يعلن `specialPages` ومع ذلك 404 | إذا كانت حالة أحرف المفتاح سليمة، انظر هل `handler` قابل للاستدعاء؛ معرّفات الصفحات الخاصة تطابق بالأحرف الصغيرة |
| الوصف ما زال بالإنجليزية في الموقع الصيني | `i18n/zh-hans.json` ينقصه هذا الإدخال؛ مفتاح `description` هو الجملة المصدرية الإنجليزية نفسها |

عند قراءة الإعدادات / متغيرات البيئة، في المفاتيح التي يكون فيها 0 قيمة مشروعة (مثل حد أعلى لمفتاح) **لا تستخدم `?:` كاحتياط** — في PHP، `"0"` قيمة falsy، لذا فإن 0 يضبطه المستخدم سيعود بصمت إلى القيمة الافتراضية دون أن يظهر أي خطأ. استخدم `??` للمصفوفات، وللبيئة فحصًا صريحًا للفراغ:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
