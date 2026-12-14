# হুক: OAuth ও OIDC

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দিয়ে তৈরি হয়; কোড পরিবর্তনের পর আবার তৈরি করলেই হবে — হাতে করা পরিবর্তন মুছে যাবে।
>
> উৎস: `docs-internal/docmeta/hooks.json` এবং কোডের মধ্যে থাকা `Hooks::filter` / `Hooks::emit` কল পয়েন্টগুলো

## এই গ্রুপের হুকগুলো

| হুক | ধরন | প্যারামিটার | কখন |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | অনুমোদন কোড ইস্যু করার পর; `silent` মানে এইবার নিশ্চিতকরণ পৃষ্ঠা পার হয়নি (আগেই অনুমোদিত, `prompt=none`, বা কোনো প্লাগইন দ্রুত পথ অনুমোদন করেছে) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | অনুমোদন অনুরোধের সিদ্ধান্ত পর্যায়ে; অশূন্য স্ট্রিং ফেরত দেওয়া = অনুরোধটি নিশ্চিতকরণ ছাড়াই সরাসরি কোড পাবে, আর কলব্যাকের সঙ্গে `spicallogin=<ফেরতের মান>` যাবে (`null` ফেরত দিলে সাধারণ নিশ্চিতকরণ প্রক্রিয়া চলবে)। আগে থেকে অনুমোদিত অ্যাপগুলো সরাসরি পুনঃনির্দেশিত হয়; যেগুলো এখনো অনুমোদিত হয়নি সেগুলো মধ্যবর্তী পৃষ্ঠা (টিক চিহ্নের অ্যানিমেশন + স্বয়ংক্রিয় জমা) পার হয়। এটি একটি পণ্য কৌশলের হুক; নিশ্চিতকরণ এড়ানো হবে কি না, তা প্লাগইনই নিজে ঠিক করে |
| `oauth.authorize.quick.settings` | filter | '', userId, client | ট্রিগার হয় যখন কোনো প্লাগইন দ্রুত লগইন অনুমোদন করেছে কিন্তু অ্যাপটি এখনো অনুমোদিত নয় এবং মধ্যবর্তী পৃষ্ঠা রেন্ডার করতে হবে; সাইটের ভেতরের একটি পাথ (যা / দিয়ে শুরু হয়) "দ্রুত লগইন কোথায় বন্ধ করা যায়"-এর লিংক হিসেবে ফেরত দেয়; ফাঁকা স্ট্রিং ফেরত দিলে কোনো লিংক দেখানো হয় না (শুধু সাইটের ভেতরের পাথ গ্রহণ করা হয়, বাইরের ঠিকানা উপেক্ষা করা হয়) |
| `oauth.scopes` | filter | scopes | প্রদেয় OAuth scope টেবিল পড়ার সময় (অনুমোদন পৃষ্ঠা, অ্যাপ নিবন্ধন, OIDC ডিসকভারি ডকুমেন্ট); প্লাগইনগুলো "scope => বিবরণ" আকারে নিজেদের এন্ট্রি যোগ করে, আর সংশ্লিষ্ট ডেটা নিজেদেরই `userinfo.claims` / `oidc.claims`-এ যোগ করতে হয় |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | access token ইস্যু করার পর (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | প্রত্যাহার এন্ডপয়েন্ট প্রক্রিয়া শেষ করার পর |
| `oidc.claims` | filter | claims, user, scopes | id_token-এর claims একত্রিত হওয়ার পর; `/api/userinfo` এই হুক দিয়ে যায় না |
| `userinfo.claims` | filter | claims, user, scopes | `/api/userinfo` claims একত্রিত করার পর |

## ট্রিগার পয়েন্ট

### oauth.authorize.approved

- ধরন: run
- প্যারামিটার: userId, clientId, scope, silent
- কখন: অনুমোদন কোড ইস্যু করার পর; `silent` মানে এইবার নিশ্চিতকরণ পৃষ্ঠা পার হয়নি (আগেই অনুমোদিত, `prompt=none`, বা কোনো প্লাগইন দ্রুত পথ অনুমোদন করেছে)
- ট্রিগার পয়েন্ট:
  - `controllers/OAuthController.php` (run, ২টি জায়গা)

### oauth.authorize.quick

- ধরন: filter
- প্যারামিটার: null, userId, client, scopes
- কখন: অনুমোদন অনুরোধের সিদ্ধান্ত পর্যায়ে; অশূন্য স্ট্রিং ফেরত দেওয়া = অনুরোধটি নিশ্চিতকরণ ছাড়াই সরাসরি কোড পাবে, আর কলব্যাকের সঙ্গে `spicallogin=<ফেরতের মান>` যাবে (`null` ফেরত দিলে সাধারণ নিশ্চিতকরণ প্রক্রিয়া চলবে)। আগে থেকে অনুমোদিত অ্যাপগুলো সরাসরি পুনঃনির্দেশিত হয়; যেগুলো এখনো অনুমোদিত হয়নি সেগুলো মধ্যবর্তী পৃষ্ঠা (টিক চিহ্নের অ্যানিমেশন + স্বয়ংক্রিয় জমা) পার হয়। এটি একটি পণ্য কৌশলের হুক; নিশ্চিতকরণ এড়ানো হবে কি না, তা প্লাগইনই নিজে ঠিক করে
- ট্রিগার পয়েন্ট:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- ধরন: filter
- প্যারামিটার: '', userId, client
- কখন: ট্রিগার হয় যখন কোনো প্লাগইন দ্রুত লগইন অনুমোদন করেছে কিন্তু অ্যাপটি এখনো অনুমোদিত নয় এবং মধ্যবর্তী পৃষ্ঠা রেন্ডার করতে হবে; সাইটের ভেতরের একটি পাথ (যা / দিয়ে শুরু হয়) "দ্রুত লগইন কোথায় বন্ধ করা যায়"-এর লিংক হিসেবে ফেরত দেয়; ফাঁকা স্ট্রিং ফেরত দিলে কোনো লিংক দেখানো হয় না (শুধু সাইটের ভেতরের পাথ গ্রহণ করা হয়, বাইরের ঠিকানা উপেক্ষা করা হয়)
- ট্রিগার পয়েন্ট:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- ধরন: filter
- প্যারামিটার: scopes
- কখন: প্রদেয় OAuth scope টেবিল পড়ার সময় (অনুমোদন পৃষ্ঠা, অ্যাপ নিবন্ধন, OIDC ডিসকভারি ডকুমেন্ট); প্লাগইনগুলো "scope => বিবরণ" আকারে নিজেদের এন্ট্রি যোগ করে, আর সংশ্লিষ্ট ডেটা নিজেদেরই `userinfo.claims` / `oidc.claims`-এ যোগ করতে হয়
- ট্রিগার পয়েন্ট:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- ধরন: run
- প্যারামিটার: userId, clientId, scopes, grantType
- কখন: access token ইস্যু করার পর (`authorization_code` / `refresh_token`)
- ট্রিগার পয়েন্ট:
  - `controllers/OAuthController.php` (run, ২টি জায়গা)

### oauth.token.revoked

- ধরন: run
- প্যারামিটার: tokenTypeHint
- কখন: প্রত্যাহার এন্ডপয়েন্ট প্রক্রিয়া শেষ করার পর
- ট্রিগার পয়েন্ট:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- ধরন: filter
- প্যারামিটার: claims, user, scopes
- কখন: id_token-এর claims একত্রিত হওয়ার পর; `/api/userinfo` এই হুক দিয়ে যায় না
- ট্রিগার পয়েন্ট:
  - `src/Oidc.php` (filter)

### userinfo.claims

- ধরন: filter
- প্যারামিটার: claims, user, scopes
- কখন: `/api/userinfo` claims একত্রিত করার পর
- ট্রিগার পয়েন্ট:
  - `controllers/ApiController.php` (filter)
