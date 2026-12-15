# الخطافات: المحتوى وواجهة API للموقع

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد توليدها بعد تعديل الكود؛ أي تعديل يدوي يُستبدل.
>
> المصدر: `docs-internal/docmeta/hooks.json` ونقاط استدعاء `Hooks::filter` / `Hooks::emit` في الكود

## خطافات هذه المجموعة

| الخطاف | النوع | المعاملات | التوقيت |
|---|---|---|---|
| `activity.levels` | filter | levels | قبل كتابة سجل النشاط / عرضه؛ تضيف الإضافات ألوانها بصيغة «اسم الإجراء => white\|blue\|amber\|red» |
| `api.request` | filter | params | بعد دمج معاملات `/nomen-api` (`$_GET` + `$_POST`) وتصفية أنواعها، وقبل التحقق من format / action؛ يمكن تعديل المعاملات أو توجيه الطلب حسب action |
| `api.response` | filter | data | قبل ترميز الاستجابة العادية لـ `/nomen-api` إلى JSON؛ استجابات الخطأ (`api.error`) لا تمر هنا |
| `api.siteinfo` | filter | info, siprops, params | بعد اكتمال تجميع siteinfo الخاص بـ `/nomen-api` |
| `app.shell.props` | filter | props, userId, page | بعد أن يجمّع هيكل SPA لمنطقة التطبيقات جميع props (viewer / brand / footerHtml / csrf / locales / page)؛ يُستخدم في `/api/app/*` وأول عرض معًا، و`page` هو مصفوفة page / data للصفحة الحالية. إرجاع قيمة غير null يستبدل كل الـ props |
| `asset.base_url` | filter | base, kind, config | عندما يحدد `Assets::url()` الأساس لنوع مورد؛ `base` هي البادئة المحسوبة من `config/assets.php` و`asset.kinds` (سلسلة فارغة = مسار نسبي للموقع)، و`config` هو مصفوفة الإعدادات المحمّلة. أعد قيمة غير null لتجاوز الأساس |
| `asset.deleted` | run | kind, file, context | بعد حذف ملف محلي قديم فعليًا؛ يُطلق حاليًا عند تغيير الصورة الرمزية، و`context` يحتوي على user_id |
| `asset.kinds` | filter | kinds | عند قراءة جدول أنواع موارد الرفع؛ `kinds` يربط النوع => البادئة الافتراضية للموقع (افتراضيًا avatars / develops / recovery)؛ يمكن للإضافات إضافة أنواع أو تغيير بادئتها |
| `asset.stored` | run | kind, file, context | بعد كتابة ملف مرفوع؛ `file` نسبي إلى `/assets/<kind>/` (مرفقات الاستعادة تستخدم `معرّف الطلب/اسم الملف`)، و`context` يحمل معلومات المصدر (الصور الرمزية فيها user_id / previous؛ والمرفقات فيها request_id / name) |
| `asset.url` | filter | url, kind, path, context | عند توليد URL لمورد مرفوع (الصور الرمزية، أيقونات التطبيقات / تسجيل الدخول، مرفقات استعادة الحساب)؛ `url` هو العنوان النهائي المجمّع، و`kind` هو `avatars` / `develops` / `recovery`، و`path` نسبي إلى `/assets/<kind>/`، و`context` يحتوي على `base` (البادئة الخارجية، سلسلة فارغة = نسبي للموقع). أعد قيمة غير null لاستبدال العنوان النهائي |
| `bot.action` | filter | actions | بعد اكتمال تجميع قائمة إجراءات BotKey لهذا الموقع؛ يمكن للإضافات تسجيل الإجراءات أو استبدالها أو إزالتها |
| `bot.action.approval` | filter | needs, action, key, input | قبل تحديد ما إذا كان الإجراء يحتاج موافقة؛ إرجاع true يفرض الموافقة، وfalse ينفّذ مباشرة (حتى الإجراءات destructive تُنفَّذ مباشرة) |
| `bot.approval.decide` | run | approval, approved | بعد أن يقبل المستخدم طلب موافقة BotKey أو يرفضه |
| `bot.approval.ttl` | filter | seconds, key, scope, action | عند إنشاء حدث الموافقة؛ تعديل مدة الصلاحية، والنواة تحدّها بين 60–3600 ثانية |
| `bot.clients` | filter | clients | عند قراءة خريطة «عميل OAuth → المنصات القابلة للإصدار»؛ يمكن للإضافات إضافة عملائها دون تعديل إعدادات الموقع |
| `bot.event` | run | event | بعد كتابة حدث BotKey؛ `event` مصفوفة خام (بدون المفتاح الأصلي) |
| `bot.key.create` | filter | plan, user, clientId | قبل إنشاء BotKey؛ يحتوي `plan` على name / platforms / expires_at / full_access، ويمكن للإضافة تشديده أو رفضه برمي استثناء، وستُعاد مراجعة التغييرات في النواة |
| `bot.key.created` | run | key, user | بعد كتابة BotKey في قاعدة البيانات؛ `key` هو صف قاعدة البيانات (بدون المفتاح الأصلي)، ويمكن للإضافة إرسال إشعار أو مزامنة في هذه الخطوة |
| `bot.key.deleted` | run | key, userId | بعد حذف BotKey المُبطَل / منتهي الصلاحية؛ يبقى سجل النشاط وسجلات الموافقة محفوظين |
| `bot.key.revoked` | run | key | بعد إبطال BotKey |
| `bot.key.updated` | run | key, before, userId | بعد تعديل اسم / منصات / صلاحيات BotKey؛ `before` هو publicRow قبل التعديل |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | عند التحقق مما إذا كان المفتاح يستطيع التعامل مع مورد معيّن؛ تُستخدم هذه النقطة لتوسيع أنواع الموارد غير sites (مشاريع / مستودعات / قنوات) |
| `bot.resources` | filter | items, audience, user, meta | عند تجميع قائمة موارد منصة معيّنة في صفحة الإصدار؛ إرجاع مصفوفة (قد تكون فارغة) يجعل الإضافة تتولى الأمر، وإرجاع null يمررها إلى provider من إعدادات الموقع |
| `bot.scopes` | filter | audiences | بعد اكتمال تجميع دليل audience / scope الخاص بـ BotKey؛ يمكن للإضافات إضافة نطاقات مواقع النظام البيئي أو تعديل label / risk |
| `bot.verify` | filter | result, key, client | بعد اكتمال تجميع استجابة موقع المورد للتحقق من BotKey وقبل إرجاعها؛ يمكن للإضافة تغيير الحكم (نطاقات IP، مستوى الخطورة) |
| `brand.data` | filter | data | بعد أن تحمّل `Brand::all()` ملف `config/brand.php` أول مرة؛ `data` هو مصفوفة إعدادات العلامة الكاملة، وإرجاع مصفوفة يستبدلها؛ يُصفّى مرة واحدة ويُخزَّن مؤقتًا |
| `error.page` | filter | html, code, message, id | بعد أن تولّد صفحة الخطأ المستقلة HTML وقبل الإخراج (`ErrorPage::show()` / استثناءات غير مُلتقطة / أخطاء قاتلة)؛ `id` موجود فقط في 5xx بوضع غير التصحيح. إرجاع نص يستبدل HTML الصفحة كله |
| `gate.check` | filter | allowed, ability, userId, context | بعد أن يحسب `Gate::userCan()` حكم المجموعة؛ يمكن للإضافة تغيير الحكم (حسب نطاق IP أو مفتاح الموقع)، وإرجاع قيمة منطقية تتجاوز النتيجة |
| `gate.groups` | filter | groups, userId | بعد أن يقرأ `Gate::userGroups()` مجموعات قاعدة البيانات وقبل الحكم على الصلاحية؛ `groups` قائمة أسماء المجموعات (المجهول لديه `*` فقط)، ويمكن للإضافة إضافة مجموعات أو إزالتها حسب مصدر خارجي (ربط SSO للمؤسسات، هوية نطاق IP...)، وإرجاع مصفوفة يستبدل؛ وتُتجاهل أسماء المجموعات غير الصالحة |
| `http.headers` | filter | headers, kind | قبل إخراج الاستجابة؛ `kind` هو `view` / `json` / `redirect`. أعد مصفوفة `名称 => 值`، وإذا كانت القيمة مصفوفة فتُرسل عدة ترويسات بنفس الاسم. أضف الترويسات فقط، ولا تغيّر رمز الحالة |
| `login.methods` | filter | methods | عند تجميع طرق الدخول في صفحة الدخول؛ تعيد الإضافة إدخالات لتسجيل طرق دخولها (id / label نص جاهز / url مدخل / logo اختياري / by اسم عرض الإضافة)، وتُعرض في صفحة الدخول كخيارات مستقلة، ويمكن جعلها الطريقة الافتراضية |
| `nomencode.cache.key` | filter | key, text, context | قبل تحليل NomenCode؛ أعد مفتاح ذاكرة مؤقتة مخصصًا، يولَّد افتراضيًا من جدول التوجيهات وهاش النص |
| `nomencode.cache.ttl` | filter | ttl, context | قبل تحليل NomenCode؛ أعد عدد ثواني الذاكرة المؤقتة، و0 يعني عدم التخزين المؤقت هذه المرة. `context` هو سياق مرسل من المتصل |
| `nomencode.directives` | filter | directives | عند تجميع جدول توجيهات NomenCode؛ أعد `name => ['bare' => bool, 'strip' => bool]` أو قائمة name، ولن تُحلَّل إلا التوجيهات المسجلة |
| `nomencode.functions` | filter | functions | عند تجميع جدول دوال NomenCode؛ أعد `name => callable`، ويمكن للإضافة إضافة دوال أصلية `{name:arg\|arg}` |
| `nomencode.link` | filter | url, target, context | عند تحليل الرابط الداخلي الأصلي `{link:目标}`؛ أعد سلسلة URL، وإرجاع null يعني عدم التحليل (يُعرض كرابط أحمر) |
| `nomencode.link.cache.key` | filter | key, target, context | مفتاح الذاكرة المؤقتة لتحليل الروابط الداخلية؛ أضف السياق إلى المفتاح عندما يؤثر على نتيجة التحليل |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | ذاكرة مؤقتة لتحليل الروابط الداخلية؛ أعد عدد الثواني، و0 يعني عدم التخزين المؤقت هذه المرة |
| `nomencode.parse` | filter | parsed, context | بعد اكتمال تحليل NomenCode أو الوصول إلى ذاكرة مؤقتة؛ أعد بنية `text` / `directives`، ويمكن تعديل النتيجة |
| `nomencode.render` | filter | html, context | بعد عرض NomenCode إلى HTML وقبل إرجاعه؛ يمكن تعديل النتيجة كاملة |
| `nomencode.render.cache.key` | filter | key, text, context | مفتاح ذاكرة التخزين المؤقت لعرض NomenCode؛ أضف السياق إلى المفتاح عندما يؤثر على المخرجات |
| `nomencode.render.cache.ttl` | filter | ttl, context | ذاكرة مؤقتة لعرض NomenCode؛ أعد عدد الثواني، و0 يعني عدم التخزين المؤقت هذه المرة |
| `nomencode.tags` | filter | tags | عند تجميع جدول وسوم NomenCode؛ أعد `name => callable`، ويمكن للإضافة إضافة وسوم أصلية `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | عند توسيع `{{名称\|参数}}` لجلب نص القالب؛ المعاملات هي اسم القالب والسياق، أعد سلسلة كمصدر النص، وإرجاع null يعني عدم وجود هذا القالب (يُحتفظ بالنص الأصلي) |
| `nomencode.template.signature` | filter | signature | بعد تغيير نص القالب، يُبطَل تحليل / عرض ذاكرة مؤقتة قديمة؛ أعد سلسلة تمثل الإصدار الحالي للقالب |
| `pages.admin.editor.extras` | filter | html, page | أسفل محرر Markdown في لوحة إدارة إضافة Pages، تُخرَج القيمة المعادة كما هي، لاستخدامها في إضافة مقاطع نماذج إضافية للمحرر |
| `pages.content.before_save` | filter | data, existing, isNew | قبل أن تكتب إضافة Pages إلى قاعدة البيانات؛ يمكن تعديل الحقول |
| `pages.content.deleted` | run | pageId, page, userId | قبل أن تحذف إضافة Pages |
| `pages.content.saved` | run | pageId, data, isNew, userId | بعد أن تحفظ إضافة Pages |
| `permissions.changed` | run | event, context | بعد حفظ تغييرات قواعد الصلاحيات / تطبيق الأدوار / المجموعات المخصصة / عضويات المستخدمين في قاعدة البيانات؛ `event` هو `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`، و`context` يحمل group وability وallowed وlabel وuser_id وactor_id والحقول المقابلة؛ ويمكن للإضافة بناءً على ذلك مسح الذاكرة المؤقتة أو المزامنة مع الأنظمة الخارجية |
| `plugin.disabled` | run | slug, manifest | بعد اكتمال تعطيل الإضافة وكتابة قائمة enabled؛ البيانات والإعدادات ما زالت موجودة |
| `plugin.enabled` | run | slug, manifest, firstTime | بعد اكتمال تفعيل الإضافة وكتابة قائمة enabled؛ `firstTime` يبيّن ما إذا كان التثبيت هو الأول |
| `plugin.installed` | run | slug, manifest | بعد أول تفعيل للإضافة واكتمال استدعاء install (`plugins enable`؛ وليس في كل طلب) |
| `plugin.settings.saved` | run | slug, changed, before | بعد نجاح كتابة إعدادات الإضافة؛ `changed` يحتوي فقط المفاتيح التي تغيرت فعليًا، و`before` هو القيمة الكاملة قبل الحفظ |
| `plugin.uninstalled` | run | slug, purge | بعد إزالة الإضافة؛ `purge` بقيمة true تعني حذف ملف إعدادات هذا الموقع |
| `plugin.upgraded` | run | slug, from, to, manifest | بعد تغيير رقم إصدار الإضافة واكتمال الترحيل واستدعاء upgrade (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | عندما يراجع المسؤول طلب استرداد (قبول / رفض / إعادة إرسال الرابط) وقبل تنفيذ الإجراء؛ يحتوي `context` على action (`approve` / `reject` / `resend`) وrequest وuser وadmin_id وadmin_username وnote وip وuser_agent |
| `recovery.submit.pre` | filter | screen, context | قبل كتابة تظلم الاسترداد في قاعدة البيانات وإرسال الإشعار؛ يحتوي `context` على user_id وusername وaccount_email وcontact_email وdescription وbirth_match / gender_match وattachments وip وuser_agent. يؤدي block إلى العودة إلى صفحة التظلم مع الاحتفاظ بالمحتوى المدخل |
| `response.html` | filter | html, layout | بعد اكتمال عرض تخطيط الصفحة، وبعد `Url::filterHtml`، وقبل الإخراج؛ مناسبة لحقن سكربتات التحليلات أو تعديل روابط الموقع كاملًا |
| `response.json` | filter | data, status, context | قبل أن ترمّز `Response::json()` المخرجات؛ كل واجهات JSON التي تمر عبر Response (بما فيها /api/app/* وواجهات لوحة الإدارة واستجابات الرفع والكابتشا) تمر من هنا. `context` هو method / path / ajax؛ وإرجاع قيمة غير null يستبدل بيانات الاستجابة، ولا يتغير رمز الحالة هنا |
| `response.minify` | filter | enabled, layout | قبل إخراج HTML للصفحة؛ إرجاع false يتجاوز ضغط الفراغات والمسافات البادئة بين الوسوم، ولا تتأثر محتويات `pre` / `textarea` / `script` / `style` |
| `response.redirect` | filter | url, status, context | قبل أن يرسل `Response::redirect()` ترويسة Location؛ `url` مرّت أصلًا عبر `Url::to()`، و`context` هو method / path / ajax. إرجاع نص غير فارغ يستبدل عنوان الوجهة النهائي |
| `robots.txt` | filter | body | قبل إخراج `/robots.txt`؛ أعد النص الكامل |
| `schedule.budget` | filter | budget | عند بدء `schedule run`؛ أعد عدد الثواني المسموح بها لهذه النبضة، والحد الأدنى 5 ثوانٍ |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | بعد أن يكتب `Schedule::soon()` المهمة في جدول قائمة الانتظار؛ `rowId` هو معرف صف قائمة الانتظار |
| `schedule.handlers` | filter | handlers | قبل تنفيذ مهمة قائمة انتظار لمرة واحدة؛ أعد `id => callable(payload)`، ولا يمكن جدولة المهام المسجلة فقط عبر `Schedule::soon()` في الدقيقة التالية |
| `schedule.run.after` | run | lines | عند انتهاء `schedule run`؛ `lines` هي أسطر السجل التي ستُطبع هذه المرة |
| `schedule.run.before` | run | budget | عند بدء `schedule run` وقبل تنفيذ أي مهمة؛ `budget` هو ميزانية الوقت لهذه الجولة |
| `schedule.task.after` | run | id, source, status, error, seconds | بعد تنفيذ مهمة عادية أو مهمة قائمة انتظار؛ `status` هو `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | قبل تنفيذ مهمة عادية أو مهمة قائمة انتظار؛ `source` هو `task` / `queue`، وإرجاع false يتجاوز هذه المهمة |
| `schedule.tasks` | filter | tasks | عند تجميع قائمة المهام المجدولة (`schedule run`، صفحة إعدادات لوحة الإدارة)؛ أعد إدخالات لتسجيل مهام الإضافة، والمعرف بصيغة `slug.name`، والفاصل بـ `every` (ثوانٍ) أو `daily_at` (HH:MM)، و`run` هو الاستدعاء |
| `site.settings.get` | filter | value, key, default | عندما يقرأ `Settings::get()` إعدادًا واحدًا للموقع؛ `value` قيمة قاعدة البيانات أو القيمة الافتراضية، و`key` اسم الإعداد، و`default` القيمة الافتراضية الممرّرة؛ إرجاع قيمة غير null يستبدل النتيجة |
| `sitemap.xml` | filter | xml | قبل إخراج `/sitemap.xml`؛ أعد XML كاملًا |
| `sudo.commands` | filter | commands, actorId | عند تجميع جدول أوامر طرفية sudo (طرفية لوحة الإدارة، `php bin/nomen sudo`)؛ أعد «اسم الأمر => إدخال» لإضافة أوامرك، و`run` في الإدخال هو `(Commander $shell, array $args, array $flags)`، و`actorId` هو الحساب الحالي |
| `update.completed` | run | from, to, info | في أول طلب عادي للموقع بعد نجاح التحديث التلقائي (بدأت الإضافات وفق الكود الجديد)؛ لا يُستدعى داخل عملية التحديث، ويُستدعى مرة واحدة لكل تحديث |
| `update.preflight` | filter | reason, offer, current | قبل أن ينزّل التحديث التلقائي الحزمة ويتحقق منها ويستبدل الملفات؛ إرجاع سلسلة غير فارغة يوقف هذا التحديث (حينها الإضافات ما زالت على الكود القديم، والملفات وقاعدة البيانات سليمة، والإيقاف آمن) |
| `upload.allowed_mimes` | filter | mimes, kind, context | قبل أن يتحقق الرفع من MIME الحقيقي (الأفاتار kind=avatars، أيقونات التطبيقات / تسجيل الدخول kind=develops، مرفقات الاستعادة kind=recovery)؛ إرجاع مصفوفة أنواع MIME المسموحة، والمصفوفة الفارغة أو غير المصفوفة تُعامل كالافتراضي |
| `upload.max_bytes` | filter | bytes, kind, context | قبل التحقق من حد حجم ملف الرفع؛ `bytes` هو الحد الافتراضي / المُعدّ (2MB للأفاتار والأيقونات، ومرفقات الاستعادة تقرأ `config/recovery.php`)، وإرجاع عدد صحيح موجب يستبدله؛ و0 أو غير الرقم يُعامل كالافتراضي |
| `view.data` | filter | data, template, layout | قبل أن يعرض `Response::view()` القالب؛ `data` هو مصفوفة متغيرات القالب، يمكن الإضافة إليها أو الحذف منها أو التعديل عليها؛ وإذا لم تكن القيمة المُرجعة مصفوفة فيُعرض بالبيانات الأصلية |

