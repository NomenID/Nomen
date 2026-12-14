# টেমপ্লেট: পেজের শেল

> এই পেজটি `code-scripts/docgen.php` দিয়ে তৈরি; কোড বদলালে আবার তৈরি করুন; হাতে বদলালে মুছে যাবে।
>
> উৎস: কোডের `Response::view()` কল সাইট এবং `docs-internal/docmeta/templates.json`

### app-shell

ফ্রন্টএন্ড Vue অ্যাপ্লিকেশনের শেল। শুধু মাউন্ট পয়েন্ট এবং প্রাথমিক ডেটা আউটপুট করে; পেজের কন্টেন্ট ফ্রন্টএন্ড রাউটার নেয়।

- ফাইল: `templates/app-shell.php`
- ভেরিয়েবল: `appProps`, `title`

### admin-shell

অ্যাডমিন Vue অ্যাপ্লিকেশনের শেল। ফ্রন্টএন্ডের মতোই মাউন্ট পয়েন্ট + প্রাথমিক ডেটা; লেআউট দেয় স্কিনের `admin-app.php`।

- ফাইল: `templates/admin-shell.php`
- ভেরিয়েবল: `appProps`

### special

স্পেশাল পেজের শেল। ভার্সন পেজ, লাইসেন্স পেজ, প্লাগইন পেজ — সব `/special/<slug>` পেজ এই লেয়ারটি ব্যবহার করে।

- ফাইল: `templates/special.php`
- ভেরিয়েবল: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: true দিলে পেজের টাইটেল রেন্ডার হবে না (Pages প্লাগইন এটি ব্যবহার করে)
  - `pageClass`: কন্টেইনারে যোগ করা class, যেমন `special-page--docs`
  - `extraCss`: অতিরিক্ত স্টাইলশিট ঠিকানার অ্যারে
