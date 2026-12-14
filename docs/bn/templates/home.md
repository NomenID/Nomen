# টেমপ্লেট: হোমপেজ

> এই পৃষ্ঠাটি `code-scripts/docgen.php` দ্বারা তৈরি হয়; কোড পরিবর্তন করার পরে আবার তৈরি করুন — হাতে করা সম্পাদনা মুছে যাবে।
>
> উৎস: কোডের `Response::view()` কল পয়েন্ট এবং `docs-internal/docmeta/templates.json`

### home

ডিফল্ট হোমপেজ। খাঁটি PHP আউটপুট; শিরোনাম, উপশিরোনাম এবং বাটন সাইট সেটিংস থেকে পড়া হয়, এবং বডি সেকশনগুলো `homepage.sections` হুক দ্বারা নির্ধারিত হয়।

- ফাইল: `templates/home.php`
- ভেরিয়েবল: `home`, `brand`, `urls`, `links`

### home-page

র‍্যাপার যখন হোমপেজ কোনো Pages পেজে নির্দেশ করে। পেজের বডি সাইটের শেলের মধ্যে রাখে, অতিরিক্ত লেআউট ছাড়া।

- ফাইল: `templates/home-page.php`
- ভেরিয়েবল: `page`, `html`

### home-custom

কাস্টম হোমপেজ টেমপ্লেটের র‍্যাপার। `config/home-*.php` যে HTML ফেরত দেয় তা সরাসরি এমবেড করা হয়; অফিসিয়াল সাইট এটি `home-nomenid.php` মাউন্ট করতে ব্যবহার করে।

- ফাইল: `templates/home-custom.php`
- ভেরিয়েবল: `body`
