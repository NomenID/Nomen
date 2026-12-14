# টেমপ্লেট: অ্যাকাউন্ট পুনরুদ্ধার পৃষ্ঠাগুলো

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি; কোড পরিবর্তনের পরে এটি পুনরায় তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: কোডের `Response::view()` কল সাইটগুলো এবং `docs-internal/docmeta/templates.json`

### recovery

পুনরুদ্ধার অনুরোধের প্রবেশপথ। অ্যাকাউন্টের তথ্য, যোগাযোগের বিবরণ ও প্রমাণপত্র পূরণ করুন; জমা দিলে একটি টিকিট তৈরি হয়।

- ফাইল: `templates/recovery.php`
- ভেরিয়েবল: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

পরিবার-সম্পর্কিত পুনরুদ্ধার পৃষ্ঠা। অভিভাবক পথ অনুসরণ করার সময় এটি ব্যবহৃত হয়, সাধারণ অনুরোধ থেকে আলাদা।

- ফাইল: `templates/recovery-family.php`
- ভেরিয়েবল: `username`, `maskedGuardian`, `error`

### recovery-secure

পুনরুদ্ধার শংসাপত্র সেটআপ ও প্রদর্শনের পৃষ্ঠা। পুনরুদ্ধার কোড এবং নতুন দ্বি-ধাপ যাচাই এখানে সম্পন্ন হয়; `TotpSection`-এর QR কোড totp-qr প্লাগইন দ্বারা স্থানীয়ভাবে আঁকা হয়।

- ফাইল: `templates/recovery-secure.php`
- ভেরিয়েবল: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

অনুরোধ সফলভাবে জমা দেওয়ার পরে বিজ্ঞপ্তি পৃষ্ঠা। টিকিট আছে কি না তা প্রকাশ করে না, যাতে অ্যাকাউন্ট খোঁজার জন্য ব্যবহৃত না হয়।

- ফাইল: `templates/recovery-sent.php`
- ভেরিয়েবল: `title`, `contact`

