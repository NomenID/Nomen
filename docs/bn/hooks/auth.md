# হুক: সাইন-ইন এবং অ্যাকাউন্ট

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তনের পর এটি পুনরায় তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: `docs-internal/docmeta/hooks.json` এবং কোডের `Hooks::filter` / `Hooks::emit` কল পয়েন্ট

## এই গ্রুপের হুকসমূহ

| হুক | ধরন | আর্গুমেন্ট | সময় |
|---|---|---|---|
| `auth.human_check` | filter | check, context | সাইন-ইন / নিবন্ধন পৃষ্ঠা রেন্ডার ও সাবমিট করার সময় মানব-যাচাই; `check` হল `required` (ক্যাপচা দরকার কি না) / `verified` (ইতিমধ্যে পাস হয়েছে কি না), `context`-এ আছে page (login / register), stage (render / verify), identifier, ip, user_agent। প্লাগইনগুলো PoW-এর মতো পদ্ধতি দিয়ে মূল পাটিগণিত CAPTCHA প্রতিস্থাপন করতে পারে: `verified=true` হলে আর CAPTCHA দরকার হয় না, আর `required=false` হলে ইনপুট ফিল্ডটিও দেখানো হয় না |
| `auth.login.failed` | run | message, userId, context | সাইন-ইন ব্যর্থতার একীভূত প্রস্থান পথ (অ্যাক্টিভিটি লগ এন্ট্রি লেখার পরে); `context`-এ থাকে method, identifier, ip, is_ajax, আর ঝুঁকি পরীক্ষা চেষ্টাটি প্রত্যাখ্যান করলে সাথে decision-ও থাকে |
| `auth.login.pre` | filter | screen, context | শংকাপত্র যাচাই / সেশন প্রতিষ্ঠার আগে শংকাপত্র-ভিত্তিক সাইন-ইন প্রবেশ বিন্দু (পাসওয়ার্ড, ইমেইল কোড, তৃতীয় পক্ষের সাইন-ইন)। `screen` হল `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context`-এ আছে method, identifier, accounts (শুধু id / username / email), ip, user_agent, is_ajax। `challenge` পরের চেষ্টায় ছবির CAPTCHA চাইবে; প্লাগইন পাসওয়ার্ড কখনো দেখে না এবং যাচাই ছাড়া ব্যবহারকারীকে পাস করাতে পারে না |
| `auth.notice` | filter | html | সাইন-ইন / নিবন্ধন পৃষ্ঠার হেডারের নিচে; রিটার্ন মান অপরিবর্তিত আউটপুট হয় এবং PHP ও Vue উভয় রেন্ডারিং পথেই প্রযোজ্য |
| `auth.page` | run | page, context | সাইন-ইন / নিবন্ধন / অস্থায়ী-কী পৃষ্ঠা রেন্ডার হওয়ার আগে; `page` হল `login` / `register` / `fast-pass`, প্লাগইন এই ধাপে ডিভাইস কুকি সেট করতে বা চ্যালেঞ্জ অবস্থা প্রিসেট করতে পারে |
| `auth.register.pre` | filter | screen, context | মূল নিবন্ধন পৃষ্ঠা ও তৃতীয় পক্ষের অ্যাকাউন্ট তৈরি ডেটাবেসে লেখার আগে; `screen`-এর আকার `auth.login.pre`-এর মতো, `context`-এ আছে username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | অবতার পরিবর্তন করে ডেটাবেসে লেখার পরে; ফাইলের নাম দুটির কোনোটি `/assets/avatars/` প্রিফিক্স বহন করে না |
| `user.deleted` | run | userId, username, email | অবৈধ (ভেরিফাইড নয়) অ্যাকাউন্ট ডেটাবেস থেকে মুছে ফেলার আগে; মুছে ফেলার আগে তোলা স্ন্যাপশট পায় |
| `user.email.changed` | run | userId, oldEmail, newEmail | প্রাথমিক ইমেইল পরিবর্তন সফল হওয়ার পরে |
| `user.login.succeeded` | run | userId, username | সেশন প্রতিষ্ঠার পরে |
| `user.logout` | run | userId, username | সেশন মুছে ফেলার আগে |
| `user.password.change.pre` | filter | screen, context | নতুন পাসওয়ার্ড হ্যাশ লেখার আগে (সেটিংস পৃষ্ঠা থেকে পরিবর্তন, পুনরুদ্ধার ফ্লো থেকে পরিবর্তন, ইমেইল কোড রিসেট, অ্যাডমিন রিসেট)। `screen` হল `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context`-এ আছে user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (সাধারণ টেক্সটে নতুন পাসওয়ার্ড), ip, user_agent, আর অ্যাডমিন রিসেটের ক্ষেত্রে admin_id / admin_username-ও। block লেখা বন্ধ করে ব্যর্থতার রেসপন্স ফেরত দেয় |
| `user.password.changed` | run | userId, source | নতুন পাসওয়ার্ড হ্যাশ লেখার পরে; `source` হল `settings` (সেটিংস পৃষ্ঠা থেকে পরিবর্তন) / `recovery` (পুনরুদ্ধার ফ্লো) / `email_code` (ইমেইল কোড রিসেট) |
| `user.profile.changed` | run | userId, profile, before | প্রোফাইল (প্রদর্শিত নাম / বায়ো) সংরক্ষণের পরে; `profile` নতুন মান, `before` পুরোনো মান |
| `user.registered` | run | userId, username, email (null হতে পারে) | সফল নিবন্ধন ও ইমেইল রেকর্ড সিঙ্কের পরে |

