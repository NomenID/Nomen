<h1>فتحات الواجهة الأمامية</h1>

تترك صفحات تسجيل الدخول والتسجيل والتحقق بخطوتين في النواة عدة فتحات فارغة. يكفي أن يضع البرنامج الإضافي HTML داخلها — لا حاجة لتعديل صفحات Vue في النواة، ولا لصيانة نسخة متفرعة من الواجهة الأمامية.

## الفتحات المتاحة

| الاسم | الموقع |
| --- | --- |
| `auth.login.before_submit` | فوق الزر الرئيسي في صفحة تسجيل الدخول (مشترك بين اللوحات الثلاث: كلمة المرور، ورمز البريد الإلكتروني، والقياسات الحيوية) |
| `auth.register.before_submit` | فوق «إكمال التسجيل» في الخطوة الأخيرة من نموذج التسجيل (يُعرض في تلك الخطوة فقط) |
| `auth.2fa.before_submit` | فوق الزر الرئيسي في صفحة التحقق بخطوتين |

## العقد

تعرض النواة حاوية فارغة على الصفحة:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

عند التثبيت وإلغاء التثبيت، يتم إرسال حدثين على `document`:

| الحدث | `detail` | متى |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | بعد دخول الفتحة إلى DOM |
| `nomen:slot-unmount` | `{ name, element }` | قبل إزالة الفتحة |

يُحمَّل سكربت البرنامج الإضافي عبر `Plugins::script('<slug>', 'js/your-slot.js')`. داخل السكربت:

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

## ملاحظات

- **صفحة تسجيل الدخول تحتوي على ثلاثة عناصر بنفس الاسم** (اللوحات الثلاث: كلمة المرور، ورمز البريد الإلكتروني، والقياسات الحيوية)، لكن لا يُثبَّت إلا اللوحة الحالية في كل مرة. عند تبديل اللوحة، يُرسل `nomen:slot-unmount` أولاً، ثم `nomen:slot` للوحة الجديدة — نظّف دائمًا داخل unmount.
- **قد يُحمَّل السكربت بعد النواة**: في هذه الحالة، امسح الفتحات الموجودة أولاً عبر `querySelectorAll('[data-nomen-slot="..."]')`.
- **الفتحات فارغة افتراضيًا**: لا تفترض أن البرنامج الإضافي موجود بالتأكيد؛ النواة لا تُبلغ عن خطأ بسبب فتحة فارغة.
- الغلاف الخارجي للفتحة هو `display: contents`، لذا يشارك محتوى البرنامج الإضافي مباشرةً في تخطيط العنصر الأب؛ لا تعتمد على أنه صندوق على مستوى الكتلة.
- ثبّت واجهة المستخدم الخاصة بك فقط؛ لا تستبدل أو تحذف نماذج وأزرار النواة.

تُضاف الفتحات الجديدة إلى هذا الجدول؛ لا ينبغي للبرامج الإضافية تخمين أسماء `data-*`.
