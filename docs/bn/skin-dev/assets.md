<h1>স্ট্যাটিক অ্যাসেট</h1>

স্কিনের CSS/JS স্কিনের নিজস্ব `assets/` ডিরেক্টরিতে থাকে এবং কোরের `/skin-assets/<slug>/` রাউট থেকে সার্ভ হয়, কন্টেন্ট হ্যাশ এবং ৭ দিনের ক্যাশেসহ। আর `public/assets/skins/`-এ ফাইল কপি করবেন না।

কোরের CSS `public/css/`-এ থাকে, সব স্কিন এটা ভাগাভাগি করে। **স্কিনে কোরের ফাইল বদলাবেন না**—আপগ্রেডে ওগুলো ঢেকে যাবে।

## ফাইল হিসেবে রাখা

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

লেআউটে `Skins::assetUrl()` দিয়ে ঠিকানা তৈরি করুন:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` হল ফাইলের কন্টেন্টের md5-এর প্রথম ৮ অক্ষর; ফাইল বদলালে এটা নিজে থেকেই বদলায়, হাতে লিখতে হয় না। স্কিন ইনস্টল করা থাকলেই শুধু অ্যাসেট সার্ভ হয় (`skins/<slug>/skin.json` থাকলে); পাথ ট্রাভার্সাল এবং হোয়াইটলিস্টে নেই এমন এক্সটেনশন বাতিল করা হয়। এই ফিচারের জন্য Nomen 1.14.3+ দরকার।

কয়েক ডজন লাইনের ছোটখাটো পরিবর্তন সরাসরি লেআউটে ইনলাইনও করা যায়, কিন্তু তা ক্যাশ করা যায় না, আর প্রতিটি পরিবর্তনে পুরো পেজ ভারী হয়; গোছানো স্কিন উপরের `assets/` পদ্ধতি ব্যবহার করে।

## CSS ভেরিয়েবল

স্কিনের রং বদলাতে এই ভেরিয়েবলগুলো ওভাররাইড করুন, সিলেক্টরের ভেতরের রং বদলাবেন না। কোর `public/css/style.css`-এ একটি সেট সংজ্ঞায়িত আছে (ডার্ক ডিফল্ট, `[data-theme="light"]`-এর নিচে হালকা); স্কিনে `:root` এবং `[data-theme="light"]` দুটি জায়গা ওভাররাইড করলেই যথেষ্ট:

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

হালকা থিমের জন্য `[data-theme="light"] { --color-bg: #ffffff; ... }` লিখুন, **দুটি সেটই দিতে হবে**, না হলে ব্যবহারকারী থিম বদলালে অর্ধেক রং মিলবে না।

কম্পোনেন্টে ব্যবহার:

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

`var(--color-bg-secondary, #161b22)`-এর মতো ফলব্যাক মান যোগ করলে আরও নিশ্চিত হয়: স্কিন কোনো ভেরিয়েবল সংজ্ঞায়িত করতে ভুলে গেলেও রং স্বচ্ছ হয়ে যাবে না।

## ডার্ক / হালকা

- শুধু এক সেট রং লেখা মানে শুধু একটি থিম সাপোর্ট করা। হয় দুটি সেটই লিখুন, নয়তো সব ভেরিয়েবল দিয়ে করুন।
- থিমের চূড়ান্ত মান লেআউট `<html data-theme>`-এ লেখে: ব্যবহারকারীর পছন্দ না থাকলে সিস্টেম অনুসরণ করে, ব্যবহারকারী হালকা/ডার্ক ঠিকও করতে পারেন। কম্পোনেন্টের CSS শুধু `[data-theme="light"]` চেনে; নিজে `prefers-color-scheme` শুনবেন না, না হলে সাইটের স্থানীয় পছন্দের সঙ্গে সংঘাত হবে।
- প্রথম স্ক্রিনের ঝলক ঠেকানো: লেআউটে CSS-এর আগে একটি ইনলাইন স্ক্রিপ্ট দিয়ে `data-theme` সেট করুন (স্কেলেটনে এই অংশ আছে)।

## RTL

আরবি, হিব্রু এবং ফার্সি ভাষায় মিরর করতে হয়। কোরের কাছে `public/css/rtl.css` আছে, RTL ভাষায় এটি লোড হয়:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

স্কিনের নিজস্ব CSS-এ `margin-left` / `padding-right`-এর মতো দিকনির্দেশক প্রপার্টি লিখবেন না; `margin-inline-start`, `padding-inline-end`, `text-align: start` ব্যবহার করুন। দিকনির্দেশক প্রপার্টি লিখলে `rtl.css`-এ আবার মিরর করতে হয়, যেটা সহজেই বাদ পড়ে।

`<html dir="...">` লেআউট আউটপুট করে (`I18n::dir()`), `ltr` হার্ড-কোড করবেন না।

## ফন্ট

`--font`-এ চাইনিজ ফলব্যাক (`Noto Sans SC`) আগে থেকেই আছে। স্কিন ফন্ট বদলাতে চাইলে:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

নিজের ফন্ট ফাইল `assets/fonts/`-এ রাখুন, CSS-এ `url("fonts/foo.woff2")`-এর মতো রিলেটিভ পাথ ব্যবহার করুন — CSS `/skin-assets/<slug>/skin.css` থেকে সার্ভ হয়, তাই রিলেটিভ পাথ স্কিনের নিজস্ব `assets/`-এর ভেতরে পড়ে। `.woff2` অগ্রাধিকার পায়, `.woff` ফলব্যাক। **বাহ্যিক ফন্ট CDN ব্যবহার করবেন না**, কোনো কোনো অঞ্চলে তা একদম লোড হয় না, আর পেজ ঝলকাবে।

## ছবি

- স্কিনে ব্যবহৃত আইকনগুলোর জন্য SVG অগ্রাধিকার দিন, `assets/`-এ রাখুন।
- CSS-এ `url("images/foo.svg")` রিলেটিভ পাথ ব্যবহার করুন, অথবা PHP-তে `Skins::assetUrl($self, 'images/foo.svg')` দিয়ে অ্যাবসলিউট ঠিকানা তৈরি করুন।
- সাজসজ্জার ছবিতে `alt=""` দিন, তথ্যবাহী ছবিতে `alt` স্পষ্ট করে লিখুন।

## চেকলিস্ট

- [ ] অ্যাসেট `Skins::assetUrl()` দিয়ে তৈরি, হাতে লেখা `/assets/skins/` পাথ নেই
- [ ] হালকা থিমে দেখেছি (শুধু ডার্ক নয়)
- [ ] RTL ভাষায় দেখেছি
- [ ] মোবাইলে খুলেছি, অনুভূমিক স্ক্রলবার নেই
- [ ] `public/css/`-এর কোনো ফাইল বদলাইনি