## نقاط الاستدعاء

### activity.levels

- النوع: filter
- المعاملات: levels
- التوقيت: قبل كتابة سجل النشاط / عرضه؛ تضيف الإضافات ألوانها بصيغة «اسم الإجراء => white|blue|amber|red»
- نقطة الاستدعاء:
  - `src/ActivityLog.php`（filter）

### api.request

- النوع: filter
- المعاملات: params
- التوقيت: بعد دمج معاملات `/nomen-api` (`$_GET` + `$_POST`) وتصفية أنواعها، وقبل التحقق من format / action؛ يمكن تعديل المعاملات أو توجيه الطلب حسب action
- نقطة الاستدعاء:
  - `src/Api.php`（filter）

### api.response

- النوع: filter
- المعاملات: data
- التوقيت: قبل ترميز الاستجابة العادية لـ `/nomen-api` إلى JSON؛ استجابات الخطأ (`api.error`) لا تمر هنا
- نقطة الاستدعاء:
  - `src/Api.php`（filter）

### api.siteinfo

- النوع: filter
- المعاملات: info, siprops, params
- التوقيت: بعد اكتمال تجميع siteinfo الخاص بـ `/nomen-api`
- نقطة الاستدعاء:
  - `src/Api/Core.php`（filter）

### app.shell.props

