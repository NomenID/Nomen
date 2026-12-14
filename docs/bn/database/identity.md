# ডেটা টেবিল: থার্ড-পার্টি লগইন

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তনের পরে আবার তৈরি করুন; হাতে সম্পাদনা করলে তা মুছে যাবে।
>
> উৎস: `database/schema.sql` এবং `docs-internal/docmeta/tables.json`

## থার্ড-পার্টি লগইন

### identity_providers

থার্ড-পার্টি লগইনের প্রদানকারী কনফিগারেশন। GitHub / Google / Microsoft / CaelLabID পূর্বনির্ধারিত, এবং আপনি নিজের OAuth2 প্রদানকারীও যোগ করতে পারেন।

| ফিল্ড | ধরন | খালি রাখা যায় | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | INT | না | — | স্বয়ংক্রিয়-বর্ধনশীল প্রাথমিক কী |
| `slug` | VARCHAR(32) | না | — | — |
| `name` | VARCHAR(64) | না | — | — |
| `logo` | VARCHAR(255) | না | '' | — |
| `type` | VARCHAR(16) | না | oauth2 | — |
| `client_id` | VARCHAR(255) | না | '' | যে অ্যাপের অন্তর্গত (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | না | '' | — |
| `authorize_url` | VARCHAR(500) | না | '' | — |
| `token_url` | VARCHAR(500) | না | '' | — |
| `userinfo_url` | VARCHAR(500) | না | '' | — |
| `emails_url` | VARCHAR(500) | না | '' | — |
| `scopes` | VARCHAR(500) | না | '' | — |
| `subject_field` | VARCHAR(64) | না | sub | — |
| `email_field` | VARCHAR(64) | না | email | — |
| `name_field` | VARCHAR(64) | না | name | — |
| `avatar_field` | VARCHAR(64) | না | picture | — |
| `email_verified_field` | VARCHAR(64) | না | '' | — |
| `token_auth` | VARCHAR(8) | না | post | — |
| `extra_authorize_params` | VARCHAR(500) | না | '' | — |
| `enabled` | TINYINT(1) | না | 1 | — |
| `sort_order` | INT | না | 0 | — |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরি হওয়ার সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); ইউনিক `uk_identity_providers_slug` (slug)

### user_identities

ব্যবহারকারী ও থার্ড-পার্টি পরিচয়ের বন্ধন সম্পর্ক। একটি অ্যাকাউন্ট একাধিক প্রদানকারীর সাথে যুক্ত হতে পারে; শুধুমাত্র যাচাইকৃত ইমেইল থাকলেই তা স্বয়ংক্রিয়ভাবে একই ইমেইলের অ্যাকাউন্টের সাথে একীভূত হয়।

| ফিল্ড | ধরন | খালি রাখা যায় | ডিফল্ট | বিবরণ |
|---|---|---|---|---|
| `id` | BIGINT | না | — | স্বয়ংক্রিয়-বর্ধনশীল প্রাথমিক কী |
| `user_id` | INT | না | — | যে অ্যাকাউন্টের অন্তর্গত (`users.id`) |
| `provider_id` | INT | না | — | — |
| `subject` | VARCHAR(191) | না | — | — |
| `email` | VARCHAR(255) | হ্যাঁ | NULL | — |
| `display_name` | VARCHAR(191) | হ্যাঁ | NULL | — |
| `avatar_url` | VARCHAR(500) | হ্যাঁ | NULL | — |
| `raw` | MEDIUMTEXT | হ্যাঁ | — | — |
| `created_at` | DATETIME | না | CURRENT_TIMESTAMP | তৈরি হওয়ার সময় |
| `updated_at` | DATETIME | না | CURRENT_TIMESTAMP | সর্বশেষ পরিবর্তনের সময় |

সূচক: প্রাথমিক কী `PRIMARY` (id); ইউনিক `uk_user_identities_provider_subject` (provider_id, subject); ইউনিক `uk_user_identities_user_provider` (user_id, provider_id); সাধারণ `idx_user_identities_user` (user_id)
