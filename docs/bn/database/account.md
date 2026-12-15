# ডেটাবেস টেবিল: অ্যাকাউন্ট এবং পরিচয়

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তন করার পরে আবার তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: `database/schema.sql` এবং `docs-internal/docmeta/tables.json`

## অ্যাকাউন্ট এবং পরিচয়

### users

অ্যাকাউন্টের প্রধান টেবিল। প্রতিটি অ্যাকাউন্টের জন্য একটি সারি; পাসওয়ার্ড হ্যাশ, অবস্থা, ভূমিকা এবং TOTP সুইচ সব এখানে থাকে।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ং-বর্ধিত প্রাথমিক কী |
| `unid` | CHAR(26) | না | — | বাহ্যিক শনাক্তকারী (২৬ অক্ষরের ULID; ইন্টারফেসে শুধু এটিই দেখানো হয়) |
| `oauth_id` | VARCHAR(100) | হ্যাঁ | NULL | পুরনো থার্ড-পার্টি লগইন থেকে থেকে যাওয়া বাহ্যিক ID; পরবর্তী সংযোজনগুলো `user_identities` দিয়ে যায় |
| `username` | VARCHAR(32) | না | — | লগইন নাম, অনন্য; ইন্টারফেসে `display_name` দেখাতে পছন্দ করা হয় |
| `email` | VARCHAR(255) | হ্যাঁ | NULL | প্রধান ইমেইল (পুরনো কলাম; একাধিক ইমেইলের প্রকৃত তথ্য `user_emails`-এ থাকে) |
| `country` | CHAR(2) | হ্যাঁ | NULL | দেশ / অঞ্চল কোড; `country` ঐচ্ছিক বৈশিষ্ট্য চালু থাকলেই সংগ্রহ করা হয় |
| `birth_date` | DATE | হ্যাঁ | NULL | জন্মতারিখ; সম্মতির বয়স নির্ধারণে ব্যবহৃত হয় |
| `gender` | VARCHAR(30) | হ্যাঁ | NULL | লিঙ্গ; অনুমোদিত মান `config/genders.php`-এ সংজ্ঞায়িত |
| `locale` | VARCHAR(16) | হ্যাঁ | NULL | অ্যাকাউন্টের ভাষা পছন্দ; ব্রাউজারের ভাষার চেয়ে অগ্রাধিকার পায় |
| `skin` | VARCHAR(32) | হ্যাঁ | NULL | অ্যাকাউন্টের বেছে নেওয়া স্কিন; লগইন না করা ডিভাইস সাইটের ডিফল্ট ব্যবহার করে |
| `timezone` | VARCHAR(64) | হ্যাঁ | NULL | ব্যক্তিগত টাইমজোন (IANA নাম); খালি থাকলে `config/time.php`-এর সাইট টাইমজোন অনুসরণ করে |
| `dashboard_order` | TEXT | হ্যাঁ | — | — |
| `admin_columns` | TEXT | হ্যাঁ | — | অ্যাডমিন ইউজার তালিকার কলাম পছন্দ (JSON অ্যারে); শুধু অ্যাডমিন এলাকায় পড়া হয়, ফ্রন্টএন্ডে প্রভাব ফেলে না |
| `password_hash` | VARCHAR(255) | না | '' | পাসওয়ার্ড হ্যাশ (`config/app.php`-এর পিপার দিয়ে মেশানো) |
| `display_name` | VARCHAR(64) | হ্যাঁ | NULL | প্রদর্শন নাম; খালি থাকলে ইন্টারফেসে ইউজারনেমে ফিরে যায় |
| `avatar` | VARCHAR(512) | হ্যাঁ | NULL | অবতার ঠিকানা; আপলোড করাগুলো `public/assets/avatars/`-এ থাকে |
| `bio` | TEXT | হ্যাঁ | — | ব্যক্তিগত পরিচিতি |
| `email_verified` | TINYINT(1) | না | 0 | প্রধান ইমেইল যাচাই করা হয়েছে কিনা; যাচাই না করা অ্যাকাউন্ট `/activate`-এ আটকে যায় |
| `email_send_disabled` | TINYINT(1) | না | 0 | — |
| `email_verify_token` | VARCHAR(64) | হ্যাঁ | NULL | নিবন্ধন সক্রিয়করণ টোকেন (একবার ব্যবহারযোগ্য) |
| `email_verify_token_expires_at` | DATETIME | হ্যাঁ | NULL | সক্রিয়করণ টোকেনের মেয়াদ শেষের সময় |
| `email_verify_last_sent_at` | DATETIME | হ্যাঁ | NULL | সক্রিয়করণ ইমেইল সর্বশেষ পুনরায় পাঠানোর সময়; রেট সীমিত করতে ব্যবহৃত হয় |
| `pending_email` | VARCHAR(255) | হ্যাঁ | NULL | ইমেইল পরিবর্তনের সময় সাময়িক রাখা নতুন ঠিকানা; যাচাইয়ের পরই `user_emails`-এ লেখা হয় |
| `pending_email_token` | VARCHAR(64) | হ্যাঁ | NULL | ইমেইল পরিবর্তনের নিশ্চিতকরণ টোকেন |
| `pending_email_token_expires_at` | DATETIME | হ্যাঁ | NULL | ইমেইল পরিবর্তন টোকেনের মেয়াদ শেষের সময় |
| `status` | TINYINT(1) | না | 1 | 1 সক্রিয়, 0 নিষ্ক্রিয়; নিষ্ক্রিয় অ্যাকাউন্ট লগইনে সবসময় বাতিল হয় |
| `role` | ENUM('USER','ADMIN') | না | user | `user` বা `admin` |
| `created_by` | INT | হ্যাঁ | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | না | new_device | দুই-ধাপ যাচাইকরণ নীতি: `every_login` প্রতিটি লগইনে চায়, `new_device` শুধু নতুন ডিভাইসে |
| `two_factor_disabled` | TINYINT(1) | না | 0 | — |
| `last_login_at` | DATETIME | হ্যাঁ | NULL | সর্বশেষ লগইন সময়; শুধু সফল লগইনে লেখা হয় |
| `last_login_ip` | VARCHAR(45) | হ্যাঁ | NULL | সর্বশেষ লগইন আইপি |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |
| `password_reset_code` | VARCHAR(6) | হ্যাঁ | NULL | — |
| `password_reset_code_expires_at` | DATETIME | হ্যাঁ | NULL | সময় |

