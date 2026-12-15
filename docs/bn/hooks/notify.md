# হুক: ইমেল ও বিজ্ঞপ্তি

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি; কোড পরিবর্তনের পরে এটি পুনরায় তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: `docs-internal/docmeta/hooks.json` এবং কোডের `Hooks::filter` / `Hooks::emit` কল সাইটগুলো

## এই গ্রুপের হুকগুলো

| হুক | ধরন | আর্গুমেন্ট | কখন |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` `email.sending`-এর পরে, দমনের চিহ্ন যাচাই ও ডেলিভারির আগে; `to` হলো বর্তমান প্রাপকের ঠিকানা, খালি নয় এমন স্ট্রিং ফেরত দিলে ঠিকানা বদলানো যায় (যেমন টেস্ট পরিবেশে সব একটি ইমেইলে পাঠানো) |
| `email.sending` | filter | payload (to / subject / body), embedded | আসল SMTP ডেলিভারির আগে; ফেরত দেওয়া অ্যারে এটি প্রতিস্থাপন করে |
| `email.sent` | run | to, subject, ok, error | SMTP ডেলিভারি শেষ হওয়ার পরে (সফল বা ব্যর্থ—দুটোতেই ট্রিগার হয়); SMTP কনফিগার না থাকা / vendor অনুপস্থিতও `ok=false` হিসেবে গণ্য হয় |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` লেখা অনুবাদ ও HTML জোড়ার আগে; `opts` হলো title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` প্রাপকের ভাষা। অ্যারে ফেরত দিলে টেমপ্লেট ডেটা বদলে যায় |
| `notification.created` | run | userId, category, title, body, notificationId | সাইটের ভেতরের বিজ্ঞপ্তি সংরক্ষণের পরে, ইমেল পাঠানোর আগে |
| `notification.recipient` | filter | to, userId, context | সিস্টেম বিজ্ঞপ্তি ইমেইল পাঠাতে চাইলে ও প্রাপকের ঠিকানা নির্ধারিত হওয়ার পরে (নাবালক অ্যাকাউন্টের ক্ষেত্রে অভিভাবকের ইমেইলে বদলানোসহ); `context`-এ category / title / email থাকে। খালি নয় এমন স্ট্রিং ফেরত দিলে প্রাপকের ঠিকানা বদলে যায় |

## কল সাইট

### email.recipients

- ধরন: filter
- আর্গুমেন্ট: to, subject
- কখন: `Email::sendDetailed()` `email.sending`-এর পরে, দমনের চিহ্ন যাচাই ও ডেলিভারির আগে; `to` হলো বর্তমান প্রাপকের ঠিকানা, খালি নয় এমন স্ট্রিং ফেরত দিলে ঠিকানা বদলানো যায় (যেমন টেস্ট পরিবেশে সব একটি ইমেইলে পাঠানো)
- কল সাইট:
  - `src/Email.php` (filter)

### email.sending

- ধরন: filter
- আর্গুমেন্ট: payload (to / subject / body), embedded
- কখন: আসল SMTP ডেলিভারির আগে; ফেরত দেওয়া অ্যারে এটি প্রতিস্থাপন করে
- কল সাইট:
  - `src/Email.php` (filter)

### email.sent

- ধরন: run
- আর্গুমেন্ট: to, subject, ok, error
- কখন: SMTP ডেলিভারি শেষ হওয়ার পরে (সফল বা ব্যর্থ—দুটোতেই ট্রিগার হয়); SMTP কনফিগার না থাকা / vendor অনুপস্থিতও `ok=false` হিসেবে গণ্য হয়
- কল সাইট:
  - `src/Email.php` (run)

### email.template.data

- ধরন: filter
- আর্গুমেন্ট: opts, locale
- কখন: `EmailTemplate::render()` লেখা অনুবাদ ও HTML জোড়ার আগে; `opts` হলো title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` প্রাপকের ভাষা। অ্যারে ফেরত দিলে টেমপ্লেট ডেটা বদলে যায়
- কল সাইট:
  - `src/EmailTemplate.php` (filter)

### notification.created

- ধরন: run
- আর্গুমেন্ট: userId, category, title, body, notificationId
- কখন: সাইটের ভেতরের বিজ্ঞপ্তি সংরক্ষণের পরে, ইমেল পাঠানোর আগে
- কল সাইট:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- ধরন: filter
- আর্গুমেন্ট: to, userId, context
- কখন: সিস্টেম বিজ্ঞপ্তি ইমেইল পাঠাতে চাইলে ও প্রাপকের ঠিকানা নির্ধারিত হওয়ার পরে (নাবালক অ্যাকাউন্টের ক্ষেত্রে অভিভাবকের ইমেইলে বদলানোসহ); `context`-এ category / title / email থাকে। খালি নয় এমন স্ট্রিং ফেরত দিলে প্রাপকের ঠিকানা বদলে যায়
- কল সাইট:
  - `src/NotificationHelper.php` (filter)