- النوع: filter
- المعاملات: props, userId, page
- التوقيت: بعد أن يجمّع هيكل SPA لمنطقة التطبيقات جميع props (viewer / brand / footerHtml / csrf / locales / page)؛ يُستخدم في `/api/app/*` وأول عرض معًا، و`page` هو مصفوفة page / data للصفحة الحالية. إرجاع قيمة غير null يستبدل كل الـ props
- نقطة الاستدعاء:
  - `src/AppData.php`（filter）

### asset.base_url

- النوع: filter
- المعاملات: base, kind, config
- التوقيت: عندما يحدد `Assets::url()` الأساس لنوع مورد؛ `base` هي البادئة المحسوبة من `config/assets.php` و`asset.kinds` (سلسلة فارغة = مسار نسبي للموقع)، و`config` هو مصفوفة الإعدادات المحمّلة. أعد قيمة غير null لتجاوز الأساس
- نقطة الاستدعاء:
  - `src/Assets.php`（filter）

### asset.deleted

- النوع: run
- المعاملات: kind, file, context
- التوقيت: بعد حذف ملف محلي قديم فعليًا؛ يُطلق حاليًا عند تغيير الصورة الرمزية، و`context` يحتوي على user_id
- نقطة الاستدعاء:
  - `src/Assets.php`（run）