সূচক: অনন্য `uk_unid` (unid); প্রাথমিক কী `PRIMARY` (id); অনন্য `username` (username); অনন্য `email` (email); অনন্য `uk_oauth_id` (oauth_id); সাধারণ `idx_email` (email); সাধারণ `idx_username` (username); সাধারণ `idx_email_verify_token` (email_verify_token); সাধারণ `idx_pending_email_token` (pending_email_token); সাধারণ `idx_created_by` (created_by)

### user_activity

সর্বশেষ সক্রিয় সময় এবং আইপি। লগইন করা অনুরোধ `config/activity.php`-এর রেট-লিমিট ব্যবধানে লেখে; অ্যাডমিনের অনলাইন তালিকাও এই টেবিল পড়ে এবং `users.updated_at` পরিবর্তন করে না।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `last_active_at` | DATETIME | না | — | সময় |
| `last_active_ip` | VARCHAR(45) | হ্যাঁ | NULL | সর্বশেষ সক্রিয়তার সময়ের আইপি; শুধু অ্যাডমিন বিবরণ পৃষ্ঠায় দেখানো হয় |

সূচক: প্রাথমিক কী `PRIMARY` (user_id); সাধারণ `idx_last_active` (last_active_at)

### user_emails

একটি অ্যাকাউন্টের ইমেইল। একটি অ্যাকাউন্টে একাধিক ইমেইল থাকতে পারে, তার মধ্যে একটি প্রধান; লগইন, নোটিফিকেশন এবং পুনরুদ্ধার সব এখানকার যাচাই অবস্থা দেখে।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ং-বর্ধিত প্রাথমিক কী |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `email` | VARCHAR(255) | না | — | — |
| `is_primary` | TINYINT(1) | না | 0 | — |
| `verified` | TINYINT(1) | না | 0 | — |
| `verify_token` | VARCHAR(64) | হ্যাঁ | NULL | — |
| `verify_token_expires_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `verified_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `secondary_email` | VARCHAR(255) | হ্যাঁ | — | — |

সূচক: প্রাথমিক কী `PRIMARY` (id); অনন্য `uniq_user_email` (user_id, email); অনন্য `uniq_secondary_email` (secondary_email); সাধারণ `idx_email` (email)

### pending_registrations

