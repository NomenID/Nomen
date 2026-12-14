# ডেটা টেবিল: OAuth ও ওপেন প্ল্যাটফর্ম

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তন করলে পুনরায় তৈরি করলেই হবে; হাতের পরিবর্তন ওভাররাইট হয়ে যাবে।
>
> উৎস: `database/schema.sql` এবং `docs-internal/docmeta/tables.json`

## OAuth ও ওপেন প্ল্যাটফর্ম

### oauth_clients

OAuth অ্যাপ্লিকেশন। `client_id` / `client_secret`, রিডাইরেক্ট ঠিকানার সাদা তালিকা, অনুমোদিত স্কোপ এবং সংশ্লিষ্ট ডেভেলপার — সবই এই টেবিলে থাকে।

| ফিল্ড | ধরন | NULL হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | অটো-ইনক্রিমেন্ট প্রাইমারি কী |
| `client_id` | VARCHAR(64) | না | — | পাবলিক অ্যাপ্লিকেশন আইডি, যা অনুমোদন লিংকে দেখা যায় |
| `client_secret` | VARCHAR(128) | না | — | অ্যাপ্লিকেশন সিক্রেট; শুধু হ্যাশ হিসেবে সংরক্ষিত হয়; তৈরি করার সময় সাইট অ্যাডমিনকে একবার দেখানো হয় |
| `client_type` | VARCHAR(20) | না | confidential | — |
| `pkce_required` | TINYINT(1) | না | 0 | — |
| `name` | VARCHAR(128) | না | — | — |
| `icon` | VARCHAR(255) | হ্যাঁ | NULL | — |
| `description` | TEXT | হ্যাঁ | — | — |
| `homepage_url` | VARCHAR(512) | হ্যাঁ | NULL | — |
| `logo_url` | VARCHAR(512) | হ্যাঁ | NULL | — |
| `redirect_uris` | TEXT | না | — | রিডাইরেক্ট ঠিকানার সাদা তালিকা; একাধিক ঠিকানা নতুন লাইনে আলাদা হয়, বাইটে বাইটে হুবহু মিলতে হবে |
| `scopes` | VARCHAR(512) | না | openid profile email | — |
| `owner_id` | INT | হ্যাঁ | NULL | — |
| `developer_id` | INT | হ্যাঁ | NULL | সংশ্লিষ্ট ডেভেলপার (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | হ্যাঁ | NULL | কোন BotKey দিয়ে তৈরি হয়েছে (সংরক্ষিত থাকে `bot_keys.key_uid`-এ); "এই BotKey দিয়ে তৈরি সামগ্রী" সেই অনুযায়ী দাবি করা হয় |
| `status` | TINYINT(1) | না | 1 | স্ট্যাটাস মার্কার |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

ইনডেক্স: প্রাইমারি `PRIMARY` (id); ইউনিক `client_id` (client_id); সাধারণ `idx_client_id` (client_id); সাধারণ `owner_id` (owner_id); সাধারণ `idx_developer_id` (developer_id)

### oauth_authorization_codes

এককালীন অনুমোদন কোড। ১০ মিনিটের জন্য বৈধ; token-এ বিনিময়ের সময় সঙ্গে সঙ্গে বাতিল হয়; প্রতিটি কোড কেবল একবার বিনিময় করা যায়।

| ফিল্ড | ধরন | NULL হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | অটো-ইনক্রিমেন্ট প্রাইমারি কী |
| `code` | VARCHAR(128) | না | — | — |
| `client_id` | VARCHAR(64) | না | — | যে অ্যাপ্লিকেশনের অন্তর্ভুক্ত (`oauth_clients.client_id`) |
| `user_id` | INT | না | — | যে অ্যাকাউন্টের অন্তর্ভুক্ত (`users.id`) |
| `redirect_uri` | VARCHAR(512) | না | — | — |
| `scopes` | VARCHAR(512) | না | — | — |
| `code_challenge` | VARCHAR(256) | হ্যাঁ | NULL | — |
| `code_challenge_method` | VARCHAR(10) | হ্যাঁ | NULL | — |
| `nonce` | VARCHAR(255) | হ্যাঁ | NULL | — |
| `expires_at` | DATETIME | না | — | সময় |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |

ইনডেক্স: প্রাইমারি `PRIMARY` (id); ইউনিক `code` (code); সাধারণ `idx_code` (code); সাধারণ `idx_expires` (expires_at); সাধারণ `client_id` (client_id); সাধারণ `user_id` (user_id)

### oauth_access_tokens

জারি করা অ্যাক্সেস টোকেন। টেবিলে কেবল হ্যাশ থাকে; প্লেইন টেক্সট শুধু জারি করার সেই একবারেই অ্যাপ্লিকেশনে ফেরত দেওয়া হয়।

| ফিল্ড | ধরন | NULL হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | অটো-ইনক্রিমেন্ট প্রাইমারি কী |
| `token_hash` | VARCHAR(128) | না | — | — |
| `client_id` | VARCHAR(64) | না | — | যে অ্যাপ্লিকেশনের অন্তর্ভুক্ত (`oauth_clients.client_id`) |
| `user_id` | INT | না | — | যে অ্যাকাউন্টের অন্তর্ভুক্ত (`users.id`) |
| `scopes` | VARCHAR(512) | না | — | — |
| `expires_at` | DATETIME | না | — | সময় |
| `revoked` | TINYINT(1) | না | 0 | — |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |

ইনডেক্স: প্রাইমারি `PRIMARY` (id); ইউনিক `token_hash` (token_hash); সাধারণ `idx_token_hash` (token_hash); সাধারণ `idx_expires` (expires_at); সাধারণ `client_id` (client_id); সাধারণ `user_id` (user_id)

### oauth_refresh_tokens

রিফ্রেশ টোকেন। এটিও কেবল হ্যাশ হিসেবে সংরক্ষিত; একবার রিফ্রেশ করলে পুরোনোটি সঙ্গে সঙ্গে বাতিল হয়ে নতুনটি জারি হয়।

| ফিল্ড | ধরন | NULL হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | অটো-ইনক্রিমেন্ট প্রাইমারি কী |
| `token_hash` | VARCHAR(128) | না | — | — |
| `access_token_id` | INT | না | — | — |
| `client_id` | VARCHAR(64) | না | — | যে অ্যাপ্লিকেশনের অন্তর্ভুক্ত (`oauth_clients.client_id`) |
| `user_id` | INT | না | — | যে অ্যাকাউন্টের অন্তর্ভুক্ত (`users.id`) |
| `scopes` | VARCHAR(512) | না | — | — |
| `expires_at` | DATETIME | না | — | সময় |
| `revoked` | TINYINT(1) | না | 0 | — |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |

ইনডেক্স: প্রাইমারি `PRIMARY` (id); ইউনিক `token_hash` (token_hash); সাধারণ `idx_token_hash` (token_hash); সাধারণ `access_token_id` (access_token_id); সাধারণ `client_id` (client_id); সাধারণ `user_id` (user_id)

### developers

অ্যাপ্লিকেশন ডেভেলপারের প্রোফাইল। ওপেন প্ল্যাটফর্মে একজন ডেভেলপারের একাধিক অ্যাপ্লিকেশন থাকতে পারে; অ্যাপ্লিকেশনটি `developer_id`-এর মাধ্যমে আবার তার দিকে নির্দেশ করে।

| ফিল্ড | ধরন | NULL হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | অটো-ইনক্রিমেন্ট প্রাইমারি কী |
| `user_id` | INT | না | — | যে অ্যাকাউন্টের অন্তর্ভুক্ত (`users.id`) |
| `name` | VARCHAR(128) | না | — | — |
| `icon` | VARCHAR(255) | হ্যাঁ | NULL | — |
| `api_token_hash` | VARCHAR(128) | হ্যাঁ | NULL | — |
| `status` | TINYINT(1) | না | 1 | স্ট্যাটাস মার্কার |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

ইনডেক্স: প্রাইমারি `PRIMARY` (id); ইউনিক `uk_user` (user_id)

### user_authorizations

ব্যবহারকারীদের অ্যাপ্লিকেশনে অনুমোদনের রেকর্ড। এটি দিয়ে বোঝা যায় যে একবার অনুমোদন দিলে আর নিশ্চিত করার প্রয়োজন নেই, এবং ব্যবহারকারী সেটিংস পৃষ্ঠা থেকে অনুমোদন প্রত্যাহার করতে পারেন।

| ফিল্ড | ধরন | NULL হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | অটো-ইনক্রিমেন্ট প্রাইমারি কী |
| `user_id` | INT | না | — | যে অ্যাকাউন্টের অন্তর্ভুক্ত (`users.id`) |
| `client_id` | VARCHAR(64) | না | — | যে অ্যাপ্লিকেশনের অন্তর্ভুক্ত (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | না | — | — |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

ইনডেক্স: প্রাইমারি `PRIMARY` (id); ইউনিক `uk_user_client` (user_id, client_id); সাধারণ `client_id` (client_id)

### user_app_subjects

অ্যাপ্লিকেশন-স্তরের `sub` ম্যাপিং। OIDC-এর `sub` প্রতি অ্যাপ্লিকেশনের জন্য আলাদাভাবে তৈরি হয়; একই ব্যক্তি ভিন্ন অ্যাপ্লিকেশনে ভিন্ন মান পান।

| ফিল্ড | ধরন | NULL হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | অটো-ইনক্রিমেন্ট প্রাইমারি কী |
| `user_id` | INT | না | — | যে অ্যাকাউন্টের অন্তর্ভুক্ত (`users.id`) |
| `client_id` | VARCHAR(64) | না | — | যে অ্যাপ্লিকেশনের অন্তর্ভুক্ত (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | না | — | এই অ্যাপ্লিকেশনটি যে ব্যবহারকারী নম্বর দেখে, তা বিশ্বব্যাপী ইউনিক এবং অ্যাকাউন্টের নাম বদলালেও পরিবর্তন হয় না |
| `created_at` | TIMESTAMP | হ্যাঁ | CURRENT_TIMESTAMP | তৈরির সময় |

ইনডেক্স: প্রাইমারি `PRIMARY` (id); ইউনিক `uq_user_client` (user_id, client_id); ইউনিক `uq_subject` (subject_id); সাধারণ `client_id` (client_id)
