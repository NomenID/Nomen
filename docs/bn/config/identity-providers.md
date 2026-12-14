# config/identity-providers.php

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তনের পর আবার তৈরি করুন — হাতে করা পরিবর্তন মুছে যাবে।
>
> উৎস: `config/identity-providers.php`

তৃতীয়-পক্ষের লগইনের প্রিসেট। অ্যাডমিন প্যানেলের «সাইন-ইন পদ্ধতি» অংশে প্রতিটি ফিল্ড ওভাররাইড করা যায়; এই টেবিলে কেবল নতুন প্রোভাইডার তৈরি করার সময় ব্যবহৃত প্রাথমিক মান থাকে। ফিল্ডের নাম প্রতিটি প্রোভাইডারের userinfo-এর ফেরত দেওয়া JSON কী-এর সাথে মিলে যায়।

মোট 56টি এন্ট্রি।

## github

| চাবি | পরিবেশ পরিবর্তনশীল | ডিফল্ট মান | বিবরণ |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | বোতামে দেখানো আইকনের ঠিকানা; খালি রাখলে প্রথম অক্ষর ব্যবহৃত হয় |
| `github.name` | — | GitHub | প্রদর্শন নাম |
| `github.type` | — | oauth2 | প্রোটোকলের ধরন; বর্তমানে শুধু `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | অনুমোদন পৃষ্ঠার ঠিকানা; ব্রাউজার যেখানে পুনর্নির্দেশিত হয় |
| `github.token_url` | — | https://github.com/login/oauth/access_token | টোকেন বিনিময়ের ঠিকানা |
| `github.userinfo_url` | — | https://api.github.com/user | ব্যবহারকারীর তথ্য আনার ঠিকানা |
| `github.emails_url` | — | https://api.github.com/user/emails | ইমেইল তালিকা আনার ঠিকানা; খালি রাখলে অনুসন্ধান করা হয় না |
| `github.scopes` | — | read:user user:email | অনুরোধ করা scope, স্পেস দিয়ে আলাদা করা |
| `github.subject_field` | — | id | ব্যবহারকারীর তথ্যের যে ফিল্ডটি অনন্য আইডি হিসেবে ব্যবহৃত হয় |
| `github.email_field` | — | email | ইমেইল ফিল্ড |
| `github.name_field` | — | name | প্রদর্শন নামের ফিল্ড |
| `github.avatar_field` | — | avatar_url | অবতার ফিল্ড |
| `github.email_verified_field` | — | '' | «ইমেইল যাচাই করা হয়েছে কি না» সেই ফিল্ড; খালি রাখলে প্রোভাইডারের ফেরত দেওয়া ইমেইল বিশ্বাস করা হয় |
| `github.token_auth` | — | post | টোকেন বিনিময়ের সময় প্রমাণপত্র কোথায় যাবে: `post` ফর্মে, `basic` Authorization হেডারে |

## google

| চাবি | পরিবেশ পরিবর্তনশীল | ডিফল্ট মান | বিবরণ |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | বোতামে দেখানো আইকনের ঠিকানা; খালি রাখলে প্রথম অক্ষর ব্যবহৃত হয় |
| `google.name` | — | Google | প্রদর্শন নাম |
| `google.type` | — | oidc | প্রোটোকলের ধরন; বর্তমানে শুধু `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | অনুমোদন পৃষ্ঠার ঠিকানা; ব্রাউজার যেখানে পুনর্নির্দেশিত হয় |
| `google.token_url` | — | https://oauth2.googleapis.com/token | টোকেন বিনিময়ের ঠিকানা |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | ব্যবহারকারীর তথ্য আনার ঠিকানা |
| `google.emails_url` | — | '' | ইমেইল তালিকা আনার ঠিকানা; খালি রাখলে অনুসন্ধান করা হয় না |
| `google.scopes` | — | openid profile email | অনুরোধ করা scope, স্পেস দিয়ে আলাদা করা |
| `google.subject_field` | — | sub | ব্যবহারকারীর তথ্যের যে ফিল্ডটি অনন্য আইডি হিসেবে ব্যবহৃত হয় |
| `google.email_field` | — | email | ইমেইল ফিল্ড |
| `google.name_field` | — | name | প্রদর্শন নামের ফিল্ড |
| `google.avatar_field` | — | picture | অবতার ফিল্ড |
| `google.email_verified_field` | — | email_verified | «ইমেইল যাচাই করা হয়েছে কি না» সেই ফিল্ড; খালি রাখলে প্রোভাইডারের ফেরত দেওয়া ইমেইল বিশ্বাস করা হয় |
| `google.token_auth` | — | post | টোকেন বিনিময়ের সময় প্রমাণপত্র কোথায় যাবে: `post` ফর্মে, `basic` Authorization হেডারে |

