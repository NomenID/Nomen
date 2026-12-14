# ডেটাবেস টেবিল: অ্যাকাউন্ট পুনরুদ্ধার ও পরিবার

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তনের পরে আবার তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: `database/schema.sql` এবং `docs-internal/docmeta/tables.json`

## অ্যাকাউন্ট পুনরুদ্ধার ও পরিবার

### account_recovery_requests

অ্যাকাউন্ট পুনরুদ্ধারের আবেদন টিকিট। ব্যবহারকারীর দেওয়া তথ্য, আপলোড করা প্রমাণপত্র, প্রশাসকের পর্যালোচনার ফলাফল এবং এককালীন পুনরুদ্ধার টোকেন — সবই এখানে থাকে।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ংক্রিয় বৃদ্ধির প্রাথমিক কী |
| `unid` | CHAR(26) | না | — | বহিরাগত নম্বর (২৬ অক্ষরের ULID; ইন্টারফেসে শুধু এটিই দেখানো হয়) |
| `user_id` | INT | না | — | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `username` | VARCHAR(64) | না | — | — |
| `account_email` | VARCHAR(255) | হ্যাঁ | NULL | — |
| `birth_date_input` | DATE | হ্যাঁ | NULL | — |
| `gender_input` | VARCHAR(32) | হ্যাঁ | NULL | — |
| `birth_date_match` | TINYINT(1) | হ্যাঁ | NULL | — |
| `gender_match` | TINYINT(1) | হ্যাঁ | NULL | — |
| `description` | TEXT | হ্যাঁ | — | — |
| `contact_email` | VARCHAR(255) | না | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | না | pending | স্থিতি চিহ্ন |
| `admin_note` | TEXT | হ্যাঁ | — | — |
| `skip_extra_methods` | TINYINT(1) | না | 0 | — |
| `reviewed_by` | INT | হ্যাঁ | NULL | — |
| `reviewed_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `recovery_token_hash` | CHAR(128) | হ্যাঁ | NULL | — |
| `recovery_token_expires_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `recovery_token_used_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `completed_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `admin_email_notify_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `ip_address` | VARCHAR(45) | হ্যাঁ | NULL | ক্লায়েন্ট আইপি |
| `user_agent` | VARCHAR(500) | হ্যাঁ | NULL | ক্লায়েন্ট ইউজার এজেন্ট |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |

সূচক: অনন্য `uk_unid` (unid); প্রাথমিক কী `PRIMARY` (id); সাধারণ `idx_user` (user_id); সাধারণ `idx_status_created` (status, created_at); সাধারণ `idx_token` (recovery_token_hash)

### family_groups

পরিবার গ্রুপ। শুধুমাত্র `guardians` ঐচ্ছিক বৈশিষ্ট্যটি চালু থাকলে ব্যবহৃত হয়; একটি অপ্রাপ্তবয়স্ক অ্যাকাউন্ট একটি পরিবার গ্রুপের অন্তর্ভুক্ত।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ংক্রিয় বৃদ্ধির প্রাথমিক কী |
| `unid` | CHAR(26) | না | — | বহিরাগত নম্বর (২৬ অক্ষরের ULID; ইন্টারফেসে শুধু এটিই দেখানো হয়) |
| `status` | VARCHAR(16) | না | unclaimed | স্থিতি চিহ্ন |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `claimed_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

সূচক: অনন্য `uk_unid` (unid); প্রাথমিক কী `PRIMARY` (id)

### family_members

পরিবারের সদস্য ও অভিভাবকত্বের সম্পর্ক। রেকর্ড করে কার অভিভাবক কে, আমন্ত্রণ গৃহীত হয়েছে কি না এবং সম্পর্ক শেষ হয়েছে কি না।

| কলাম | ধরন | শূন্য হতে পারে | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ংক্রিয় বৃদ্ধির প্রাথমিক কী |
| `group_id` | INT | না | — | — |
| `kind` | VARCHAR(8) | না | — | — |
| `user_id` | INT | হ্যাঁ | NULL | মালিকানা অ্যাকাউন্ট (`users.id`) |
| `email` | VARCHAR(255) | হ্যাঁ | NULL | — |
| `relationship` | VARCHAR(16) | হ্যাঁ | NULL | — |
| `status` | VARCHAR(16) | না | — | স্থিতি চিহ্ন |
| `consent_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `release_requested_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `independent_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `independent_reason` | VARCHAR(16) | হ্যাঁ | NULL | — |
| `left_at` | DATETIME | হ্যাঁ | NULL | সময় |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরির সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); সাধারণ `idx_group` (group_id); সাধারণ `idx_user_kind` (user_id, kind); সাধারণ `idx_guardian_email` (email)
