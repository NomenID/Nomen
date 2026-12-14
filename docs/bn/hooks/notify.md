# হুক: ইমেল ও বিজ্ঞপ্তি

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি; কোড পরিবর্তনের পরে এটি পুনরায় তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: `docs-internal/docmeta/hooks.json` এবং কোডের `Hooks::filter` / `Hooks::emit` কল সাইটগুলো

## এই গ্রুপের হুকগুলো

| হুক | ধরন | আর্গুমেন্ট | কখন |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | আসল SMTP ডেলিভারির আগে; ফেরত দেওয়া অ্যারে এটি প্রতিস্থাপন করে |
| `email.sent` | run | to, subject, ok, error | SMTP ডেলিভারি শেষ হওয়ার পরে (সফল বা ব্যর্থ—দুটোতেই ট্রিগার হয়); SMTP কনফিগার না থাকা / vendor অনুপস্থিতও `ok=false` হিসেবে গণ্য হয় |
| `notification.created` | run | userId, category, title, body, notificationId | সাইটের ভেতরের বিজ্ঞপ্তি সংরক্ষণের পরে, ইমেল পাঠানোর আগে |

## কল সাইট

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

### notification.created

- ধরন: run
- আর্গুমেন্ট: userId, category, title, body, notificationId
- কখন: সাইটের ভেতরের বিজ্ঞপ্তি সংরক্ষণের পরে, ইমেল পাঠানোর আগে
- কল সাইট:
  - `src/NotificationHelper.php` (run)

