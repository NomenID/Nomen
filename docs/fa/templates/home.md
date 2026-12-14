# قالب‌ها: صفحه اصلی

> این صفحه توسط `code-scripts/docgen.php` تولید می‌شود؛ پس از تغییر کد دوباره تولید کنید — ویرایش‌های دستی بازنویسی می‌شوند.
>
> منبع: نقاط فراخوانی `Response::view()` در کد و `docs-internal/docmeta/templates.json`

### home

صفحه اصلی پیش‌فرض. خروجی خالص PHP؛ عنوان، زیرعنوان و دکمه‌ها از تنظیمات سایت خوانده می‌شوند و بخش‌های بدنه توسط هوک `homepage.sections` تعیین می‌شوند.

- فایل: `templates/home.php`
- متغیرها: `home`، `brand`، `urls`، `links`

### home-page

پوششی وقتی صفحه اصلی به یک صفحه از Pages اشاره می‌کند. بدنه صفحه را بدون چیدمان اضافی داخل پوسته سایت قرار می‌دهد.

- فایل: `templates/home-page.php`
- متغیرها: `page`، `html`

### home-custom

پوشش قالب‌های صفحه اصلی سفارشی. HTML برگشتی از `config/home-*.php` مستقیماً جاسازی می‌شود؛ سایت رسمی از آن برای نصب `home-nomenid.php` استفاده می‌کند.

- فایل: `templates/home-custom.php`
- متغیرها: `body`