## কল পয়েন্ট

### auth.human_check

- ধরন: filter
- আর্গুমেন্ট: check, context
- সময়: সাইন-ইন / নিবন্ধন পৃষ্ঠা রেন্ডার ও সাবমিট করার সময় মানব-যাচাই; `check` হল `required` (ক্যাপচা দরকার কি না) / `verified` (ইতিমধ্যে পাস হয়েছে কি না), `context`-এ আছে page (login / register), stage (render / verify), identifier, ip, user_agent। প্লাগইনগুলো PoW-এর মতো পদ্ধতি দিয়ে মূল পাটিগণিত CAPTCHA প্রতিস্থাপন করতে পারে: `verified=true` হলে আর CAPTCHA দরকার হয় না, আর `required=false` হলে ইনপুট ফিল্ডটিও দেখানো হয় না
- কল পয়েন্ট:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- ধরন: run
- আর্গুমেন্ট: message, userId, context
- সময়: সাইন-ইন ব্যর্থতার একীভূত প্রস্থান পথ (অ্যাক্টিভিটি লগ এন্ট্রি লেখার পরে); `context`-এ থাকে method, identifier, ip, is_ajax, আর ঝুঁকি পরীক্ষা চেষ্টাটি প্রত্যাখ্যান করলে সাথে decision-ও থাকে
- কল পয়েন্ট:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- ধরন: filter
- আর্গুমেন্ট: screen, context
- সময়: শংকাপত্র যাচাই / সেশন প্রতিষ্ঠার আগে শংকাপত্র-ভিত্তিক সাইন-ইন প্রবেশ বিন্দু (পাসওয়ার্ড, ইমেইল কোড, তৃতীয় পক্ষের সাইন-ইন)। `screen` হল `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context`-এ আছে method, identifier, accounts (শুধু id / username / email), ip, user_agent, is_ajax। `challenge` পরের চেষ্টায় ছবির CAPTCHA চাইবে; প্লাগইন পাসওয়ার্ড কখনো দেখে না এবং যাচাই ছাড়া ব্যবহারকারীকে পাস করাতে পারে না
- কল পয়েন্ট:
  - `controllers/AuthController.php` (filter)

### auth.notice

- ধরন: filter
- আর্গুমেন্ট: html
- সময়: সাইন-ইন / নিবন্ধন পৃষ্ঠার হেডারের নিচে; রিটার্ন মান অপরিবর্তিত আউটপুট হয় এবং PHP ও Vue উভয় রেন্ডারিং পথেই প্রযোজ্য
- কল পয়েন্ট:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- ধরন: run
- আর্গুমেন্ট: page, context
- সময়: সাইন-ইন / নিবন্ধন / অস্থায়ী-কী পৃষ্ঠা রেন্ডার হওয়ার আগে; `page` হল `login` / `register` / `fast-pass`, প্লাগইন এই ধাপে ডিভাইস কুকি সেট করতে বা চ্যালেঞ্জ অবস্থা প্রিসেট করতে পারে
- কল পয়েন্ট:
  - `controllers/AuthController.php` (run, 3টি জায়গা)