## microsoft

| চাবি | পরিবেশ পরিবর্তনশীল | ডিফল্ট মান | বিবরণ |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | বোতামে দেখানো আইকনের ঠিকানা; খালি রাখলে প্রথম অক্ষর ব্যবহৃত হয় |
| `microsoft.name` | — | Microsoft | প্রদর্শন নাম |
| `microsoft.type` | — | oidc | প্রোটোকলের ধরন; বর্তমানে শুধু `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | অনুমোদন পৃষ্ঠার ঠিকানা; ব্রাউজার যেখানে পুনর্নির্দেশিত হয় |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | টোকেন বিনিময়ের ঠিকানা |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | ব্যবহারকারীর তথ্য আনার ঠিকানা |
| `microsoft.emails_url` | — | '' | ইমেইল তালিকা আনার ঠিকানা; খালি রাখলে অনুসন্ধান করা হয় না |
| `microsoft.scopes` | — | openid profile email | অনুরোধ করা scope, স্পেস দিয়ে আলাদা করা |
| `microsoft.subject_field` | — | sub | ব্যবহারকারীর তথ্যের যে ফিল্ডটি অনন্য আইডি হিসেবে ব্যবহৃত হয় |
| `microsoft.email_field` | — | email | ইমেইল ফিল্ড |
| `microsoft.name_field` | — | name | প্রদর্শন নামের ফিল্ড |
| `microsoft.avatar_field` | — | picture | অবতার ফিল্ড |
| `microsoft.email_verified_field` | — | '' | «ইমেইল যাচাই করা হয়েছে কি না» সেই ফিল্ড; খালি রাখলে প্রোভাইডারের ফেরত দেওয়া ইমেইল বিশ্বাস করা হয় |
| `microsoft.token_auth` | — | post | টোকেন বিনিময়ের সময় প্রমাণপত্র কোথায় যাবে: `post` ফর্মে, `basic` Authorization হেডারে |

## caellabid

| চাবি | পরিবেশ পরিবর্তনশীল | ডিফল্ট মান | বিবরণ |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | বোতামে দেখানো আইকনের ঠিকানা; খালি রাখলে প্রথম অক্ষর ব্যবহৃত হয় |
| `caellabid.name` | — | CaelLabID | প্রদর্শন নাম |
| `caellabid.type` | — | oidc | প্রোটোকলের ধরন; বর্তমানে শুধু `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | অনুমোদন পৃষ্ঠার ঠিকানা; ব্রাউজার যেখানে পুনর্নির্দেশিত হয় |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | টোকেন বিনিময়ের ঠিকানা |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | ব্যবহারকারীর তথ্য আনার ঠিকানা |
| `caellabid.emails_url` | — | '' | ইমেইল তালিকা আনার ঠিকানা; খালি রাখলে অনুসন্ধান করা হয় না |
| `caellabid.scopes` | — | openid profile | অনুরোধ করা scope, স্পেস দিয়ে আলাদা করা |
| `caellabid.subject_field` | — | sub | ব্যবহারকারীর তথ্যের যে ফিল্ডটি অনন্য আইডি হিসেবে ব্যবহৃত হয় |
| `caellabid.email_field` | — | email | ইমেইল ফিল্ড |
| `caellabid.name_field` | — | display_name | প্রদর্শন নামের ফিল্ড |
| `caellabid.avatar_field` | — | avatar | অবতার ফিল্ড |
| `caellabid.email_verified_field` | — | '' | «ইমেইল যাচাই করা হয়েছে কি না» সেই ফিল্ড; খালি রাখলে প্রোভাইডারের ফেরত দেওয়া ইমেইল বিশ্বাস করা হয় |
| `caellabid.token_auth` | — | post | টোকেন বিনিময়ের সময় প্রমাণপত্র কোথায় যাবে: `post` ফর্মে, `basic` Authorization হেডারে |
