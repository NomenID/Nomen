# ডেটাবেস টেবিল: সাইট এবং কন্টেন্ট

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তন করলে আবার তৈরি করুন — হাতে করা পরিবর্তন মুছে যাবে।
>
> উৎস: `database/schema.sql` এবং `docs-internal/docmeta/tables.json`

## সাইট এবং কন্টেন্ট

### site_settings

প্রশাসন প্যানেলের «সেটিংস» পৃষ্ঠা থেকে পরিবর্তন করা যায় এমন সাইট সেটিংস। কী-মান জোড়া হিসেবে সংরক্ষিত হয় এবং `config/`-এ একই নামের ডিফল্ট মানগুলিকে অগ্রাহ্য করে।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `k` | VARCHAR(64) | না | — | — |
| `v` | TEXT | না | — | — |

সূচক: প্রাথমিক কী `PRIMARY` (k)

### app_meta

সাইটের মেটাডেটা। ইনস্টল করা সংস্করণ এবং আপগ্রেড অবস্থা রেকর্ড করে; `php bin/nomen upgrade` এটির ভিত্তিতে নির্ধারণ করে কোনো মাইগ্রেশন চালাতে হবে কিনা।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `k` | VARCHAR(64) | না | — | — |
| `v` | TEXT | না | — | — |

সূচক: প্রাথমিক কী `PRIMARY` (k)

### activity_logs

কার্যকলাপ লগ। লগইন, পাসওয়ার্ড পরিবর্তন এবং প্রশাসনিক কার্যক্রম সব এখানে রেকর্ড হয়; প্রশাসন প্যানেলে UNID অনুযায়ী দেখানো হয় এবং প্লাগইনগুলো `ActivityLog::record` এর মাধ্যমে লেখে।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | BIGINT | না | — | স্বয়ংক্রিয় বৃদ্ধির প্রাথমিক কী |
| `unid` | CHAR(26) | না | — | বাহ্যিক শনাক্তকারী (২৬ অক্ষরের ULID; শুধু এটিই ইন্টারফেসে দেখানো হয়) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | না | user | — |
| `actor_id` | INT | হ্যাঁ | NULL | — |
| `actor_username` | VARCHAR(64) | হ্যাঁ | NULL | — |
| `action` | VARCHAR(64) | না | — | — |
| `category` | VARCHAR(32) | না | — | — |
| `level` | VARCHAR(16) | না | blue | — |
| `target_type` | VARCHAR(32) | হ্যাঁ | NULL | — |
| `target_id` | VARCHAR(64) | হ্যাঁ | NULL | — |
| `target_name` | VARCHAR(255) | হ্যাঁ | NULL | — |
| `summary` | VARCHAR(255) | হ্যাঁ | NULL | — |
| `changes` | MEDIUMTEXT | হ্যাঁ | — | — |
| `ip_address` | VARCHAR(45) | হ্যাঁ | NULL | ক্লায়েন্টের আইপি |
| `user_agent` | VARCHAR(500) | হ্যাঁ | NULL | ক্লায়েন্টের UA |
| `device_name` | VARCHAR(100) | হ্যাঁ | NULL | — |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরি হওয়ার সময় |

সূচক: অনন্য সূচক `uk_unid` (unid); প্রাথমিক কী `PRIMARY` (id); সাধারণ সূচক `idx_actor` (actor_type, actor_id, created_at); সাধারণ সূচক `idx_action` (action, created_at); সাধারণ সূচক `idx_category` (category, created_at); সাধারণ সূচক `idx_level` (level, created_at); সাধারণ সূচক `idx_created` (created_at)

### notifications

সাইটের ভেতরের বিজ্ঞপ্তি। রেকর্ড ঢোকানোর পরেই `notification.created` ট্রিগার হয়; ইমেইল পাঠানো হবে কিনা তা ব্যবহারকারীর ক্যাটাগরি সুইচের ওপর নির্ভর করে।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | BIGINT | না | — | স্বয়ংক্রিয় বৃদ্ধির প্রাথমিক কী |
| `user_id` | INT | না | — | মালিকের অ্যাকাউন্ট (`users.id`) |
| `category` | VARCHAR(20) | না | — | — |
| `title` | VARCHAR(190) | না | — | — |
| `body` | TEXT | না | — | — |
| `link` | VARCHAR(500) | হ্যাঁ | NULL | — |
| `link_text` | VARCHAR(50) | হ্যাঁ | NULL | — |
| `dedupe_key` | VARCHAR(64) | হ্যাঁ | NULL | — |
| `email_sent_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `read_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরি হওয়ার সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); অনন্য সূচক `uk_user_dedupe` (user_id, dedupe_key); সাধারণ সূচক `idx_user_read` (user_id, read_at)

### user_notification_settings

বিজ্ঞপ্তি ক্যাটাগরির সুইচ। কোনো রেকর্ড না থাকলে সবকিছু ডিফল্ট অনুযায়ী চলে; ব্যবহারকারী যে ক্যাটাগরি পরিবর্তন করেছে শুধু সেগুলোরই সারি সংরক্ষিত হয়।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `user_id` | INT | না | — | মালিকের অ্যাকাউন্ট (`users.id`) |
| `notify_system_important` | TINYINT | না | 1 | — |
| `notify_system_general` | TINYINT | না | 0 | — |
| `notify_system_interact` | TINYINT | না | 0 | — |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | শেষ পরিবর্তনের সময় |

সূচক: প্রাথমিক কী `PRIMARY` (user_id)

### cache_items

