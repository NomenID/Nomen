<h1>Слоти інтерфейсу</h1>

На сторінках входу / реєстрації / двофакторної перевірки ядра залишено кілька порожніх слотів. Плагіну достатньо вставити туди HTML — не потрібно змінювати Vue-сторінки ядра чи підтримувати окрему гілку фронтенду.

## Доступні слоти

| Назва | Розташування |
| --- | --- |
| `auth.login.before_submit` | Над головною кнопкою сторінки входу (спільний для трьох панелей: пароль / код підтвердження з електронної пошти / біометрія) |
| `auth.register.before_submit` | Над останнім кроком форми реєстрації «Завершити реєстрацію» (рендериться лише на останньому кроці) |
| `auth.2fa.before_submit` | Над головною кнопкою двофакторної перевірки |

## Контракт

Ядро рендерить на сторінці порожній контейнер:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Під час монтування та демонтажу на `document` надсилаються дві події:

| Подія | `detail` | Коли |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Після потрапляння слота в DOM |
| `nomen:slot-unmount` | `{ name, element }` | Перед видаленням слота |

Скрипт плагіна завантажується за допомогою `Plugins::script('<slug>', 'js/your-slot.js')`. У скрипті:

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

## Примітки

- **На сторінці входу є три елементи з однаковою назвою** (три панелі: пароль / код підтвердження з електронної пошти / біометрія), але водночас монтується лише поточна панель Під час перемикання панелей спочатку надсилається `nomen:slot-unmount`, а потім новій панелі — `nomen:slot`; обов'язково приберіть усе в unmount.
- **Скрипт може завантажитися пізніше за ядро**: якщо він завантажується пізніше, спершу `querySelectorAll('[data-nomen-slot="..."]')` проскануйте вже наявні слоти.
- **Слоти за замовчуванням порожні**: не припускайте, що плагін точно існує; ядро не видасть помилку через порожній слот.
- Зовнішній шар слота — `display: contents`, тож вміст плагіна бере безпосередню участь у розкладці батьківського елемента; не покладайтеся на те, що це блокова рамка.
- Монтуйте лише власний UI, не замінюйте / не видаляйте форми та кнопки ядра.

Нові слоти вноситимуться в цю таблицю; плагіни не повинні вгадувати назви `data-*`.
