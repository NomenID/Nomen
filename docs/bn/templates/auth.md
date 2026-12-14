# টেমপ্লেট: লগইন ও নিবন্ধন পাতা

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দিয়ে তৈরি; কোড পরিবর্তনের পর পুনরায় তৈরি করুন; হাতে সম্পাদনা করলে তা ঢাকা পড়ে যাবে।
>
> উৎস: কোডের `Response::view()` কল পয়েন্ট এবং `docs-internal/docmeta/templates.json`

### login

লগইন পাতা। পাসওয়ার্ড, ইমেইল ভেরিফিকেশন কোড, অস্থায়ী কী, বায়োমেট্রিক যাচাই এবং তৃতীয় পক্ষের লগইন — এই পাঁচটি পদ্ধতি এক পাতায় স্যুইচ হয়; কোনটি দেখানো হবে তা নির্ধারণ করে অ্যাডমিনের «লগইন পদ্ধতি» সুইচ।

- ফাইল: `templates/login.php`
- ভেরিয়েবল: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- নোট: `LoginApp` আইল্যান্ড মাউন্ট করে পুরো পাতা দখল করা হয়; জাভাস্ক্রিপ্ট না থাকলে শুধু ইংরেজি বার্তা দেখায়, বিশুদ্ধ HTML লগইন ফর্ম দেওয়া হয় না।

### register

নিবন্ধন পাতা। পাসওয়ার্ড নিবন্ধন বন্ধ থাকলে কেবল তৃতীয় পক্ষের লগইন বোতাম থাকে; এই সিদ্ধান্ত নেওয়া হয় `RegisterApp`-এর `passwordRegistration` প্রপার্টিতে।

- ফাইল: `templates/register.php`
- ভেরিয়েবল: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

নিবন্ধন শেষে «ইমেইলে গিয়ে অ্যাক্টিভেশন লিংকে ক্লিক করুন» বার্তার পাতা।

- ফাইল: `templates/register-verify.php`
- ভেরিয়েবল: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

অ্যাক্টিভেশন লিংকের ল্যান্ডিং পাতা। সফল, ব্যর্থ এবং আগে থেকেই অ্যাক্টিভেটেড — এই তিন ফলাফলই এই পাতা ব্যবহার করে, ভেরিয়েবল দিয়ে আলাদা করা হয়।

- ফাইল: `templates/activate.php`
- ভেরিয়েবল: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

দুই-ধাপ যাচাইয়ের ইনপুট পাতা। লগইন যাচাই পাসের পর এখানে থামে; সঠিক TOTP বা রিকভারি কোড দিলেই আসলে সেশন তৈরি হয়।

- ফাইল: `templates/2fa-verify.php`
- ভেরিয়েবল: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

OAuth অনুমোদন নিশ্চিতকরণ পাতা। অ্যাপের নাম, চাওয়া scope এবং বর্তমান লগইন অ্যাকাউন্ট তালিকাভুক্ত করে; `prompt=none` বা আগে থেকেই অনুমোদিত হলে এই পাতা রেন্ডার হয় না।

- ফাইল: `templates/authorize.php`
- ভেরিয়েবল: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- নোট: জাভাস্ক্রিপ্ট না থাকলে শুধু ইংরেজি বার্তা দেখায়, অনুমোদন ফর্ম রেন্ডার হয় না।

### fast-pass

অস্থায়ী কী (ফাস্ট পাস) পাতা। পাসওয়ার্ড টাইপ করা অসুবিধাজনক এমন পরিস্থিতির জন্য একবার ব্যবহারের ক্রেডেনশিয়াল তৈরি করে।

- ফাইল: `templates/fast-pass.php`
- ভেরিয়েবল: `error`, `success`, `redirect_to`
- নোট: `FastPassApp` আইল্যান্ড মাউন্ট করা হয়; জাভাস্ক্রিপ্ট না থাকলে শুধু ইংরেজি বার্তা দেখায়, বিশুদ্ধ HTML ফর্ম দেওয়া হয় না।
