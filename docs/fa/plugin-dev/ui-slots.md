<h1>اسلات‌های فرانت‌اند</h1>

صفحات ورود، ثبت‌نام و تأیید دومرحله‌ای هسته چند اسلات خالی باقی گذاشته‌اند. کافی است افزونه HTML را داخل آن‌ها قرار دهد — نه نیازی به تغییر صفحات Vue هسته است و نه نگهداری یک فورک فرانت‌اند.

## اسلات‌های موجود

| نام | مکان |
| --- | --- |
| `auth.login.before_submit` | بالای دکمه اصلی صفحه ورود (مشترک بین سه پنل: رمز عبور، کد ایمیل و بیومتریک) |
| `auth.register.before_submit` | بالای «تکمیل ثبت‌نام» در آخرین مرحله فرم ثبت‌نام (فقط در همان مرحله رندر می‌شود) |
| `auth.2fa.before_submit` | بالای دکمه اصلی صفحه تأیید دومرحله‌ای |

## قرارداد

هسته یک ظرف خالی روی صفحه رندر می‌کند:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

هنگام mount و unmount دو رویداد روی `document` ارسال می‌شود:

| رویداد | `detail` | چه زمانی |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | پس از ورود اسلات به DOM |
| `nomen:slot-unmount` | `{ name, element }` | پیش از حذف اسلات |

اسکریپت افزونه با `Plugins::script('<slug>', 'js/your-slot.js')` بارگذاری می‌شود. داخل اسکریپت:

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

## نکات

- **صفحه ورود سه عنصر با همین نام دارد** (سه پنل رمز عبور، کد ایمیل و بیومتریک)، اما فقط پنل فعلی mount می‌شود. هنگام تعویض پنل، ابتدا `nomen:slot-unmount` ارسال می‌شود و سپس `nomen:slot` برای پنل جدید — حتماً در unmount پاکسازی کنید.
- **ممکن است اسکریپت دیرتر از هسته بارگذاری شود**: در این صورت ابتدا اسلات‌های موجود را با `querySelectorAll('[data-nomen-slot="..."]')` اسکن کنید.
- **اسلات‌ها به‌طور پیش‌فرض خالی هستند**: فرض نکنید افزونه حتماً وجود دارد؛ هسته به‌خاطر اسلات خالی خطا نمی‌دهد.
- لایه بیرونی اسلات `display: contents` است، بنابراین محتوای افزونه مستقیماً در چیدمان والد مشارکت می‌کند؛ به بلوک بودن آن تکیه نکنید.
- فقط UI خودتان را mount کنید؛ فرم‌ها و دکمه‌های هسته را جایگزین یا حذف نکنید.

اسلات‌های جدید به این جدول اضافه می‌شوند؛ افزونه‌ها نباید نام `data-*` را حدس بزنند.