### asset.kinds

- النوع: filter
- المعاملات: kinds
- التوقيت: عند قراءة جدول أنواع موارد الرفع؛ `kinds` يربط النوع => البادئة الافتراضية للموقع (افتراضيًا avatars / develops / recovery)؛ يمكن للإضافات إضافة أنواع أو تغيير بادئتها
- نقطة الاستدعاء:
  - `src/Assets.php`（filter）

### asset.stored

- النوع: run
- المعاملات: kind, file, context
- التوقيت: بعد كتابة ملف مرفوع؛ `file` نسبي إلى `/assets/<kind>/` (مرفقات الاستعادة تستخدم `معرّف الطلب/اسم الملف`)، و`context` يحمل معلومات المصدر (الصور الرمزية فيها user_id / previous؛ والمرفقات فيها request_id / name)
- نقطة الاستدعاء:
  - `src/Assets.php`（run）

### asset.url

- النوع: filter
- المعاملات: url, kind, path, context
- التوقيت: عند توليد URL لمورد مرفوع (الصور الرمزية، أيقونات التطبيقات / تسجيل الدخول، مرفقات استعادة الحساب)؛ `url` هو العنوان النهائي المجمّع، و`kind` هو `avatars` / `develops` / `recovery`، و`path` نسبي إلى `/assets/<kind>/`، و`context` يحتوي على `base` (البادئة الخارجية، سلسلة فارغة = نسبي للموقع). أعد قيمة غير null لاستبدال العنوان النهائي
- نقطة الاستدعاء:
  - `src/Assets.php`（filter）

### bot.action

