# config/email-policy.php

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দিয়ে তৈরি; কোড বদলানোর পর নতুন করে তৈরি করুন — হাতে বদলালে তা মুছে যাবে।
>
> উৎস: `config/email-policy.php`

ইমেইল ডোমেইন ব্ল্যাকলিস্ট। রেজিস্ট্রেশন ও ইমেইল পরিবর্তনের সময় এখানে ব্লক করা হয়, আর ব্লক হওয়া অনুরোধগুলো সব একই বার্তা পায়, ডোমেইন অনুযায়ী আলাদা কারণ নয় — আলাদা করে বললে অপর পক্ষকে বোঝানো হয় যে তাদের শুধু একটি ডোমেইন বাকি।

মোট ১১টি আইটেম।

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## অন্যান্য

| কী | এনভায়রনমেন্ট ভেরিয়েবল | ডিফল্ট মান | বিবরণ |
|---|---|---|---|
| `blocked_domains` | — | খালি অ্যারে | Add extra blocked domains here; the message stays the same. |
