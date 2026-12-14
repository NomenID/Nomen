# হুক: পেজ রেন্ডারিং ও নেভিগেশন

> এই পেজটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তনের পর আবার তৈরি করুন; হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: `docs-internal/docmeta/hooks.json` এবং কোডের `Hooks::filter` / `Hooks::emit` কল পয়েন্ট

## এই গ্রুপের হুক

| হুক | ধরন | প্যারামিটার | সময় |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | ফুটারের চূড়ান্ত HTML (config/footer.php বা স্কিনের partial রেন্ডার হওয়ার পর) |
| `footer.links` | filter | links, brand, layout | ফুটার লিংক অ্যারে |
| `layout.body.end` | filter | html, layout | লেআউটের `</body>`-এর আগে |
| `layout.body.start` | filter | html, layout | লেআউটের `<body>`-এর পরে |
| `layout.head` | filter | html, layout | লেআউটের `</head>`-এর আগে; রিটার্ন মান যেমন আছে তেমনই আউটপুট হয় (কোর এখানে আগে generator / সংস্করণ / স্কিন / ভাষার meta বসায়) |
| `meta.robots` | filter | directives, layout, path | head-এর ভেতরে robots meta তৈরি করার সময়; নির্দেশের অ্যারে ফেরত দেয় (যেমন `['noindex']`), খালি অ্যারে মানে কোনো আউটপুট নেই। অ্যাডমিন লেআউট ডিফল্টভাবে `noindex, nofollow` ব্যবহার করে; প্লাগইন পথ অনুযায়ী খুলতে পারে বা `noarchive`-এর মতো নির্দেশ যোগ করতে পারে |
| `meta.tags` | filter | tags, layout | পেজের head-এর meta তৈরি হওয়ার পর; যেগুলো `og:` দিয়ে শুরু হয় সেগুলো `property` হিসেবে আউটপুট হয়, বাকিগুলো `name` হিসেবে |
| `nav.items` | filter | items, userId | সাইট নেভিগেশন তৈরি হওয়ার পর (PHP লেআউট ও Vue শেল দ্বারা ভাগ করা) |
| `viewer.props` | filter | viewer, userId, user | SPA-এর viewer ডেটা তৈরি হওয়ার পর |

## ট্রিগার পয়েন্ট

### footer.html

- ধরন: filter
- প্যারামিটার: html, layout, brand, links
- সময়: ফুটারের চূড়ান্ত HTML (config/footer.php বা স্কিনের partial রেন্ডার হওয়ার পর)
- ট্রিগার পয়েন্ট:
  - `src/Footer.php` (filter)

### footer.links

- ধরন: filter
- প্যারামিটার: links, brand, layout
- সময়: ফুটার লিংক অ্যারে
- ট্রিগার পয়েন্ট:
  - `src/Footer.php` (filter)

### layout.body.end

- ধরন: filter
- প্যারামিটার: html, layout
- সময়: লেআউটের `</body>`-এর আগে
- ট্রিগার পয়েন্ট: স্কিন লেআউটের দিক থেকে ট্রিগার হয়; সোর্স কোড তার নিজের রিপোজিটরিতে আছে

### layout.body.start

- ধরন: filter
- প্যারামিটার: html, layout
- সময়: লেআউটের `<body>`-এর পরে
- ট্রিগার পয়েন্ট: স্কিন লেআউটের দিক থেকে ট্রিগার হয়; সোর্স কোড তার নিজের রিপোজিটরিতে আছে

### layout.head

- ধরন: filter
- প্যারামিটার: html, layout
- সময়: লেআউটের `</head>`-এর আগে; রিটার্ন মান যেমন আছে তেমনই আউটপুট হয় (কোর এখানে আগে generator / সংস্করণ / স্কিন / ভাষার meta বসায়)
- ট্রিগার পয়েন্ট: স্কিন লেআউটের দিক থেকে ট্রিগার হয়; সোর্স কোড তার নিজের রিপোজিটরিতে আছে

### meta.robots

- ধরন: filter
- প্যারামিটার: directives, layout, path
- সময়: head-এর ভেতরে robots meta তৈরি করার সময়; নির্দেশের অ্যারে ফেরত দেয় (যেমন `['noindex']`), খালি অ্যারে মানে কোনো আউটপুট নেই। অ্যাডমিন লেআউট ডিফল্টভাবে `noindex, nofollow` ব্যবহার করে; প্লাগইন পথ অনুযায়ী খুলতে পারে বা `noarchive`-এর মতো নির্দেশ যোগ করতে পারে
- ট্রিগার পয়েন্ট:
  - `src/Meta.php` (filter)

### meta.tags

- ধরন: filter
- প্যারামিটার: tags, layout
- সময়: পেজের head-এর meta তৈরি হওয়ার পর; যেগুলো `og:` দিয়ে শুরু হয় সেগুলো `property` হিসেবে আউটপুট হয়, বাকিগুলো `name` হিসেবে
- ট্রিগার পয়েন্ট:
  - `src/Meta.php` (filter)

### nav.items

- ধরন: filter
- প্যারামিটার: items, userId
- সময়: সাইট নেভিগেশন তৈরি হওয়ার পর (PHP লেআউট ও Vue শেল দ্বারা ভাগ করা)
- ট্রিগার পয়েন্ট:
  - `src/Nav.php` (filter)

### viewer.props

- ধরন: filter
- প্যারামিটার: viewer, userId, user
- সময়: SPA-এর viewer ডেটা তৈরি হওয়ার পর
- ট্রিগার পয়েন্ট:
  - `src/AppData.php` (filter)