- النوع: filter
- المعاملات: actions
- التوقيت: بعد اكتمال تجميع قائمة إجراءات BotKey لهذا الموقع؛ يمكن للإضافات تسجيل الإجراءات أو استبدالها أو إزالتها
- نقطة الاستدعاء:
  - `src/BotActions.php`（filter）

### bot.action.approval

- النوع: filter
- المعاملات: needs, action, key, input
- التوقيت: قبل تحديد ما إذا كان الإجراء يحتاج موافقة؛ إرجاع true يفرض الموافقة، وfalse ينفّذ مباشرة (حتى الإجراءات destructive تُنفَّذ مباشرة)
- نقطة الاستدعاء:
  - `src/BotActions.php`（filter، موضعان）

### bot.approval.decide

- النوع: run
- المعاملات: approval, approved
- التوقيت: بعد أن يقبل المستخدم طلب موافقة BotKey أو يرفضه
- نقطة الاستدعاء:
  - `src/BotApprovals.php`（run）

### bot.approval.ttl

- النوع: filter
- المعاملات: seconds, key, scope, action
- التوقيت: عند إنشاء حدث الموافقة؛ تعديل مدة الصلاحية، والنواة تحدّها بين 60–3600 ثانية
- نقطة الاستدعاء:
  - `src/BotApprovals.php`（filter）

### bot.clients

- النوع: filter
- المعاملات: clients
- التوقيت: عند قراءة خريطة «عميل OAuth → المنصات القابلة للإصدار»؛ يمكن للإضافات إضافة عملائها دون تعديل إعدادات الموقع
- نقطة الاستدعاء:
  - `src/BotScopes.php`（filter）

### bot.event

- النوع: run
- المعاملات: event
- التوقيت: بعد كتابة حدث BotKey؛ `event` مصفوفة خام (بدون المفتاح الأصلي)
- نقطة الاستدعاء:
  - `src/BotEvents.php`（run）

### bot.key.create

- النوع: filter
- المعاملات: plan, user, clientId
- التوقيت: قبل إنشاء BotKey؛ يحتوي `plan` على name / platforms / expires_at / full_access، ويمكن للإضافة تشديده أو رفضه برمي استثناء، وستُعاد مراجعة التغييرات في النواة
- نقطة الاستدعاء:
  - `src/BotKeys.php`（filter）

### bot.key.created

- النوع: run
- المعاملات: key, user
- التوقيت: بعد كتابة BotKey في قاعدة البيانات؛ `key` هو صف قاعدة البيانات (بدون المفتاح الأصلي)، ويمكن للإضافة إرسال إشعار أو مزامنة في هذه الخطوة
- نقطة الاستدعاء:
  - `src/BotKeys.php`（run）

### bot.key.deleted

- النوع: run
- المعاملات: key, userId
- التوقيت: بعد حذف BotKey المُبطَل / منتهي الصلاحية؛ يبقى سجل النشاط وسجلات الموافقة محفوظين
- نقطة الاستدعاء:
  - `src/BotKeys.php`（run）

### bot.key.revoked

- النوع: run
- المعاملات: key
- التوقيت: بعد إبطال BotKey
- نقطة الاستدعاء:
  - `src/BotKeys.php`（run）

### bot.key.updated

- النوع: run
- المعاملات: key, before, userId
- التوقيت: بعد تعديل اسم / منصات / صلاحيات BotKey؛ `before` هو publicRow قبل التعديل
- نقطة الاستدعاء:
  - `src/BotKeys.php`（run）

### bot.resource.allowed

- النوع: filter
- المعاملات: allowed, key, resource, audience
- التوقيت: عند التحقق مما إذا كان المفتاح يستطيع التعامل مع مورد معيّن؛ تُستخدم هذه النقطة لتوسيع أنواع الموارد غير sites (مشاريع / مستودعات / قنوات)
- نقطة الاستدعاء:
  - `src/BotScopes.php`（filter）

### bot.resources

- النوع: filter
- المعاملات: items, audience, user, meta
- التوقيت: عند تجميع قائمة موارد منصة معيّنة في صفحة الإصدار؛ إرجاع مصفوفة (قد تكون فارغة) يجعل الإضافة تتولى الأمر، وإرجاع null يمررها إلى provider من إعدادات الموقع
- نقطة الاستدعاء:
  - `src/BotScopes.php`（filter）

### bot.scopes

- النوع: filter
- المعاملات: audiences
- التوقيت: بعد اكتمال تجميع دليل audience / scope الخاص بـ BotKey؛ يمكن للإضافات إضافة نطاقات مواقع النظام البيئي أو تعديل label / risk
- نقطة الاستدعاء:
  - `src/BotScopes.php`（filter）

### bot.verify

- النوع: filter
- المعاملات: result, key, client
- التوقيت: بعد اكتمال تجميع استجابة موقع المورد للتحقق من BotKey وقبل إرجاعها؛ يمكن للإضافة تغيير الحكم (نطاقات IP، مستوى الخطورة)
- نقطة الاستدعاء:
  - `controllers/BotApiController.php`（filter）

### brand.data

- النوع: filter
- المعاملات: data
- التوقيت: بعد أن تحمّل `Brand::all()` ملف `config/brand.php` أول مرة؛ `data` هو مصفوفة إعدادات العلامة الكاملة، وإرجاع مصفوفة يستبدلها؛ يُصفّى مرة واحدة ويُخزَّن مؤقتًا
- نقطة الاستدعاء:
  - `src/Brand.php`（filter）

### error.page

- النوع: filter
- المعاملات: html, code, message, id
- التوقيت: بعد أن تولّد صفحة الخطأ المستقلة HTML وقبل الإخراج (`ErrorPage::show()` / استثناءات غير مُلتقطة / أخطاء قاتلة)؛ `id` موجود فقط في 5xx بوضع غير التصحيح. إرجاع نص يستبدل HTML الصفحة كله
- نقطة الاستدعاء:
  - `src/ErrorPage.php`（filter）

### gate.check

- النوع: filter
- المعاملات: allowed, ability, userId, context
- التوقيت: بعد أن يحسب `Gate::userCan()` حكم المجموعة؛ يمكن للإضافة تغيير الحكم (حسب نطاق IP أو مفتاح الموقع)، وإرجاع قيمة منطقية تتجاوز النتيجة
- نقطة الاستدعاء:
  - `src/Gate.php`（filter）

