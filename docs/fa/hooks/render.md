# هوکها: رندر صفحات و ناوبری

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد فقط دوباره تولید کنید؛ تغییرات دستی بازنویسی خواهند شد.
>
> منبع: `docs-internal/docmeta/hooks.json` و نقاط فراخوانی `Hooks::filter` / `Hooks::emit` در کد

## هوکهای این گروه

| هوک | نوع | پارامترها | زمان |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML نهایی پاورقی (پس از رندر config/footer.php یا partial قالب) |
| `footer.links` | filter | links, brand, layout | آرایه پیوندهای پاورقی |
| `layout.body.end` | filter | html, layout | قبل از `</body>` چیدمان |
| `layout.body.start` | filter | html, layout | پس از `<body>` چیدمان |
| `layout.head` | filter | html, layout | قبل از `</head>` چیدمان؛ مقدار بازگشتی همانطور که هست خروجی میشود (هسته ابتدا متای generator / نسخه / قالب / زبان را اینجا قرار میدهد) |
| `meta.robots` | filter | directives, layout, path | هنگام مونتاژ متای robots در head؛ آرایه دستورها را برمیگرداند (مثل `['noindex']`)؛ آرایه خالی یعنی خروجی ندارد. چیدمان مدیریت بهطور پیشفرض از `noindex, nofollow` استفاده میکند؛ افزونهها میتوانند بر اساس مسیر باز کنند یا دستورهایی مانند `noarchive` اضافه کنند |
| `meta.tags` | filter | tags, layout | پس از مونتاژ متای head صفحه؛ مواردی که با `og:` شروع میشوند بهصورت `property` و بقیه بهصورت `name` خروجی میگیرند |
| `nav.items` | filter | items, userId | پس از مونتاژ ناوبری سایت (مشترک بین چیدمان PHP و پوسته Vue) |
| `viewer.props` | filter | viewer, userId, user | پس از مونتاژ داده viewer برنامه SPA |

## نقاط فعالسازی

### footer.html

- نوع: filter
- پارامترها: html, layout, brand, links
- زمان: HTML نهایی پاورقی (پس از رندر config/footer.php یا partial قالب)
- نقاط فعالسازی:
  - `src/Footer.php` (filter)

### footer.links

- نوع: filter
- پارامترها: links, brand, layout
- زمان: آرایه پیوندهای پاورقی
- نقاط فعالسازی:
  - `src/Footer.php` (filter)

### layout.body.end

- نوع: filter
- پارامترها: html, layout
- زمان: قبل از `</body>` چیدمان
- نقاط فعالسازی: توسط چیدمان قالب فعال میشود؛ کد منبع در مخزن خودش قرار دارد

### layout.body.start

- نوع: filter
- پارامترها: html, layout
- زمان: پس از `<body>` چیدمان
- نقاط فعالسازی: توسط چیدمان قالب فعال میشود؛ کد منبع در مخزن خودش قرار دارد

### layout.head

- نوع: filter
- پارامترها: html, layout
- زمان: قبل از `</head>` چیدمان؛ مقدار بازگشتی همانطور که هست خروجی میشود (هسته ابتدا متای generator / نسخه / قالب / زبان را اینجا قرار میدهد)
- نقاط فعالسازی: توسط چیدمان قالب فعال میشود؛ کد منبع در مخزن خودش قرار دارد

### meta.robots

- نوع: filter
- پارامترها: directives, layout, path
- زمان: هنگام مونتاژ متای robots در head؛ آرایه دستورها را برمیگرداند (مثل `['noindex']`)؛ آرایه خالی یعنی خروجی ندارد. چیدمان مدیریت بهطور پیشفرض از `noindex, nofollow` استفاده میکند؛ افزونهها میتوانند بر اساس مسیر باز کنند یا دستورهایی مانند `noarchive` اضافه کنند
- نقاط فعالسازی:
  - `src/Meta.php` (filter)

### meta.tags

- نوع: filter
- پارامترها: tags, layout
- زمان: پس از مونتاژ متای head صفحه؛ مواردی که با `og:` شروع میشوند بهصورت `property` و بقیه بهصورت `name` خروجی میگیرند
- نقاط فعالسازی:
  - `src/Meta.php` (filter)

### nav.items

- نوع: filter
- پارامترها: items, userId
- زمان: پس از مونتاژ ناوبری سایت (مشترک بین چیدمان PHP و پوسته Vue)
- نقاط فعالسازی:
  - `src/Nav.php` (filter)

### viewer.props

- نوع: filter
- پارامترها: viewer, userId, user
- زمان: پس از مونتاژ داده viewer برنامه SPA
- نقاط فعالسازی:
  - `src/AppData.php` (filter)