### auth.register.pre

- ধরন: filter
- আর্গুমেন্ট: screen, context
- সময়: মূল নিবন্ধন পৃষ্ঠা ও তৃতীয় পক্ষের অ্যাকাউন্ট তৈরি ডেটাবেসে লেখার আগে; `screen`-এর আকার `auth.login.pre`-এর মতো, `context`-এ আছে username, email, ip, user_agent, data
- কল পয়েন্ট:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- ধরন: run
- আর্গুমেন্ট: userId, oldAvatar, newAvatar
- সময়: অবতার পরিবর্তন করে ডেটাবেসে লেখার পরে; ফাইলের নাম দুটির কোনোটি `/assets/avatars/` প্রিফিক্স বহন করে না
- কল পয়েন্ট:
  - `controllers/DashboardController.php` (run)

### user.deleted

- ধরন: run
- আর্গুমেন্ট: userId, username, email
- সময়: অবৈধ (ভেরিফাইড নয়) অ্যাকাউন্ট ডেটাবেস থেকে মুছে ফেলার আগে; মুছে ফেলার আগে তোলা স্ন্যাপশট পায়
- কল পয়েন্ট:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- ধরন: run
- আর্গুমেন্ট: userId, oldEmail, newEmail
- সময়: প্রাথমিক ইমেইল পরিবর্তন সফল হওয়ার পরে
- কল পয়েন্ট:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- ধরন: run
- আর্গুমেন্ট: userId, username
- সময়: সেশন প্রতিষ্ঠার পরে
- কল পয়েন্ট:
  - `controllers/AuthController.php` (run)

### user.logout

- ধরন: run
- আর্গুমেন্ট: userId, username
- সময়: সেশন মুছে ফেলার আগে
- কল পয়েন্ট:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- ধরন: filter
- আর্গুমেন্ট: screen, context
- সময়: নতুন পাসওয়ার্ড হ্যাশ লেখার আগে (সেটিংস পৃষ্ঠা থেকে পরিবর্তন, পুনরুদ্ধার ফ্লো থেকে পরিবর্তন, ইমেইল কোড রিসেট, অ্যাডমিন রিসেট)। `screen` হল `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context`-এ আছে user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (সাধারণ টেক্সটে নতুন পাসওয়ার্ড), ip, user_agent, আর অ্যাডমিন রিসেটের ক্ষেত্রে admin_id / admin_username-ও। block লেখা বন্ধ করে ব্যর্থতার রেসপন্স ফেরত দেয়
- কল পয়েন্ট:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2টি জায়গা)

### user.password.changed

- ধরন: run
- আর্গুমেন্ট: userId, source
- সময়: নতুন পাসওয়ার্ড হ্যাশ লেখার পরে; `source` হল `settings` (সেটিংস পৃষ্ঠা থেকে পরিবর্তন) / `recovery` (পুনরুদ্ধার ফ্লো) / `email_code` (ইমেইল কোড রিসেট)
- কল পয়েন্ট:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2টি জায়গা)

### user.profile.changed

- ধরন: run
- আর্গুমেন্ট: userId, profile, before
- সময়: প্রোফাইল (প্রদর্শিত নাম / বায়ো) সংরক্ষণের পরে; `profile` নতুন মান, `before` পুরোনো মান
- কল পয়েন্ট:
  - `controllers/DashboardController.php` (run)

### user.registered

- ধরন: run
- আর্গুমেন্ট: userId, username, email (null হতে পারে)
- সময়: সফল নিবন্ধন ও ইমেইল রেকর্ড সিঙ্কের পরে
- কল পয়েন্ট:
  - `controllers/AuthController.php` (run, 2টি জায়গা)
  - `controllers/IdentityController.php` (run)
