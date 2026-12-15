# هوکها: محتوا و API سایت

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره آن را تولید کنید — ویرایشهای دستی بازنویسی خواهند شد.
>
> منبع: `docs-internal/docmeta/hooks.json` و محلهای فراخوانی `Hooks::filter` / `Hooks::emit` در کد

## هوکهای این گروه

| هوک | نوع | آرگومانها | زمان |
|---|---|---|---|
| `activity.levels` | filter | levels | هنگام نوشتن / نمایش گزارش فعالیت؛ افزونهها با «نام اقدام => white\|blue\|amber\|red» رنگهای خودشان را اضافه میکنند |
| `api.request` | filter | params | پس از ادغام پارامترهای `/nomen-api` (`$_GET` + `$_POST`) و فیلتر نوع، پیش از اعتبارسنجی format / action؛ میتوانید پارامترها را تغییر دهید یا بر اساس action جدا کنید |
| `api.response` | filter | data | پیش از کدگذاری پاسخ عادی `/nomen-api` به JSON؛ پاسخهای خطا (`api.error`) از اینجا عبور نمیکنند |
| `api.siteinfo` | filter | info, siprops, params | پس از مونتاژ siteinfo در `/nomen-api` |
| `app.shell.props` | filter | props, userId, page | پس از اینکه پوستهٔ SPA ناحیهٔ برنامه همهٔ props را مونتاژ کرد (viewer / brand / footerHtml / csrf / locales / page)؛ مشترک بین `/api/app/*` و نمایش اول، و `page` آرایهٔ page / data صفحهٔ فعلی است. برگرداندن مقدار غیر null جایگزین کل props می‌شود |
| `asset.base_url` | filter | base, kind, config | وقتی `Assets::url()` پایه یک نوع منبع را تعیین می‌کند؛ `base` پیشوند محاسبه‌شده از `config/assets.php` و `asset.kinds` است (رشته خالی = مسیر نسبی سایت)، `config` آرایه پیکربندی بارگذاری‌شده است. برای جایگزینی پایه مقدار غیر null برگردانید |
| `asset.deleted` | run | kind, file, context | پس از حذف واقعی یک فایل محلی قدیمی؛ اکنون هنگام تغییر آواتار فعال می‌شود، `context` شامل user_id است |
| `asset.kinds` | filter | kinds | هنگام خواندن جدول انواع منابع بارگذاری‌شده؛ `kinds` نوع => پیشوند پیش‌فرض سایت را نگاشت می‌کند (پیش‌فرض avatars / develops / recovery)؛ افزونه‌ها می‌توانند نوع اضافه یا پیشوند آن را تغییر دهند |
| `asset.stored` | run | kind, file, context | پس از نوشته‌شدن فایل بارگذاری‌شده؛ `file` نسبت به `/assets/<kind>/` است (پیوست‌های بازیابی از `شناسه درخواست/نام فایل` استفاده می‌کنند)، `context` اطلاعات منبع را دارد (آواتارها user_id / previous؛ پیوست‌ها request_id / name) |
| `asset.url` | filter | url, kind, path, context | هنگام تولید URL یک منبع بارگذاری‌شده (آواتارها، آیکون‌های برنامه / ورود، پیوست‌های بازیابی حساب)؛ `url` آدرس نهایی مونتاژشده است، `kind` یکی از `avatars` / `develops` / `recovery`، `path` نسبت به `/assets/<kind>/`، و `context` شامل `base` است (پیشوند خارجی، رشته خالی = نسبی سایت). برای جایگزینی URL نهایی مقدار غیر null برگردانید |
| `bot.action` | filter | actions | پس از مونتاژ فهرست اقدامات BotKey این سایت؛ افزونهها میتوانند اقدام ثبت، جایگزین یا حذف کنند |
| `bot.action.approval` | filter | needs, action, key, input | پیش از تصمیمگیری دربارهٔ نیاز یک اقدام به تأیید؛ برگرداندن true تأیید را اجباری میکند، false مستقیم اجرا میشود (اقدامات مخرب نیز مستقیم اجرا میشوند) |
| `bot.approval.decide` | run | approval, approved | پس از تأیید یا رد یک تأییدیهٔ BotKey توسط کاربر |
| `bot.approval.ttl` | filter | seconds, key, scope, action | هنگام تولید رویداد تأیید؛ مدت اعتبار را تنظیم کنید؛ هسته آن را به ۶۰–۳۶۰۰ ثانیه محدود میکند |
| `bot.clients` | filter | clients | هنگام خواندن نگاشت «کلاینت OAuth → پلتفرم قابل صدور»؛ افزونهها میتوانند کلاینتهای خودشان را اضافه کنند بدون تغییر پیکربندی سایت |
| `bot.event` | run | event | پس از نوشتن رویداد BotKey؛ `event` آرایهٔ اصلی است (بدون کلید خام) |
| `bot.key.create` | filter | plan, user, clientId | پیش از ایجاد BotKey؛ `plan` شامل name / platforms / expires_at / full_access است؛ افزونه میتواند سختگیری کند یا با استثنا رد کند؛ پس از تغییر، هسته دوباره آن را اعتبارسنجی میکند |
| `bot.key.created` | run | key, user | پس از نوشتن BotKey در پایگاه داده؛ `key` ردیف پایگاه داده است (بدون کلید خام)؛ افزونه میتواند در این مرحله اعلان یا همگامسازی انجام دهد |
| `bot.key.deleted` | run | key, userId | پس از حذف BotKey لغوشده / منقضیشده؛ گزارش فعالیت و سوابق تأیید همچنان باقی میمانند |
| `bot.key.revoked` | run | key | پس از لغو BotKey |
| `bot.key.updated` | run | key, before, userId | پس از تغییر نام / پلتفرمها / مجوزهای BotKey؛ `before` مقدار publicRow پیش از تغییر است |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | هنگام بررسی اینکه کلید بتواند روی یک منبع عمل کند؛ انواع منبع غیر از sites (پروژهها / مخزنها / کانالها) با این هوک گسترش مییابند |
| `bot.resources` | filter | items, audience, user, meta | هنگام مونتاژ فهرست منابع یک پلتفرم در صفحهٔ صدور؛ اگر آرایه برگرداند (میتواند خالی باشد) افزونه کنترل را میگیرد؛ فقط بازگشت null به provider پیکربندی سایت میرسد |
| `bot.scopes` | filter | audiences | پس از مونتاژ فهرست audience / scope کلید BotKey؛ افزونهها میتوانند scopeهای سایتهای اکوسیستم را اضافه کنند یا label / risk را تغییر دهند |
| `bot.verify` | filter | result, key, client | پس از مونتاژ پاسخ اعتبارسنجی BotKey توسط سایت منبع، پیش از بازگرداندن؛ افزونه میتواند رأی را تغییر دهد (بازههای IP، سطح ریسک) |
| `brand.data` | filter | data | پس از اینکه `Brand::all()` بار اول `config/brand.php` را بارگذاری کرد؛ `data` آرایهٔ کامل پیکربندی برند است و برگرداندن آرایه جایگزین آن می‌شود؛ فقط یک بار فیلتر و کش می‌شود |
| `error.page` | filter | html, code, message, id | پس از اینکه صفحهٔ خطای مستقل HTML را ساخت و پیش از خروجی (`ErrorPage::show()` / استثناهای گرفته‌نشده / خطاهای کشنده)؛ `id` فقط برای 5xx در حالت غیر اشکال‌زدایی وجود دارد. برگرداندن رشته جایگزین کل HTML صفحه می‌شود |
| `gate.check` | filter | allowed, ability, userId, context | پس از آنکه `Gate::userCan()` تصمیم گروه را محاسبه کرد؛ افزونه میتواند رأی را تغییر دهد (بر اساس بازههای IP، بر اساس کلیدهای روشن/خاموش سایت)؛ برگرداندن مقدار بولی نتیجه را بازنویسی میکند |
| `gate.groups` | filter | groups, userId | پس از اینکه `Gate::userGroups()` گروه‌های پایگاه داده را خواند و پیش از داوری مجوز؛ `groups` فهرست نام گروه‌هاست (ناشناس فقط `*` دارد)، افزونه می‌تواند بر اساس منبع بیرونی گروه اضافه یا حذف کند (نگاشت SSO سازمانی، هویت بازهٔ IP و غیره) و برگرداندن آرایه جایگزین می‌شود؛ نام گروه‌های نامعتبر نادیده گرفته می‌شوند |
| `http.headers` | filter | headers, kind | پیش از خروجی پاسخ؛ `kind` مقدار `view` / `json` / `redirect` است. آرایهٔ «名称 => 值» برگردانید؛ اگر مقدار خودش آرایه باشد، چند هدر همنام ارسال میشود. فقط هدر اضافه کنید؛ کد وضعیت را تغییر ندهید |
| `login.methods` | filter | methods | هنگام مونتاژ روشهای ورود در صفحهٔ ورود؛ افزونه موردی برمیگرداند تا روش ورود خودش را ثبت کند (id / label با متن آماده / url بهعنوان نقطهٔ ورود / logo اختیاری / by با نام نمایشی افزونه)؛ صفحهٔ ورود آن را بهصورت گزینهای مستقل رندر میکند و میتواند بهعنوان روش پیشفرض تعیین شود |
| `nomencode.cache.key` | filter | key, text, context | پیش از تجزیهٔ NomenCode؛ کلید کش سفارشی برگردانید؛ بهطور پیشفرض از هش جدول دستورها و متن تولید میشود |
| `nomencode.cache.ttl` | filter | ttl, context | پیش از تجزیهٔ NomenCode؛ ثانیههای کش را برمیگرداند؛ 0 یعنی اینبار کش نشود. `context` همان context ارسالشده توسط فراخواننده است |
| `nomencode.directives` | filter | directives | هنگام مونتاژ جدول دستورهای NomenCode؛ `name => ['bare' => bool, 'strip' => bool]` یا فهرستی از name برگردانید؛ فقط دستورهای ثبتشده تجزیه میشوند |
| `nomencode.functions` | filter | functions | هنگام مونتاژ جدول توابع NomenCode؛ `name => callable` برگردانید؛ افزونهها میتوانند تابع بومی `{name:arg|arg}` اضافه کنند |
| `nomencode.link` | filter | url, target, context | هنگام تجزیهٔ پیوند داخلی بومی `{link:目标}`؛ رشتهٔ URL برمیگرداند؛ برگرداندن null یعنی حل نشده است (بهصورت پیوند قرمز رندر میشود) |
| `nomencode.link.cache.key` | filter | key, target, context | کلید کش تجزیهٔ پیوند داخلی؛ وقتی context بر نتیجهٔ تجزیه اثر میگذارد آن را به کلید اضافه کنید |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | کش تجزیهٔ پیوند داخلی؛ ثانیهها را برمیگرداند؛ 0 یعنی اینبار کش نشود |
| `nomencode.parse` | filter | parsed, context | پس از تکمیل تجزیهٔ NomenCode یا برخورد به کش؛ ساختار `text` / `directives` برمیگرداند و میتوانید نتیجه را بازنویسی کنید |
| `nomencode.render` | filter | html, context | پس از رندر NomenCode به HTML و پیش از بازگرداندن؛ میتوانید کل نتیجه را تغییر دهید |
| `nomencode.render.cache.key` | filter | key, text, context | کلید کش رندر NomenCode؛ وقتی context بر خروجی اثر میگذارد آن را به کلید اضافه کنید |
| `nomencode.render.cache.ttl` | filter | ttl, context | کش رندر NomenCode؛ ثانیهها را برمیگرداند؛ 0 یعنی اینبار کش نشود |
| `nomencode.tags` | filter | tags | هنگام مونتاژ جدول برچسبهای NomenCode؛ `name => callable` برگردانید؛ افزونهها میتوانند برچسب بومی `{name}...{/name}` اضافه کنند |
| `nomencode.template` | filter | template, name, context | هنگام گسترش `{{名称|参数}}` متن قالب گرفته میشود؛ آرگومانها نام قالب و context هستند؛ رشته را بهعنوان منبع متن برمیگرداند؛ برگرداندن null یعنی چنین قالبی وجود ندارد (متن اصلی حفظ میشود) |
| `nomencode.template.signature` | filter | signature | وقتی متن قالب تغییر کند، تجزیه / رندرهای کششدهٔ قدیمی را باطل میکند؛ رشتهای برمیگرداند که نسخهٔ فعلی قالب را نشان دهد |
| `pages.admin.editor.extras` | filter | html, page | زیر ویرایشگر Markdown پنل افزونهٔ Pages؛ مقدار بازگشتی عیناً خروجی میشود تا قطعههای فرم اضافی به ویرایشگر افزوده شود |
| `pages.content.before_save` | filter | data, existing, isNew | پیش از نوشتن افزونهٔ Pages در پایگاه داده؛ میتوانید فیلدها را تغییر دهید |
| `pages.content.deleted` | run | pageId, page, userId | پیش از حذف توسط افزونهٔ Pages |
| `pages.content.saved` | run | pageId, data, isNew, userId | پس از ذخیره توسط افزونهٔ Pages |
| `permissions.changed` | run | event, context | پس از ذخیرهٔ تغییرات قواعد مجوز / اعمال نقش / گروه‌های سفارشی / عضویت کاربران؛ `event` برابر `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` است و `context` فیلدهای متناظر group، ability، allowed، label، user_id، actor_id و غیره را دارد؛ افزونه می‌تواند بر این اساس کش را پاک یا با سامانه‌های بیرونی همگام کند |
| `plugin.disabled` | run | slug, manifest | پس از تکمیل غیرفعالسازی افزونه و بازنویسی فهرست enabled؛ دادهها و تنظیمات همچنان باقیاند |
| `plugin.enabled` | run | slug, manifest, firstTime | پس از تکمیل فعالسازی افزونه و بازنویسی فهرست enabled؛ `firstTime` نشان میدهد آیا اولین نصب است |
| `plugin.installed` | run | slug, manifest | پس از اولین فعالسازی افزونه و اجرای کالبک install (`plugins enable`؛ نه در هر درخواست) |
| `plugin.settings.saved` | run | slug, changed, before | پس از نوشتن موفق تنظیمات افزونه؛ `changed` فقط کلیدهایی را دارد که واقعاً تغییر کردهاند؛ `before` مقدار کامل پیش از ذخیره است |
| `plugin.uninstalled` | run | slug, purge | پس از حذف نصب افزونه؛ `purge` = true یعنی فایل پیکربندی این سایت حذف شده است |
| `plugin.upgraded` | run | slug, from, to, manifest | پس از تغییر شمارهٔ نسخهٔ افزونه و اجرای مهاجرت و کالبک upgrade (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | هنگام بررسی تیکت بازیابی توسط مدیر (تأیید / رد / ارسال مجدد پیوند)، پیش از اجرای اقدام؛ `context` شامل action (`approve` / `reject` / `resend`)، request، user، admin_id، admin_username، note، ip، user_agent است |
| `recovery.submit.pre` | filter | screen, context | پیش از نوشتن درخواست بازیابی در پایگاه داده و ارسال اعلان؛ `context` شامل user_id، username، account_email، contact_email، description، birth_match / gender_match، attachments، ip، user_agent است. block به صفحهٔ درخواست برمیگردد و محتوای پر شده را حفظ میکند |
| `response.html` | filter | html, layout | پس از رندر چیدمان صفحه و `Url::filterHtml`، پیش از خروجی؛ برای پردازشهای تمامصفحه مانند تزریق اسکریپتهای تحلیل یا تغییر پیوندهای کل سایت مناسب است |
| `response.json` | filter | data, status, context | پیش از اینکه `Response::json()` خروجی را کدگذاری کند؛ همهٔ APIهای JSON که از Response عبور می‌کنند (از جمله /api/app/*، APIهای مدیریت، پاسخ‌های بارگذاری، کپچا) از اینجا می‌گذرند. `context` برابر method / path / ajax است؛ برگرداندن مقدار غیر null جایگزین داده‌های پاسخ می‌شود و کد وضعیت اینجا تغییر نمی‌کند |
| `response.minify` | filter | enabled, layout | پیش از خروجی HTML صفحه؛ برگرداندن false فشردهسازی فاصلههای خالی و تورفتگی بین برچسبها را رد میکند؛ محتوای داخل `pre` / `textarea` / `script` / `style` تحت تأثیر قرار نمیگیرد |
| `response.redirect` | filter | url, status, context | پیش از اینکه `Response::redirect()` سرآیند Location را بفرستد؛ `url` قبلاً از `Url::to()` گذشته است و `context` برابر method / path / ajax است. برگرداندن رشتهٔ غیرخالی جایگزین نشانی نهایی تغییر مسیر می‌شود |
| `robots.txt` | filter | body | پیش از خروجی `/robots.txt`؛ متن کامل را برمیگرداند |
| `schedule.budget` | filter | budget | هنگام شروع `schedule run`؛ ثانیههایی را برمیگرداند که این ضربان مجاز است اشغال کند؛ حداقل ۵ ثانیه |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | پس از آنکه `Schedule::soon()` کار را در جدول صف نوشت؛ `rowId` شناسهٔ ردیف صف است |
| `schedule.handlers` | filter | handlers | پیش از اجرای کارهای یکبارمصرف صف؛ `id => callable(payload)` برمیگرداند؛ فقط کارهای ثبتشده میتوانند با `Schedule::soon()` برای دقیقهٔ بعد برنامهریزی شوند |
| `schedule.run.after` | run | lines | هنگام پایان `schedule run`؛ `lines` خطوط لاگی هستند که اینبار چاپ خواهند شد |
| `schedule.run.before` | run | budget | هنگام شروع `schedule run`، پیش از اجرای هر کار؛ `budget` بودجهٔ زمانی اینبار است |
| `schedule.task.after` | run | id, source, status, error, seconds | پس از اجرای کار عادی یا کار صف؛ `status` مقدار `ok` / `skipped` / `error` است |
| `schedule.task.before` | run | id, source, payload | پیش از اجرای کار عادی یا کار صف؛ `source` مقدار `task` / `queue` است؛ برگرداندن false این کار را رد میکند |
| `schedule.tasks` | filter | tasks | هنگام مونتاژ فهرست کارهای زمانبندیشده (`schedule run`، صفحهٔ تنظیمات پنل)؛ برای ثبت کارهای خود افزونه مورد برمیگردانید؛ id به شکل `slug.name` است، بازه در `every` (ثانیه) یا `daily_at` (HH:MM) نوشته میشود و `run` کالبک است |
| `site.settings.get` | filter | value, key, default | وقتی `Settings::get()` یک تنظیم سایت را می‌خواند؛ `value` مقدار پایگاه داده یا پیش‌فرض است، `key` نام تنظیم و `default` پیش‌فرض ورودی است؛ برگرداندن مقدار غیر null جایگزین نتیجه می‌شود |
| `sitemap.xml` | filter | xml | پیش از خروجی `/sitemap.xml`؛ XML کامل را برمیگرداند |
| `sudo.commands` | filter | commands, actorId | هنگام مونتاژ جدول فرمانهای ترمینال sudo (ترمینال پنل، `php bin/nomen sudo`)؛ «نام فرمان => مورد» برگردانید تا فرمانهای خودتان را اضافه کنید؛ `run` مورد `(Commander $shell, array $args, array $flags)` است؛ `actorId` حساب فعلی است |
| `update.completed` | run | from, to, info | اولین درخواست عادی سایت پس از موفقیت بهروزرسانی خودکار (افزونه با کد جدید راهاندازی شده است)؛ در فرایند بهروزرسانی فعال نمیشود و هر بهروزرسانی فقط یکبار آن را فعال میکند |
| `update.preflight` | filter | reason, offer, current | پس از دانلود و اعتبارسنجی بسته توسط بهروزرسانی خودکار، پیش از بازنویسی فایلها؛ برگرداندن رشتهٔ غیرخالی این بهروزرسانی را متوقف میکند (در این لحظه افزونه همچنان با کد قدیمی است؛ فایلها و پایگاه داده کاملاند؛ توقف ایمن است) |
| `upload.allowed_mimes` | filter | mimes, kind, context | پیش از اینکه اعتبارسنجی بارگذاری MIME واقعی را بررسی کند (آواتار kind=avatars، آیکون برنامه / ورود kind=develops، پیوست بازیابی kind=recovery)؛ آرایهٔ انواع MIME مجاز را برگردانید؛ آرایهٔ خالی یا غیرآرایه به‌صورت پیش‌فرض رفتار می‌شود |
| `upload.max_bytes` | filter | bytes, kind, context | پیش از بررسی حد اندازهٔ پروندهٔ بارگذاری؛ `bytes` حد پیش‌فرض / پیکربندی‌شده است (2MB برای آواتار و آیکون‌ها؛ پیوست‌های بازیابی `config/recovery.php` را می‌خوانند)، برگرداندن عدد صحیح مثبت جایگزین آن می‌شود؛ 0 یا غیرعدد به‌صورت پیش‌فرض رفتار می‌شود |
| `view.data` | filter | data, template, layout | پیش از اینکه `Response::view()` قالب را رندر کند؛ `data` آرایهٔ متغیرهای قالب است و می‌توان به آن افزود، از آن حذف کرد یا آن را تغییر داد؛ اگر مقدار برگشتی آرایه نباشد، با داده‌های اصلی رندر می‌شود |

## محلهای فراخوانی

### activity.levels

- نوع: filter
- آرگومانها: levels
- زمان: هنگام نوشتن / نمایش گزارش فعالیت؛ افزونهها با «نام اقدام => white\|blue\|amber\|red» رنگهای خودشان را اضافه میکنند
- محلهای فراخوانی:
  - `src/ActivityLog.php` (filter)

### api.request

- نوع: filter
- آرگومانها: params
- زمان: پس از ادغام پارامترهای `/nomen-api` (`$_GET` + `$_POST`) و فیلتر نوع، پیش از اعتبارسنجی format / action؛ میتوانید پارامترها را تغییر دهید یا بر اساس action جدا کنید
- محلهای فراخوانی:
  - `src/Api.php` (filter)

### api.response

- نوع: filter
- آرگومانها: data
- زمان: پیش از کدگذاری پاسخ عادی `/nomen-api` به JSON؛ پاسخهای خطا (`api.error`) از اینجا عبور نمیکنند
- محلهای فراخوانی:
  - `src/Api.php` (filter)

### api.siteinfo

- نوع: filter
- آرگومانها: info, siprops, params
- زمان: پس از مونتاژ siteinfo در `/nomen-api`
- محلهای فراخوانی:
  - `src/Api/Core.php` (filter)

### app.shell.props

- نوع: filter
- آرگومانها: props, userId, page
- زمان: پس از اینکه پوستهٔ SPA ناحیهٔ برنامه همهٔ props را مونتاژ کرد (viewer / brand / footerHtml / csrf / locales / page)؛ مشترک بین `/api/app/*` و نمایش اول، و `page` آرایهٔ page / data صفحهٔ فعلی است. برگرداندن مقدار غیر null جایگزین کل props می‌شود
- محلهای فراخوانی:
  - `src/AppData.php` (filter)

### asset.base_url

- نوع: filter
- آرگومانها: base, kind, config
- زمان: وقتی `Assets::url()` پایه یک نوع منبع را تعیین می‌کند؛ `base` پیشوند محاسبه‌شده از `config/assets.php` و `asset.kinds` است (رشته خالی = مسیر نسبی سایت)، `config` آرایه پیکربندی بارگذاری‌شده است. برای جایگزینی پایه مقدار غیر null برگردانید
- محلهای فراخوانی:
  - `src/Assets.php` (filter)

### asset.deleted

- نوع: run
- آرگومانها: kind, file, context
- زمان: پس از حذف واقعی یک فایل محلی قدیمی؛ اکنون هنگام تغییر آواتار فعال می‌شود، `context` شامل user_id است
- محلهای فراخوانی:
  - `src/Assets.php` (run)

### asset.kinds

- نوع: filter
- آرگومانها: kinds
- زمان: هنگام خواندن جدول انواع منابع بارگذاری‌شده؛ `kinds` نوع => پیشوند پیش‌فرض سایت را نگاشت می‌کند (پیش‌فرض avatars / develops / recovery)؛ افزونه‌ها می‌توانند نوع اضافه یا پیشوند آن را تغییر دهند
- محلهای فراخوانی:
  - `src/Assets.php` (filter)

### asset.stored

- نوع: run
- آرگومانها: kind, file, context
- زمان: پس از نوشته‌شدن فایل بارگذاری‌شده؛ `file` نسبت به `/assets/<kind>/` است (پیوست‌های بازیابی از `شناسه درخواست/نام فایل` استفاده می‌کنند)، `context` اطلاعات منبع را دارد (آواتارها user_id / previous؛ پیوست‌ها request_id / name)
- محلهای فراخوانی:
  - `src/Assets.php` (run)

### asset.url

- نوع: filter
- آرگومانها: url, kind, path, context
- زمان: هنگام تولید URL یک منبع بارگذاری‌شده (آواتارها، آیکون‌های برنامه / ورود، پیوست‌های بازیابی حساب)؛ `url` آدرس نهایی مونتاژشده است، `kind` یکی از `avatars` / `develops` / `recovery`، `path` نسبت به `/assets/<kind>/`، و `context` شامل `base` است (پیشوند خارجی، رشته خالی = نسبی سایت). برای جایگزینی URL نهایی مقدار غیر null برگردانید
- محلهای فراخوانی:
  - `src/Assets.php` (filter)

### bot.action

- نوع: filter
- آرگومانها: actions
- زمان: پس از مونتاژ فهرست اقدامات BotKey این سایت؛ افزونهها میتوانند اقدام ثبت، جایگزین یا حذف کنند
- محلهای فراخوانی:
  - `src/BotActions.php` (filter)

### bot.action.approval

- نوع: filter
- آرگومانها: needs, action, key, input
- زمان: پیش از تصمیمگیری دربارهٔ نیاز یک اقدام به تأیید؛ برگرداندن true تأیید را اجباری میکند، false مستقیم اجرا میشود (اقدامات مخرب نیز مستقیم اجرا میشوند)
- محلهای فراخوانی:
  - `src/BotActions.php` (filter، 2 نقطه)

### bot.approval.decide

- نوع: run
- آرگومانها: approval, approved
- زمان: پس از تأیید یا رد یک تأییدیهٔ BotKey توسط کاربر
- محلهای فراخوانی:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- نوع: filter
- آرگومانها: seconds, key, scope, action
- زمان: هنگام تولید رویداد تأیید؛ مدت اعتبار را تنظیم کنید؛ هسته آن را به ۶۰–۳۶۰۰ ثانیه محدود میکند
- محلهای فراخوانی:
  - `src/BotApprovals.php` (filter)

### bot.clients

- نوع: filter
- آرگومانها: clients
- زمان: هنگام خواندن نگاشت «کلاینت OAuth → پلتفرم قابل صدور»؛ افزونهها میتوانند کلاینتهای خودشان را اضافه کنند بدون تغییر پیکربندی سایت
- محلهای فراخوانی:
  - `src/BotScopes.php` (filter)

### bot.event

- نوع: run
- آرگومانها: event
- زمان: پس از نوشتن رویداد BotKey؛ `event` آرایهٔ اصلی است (بدون کلید خام)
- محلهای فراخوانی:
  - `src/BotEvents.php` (run)

### bot.key.create

- نوع: filter
- آرگومانها: plan, user, clientId
- زمان: پیش از ایجاد BotKey؛ `plan` شامل name / platforms / expires_at / full_access است؛ افزونه میتواند سختگیری کند یا با استثنا رد کند؛ پس از تغییر، هسته دوباره آن را اعتبارسنجی میکند
- محلهای فراخوانی:
  - `src/BotKeys.php` (filter)

### bot.key.created

- نوع: run
- آرگومانها: key, user
- زمان: پس از نوشتن BotKey در پایگاه داده؛ `key` ردیف پایگاه داده است (بدون کلید خام)؛ افزونه میتواند در این مرحله اعلان یا همگامسازی انجام دهد
- محلهای فراخوانی:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- نوع: run
- آرگومانها: key, userId
- زمان: پس از حذف BotKey لغوشده / منقضیشده؛ گزارش فعالیت و سوابق تأیید همچنان باقی میمانند
- محلهای فراخوانی:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- نوع: run
- آرگومانها: key
- زمان: پس از لغو BotKey
- محلهای فراخوانی:
  - `src/BotKeys.php` (run)

### bot.key.updated

- نوع: run
- آرگومانها: key, before, userId
- زمان: پس از تغییر نام / پلتفرمها / مجوزهای BotKey؛ `before` مقدار publicRow پیش از تغییر است
- محلهای فراخوانی:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- نوع: filter
- آرگومانها: allowed, key, resource, audience
- زمان: هنگام بررسی اینکه کلید بتواند روی یک منبع عمل کند؛ انواع منبع غیر از sites (پروژهها / مخزنها / کانالها) با این هوک گسترش مییابند
- محلهای فراخوانی:
  - `src/BotScopes.php` (filter)

### bot.resources

- نوع: filter
- آرگومانها: items, audience, user, meta
- زمان: هنگام مونتاژ فهرست منابع یک پلتفرم در صفحهٔ صدور؛ اگر آرایه برگرداند (میتواند خالی باشد) افزونه کنترل را میگیرد؛ فقط بازگشت null به provider پیکربندی سایت میرسد
- محلهای فراخوانی:
  - `src/BotScopes.php` (filter)

### bot.scopes

- نوع: filter
- آرگومانها: audiences
- زمان: پس از مونتاژ فهرست audience / scope کلید BotKey؛ افزونهها میتوانند scopeهای سایتهای اکوسیستم را اضافه کنند یا label / risk را تغییر دهند
- محلهای فراخوانی:
  - `src/BotScopes.php` (filter)

### bot.verify

- نوع: filter
- آرگومانها: result, key, client
- زمان: پس از مونتاژ پاسخ اعتبارسنجی BotKey توسط سایت منبع، پیش از بازگرداندن؛ افزونه میتواند رأی را تغییر دهد (بازههای IP، سطح ریسک)
- محلهای فراخوانی:
  - `controllers/BotApiController.php` (filter)

### brand.data

- نوع: filter
- آرگومانها: data
- زمان: پس از اینکه `Brand::all()` بار اول `config/brand.php` را بارگذاری کرد؛ `data` آرایهٔ کامل پیکربندی برند است و برگرداندن آرایه جایگزین آن می‌شود؛ فقط یک بار فیلتر و کش می‌شود
- محلهای فراخوانی:
  - `src/Brand.php` (filter)

### error.page

- نوع: filter
- آرگومانها: html, code, message, id
- زمان: پس از اینکه صفحهٔ خطای مستقل HTML را ساخت و پیش از خروجی (`ErrorPage::show()` / استثناهای گرفته‌نشده / خطاهای کشنده)؛ `id` فقط برای 5xx در حالت غیر اشکال‌زدایی وجود دارد. برگرداندن رشته جایگزین کل HTML صفحه می‌شود
- محلهای فراخوانی:
  - `src/ErrorPage.php` (filter)

### gate.check

- نوع: filter
- آرگومانها: allowed, ability, userId, context
- زمان: پس از آنکه `Gate::userCan()` تصمیم گروه را محاسبه کرد؛ افزونه میتواند رأی را تغییر دهد (بر اساس بازههای IP، بر اساس کلیدهای روشن/خاموش سایت)؛ برگرداندن مقدار بولی نتیجه را بازنویسی میکند
- محلهای فراخوانی:
  - `src/Gate.php` (filter)

### gate.groups

- نوع: filter
- آرگومانها: groups, userId
- زمان: پس از اینکه `Gate::userGroups()` گروه‌های پایگاه داده را خواند و پیش از داوری مجوز؛ `groups` فهرست نام گروه‌هاست (ناشناس فقط `*` دارد)، افزونه می‌تواند بر اساس منبع بیرونی گروه اضافه یا حذف کند (نگاشت SSO سازمانی، هویت بازهٔ IP و غیره) و برگرداندن آرایه جایگزین می‌شود؛ نام گروه‌های نامعتبر نادیده گرفته می‌شوند
- محلهای فراخوانی:
  - `src/Gate.php` (filter)

### http.headers

- نوع: filter
- آرگومانها: headers, kind
- زمان: پیش از خروجی پاسخ؛ `kind` مقدار `view` / `json` / `redirect` است. آرایهٔ «名称 => 值» برگردانید؛ اگر مقدار خودش آرایه باشد، چند هدر همنام ارسال میشود. فقط هدر اضافه کنید؛ کد وضعیت را تغییر ندهید
- محلهای فراخوانی:
  - `src/Response.php` (filter)

### login.methods

- نوع: filter
- آرگومانها: methods
- زمان: هنگام مونتاژ روشهای ورود در صفحهٔ ورود؛ افزونه موردی برمیگرداند تا روش ورود خودش را ثبت کند (id / label با متن آماده / url بهعنوان نقطهٔ ورود / logo اختیاری / by با نام نمایشی افزونه)؛ صفحهٔ ورود آن را بهصورت گزینهای مستقل رندر میکند و میتواند بهعنوان روش پیشفرض تعیین شود
- محلهای فراخوانی:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- نوع: filter
- آرگومانها: key, text, context
- زمان: پیش از تجزیهٔ NomenCode؛ کلید کش سفارشی برگردانید؛ بهطور پیشفرض از هش جدول دستورها و متن تولید میشود
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- نوع: filter
- آرگومانها: ttl, context
- زمان: پیش از تجزیهٔ NomenCode؛ ثانیههای کش را برمیگرداند؛ 0 یعنی اینبار کش نشود. `context` همان context ارسالشده توسط فراخواننده است
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- نوع: filter
- آرگومانها: directives
- زمان: هنگام مونتاژ جدول دستورهای NomenCode؛ `name => ['bare' => bool, 'strip' => bool]` یا فهرستی از name برگردانید؛ فقط دستورهای ثبتشده تجزیه میشوند
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- نوع: filter
- آرگومانها: functions
- زمان: هنگام مونتاژ جدول توابع NomenCode؛ `name => callable` برگردانید؛ افزونهها میتوانند تابع بومی `{name:arg|arg}` اضافه کنند
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.link

- نوع: filter
- آرگومانها: url, target, context
- زمان: هنگام تجزیهٔ پیوند داخلی بومی `{link:目标}`؛ رشتهٔ URL برمیگرداند؛ برگرداندن null یعنی حل نشده است (بهصورت پیوند قرمز رندر میشود)
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- نوع: filter
- آرگومانها: key, target, context
- زمان: کلید کش تجزیهٔ پیوند داخلی؛ وقتی context بر نتیجهٔ تجزیه اثر میگذارد آن را به کلید اضافه کنید
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- نوع: filter
- آرگومانها: ttl, target, context
- زمان: کش تجزیهٔ پیوند داخلی؛ ثانیهها را برمیگرداند؛ 0 یعنی اینبار کش نشود
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- نوع: filter
- آرگومانها: parsed, context
- زمان: پس از تکمیل تجزیهٔ NomenCode یا برخورد به کش؛ ساختار `text` / `directives` برمیگرداند و میتوانید نتیجه را بازنویسی کنید
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.render

- نوع: filter
- آرگومانها: html, context
- زمان: پس از رندر NomenCode به HTML و پیش از بازگرداندن؛ میتوانید کل نتیجه را تغییر دهید
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- نوع: filter
- آرگومانها: key, text, context
- زمان: کلید کش رندر NomenCode؛ وقتی context بر خروجی اثر میگذارد آن را به کلید اضافه کنید
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- نوع: filter
- آرگومانها: ttl, context
- زمان: کش رندر NomenCode؛ ثانیهها را برمیگرداند؛ 0 یعنی اینبار کش نشود
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- نوع: filter
- آرگومانها: tags
- زمان: هنگام مونتاژ جدول برچسبهای NomenCode؛ `name => callable` برگردانید؛ افزونهها میتوانند برچسب بومی `{name}...{/name}` اضافه کنند
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### nomencode.template

- نوع: filter
- آرگومانها: template, name, context
- زمان: هنگام گسترش `{{名称|参数}}` متن قالب گرفته میشود؛ آرگومانها نام قالب و context هستند؛ رشته را بهعنوان منبع متن برمیگرداند؛ برگرداندن null یعنی چنین قالبی وجود ندارد (متن اصلی حفظ میشود)
- محلهای فراخوانی:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- نوع: filter
- آرگومانها: signature
- زمان: وقتی متن قالب تغییر کند، تجزیه / رندرهای کششدهٔ قدیمی را باطل میکند؛ رشتهای برمیگرداند که نسخهٔ فعلی قالب را نشان دهد
- محلهای فراخوانی:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- نوع: filter
- آرگومانها: html, page
- زمان: زیر ویرایشگر Markdown پنل افزونهٔ Pages؛ مقدار بازگشتی عیناً خروجی میشود تا قطعههای فرم اضافی به ویرایشگر افزوده شود
- توجه: هوکهای خود افزونهٔ Pages؛ هسته آنها را فراخوانی نمیکند؛ اگر Pages فعال نباشد این هوک وجود ندارد.
- محلهای فراخوانی: از سوی افزونهٔ Pages فراخوانی میشود؛ کد منبع در مخزن خود آن است

### pages.content.before_save

- نوع: filter
- آرگومانها: data, existing, isNew
- زمان: پیش از نوشتن افزونهٔ Pages در پایگاه داده؛ میتوانید فیلدها را تغییر دهید
- محلهای فراخوانی: از سوی افزونهٔ Pages فراخوانی میشود؛ کد منبع در مخزن خود آن است

### pages.content.deleted

- نوع: run
- آرگومانها: pageId, page, userId
- زمان: پیش از حذف توسط افزونهٔ Pages
- محلهای فراخوانی: از سوی افزونهٔ Pages فراخوانی میشود؛ کد منبع در مخزن خود آن است

### pages.content.saved

- نوع: run
- آرگومانها: pageId, data, isNew, userId
- زمان: پس از ذخیره توسط افزونهٔ Pages
- محلهای فراخوانی: از سوی افزونهٔ Pages فراخوانی میشود؛ کد منبع در مخزن خود آن است

### permissions.changed

- نوع: run
- آرگومانها: event, context
- زمان: پس از ذخیرهٔ تغییرات قواعد مجوز / اعمال نقش / گروه‌های سفارشی / عضویت کاربران؛ `event` برابر `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` است و `context` فیلدهای متناظر group، ability، allowed، label، user_id، actor_id و غیره را دارد؛ افزونه می‌تواند بر این اساس کش را پاک یا با سامانه‌های بیرونی همگام کند
- محلهای فراخوانی:
  - `src/Permissions.php` (run، 8 نقطه)

### plugin.disabled

- نوع: run
- آرگومانها: slug, manifest
- زمان: پس از تکمیل غیرفعالسازی افزونه و بازنویسی فهرست enabled؛ دادهها و تنظیمات همچنان باقیاند
- محلهای فراخوانی:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- نوع: run
- آرگومانها: slug, manifest, firstTime
- زمان: پس از تکمیل فعالسازی افزونه و بازنویسی فهرست enabled؛ `firstTime` نشان میدهد آیا اولین نصب است
- محلهای فراخوانی:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- نوع: run
- آرگومانها: slug, manifest
- زمان: پس از اولین فعالسازی افزونه و اجرای کالبک install (`plugins enable`؛ نه در هر درخواست)
- محلهای فراخوانی:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- نوع: run
- آرگومانها: slug, changed, before
- زمان: پس از نوشتن موفق تنظیمات افزونه؛ `changed` فقط کلیدهایی را دارد که واقعاً تغییر کردهاند؛ `before` مقدار کامل پیش از ذخیره است
- محلهای فراخوانی:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- نوع: run
- آرگومانها: slug, purge
- زمان: پس از حذف نصب افزونه؛ `purge` = true یعنی فایل پیکربندی این سایت حذف شده است
- محلهای فراخوانی:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- نوع: run
- آرگومانها: slug, from, to, manifest
- زمان: پس از تغییر شمارهٔ نسخهٔ افزونه و اجرای مهاجرت و کالبک upgrade (`plugins upgrade`)
- محلهای فراخوانی:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- نوع: filter
- آرگومانها: screen, context
- زمان: هنگام بررسی تیکت بازیابی توسط مدیر (تأیید / رد / ارسال مجدد پیوند)، پیش از اجرای اقدام؛ `context` شامل action (`approve` / `reject` / `resend`)، request، user، admin_id، admin_username، note، ip، user_agent است
- محلهای فراخوانی:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- نوع: filter
- آرگومانها: screen, context
- زمان: پیش از نوشتن درخواست بازیابی در پایگاه داده و ارسال اعلان؛ `context` شامل user_id، username، account_email، contact_email، description، birth_match / gender_match، attachments، ip، user_agent است. block به صفحهٔ درخواست برمیگردد و محتوای پر شده را حفظ میکند
- محلهای فراخوانی:
  - `controllers/RecoveryController.php` (filter)

### response.html

- نوع: filter
- آرگومانها: html, layout
- زمان: پس از رندر چیدمان صفحه و `Url::filterHtml`، پیش از خروجی؛ برای پردازشهای تمامصفحه مانند تزریق اسکریپتهای تحلیل یا تغییر پیوندهای کل سایت مناسب است
- محلهای فراخوانی:
  - `src/Response.php` (filter)

### response.json

- نوع: filter
- آرگومانها: data, status, context
- زمان: پیش از اینکه `Response::json()` خروجی را کدگذاری کند؛ همهٔ APIهای JSON که از Response عبور می‌کنند (از جمله /api/app/*، APIهای مدیریت، پاسخ‌های بارگذاری، کپچا) از اینجا می‌گذرند. `context` برابر method / path / ajax است؛ برگرداندن مقدار غیر null جایگزین داده‌های پاسخ می‌شود و کد وضعیت اینجا تغییر نمی‌کند
- محلهای فراخوانی:
  - `src/Response.php` (filter)

### response.minify

- نوع: filter
- آرگومانها: enabled, layout
- زمان: پیش از خروجی HTML صفحه؛ برگرداندن false فشردهسازی فاصلههای خالی و تورفتگی بین برچسبها را رد میکند؛ محتوای داخل `pre` / `textarea` / `script` / `style` تحت تأثیر قرار نمیگیرد
- محلهای فراخوانی:
  - `src/Response.php` (filter)

### response.redirect

- نوع: filter
- آرگومانها: url, status, context
- زمان: پیش از اینکه `Response::redirect()` سرآیند Location را بفرستد؛ `url` قبلاً از `Url::to()` گذشته است و `context` برابر method / path / ajax است. برگرداندن رشتهٔ غیرخالی جایگزین نشانی نهایی تغییر مسیر می‌شود
- محلهای فراخوانی:
  - `src/Response.php` (filter)

### robots.txt

- نوع: filter
- آرگومانها: body
- زمان: پیش از خروجی `/robots.txt`؛ متن کامل را برمیگرداند
- محلهای فراخوانی:
  - `public/index.php` (filter)

### schedule.budget

- نوع: filter
- آرگومانها: budget
- زمان: هنگام شروع `schedule run`؛ ثانیههایی را برمیگرداند که این ضربان مجاز است اشغال کند؛ حداقل ۵ ثانیه
- محلهای فراخوانی:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- نوع: run
- آرگومانها: id, payload, dueAt, rowId
- زمان: پس از آنکه `Schedule::soon()` کار را در جدول صف نوشت؛ `rowId` شناسهٔ ردیف صف است
- محلهای فراخوانی:
  - `src/Schedule.php` (run)

### schedule.handlers

- نوع: filter
- آرگومانها: handlers
- زمان: پیش از اجرای کارهای یکبارمصرف صف؛ `id => callable(payload)` برمیگرداند؛ فقط کارهای ثبتشده میتوانند با `Schedule::soon()` برای دقیقهٔ بعد برنامهریزی شوند
- محلهای فراخوانی:
  - `src/Schedule.php` (filter)

### schedule.run.after

- نوع: run
- آرگومانها: lines
- زمان: هنگام پایان `schedule run`؛ `lines` خطوط لاگی هستند که اینبار چاپ خواهند شد
- محلهای فراخوانی:
  - `src/Schedule.php` (run)

### schedule.run.before

- نوع: run
- آرگومانها: budget
- زمان: هنگام شروع `schedule run`، پیش از اجرای هر کار؛ `budget` بودجهٔ زمانی اینبار است
- محلهای فراخوانی:
  - `src/Schedule.php` (run)

### schedule.task.after

- نوع: run
- آرگومانها: id, source, status, error, seconds
- زمان: پس از اجرای کار عادی یا کار صف؛ `status` مقدار `ok` / `skipped` / `error` است
- محلهای فراخوانی:
  - `src/Schedule.php` (run، 2 نقطه)

### schedule.task.before

- نوع: run
- آرگومانها: id, source, payload
- زمان: پیش از اجرای کار عادی یا کار صف؛ `source` مقدار `task` / `queue` است؛ برگرداندن false این کار را رد میکند
- محلهای فراخوانی:
  - `src/Schedule.php` (run، 2 نقطه)

### schedule.tasks

- نوع: filter
- آرگومانها: tasks
- زمان: هنگام مونتاژ فهرست کارهای زمانبندیشده (`schedule run`، صفحهٔ تنظیمات پنل)؛ برای ثبت کارهای خود افزونه مورد برمیگردانید؛ id به شکل `slug.name` است، بازه در `every` (ثانیه) یا `daily_at` (HH:MM) نوشته میشود و `run` کالبک است
- محلهای فراخوانی:
  - `src/Schedule.php` (filter)

### site.settings.get

- نوع: filter
- آرگومانها: value, key, default
- زمان: وقتی `Settings::get()` یک تنظیم سایت را می‌خواند؛ `value` مقدار پایگاه داده یا پیش‌فرض است، `key` نام تنظیم و `default` پیش‌فرض ورودی است؛ برگرداندن مقدار غیر null جایگزین نتیجه می‌شود
- محلهای فراخوانی:
  - `src/Settings.php` (filter)

### sitemap.xml

- نوع: filter
- آرگومانها: xml
- زمان: پیش از خروجی `/sitemap.xml`؛ XML کامل را برمیگرداند
- محلهای فراخوانی:
  - `public/index.php` (filter)

### sudo.commands

- نوع: filter
- آرگومانها: commands, actorId
- زمان: هنگام مونتاژ جدول فرمانهای ترمینال sudo (ترمینال پنل، `php bin/nomen sudo`)؛ «نام فرمان => مورد» برگردانید تا فرمانهای خودتان را اضافه کنید؛ `run` مورد `(Commander $shell, array $args, array $flags)` است؛ `actorId` حساب فعلی است
- محلهای فراخوانی:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- نوع: run
- آرگومانها: from, to, info
- زمان: اولین درخواست عادی سایت پس از موفقیت بهروزرسانی خودکار (افزونه با کد جدید راهاندازی شده است)؛ در فرایند بهروزرسانی فعال نمیشود و هر بهروزرسانی فقط یکبار آن را فعال میکند
- محلهای فراخوانی:
  - `src/AutoUpdate.php` (run)

### update.preflight

- نوع: filter
- آرگومانها: reason, offer, current
- زمان: پس از دانلود و اعتبارسنجی بسته توسط بهروزرسانی خودکار، پیش از بازنویسی فایلها؛ برگرداندن رشتهٔ غیرخالی این بهروزرسانی را متوقف میکند (در این لحظه افزونه همچنان با کد قدیمی است؛ فایلها و پایگاه داده کاملاند؛ توقف ایمن است)
- محلهای فراخوانی:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- نوع: filter
- آرگومانها: mimes, kind, context
- زمان: پیش از اینکه اعتبارسنجی بارگذاری MIME واقعی را بررسی کند (آواتار kind=avatars، آیکون برنامه / ورود kind=develops، پیوست بازیابی kind=recovery)؛ آرایهٔ انواع MIME مجاز را برگردانید؛ آرایهٔ خالی یا غیرآرایه به‌صورت پیش‌فرض رفتار می‌شود
- محلهای فراخوانی:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- نوع: filter
- آرگومانها: bytes, kind, context
- زمان: پیش از بررسی حد اندازهٔ پروندهٔ بارگذاری؛ `bytes` حد پیش‌فرض / پیکربندی‌شده است (2MB برای آواتار و آیکون‌ها؛ پیوست‌های بازیابی `config/recovery.php` را می‌خوانند)، برگرداندن عدد صحیح مثبت جایگزین آن می‌شود؛ 0 یا غیرعدد به‌صورت پیش‌فرض رفتار می‌شود
- محلهای فراخوانی:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- نوع: filter
- آرگومانها: data, template, layout
- زمان: پیش از اینکه `Response::view()` قالب را رندر کند؛ `data` آرایهٔ متغیرهای قالب است و می‌توان به آن افزود، از آن حذف کرد یا آن را تغییر داد؛ اگر مقدار برگشتی آرایه نباشد، با داده‌های اصلی رندر می‌شود
- محلهای فراخوانی:
  - `src/Response.php` (filter)
