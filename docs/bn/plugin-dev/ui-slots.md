<h1>ফ্রন্ট-এন্ড স্লট</h1>

কোরের লগইন / রেজিস্ট্রেশন / দুই-ধাপ যাচাইকরণ পৃষ্ঠাগুলোতে কিছু খালি স্লট রাখা আছে। প্লাগইনকে শুধু সেখানে HTML বসাতে হবে — কোরের Vue পেজ বদলাতে হবে না, ফ্রন্ট-এন্ড ফর্ক রাখতে হবে না।

## উপলব্ধ স্লট

| নাম | অবস্থান |
| --- | --- |
| `auth.login.before_submit` | লগইন পৃষ্ঠার মূল বাটনের উপরে (পাসওয়ার্ড, ইমেইল কোড ও বায়োমেট্রিক — তিনটি প্যানেলই শেয়ার করে) |
| `auth.register.before_submit` | রেজিস্ট্রেশন ফর্মের শেষ ধাপে «রেজিস্ট্রেশন সম্পূর্ণ করুন»-এর উপরে (শুধু শেষ ধাপে রেন্ডার হয়) |
| `auth.2fa.before_submit` | দুই-ধাপ যাচাইকরণ পৃষ্ঠার মূল বাটনের উপরে |

## চুক্তি

কোর পৃষ্ঠায় একটি খালি কন্টেইনার রেন্ডার করে:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

মাউন্ট ও আনমাউন্টের সময় `document`-এ দুটি ইভেন্ট পাঠানো হয়:

| ইভেন্ট | `detail` | কখন |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | স্লট DOM-এ ঢোকার পরে |
| `nomen:slot-unmount` | `{ name, element }` | স্লট সরানোর আগে |

প্লাগইন স্ক্রিপ্ট `Plugins::script('<slug>', 'js/your-slot.js')` দিয়ে লোড হয়। স্ক্রিপ্টের ভেতরে:

```js
(function () {
  'use strict';

  var mounted = new WeakMap();

  function mount(element) {
    if (mounted.has(element)) {
      return;
    }
    var box = document.createElement('div');
    box.textContent = '...';
    element.appendChild(box);
    mounted.set(element, function () {
      box.remove();
    });
  }

  function unmount(element) {
    var cleanup = mounted.get(element);
    if (cleanup) {
      cleanup();
      mounted.delete(element);
    }
  }

  function scan() {
    document.querySelectorAll('[data-nomen-slot="auth.login.before_submit"]').forEach(mount);
  }

  document.addEventListener('nomen:slot', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      mount(event.detail.element);
    }
  });
  document.addEventListener('nomen:slot-unmount', function (event) {
    if (event.detail.name === 'auth.login.before_submit') {
      unmount(event.detail.element);
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scan);
  } else {
    scan();
  }
})();
```

## নোট

- **লগইন পৃষ্ঠায় একই নামের তিনটি এলিমেন্ট আছে** (পাসওয়ার্ড, ইমেইল কোড ও বায়োমেট্রিক তিনটি প্যানেল), কিন্তু একসঙ্গে শুধু বর্তমান প্যানেলটিই মাউন্ট হয়। প্যানেল বদলালে প্রথমে `nomen:slot-unmount` পাঠানো হয়, তারপর নতুন প্যানেলের জন্য `nomen:slot` — unmount-এ পরিষ্কার করা কিন্তু বাধ্যতামূলক।
- **স্ক্রিপ্ট কোরের পরে লোড হতে পারে**: সেক্ষেত্রে আগে `querySelectorAll('[data-nomen-slot="..."]')` দিয়ে বিদ্যমান স্লটগুলো স্ক্যান করুন।
- **স্লট ডিফল্টভাবে খালি**: ধরে নেবেন না যে প্লাগইন অবশ্যই আছে; খালি স্লটের জন্য কোর ত্রুটি দেয় না।
- স্লটের বাইরের স্তর `display: contents`, তাই প্লাগইনের কনটেন্ট সরাসরি প্যারেন্টের লেআউটে অংশ নেয়; এটা ব্লক-লেভেল বক্স হবে বলে নির্ভর করবেন না।
- শুধু নিজের UI মাউন্ট করুন; কোরের ফর্ম ও বাটন প্রতিস্থাপন বা মুছবেন না।

নতুন স্লট এই টেবিলে যোগ করা হয়; প্লাগইনের `data-*` নাম আন্দাজ করা উচিত নয়।
