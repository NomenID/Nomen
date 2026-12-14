# config/passwords.php

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দিয়ে তৈরি; কোড বদলানোর পর নতুন করে তৈরি করুন — হাতে বদলালে তা মুছে যাবে।
>
> উৎস: `config/passwords.php`

পাসওয়ার্ড হ্যাশিং। ডিফল্টভাবে হোস্টের ক্ষমতা অনুযায়ী স্বয়ংক্রিয়ভাবে Argon2id বেছে নেওয়া হয়; PHP-তে Argon2 না থাকলে বা `memory_limit` না ধরলে স্বয়ংক্রিয়ভাবে bcrypt ব্যবহার করা হয়। পরিবর্তন শুধু এরপর লেখা নতুন হ্যাশকে প্রভাবিত করে; বিদ্যমান হ্যাশ ব্যবহারকারীর পরের লগইনে `upgrade` অনুযায়ী স্বয়ংক্রিয়ভাবে আবার লেখা হয়।

মোট ৩টি আইটেম।

## কনফিগারেশন আইটেম

| কী | এনভায়রনমেন্ট ভেরিয়েবল | ডিফল্ট মান | বিবরণ |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | খালি অ্যারে | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
