# config/csp.php

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দিয়ে তৈরি; কোড পরিবর্তনের পর আবার তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: `config/csp.php`

কন্টেন্ট সিকিউরিটি পলিসি: ডিফল্টভাবে শুধু রিপোর্ট করে (Content-Security-Policy-Report-Only); সাইট অ্যাডমিন `/csp-report`-এর লগ দেখার পর enforce-এ স্যুইচ করুন। enforce স্কিন/প্লাগইনে nonce ছাড়া ইনলাইন স্ক্রিপ্ট এবং `onclick` অ্যাট্রিবিউট ব্লক করে।

মোট 4টি আইটেম।

## কনফিগারেশন আইটেম

| কী | পরিবেশ পরিবর্তনশীল | ডিফল্ট | বিবরণ |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | ভায়োলেশন রিপোর্টের URL। খালি = report-uri নেই। |
| `script_src` | — | খালি অ্যারে | `script-src`-এ যোগ করা অতিরিক্ত উৎস, যেমন `['https://verify.example.com']`। খালি = শুধু এই সাইট এবং অনুরোধের nonce সহ ইনলাইন স্ক্রিপ্ট। |
| `connect_src` | — | খালি অ্যারে | `connect-src`-এ যোগ করা অতিরিক্ত উৎস, যেমন `['https://api.example.com']`। খালি = শুধু same-origin অনুরোধ। |