### gate.groups

- النوع: filter
- المعاملات: groups, userId
- التوقيت: بعد أن يقرأ `Gate::userGroups()` مجموعات قاعدة البيانات وقبل الحكم على الصلاحية؛ `groups` قائمة أسماء المجموعات (المجهول لديه `*` فقط)، ويمكن للإضافة إضافة مجموعات أو إزالتها حسب مصدر خارجي (ربط SSO للمؤسسات، هوية نطاق IP...)، وإرجاع مصفوفة يستبدل؛ وتُتجاهل أسماء المجموعات غير الصالحة
- نقطة الاستدعاء:
  - `src/Gate.php`（filter）

### http.headers

- النوع: filter
- المعاملات: headers, kind
- التوقيت: قبل إخراج الاستجابة؛ `kind` هو `view` / `json` / `redirect`. أعد مصفوفة `名称 => 值`، وإذا كانت القيمة مصفوفة فتُرسل عدة ترويسات بنفس الاسم. أضف الترويسات فقط، ولا تغيّر رمز الحالة
- نقطة الاستدعاء:
  - `src/Response.php`（filter）

### login.methods

- النوع: filter
- المعاملات: methods
- التوقيت: عند تجميع طرق الدخول في صفحة الدخول؛ تعيد الإضافة إدخالات لتسجيل طرق دخولها (id / label نص جاهز / url مدخل / logo اختياري / by اسم عرض الإضافة)، وتُعرض في صفحة الدخول كخيارات مستقلة، ويمكن جعلها الطريقة الافتراضية
- نقطة الاستدعاء:
  - `src/LoginMethods.php`（filter）

### nomencode.cache.key

- النوع: filter
- المعاملات: key, text, context
- التوقيت: قبل تحليل NomenCode؛ أعد مفتاح ذاكرة مؤقتة مخصصًا، يولَّد افتراضيًا من جدول التوجيهات وهاش النص
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.cache.ttl

- النوع: filter
- المعاملات: ttl, context
- التوقيت: قبل تحليل NomenCode؛ أعد عدد ثواني الذاكرة المؤقتة، و0 يعني عدم التخزين المؤقت هذه المرة. `context` هو سياق مرسل من المتصل
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.directives

- النوع: filter
- المعاملات: directives
- التوقيت: عند تجميع جدول توجيهات NomenCode؛ أعد `name => ['bare' => bool, 'strip' => bool]` أو قائمة name، ولن تُحلَّل إلا التوجيهات المسجلة
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.functions

- النوع: filter
- المعاملات: functions
- التوقيت: عند تجميع جدول دوال NomenCode؛ أعد `name => callable`، ويمكن للإضافة إضافة دوال أصلية `{name:arg|arg}`
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.link

- النوع: filter
- المعاملات: url, target, context
- التوقيت: عند تحليل الرابط الداخلي الأصلي `{link:目标}`؛ أعد سلسلة URL، وإرجاع null يعني عدم التحليل (يُعرض كرابط أحمر)
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.key

- النوع: filter
- المعاملات: key, target, context
- التوقيت: مفتاح الذاكرة المؤقتة لتحليل الروابط الداخلية؛ أضف السياق إلى المفتاح عندما يؤثر على نتيجة التحليل
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.ttl

- النوع: filter
- المعاملات: ttl, target, context
- التوقيت: ذاكرة مؤقتة لتحليل الروابط الداخلية؛ أعد عدد الثواني، و0 يعني عدم التخزين المؤقت هذه المرة
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.parse

- النوع: filter
- المعاملات: parsed, context
- التوقيت: بعد اكتمال تحليل NomenCode أو الوصول إلى ذاكرة مؤقتة؛ أعد بنية `text` / `directives`، ويمكن تعديل النتيجة
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.render

- النوع: filter
- المعاملات: html, context
- التوقيت: بعد عرض NomenCode إلى HTML وقبل إرجاعه؛ يمكن تعديل النتيجة كاملة
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.key

- النوع: filter
- المعاملات: key, text, context
- التوقيت: مفتاح ذاكرة التخزين المؤقت لعرض NomenCode؛ أضف السياق إلى المفتاح عندما يؤثر على المخرجات
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.ttl

- النوع: filter
- المعاملات: ttl, context
- التوقيت: ذاكرة مؤقتة لعرض NomenCode؛ أعد عدد الثواني، و0 يعني عدم التخزين المؤقت هذه المرة
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.tags

- النوع: filter
- المعاملات: tags
- التوقيت: عند تجميع جدول وسوم NomenCode؛ أعد `name => callable`، ويمكن للإضافة إضافة وسوم أصلية `{name}...{/name}`
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### nomencode.template

- النوع: filter
- المعاملات: template, name, context
- التوقيت: عند توسيع `{{名称|参数}}` لجلب نص القالب؛ المعاملات هي اسم القالب والسياق، أعد سلسلة كمصدر النص، وإرجاع null يعني عدم وجود هذا القالب (يُحتفظ بالنص الأصلي)
- نقطة الاستدعاء:
  - `src/NomenCode/Templates.php`（filter）

### nomencode.template.signature

- النوع: filter
- المعاملات: signature
- التوقيت: بعد تغيير نص القالب، يُبطَل تحليل / عرض ذاكرة مؤقتة قديمة؛ أعد سلسلة تمثل الإصدار الحالي للقالب
- نقطة الاستدعاء:
  - `src/NomenCode.php`（filter）

### pages.admin.editor.extras

- النوع: filter
- المعاملات: html, page
- التوقيت: أسفل محرر Markdown في لوحة إدارة إضافة Pages، تُخرَج القيمة المعادة كما هي، لاستخدامها في إضافة مقاطع نماذج إضافية للمحرر
- ملاحظة: خطاف خاص بإضافة Pages، لا تستدعيه النواة؛ دون تفعيل Pages لا يوجد هذا الخطاف.
- نقطة الاستدعاء: تُستدعى من إضافة Pages؛ المصدر في مستودعها الخاص

### pages.content.before_save

- النوع: filter
- المعاملات: data, existing, isNew
- التوقيت: قبل أن تكتب إضافة Pages إلى قاعدة البيانات؛ يمكن تعديل الحقول
- نقطة الاستدعاء: تُستدعى من إضافة Pages؛ المصدر في مستودعها الخاص