সক্রিয়করণের অপেক্ষায় থাকা নিবন্ধন। নিবন্ধন ফর্ম পূরণের পরে কিন্তু সক্রিয়করণ লিংকে ক্লিক করার আগে এখানে সাময়িক রাখা হয়; সক্রিয় বা মেয়াদ শেষ হলে মুছে ফেলা হয়।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | BIGINT | না | — | স্বয়ং-বর্ধিত প্রাথমিক কী |
| `email` | VARCHAR(255) | না | — | — |
| `username` | VARCHAR(32) | না | — | — |
| `password_hash` | VARCHAR(255) | না | — | পাসওয়ার্ড হ্যাশ (`config/app.php`-এর পিপার দিয়ে মেশানো) |
| `country` | CHAR(2) | হ্যাঁ | NULL | — |
| `birth_date` | DATE | হ্যাঁ | NULL | — |
| `gender` | VARCHAR(30) | হ্যাঁ | NULL | — |
| `is_under_16` | TINYINT(1) | না | 0 | — |
| `code_hash` | CHAR(128) | না | — | — |
| `attempts` | TINYINT | না | 0 | — |
| `last_sent_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `expires_at` | DATETIME | না | — | সময় |
| `ip_address` | VARCHAR(45) | হ্যাঁ | NULL | ক্লায়েন্ট আইপি |
| `user_agent` | VARCHAR(500) | হ্যাঁ | NULL | ক্লায়েন্ট ইউজার এজেন্ট |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); অনন্য `uk_email` (email); সাধারণ `idx_expires` (expires_at)

### user_devices

লগইন করা ডিভাইসগুলো। `device_id` দিয়ে আলাদা করা হয়, IP এবং UA নথিভুক্ত হয়; `trusted_at` খালি না থাকলে মানে সাইট অ্যাডমিন বা ব্যবহারকারী এই ডিভাইসটি বিশ্বাস করেছেন।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ং-বর্ধিত প্রাথমিক কী |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `device_id` | VARCHAR(64) | না | — | — |
| `device_name` | VARCHAR(200) | না | '' | — |
| `ip_address` | VARCHAR(45) | না | '' | ক্লায়েন্ট আইপি |
| `user_agent` | TEXT | হ্যাঁ | — | ক্লায়েন্ট ইউজার এজেন্ট |
| `first_seen_at` | TIMESTAMP | হ্যাঁ | CURRENT_TIMESTAMP | সময় |
| `last_seen_at` | TIMESTAMP | হ্যাঁ | NULL | সময় |
| `trusted_at` | TIMESTAMP | হ্যাঁ | NULL | সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); অনন্য `uk_device` (user_id, device_id)

### user_biometrics

WebAuthn / বায়োমেট্রিক শংসাপত্র। পাবলিক কী এখানে থাকে, প্রাইভেট কী ব্যবহারকারীর ডিভাইসে থাকে; লগইনে একটি সিগনেচার যাচাই করা হয়।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | BIGINT | না | — | স্বয়ং-বর্ধিত প্রাথমিক কী |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `credential_id` | TEXT | না | — | — |
| `public_key` | TEXT | না | — | — |
| `sign_count` | INT | হ্যাঁ | 0 | — |
| `transports` | TEXT | হ্যাঁ | — | — |
| `device_type` | VARCHAR(50) | হ্যাঁ | NULL | — |
| `revoked` | TINYINT | হ্যাঁ | 0 | — |
| `created_at` | DATETIME | হ্যাঁ | CURRENT_TIMESTAMP | তৈরির সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); সাধারণ `idx_user_id` (user_id)

### user_totp_secrets

দুই-ধাপ যাচাইকরণের (TOTP) সিক্রেট এবং সক্রিয় অবস্থা। সিক্রেট আলাদা টেবিলে থাকে; একটি সারি মুছে ফেললে সেই অ্যাকাউন্টের দুই-ধাপ যাচাইকরণ বন্ধ হয়ে যায়।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ং-বর্ধিত প্রাথমিক কী |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `secret` | VARCHAR(64) | না | — | — |
| `verified` | TINYINT(1) | না | 0 | — |
| `created_at` | TIMESTAMP | হ্যাঁ | CURRENT_TIMESTAMP | তৈরির সময় |
| `updated_at` | TIMESTAMP | হ্যাঁ | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); অনন্য `uk_user` (user_id)

### user_recovery_codes

ব্যাকআপ পুনরুদ্ধার কোড। প্রতিটি কোড একবার ব্যবহার হয়; ব্যবহারের পরে সময় চিহ্নিত করা হয়, এবং সব শেষ হয়ে গেলে নতুন তৈরি করতে হয়।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ং-বর্ধিত প্রাথমিক কী |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `code_hash` | VARCHAR(255) | না | — | — |
| `batch_id` | VARCHAR(32) | না | — | — |
| `used_at` | TIMESTAMP | হ্যাঁ | NULL | সময় |
| `created_at` | TIMESTAMP | হ্যাঁ | CURRENT_TIMESTAMP | তৈরির সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); সাধারণ `idx_user` (user_id); সাধারণ `idx_user_used` (user_id, used_at); সাধারণ `idx_batch` (batch_id)

### user_temp_keys

অস্থায়ী কী। পাসওয়ার্ড টাইপ করা অসুবিধাজনক এমন পরিস্থিতির জন্য একবার ব্যবহারযোগ্য শংসাপত্র; মেয়াদ শেষ হলে আর কাজ করে না।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ং-বর্ধিত প্রাথমিক কী |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `key_hash` | VARCHAR(255) | না | — | — |
| `label` | VARCHAR(50) | হ্যাঁ | NULL | — |
| `expires_at` | DATETIME | না | — | সময় |
| `last_used_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `created_at` | DATETIME | হ্যাঁ | CURRENT_TIMESTAMP | তৈরির সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); সাধারণ `idx_user_temp_keys_user` (user_id); সাধারণ `idx_user_temp_keys_expires` (expires_at)