ডেটাবেস ক্যাশ ড্রাইভার ব্যবহার করা টেবিল। Redis কনফিগার না থাকলে ক্যাশ এখানে পড়ে; কী অনুযায়ী মেয়াদোত্তীর্ণের সময় এবং সিরিয়ালাইজড মান সংরক্ষণ করে।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `k` | VARCHAR(191) | না | — | — |
| `v` | MEDIUMTEXT | না | — | — |
| `expires_at` | INT | না | — | সময় |

সূচক: প্রাথমিক কী `PRIMARY` (k); সাধারণ সূচক `idx_expires_at` (expires_at)

### scheduled_tasks

নির্ধারিত কাজগুলোর চলমান অবস্থা। প্রতিটি কাজের জন্য একটি সারি; ব্যবধান, পরবর্তী চলার সময়, দখলকৃত লক এবং শেষ ফলাফল রেকর্ড করে; সময় কলামগুলো Unix টাইমস্ট্যাম্প।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `name` | VARCHAR(64) | না | — | কাজের আইডি; কোর `core.tick` ব্যবহার করে, প্লাগইনগুলো `slug.name` ব্যবহার করে |
| `interval_seconds` | INT | না | 300 | কাজের ঘোষিত ব্যবধান, শুধু প্রশাসন প্যানেলে দেখানোর জন্য; প্রকৃত মেয়াদ `next_run_at` দেখে |
| `next_run_at` | BIGINT | না | 0 | পরবর্তী মেয়াদোত্তীর্ণের সময়; 0 মানে পরবর্তী হার্টবিটেই চালানো হবে |
| `running_until` | BIGINT | না | 0 | দখলকৃত লকের মেয়াদোত্তীর্ণের সময়; 0 মানে খালি |
| `last_run_at` | BIGINT | না | 0 | শেষবার চালানো শুরুর সময় |
| `last_finished_at` | BIGINT | না | 0 | শেষবার শেষ হওয়ার সময় |
| `last_status` | VARCHAR(16) | না | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | না | '' | শেষ ব্যর্থতার ত্রুটির বার্তা; সফল হলে মুছে যায় |
| `failures` | INT | না | 0 | একটানা ব্যর্থতার সংখ্যা; একবার সফল হলে শূন্য হয় |

সূচক: প্রাথমিক কী `PRIMARY` (name)

### scheduled_queue

এককালীন কাজের কিউ। `Schedule::soon()` কাজের আইডি, payload এবং মেয়াদোত্তীর্ণের সময় এখানে লেখে; পরবর্তী হার্টবিটে তা চলে; কলব্যাকগুলো `schedule.handlers`-এ নিবন্ধিত হয়, ক্লোজার সংরক্ষণ করা হয় না।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | BIGINT | না | — | স্বয়ংক্রিয় বৃদ্ধির প্রাথমিক কী |
| `task` | VARCHAR(64) | না | — | কিউ কাজের আইডি, যা `schedule.handlers`-এ নিবন্ধিত কলব্যাকের সাথে মিলে |
| `payload` | MEDIUMTEXT | না | — | JSON স্ট্রিং, কলব্যাক যে ডেটা পায় |
| `due_at` | BIGINT | না | 0 | মেয়াদোত্তীর্ণের সময়, Unix টাইমস্ট্যাম্প |
| `created_at` | BIGINT | না | 0 | কিউতে যোগ হওয়ার সময় |
| `claimed_until` | BIGINT | না | 0 | নির্বাহের দখলকৃত লকের মেয়াদোত্তীর্ণের সময়; 0 মানে খালি |
| `status` | VARCHAR(16) | না | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | না | '' | শেষ ব্যর্থতার ত্রুটির বার্তা |
| `finished_at` | BIGINT | না | 0 | শেষ হওয়ার সময়; 0 মানে এখনো শেষ হয়নি |

সূচক: প্রাথমিক কী `PRIMARY` (id); সাধারণ সূচক `idx_scheduled_queue_due` (status, due_at); সাধারণ সূচক `idx_scheduled_queue_task` (task)

### scheduled_runs

শিডিউলার সম্প্রতি কী চালিয়েছে। সাধারণ কাজ এবং কিউ কাজ প্রতিটির জন্য একটি করে সারি থাকে; `Schedule::recentRuns()` এবং `Schedule::running()` এই টেবিল পড়ে; ৭ দিনের বেশি পুরনো রেকর্ড হার্টবিট দ্বারা পরিষ্কার হয়।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | BIGINT | না | — | স্বয়ংক্রিয় বৃদ্ধির প্রাথমিক কী |
| `task` | VARCHAR(64) | না | — | কাজের আইডি |
| `kind` | VARCHAR(16) | না | task | `task` (সাধারণ কাজ) / `queue` (এককালীন কিউ কাজ) |
| `started_at` | BIGINT | না | 0 | শুরুর সময় |
| `finished_at` | BIGINT | না | 0 | শেষ হওয়ার সময়; 0 মানে এখনো চলছে |
| `status` | VARCHAR(16) | না | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | না | '' | ব্যর্থতার বার্তা ও সময়; সফল হলে শুধু সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); সাধারণ সূচক `idx_scheduled_runs_started` (started_at); সাধারণ সূচক `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

প্লাগইন মাইগ্রেশন চালানোর রেকর্ড। `php bin/nomen plugins migrate` টেবিল এবং ফাইলনামের ভিত্তিতে নির্ধারণ করে কোনগুলো ইতিমধ্যে চালানো হয়েছে।

| ক্ষেত্র | ধরন | খালি থাকতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | না | — | — |
| `filename` | VARCHAR(191) | না | — | — |
| `applied_at` | DATETIME | না | CURRENT_TIMESTAMP | সময় |

সূচক: প্রাথমিক কী `PRIMARY` (plugin, filename)
