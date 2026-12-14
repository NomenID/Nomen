<h1>منابع استاتیک</h1>

CSS/JS اسکین در پوشه `assets/` خود اسکین قرار می‌گیرد و از طریق مسیر `/skin-assets/<slug>/` هسته سرو می‌شود، همراه با هش محتوا و کش ۷ روزه. دیگر فایلی به `public/assets/skins/` کپی نکنید.

CSS هسته در `public/css/` است و همه اسکین‌ها از آن استفاده می‌کنند. **در اسکین فایل‌های هسته را تغییر ندهید**، در ارتقا بازنویسی می‌شوند.

## به‌صورت فایل

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

در layout با `Skins::assetUrl()` آدرس بسازید:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` هشت کاراکتر اول md5 محتوای فایل است؛ با تغییر فایل خودکار عوض می‌شود و نیازی به نوشتن دستی ندارد. منابع فقط وقتی سرو می‌شوند که اسکین نصب شده باشد (وجود `skins/<slug>/skin.json`)؛ مسیر پیمایش (path traversal) و پسوندهای خارج از لیست سفید رد می‌شوند. این قابلیت به Nomen 1.14.3+ نیاز دارد.

تنظیمات کوچک چند ده خطی را هم می‌توان مستقیم داخل layout درون‌خطی (inline) کرد، اما کش نمی‌شوند و هر تغییر کل صفحه را سنگین‌تر می‌کند؛ اسکین جدی از همان `assets/` بالا استفاده می‌کند.

## متغیرهای CSS

برای تغییر رنگ‌بندی اسکین همین متغیرها را بازنویسی کنید، نه رنگ‌های داخل selectorها. هسته یک مجموعه در `public/css/style.css` تعریف کرده (تیره پیش‌فرض است و روشن زیر `[data-theme="light"]`)؛ کافی است اسکین دو جای `:root` و `[data-theme="light"]` را بازنویسی کند:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

برای تم روشن `[data-theme="light"] { --color-bg: #ffffff; ... }` بنویسید. **هر دو مجموعه را باید بدهید**، وگرنه کاربر با تغییر تم می‌بیند نصف رنگ‌ها همراه نشده‌اند.

کاربرد در کامپوننت‌ها:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

اضافه‌کردن مقدار جایگزین (fallback) `var(--color-bg-secondary, #161b22)` مطمئن‌تر است: اگر اسکین تعریف متغیری را از قلم بیندازد، رنگ شفاف نمی‌شود.

## تیره / روشن

- فقط یک مجموعه رنگ نوشتن یعنی فقط یک تم پشتیبانی می‌شود. یا هر دو مجموعه را بنویسید، یا همه‌چیز را با متغیر جلو ببرید.
- مقدار نهایی تم را layout روی `<html data-theme>` می‌نویسد: بدون ترجیح کاربر از سیستم پیروی می‌کند و کاربر هم می‌تواند روشن/تیره را ثابت کند. CSS کامپوننت‌ها فقط `[data-theme="light"]` را می‌شناسد؛ خودتان به `prefers-color-scheme` گوش ندهید، وگرنه با ترجیح محلی سایت درگیر می‌شود.
- جلوگیری از فلش اولیه: در layout، قبل از CSS، با یک اسکریپت درون‌خطی `data-theme` را تنظیم کنید (این بخش در اسکلت هست).

## RTL

عربی، عبری و فارسی باید آینه شوند. هسته فایل `public/css/rtl.css` را دارد که برای زبان‌های RTL بارگذاری می‌شود:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

در CSS خود اسکین ویژگی‌های جهت‌دار مثل `margin-left` / `padding-right` ننویسید؛ از `margin-inline-start`، `padding-inline-end` و `text-align: start` استفاده کنید. اگر ویژگی جهت‌دار بنویسید باید دوباره در `rtl.css` آینه‌اش کنید که به‌سادگی از قلم می‌افتد.

`<html dir="...">` را layout خروجی می‌دهد (`I18n::dir()`)؛ آن را ثابت `ltr` ننویسید.

## فونت‌ها

`--font` از قبل فونت جایگزین چینی (`Noto Sans SC`) دارد. اگر اسکین بخواهد فونت را عوض کند:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

فایل‌های فونت همراه را در `assets/fonts/` بگذارید و در CSS با مسیر نسبی مثل `url("fonts/foo.woff2")` ارجاع دهید — CSS از `/skin-assets/<slug>/skin.css` سرو می‌شود، پس مسیر نسبی داخل `assets/` خود اسکین می‌افتد. `.woff2` ارجح است و `.woff` جایگزین. **به CDN فونت خارجی ارجاع ندهید**؛ در بعضی مناطق اصلاً بارگذاری نمی‌شود و صفحه یک‌دفعه چشمک می‌زند.

## تصاویر

- برای آیکون‌های اسکین SVG را ترجیح دهید و در `assets/` بگذارید.
- در CSS از مسیر نسبی `url("images/foo.svg")` استفاده کنید، یا در PHP با `Skins::assetUrl($self, 'images/foo.svg')` آدرس مطلق بسازید.
- به تصاویر تزئینی `alt=""` بدهید و برای تصاویر دارای اطلاعات `alt` واضح بنویسید.

## فهرست بررسی

- [ ] منابع با `Skins::assetUrl()` ساخته می‌شوند و مسیر `/assets/skins/` دستی نوشته نشده
- [ ] زیر تم روشن بررسی شده (نه فقط تیره)
- [ ] زیر یک زبان RTL بررسی شده
- [ ] در موبایل باز شده و نوار اسکرول افقی ندارد
- [ ] هیچ فایلی در `public/css/` تغییر نکرده
