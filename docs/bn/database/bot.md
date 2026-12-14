# ডেটা টেবিল: Bot কী

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি; কোড পরিবর্তনের পরে আবার তৈরি করুন; হাতে করা পরিবর্তন মুছে যাবে।
>
> উৎস: `database/schema.sql` এবং `docs-internal/docmeta/tables.json`

## Bot কী

### bot_keys

BotKey-এর মূল টেবিল। এখানে শুধু মূল কী-এর SHA-256 হ্যাশ থাকে; প্ল্যাটফর্ম, scope, রিসোর্স হোয়াইটলিস্ট এবং মেয়াদ শেষ হওয়ার সময় সবই এখানে। একটি কী একই সঙ্গে একাধিক প্ল্যাটফর্ম কভার করতে পারে।

| কলাম | ধরন | খালি হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ং-বর্ধিত প্রাইমারি কী |
| `key_uid` | CHAR(26) | না | — | বহিরঙ্গ নম্বর (26 অক্ষরের ULID), ঠিকানা ও লগে ব্যবহৃত; হ্যাশ উন্মোচন করে না |
| `token_hash` | VARCHAR(128) | না | — | মূল কী-এর SHA-256 হ্যাশ; প্লেইনটেক্সট শুধু একবারই ফেরত দেওয়া হয়, তৈরি করার সময় |
| `token_prefix` | VARCHAR(16) | না | — | কী-এর উপসর্গ, পৃষ্ঠায় কোন কী তা চেনার জন্য ব্যবহৃত; যাচাইয়ে অংশ নেয় না |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `name` | VARCHAR(80) | না | — | — |
| `audience` | VARCHAR(32) | না | — | প্রধান প্ল্যাটফর্ম (একাধিক থাকলে প্রথমটি); সম্পূর্ণ তালিকা scopes-এর চাবিতে দেখুন |
| `scopes` | TEXT | না | — | প্ল্যাটফর্ম → scope তালিকার JSON ম্যাপিং, যেমন `{"local":["site.apps.read","own"]}`; পুরনো ডেটা একটি scope অ্যারে, পড়ার সময় audience অনুযায়ী রূপান্তর করা হয় |
| `resources` | TEXT | হ্যাঁ | NULL | প্ল্যাটফর্ম অনুযায়ী গোষ্ঠীবদ্ধ রিসোর্স হোয়াইটলিস্ট (JSON, যেমন `{"space":{"sites":["my-site"]}}`); পুরনো ডেটা `{"sites":[...]}` |
| `full_access` | TINYINT(1) | না | 0 | — |
| `created_by_client_id` | VARCHAR(64) | হ্যাঁ | NULL | কোন OAuth অ্যাপ এটি জারি করেছে; খালি না থাকলে এই কী শুধু সেই প্ল্যাটফর্মেই থাকতে পারে |
| `expires_at` | DATETIME | না | — | সময় |
| `last_used_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `last_ip` | VARCHAR(45) | হ্যাঁ | NULL | — |
| `revoked_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `revoked_reason` | VARCHAR(16) | হ্যাঁ | NULL | `manual` = ম্যানুয়ালি বাতিল, `expired` = মেয়াদ শেষে স্বয়ংক্রিয়ভাবে বাতিল |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

সূচক: প্রাইমারি কী `PRIMARY` (id); ইউনিক `uk_bot_keys_uid` (key_uid); ইউনিক `uk_bot_keys_hash` (token_hash); সাধারণ `idx_bot_keys_user` (user_id); সাধারণ `idx_bot_keys_expires` (expires_at)

### bot_approvals

এই সাইটের BotKey-এর অনুমোদন ইভেন্ট। payload এবং হ্যাশ তৈরি করার সময় স্থির থাকে; অনুমোদনের পরে ঠিক এই সংস্করণটিই কার্যকর হয়।

| কলাম | ধরন | খালি হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ং-বর্ধিত প্রাইমারি কী |
| `approval_uid` | CHAR(26) | না | — | — |
| `key_id` | INT | না | — | — |
| `key_uid` | CHAR(26) | না | — | — |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `audience` | VARCHAR(32) | না | — | — |
| `scope` | VARCHAR(96) | না | — | — |
| `action` | VARCHAR(64) | না | — | — |
| `summary` | TEXT | না | — | — |
| `payload` | TEXT | না | — | — |
| `payload_hash` | CHAR(64) | না | — | অ্যাকশন ও ইনপুট বিষয়বস্তুর SHA-256; অনুমোদন এবং কার্যকর — দুটিই এর উপর নির্ভর করে |
| `status` | VARCHAR(16) | না | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | হ্যাঁ | NULL | — |
| `user_agent` | VARCHAR(255) | হ্যাঁ | NULL | ক্লায়েন্ট UA |
| `expires_at` | DATETIME | না | — | সময় |
| `decided_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `decided_ip` | VARCHAR(45) | হ্যাঁ | NULL | — |
| `executed_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `result` | MEDIUMTEXT | হ্যাঁ | NULL | — |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |

সূচক: প্রাইমারি কী `PRIMARY` (id); ইউনিক `uk_bot_approvals_uid` (approval_uid); সাধারণ `idx_bot_approvals_key` (key_id); সাধারণ `idx_bot_approvals_user_status` (user_id, status); সাধারণ `idx_bot_approvals_hash` (payload_hash); সাধারণ `idx_bot_approvals_expires` (expires_at)

### bot_events

BotKey-এর হালকা ইভেন্ট লগ। কী কল, অনুমোদন, কার্যকর ফলাফল এবং উৎস IP নথিভুক্ত করে; মূল কী কখনও ডেটাবেসে সংরক্ষণ করা হয় না।

| কলাম | ধরন | খালি হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | BIGINT | না | — | স্বয়ং-বর্ধিত প্রাইমারি কী |
| `key_id` | INT | হ্যাঁ | NULL | — |
| `key_uid` | CHAR(26) | হ্যাঁ | NULL | — |
| `user_id` | INT | হ্যাঁ | NULL | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `audience` | VARCHAR(32) | না | '' | — |
| `scope` | VARCHAR(96) | না | '' | — |
| `action` | VARCHAR(64) | না | '' | — |
| `status` | VARCHAR(16) | না | '' | স্ট্যাটাস মার্কার |
| `detail` | TEXT | হ্যাঁ | NULL | — |
| `ip` | VARCHAR(45) | হ্যাঁ | NULL | — |
| `user_agent` | VARCHAR(255) | হ্যাঁ | NULL | ক্লায়েন্ট UA |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |

সূচক: প্রাইমারি কী `PRIMARY` (id); সাধারণ `idx_bot_events_user` (user_id); সাধারণ `idx_bot_events_key` (key_id); সাধারণ `idx_bot_events_created` (created_at)