### user_groups

অনুমতি গ্রুপে ব্যবহারকারীদের সদস্যপদ। একজন ব্যবহারকারী একই সময়ে একাধিক গ্রুপে থাকতে পারে এবং ক্ষমতা যোগ হয়; অন্তর্নিহিত গ্রুপ (`*` / `user`) এখানে লেখা হয় না।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `user_id` | INT | না | — | অ্যাকাউন্ট আইডি, `users.id`-এর সাথে মিলে |
| `grp` | VARCHAR(64) | না | — | গ্রুপের নাম। গ্রুপ এবং তাদের ডিফল্ট অনুমোদন `config/permissions.php`-এ সংজ্ঞায়িত |
| `granted_by` | INT | না | 0 | যে অ্যাকাউন্ট অনুমোদন দিয়েছে তার আইডি; 0 মানে ইনস্টলার বা কমান্ড লাইন লিখেছে |
| `granted_at` | TIMESTAMP | না | CURRENT_TIMESTAMP | অনুমোদনের সময় |

সূচক: প্রাথমিক কী `PRIMARY` (user_id, grp); সাধারণ `idx_user_groups_grp` (grp)

### group_rules

অ্যাডমিনের «অনুমতি» পৃষ্ঠা থেকে লেখা ওভাররাইড নিয়ম; এগুলো `config/permissions.php`-এর ডিফল্ট মানের চেয়ে অগ্রাধিকার পায়; একটি সারি মুছে ফেললে কনফিগারেশনে ফিরে যায়।

> `allowed` = 0 একটি স্পষ্ট অস্বীকৃতি এবং অন্য যেকোনো গ্রুপের অনুমতিকে অগ্রাহ্য করে।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | না | — | গ্রুপের নাম |
| `ability` | VARCHAR(128) | না | — | ক্ষমতার নাম, যেমন `users.manage`; ওয়াইল্ডকার্ড `*` এবং `users.*`-ও সমর্থিত |
| `allowed` | TINYINT | না | 1 | 1 অনুমতি, 0 অস্বীকৃতি |
| `updated_at` | TIMESTAMP | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

সূচক: প্রাথমিক কী `PRIMARY` (grp, ability)

### permission_groups

অ্যাডমিন প্যানেলের «অনুমতি» পাতায় তৈরি কাস্টম অনুমতি গ্রুপ; অন্তর্নির্মিত গ্রুপগুলো এখনও `config/permissions.php`-এ সংজ্ঞায়িত।

> সদস্যপদ `user_groups`-এ, ক্ষমতার নিয়ম `group_rules`-এ; শুধু খালি গ্রুপ মোছা যায়।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `name` | VARCHAR(64) | না | — | গ্রুপের নাম, অনন্য; ছোট হাতের লাতিন অক্ষর, সংখ্যা ও হাইফেন |
| `label` | VARCHAR(191) | না | — | অ্যাডমিন প্যানেলে দেখানো গ্রুপের নাম |
| `created_by` | INT | না | 0 | তৈরি করা অ্যাকাউন্টের id |
| `created_at` | TIMESTAMP | না | CURRENT_TIMESTAMP | তৈরির সময় |

সূচক: প্রাথমিক কী `PRIMARY` (name)