### pages.content.deleted

- النوع: run
- المعاملات: pageId, page, userId
- التوقيت: قبل أن تحذف إضافة Pages
- نقطة الاستدعاء: تُستدعى من إضافة Pages؛ المصدر في مستودعها الخاص

### pages.content.saved

- النوع: run
- المعاملات: pageId, data, isNew, userId
- التوقيت: بعد أن تحفظ إضافة Pages
- نقطة الاستدعاء: تُستدعى من إضافة Pages؛ المصدر في مستودعها الخاص

### permissions.changed

- النوع: run
- المعاملات: event, context
- التوقيت: بعد حفظ تغييرات قواعد الصلاحيات / تطبيق الأدوار / المجموعات المخصصة / عضويات المستخدمين في قاعدة البيانات؛ `event` هو `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`، و`context` يحمل group وability وallowed وlabel وuser_id وactor_id والحقول المقابلة؛ ويمكن للإضافة بناءً على ذلك مسح الذاكرة المؤقتة أو المزامنة مع الأنظمة الخارجية
- نقطة الاستدعاء:
  - `src/Permissions.php`（run، 8 مواضع）

### plugin.disabled

- النوع: run
- المعاملات: slug, manifest
- التوقيت: بعد اكتمال تعطيل الإضافة وكتابة قائمة enabled؛ البيانات والإعدادات ما زالت موجودة
- نقطة الاستدعاء:
  - `src/PluginLifecycle.php`（run）

### plugin.enabled

- النوع: run
- المعاملات: slug, manifest, firstTime
- التوقيت: بعد اكتمال تفعيل الإضافة وكتابة قائمة enabled؛ `firstTime` يبيّن ما إذا كان التثبيت هو الأول
- نقطة الاستدعاء:
  - `src/PluginLifecycle.php`（run）

### plugin.installed

- النوع: run
- المعاملات: slug, manifest
- التوقيت: بعد أول تفعيل للإضافة واكتمال استدعاء install (`plugins enable`؛ وليس في كل طلب)
- نقطة الاستدعاء:
  - `src/PluginLifecycle.php`（run）

### plugin.settings.saved

- النوع: run
- المعاملات: slug, changed, before
- التوقيت: بعد نجاح كتابة إعدادات الإضافة؛ `changed` يحتوي فقط المفاتيح التي تغيرت فعليًا، و`before` هو القيمة الكاملة قبل الحفظ
- نقطة الاستدعاء:
  - `src/PluginSettings.php`（run）

### plugin.uninstalled

- النوع: run
- المعاملات: slug, purge
- التوقيت: بعد إزالة الإضافة؛ `purge` بقيمة true تعني حذف ملف إعدادات هذا الموقع
- نقطة الاستدعاء:
  - `src/PluginLifecycle.php`（run）

### plugin.upgraded

- النوع: run
- المعاملات: slug, from, to, manifest
- التوقيت: بعد تغيير رقم إصدار الإضافة واكتمال الترحيل واستدعاء upgrade (`plugins upgrade`)
- نقطة الاستدعاء:
  - `src/PluginLifecycle.php`（run）

### recovery.review.pre

- النوع: filter
- المعاملات: screen, context
- التوقيت: عندما يراجع المسؤول طلب استرداد (قبول / رفض / إعادة إرسال الرابط) وقبل تنفيذ الإجراء؛ يحتوي `context` على action (`approve` / `reject` / `resend`) وrequest وuser وadmin_id وadmin_username وnote وip وuser_agent
- نقطة الاستدعاء:
  - `controllers/AdminController.php`（filter）

### recovery.submit.pre

- النوع: filter
- المعاملات: screen, context
- التوقيت: قبل كتابة تظلم الاسترداد في قاعدة البيانات وإرسال الإشعار؛ يحتوي `context` على user_id وusername وaccount_email وcontact_email وdescription وbirth_match / gender_match وattachments وip وuser_agent. يؤدي block إلى العودة إلى صفحة التظلم مع الاحتفاظ بالمحتوى المدخل
- نقطة الاستدعاء:
  - `controllers/RecoveryController.php`（filter）

### response.html

- النوع: filter
- المعاملات: html, layout
- التوقيت: بعد اكتمال عرض تخطيط الصفحة، وبعد `Url::filterHtml`، وقبل الإخراج؛ مناسبة لحقن سكربتات التحليلات أو تعديل روابط الموقع كاملًا
- نقطة الاستدعاء:
  - `src/Response.php`（filter）

### response.json

- النوع: filter
- المعاملات: data, status, context
- التوقيت: قبل أن ترمّز `Response::json()` المخرجات؛ كل واجهات JSON التي تمر عبر Response (بما فيها /api/app/* وواجهات لوحة الإدارة واستجابات الرفع والكابتشا) تمر من هنا. `context` هو method / path / ajax؛ وإرجاع قيمة غير null يستبدل بيانات الاستجابة، ولا يتغير رمز الحالة هنا
- نقطة الاستدعاء:
  - `src/Response.php`（filter）

### response.minify

- النوع: filter
- المعاملات: enabled, layout
- التوقيت: قبل إخراج HTML للصفحة؛ إرجاع false يتجاوز ضغط الفراغات والمسافات البادئة بين الوسوم، ولا تتأثر محتويات `pre` / `textarea` / `script` / `style`
- نقطة الاستدعاء:
  - `src/Response.php`（filter）

### response.redirect

- النوع: filter
- المعاملات: url, status, context
- التوقيت: قبل أن يرسل `Response::redirect()` ترويسة Location؛ `url` مرّت أصلًا عبر `Url::to()`، و`context` هو method / path / ajax. إرجاع نص غير فارغ يستبدل عنوان الوجهة النهائي
- نقطة الاستدعاء:
  - `src/Response.php`（filter）

### robots.txt

- النوع: filter
- المعاملات: body
- التوقيت: قبل إخراج `/robots.txt`؛ أعد النص الكامل
- نقطة الاستدعاء:
  - `public/index.php`（filter）

### schedule.budget

- النوع: filter
- المعاملات: budget
- التوقيت: عند بدء `schedule run`؛ أعد عدد الثواني المسموح بها لهذه النبضة، والحد الأدنى 5 ثوانٍ
- نقطة الاستدعاء:
  - `src/Schedule.php`（filter）

### schedule.enqueued

- النوع: run
- المعاملات: id, payload, dueAt, rowId
- التوقيت: بعد أن يكتب `Schedule::soon()` المهمة في جدول قائمة الانتظار؛ `rowId` هو معرف صف قائمة الانتظار
- نقطة الاستدعاء:
  - `src/Schedule.php`（run）

### schedule.handlers

- النوع: filter
- المعاملات: handlers
- التوقيت: قبل تنفيذ مهمة قائمة انتظار لمرة واحدة؛ أعد `id => callable(payload)`، ولا يمكن جدولة المهام المسجلة فقط عبر `Schedule::soon()` في الدقيقة التالية
- نقطة الاستدعاء:
  - `src/Schedule.php`（filter）

### schedule.run.after

- النوع: run
- المعاملات: lines
- التوقيت: عند انتهاء `schedule run`؛ `lines` هي أسطر السجل التي ستُطبع هذه المرة
- نقطة الاستدعاء:
  - `src/Schedule.php`（run）

### schedule.run.before

- النوع: run
- المعاملات: budget
- التوقيت: عند بدء `schedule run` وقبل تنفيذ أي مهمة؛ `budget` هو ميزانية الوقت لهذه الجولة
- نقطة الاستدعاء:
  - `src/Schedule.php`（run）

### schedule.task.after

- النوع: run
- المعاملات: id, source, status, error, seconds
- التوقيت: بعد تنفيذ مهمة عادية أو مهمة قائمة انتظار؛ `status` هو `ok` / `skipped` / `error`
- نقطة الاستدعاء:
  - `src/Schedule.php`（run، موضعان）

### schedule.task.before

- النوع: run
- المعاملات: id, source, payload
- التوقيت: قبل تنفيذ مهمة عادية أو مهمة قائمة انتظار؛ `source` هو `task` / `queue`، وإرجاع false يتجاوز هذه المهمة
- نقطة الاستدعاء:
  - `src/Schedule.php`（run، موضعان）

### schedule.tasks

- النوع: filter
- المعاملات: tasks
- التوقيت: عند تجميع قائمة المهام المجدولة (`schedule run`، صفحة إعدادات لوحة الإدارة)؛ أعد إدخالات لتسجيل مهام الإضافة، والمعرف بصيغة `slug.name`، والفاصل بـ `every` (ثوانٍ) أو `daily_at` (HH:MM)، و`run` هو الاستدعاء
- نقطة الاستدعاء:
  - `src/Schedule.php`（filter）

### site.settings.get

- النوع: filter
- المعاملات: value, key, default
- التوقيت: عندما يقرأ `Settings::get()` إعدادًا واحدًا للموقع؛ `value` قيمة قاعدة البيانات أو القيمة الافتراضية، و`key` اسم الإعداد، و`default` القيمة الافتراضية الممرّرة؛ إرجاع قيمة غير null يستبدل النتيجة
- نقطة الاستدعاء:
  - `src/Settings.php`（filter）

### sitemap.xml

- النوع: filter
- المعاملات: xml
- التوقيت: قبل إخراج `/sitemap.xml`؛ أعد XML كاملًا
- نقطة الاستدعاء:
  - `public/index.php`（filter）

### sudo.commands

- النوع: filter
- المعاملات: commands, actorId
- التوقيت: عند تجميع جدول أوامر طرفية sudo (طرفية لوحة الإدارة، `php bin/nomen sudo`)؛ أعد «اسم الأمر => إدخال» لإضافة أوامرك، و`run` في الإدخال هو `(Commander $shell, array $args, array $flags)`، و`actorId` هو الحساب الحالي
- نقطة الاستدعاء:
  - `src/Sudo/Commands.php`（filter）

### update.completed

- النوع: run
- المعاملات: from, to, info
- التوقيت: في أول طلب عادي للموقع بعد نجاح التحديث التلقائي (بدأت الإضافات وفق الكود الجديد)؛ لا يُستدعى داخل عملية التحديث، ويُستدعى مرة واحدة لكل تحديث
- نقطة الاستدعاء:
  - `src/AutoUpdate.php`（run）

### update.preflight

- النوع: filter
- المعاملات: reason, offer, current
- التوقيت: قبل أن ينزّل التحديث التلقائي الحزمة ويتحقق منها ويستبدل الملفات؛ إرجاع سلسلة غير فارغة يوقف هذا التحديث (حينها الإضافات ما زالت على الكود القديم، والملفات وقاعدة البيانات سليمة، والإيقاف آمن)
- نقطة الاستدعاء:
  - `src/AutoUpdate.php`（filter）

### upload.allowed_mimes

- النوع: filter
- المعاملات: mimes, kind, context
- التوقيت: قبل أن يتحقق الرفع من MIME الحقيقي (الأفاتار kind=avatars، أيقونات التطبيقات / تسجيل الدخول kind=develops، مرفقات الاستعادة kind=recovery)؛ إرجاع مصفوفة أنواع MIME المسموحة، والمصفوفة الفارغة أو غير المصفوفة تُعامل كالافتراضي
- نقطة الاستدعاء:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### upload.max_bytes

- النوع: filter
- المعاملات: bytes, kind, context
- التوقيت: قبل التحقق من حد حجم ملف الرفع؛ `bytes` هو الحد الافتراضي / المُعدّ (2MB للأفاتار والأيقونات، ومرفقات الاستعادة تقرأ `config/recovery.php`)، وإرجاع عدد صحيح موجب يستبدله؛ و0 أو غير الرقم يُعامل كالافتراضي
- نقطة الاستدعاء:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### view.data

- النوع: filter
- المعاملات: data, template, layout
- التوقيت: قبل أن يعرض `Response::view()` القالب؛ `data` هو مصفوفة متغيرات القالب، يمكن الإضافة إليها أو الحذف منها أو التعديل عليها؛ وإذا لم تكن القيمة المُرجعة مصفوفة فيُعرض بالبيانات الأصلية
- نقطة الاستدعاء:
  - `src/Response.php`（filter）
