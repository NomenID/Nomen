<h1>Слоты интерфейса</h1>

На страницах входа, регистрации и двухэтапной проверки ядра оставлено несколько пустых слотов. Плагину достаточно вставить туда HTML — не нужно править страницы Vue ядра и поддерживать форк фронтенда.

## Доступные слоты

| Название | Расположение |
| --- | --- |
| `auth.login.before_submit` | Над главной кнопкой страницы входа (общий для трёх панелей: пароль, код из письма и биометрия) |
| `auth.register.before_submit` | Над кнопкой «Завершить регистрацию» на последнем шаге формы регистрации (рендерится только на этом шаге) |
| `auth.2fa.before_submit` | Над главной кнопкой страницы двухэтапной проверки |

## Контракт

Ядро рендерит на странице пустой контейнер:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

При монтировании и размонтировании на `document` отправляются два события:

| Событие | `detail` | Когда |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | После попадания слота в DOM |
| `nomen:slot-unmount` | `{ name, element }` | Перед удалением слота |

Скрипт плагина подключается через `Plugins::script('<slug>', 'js/your-slot.js')`. Внутри скрипта:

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

## Примечания

- **На странице входа три элемента с одинаковым именем** (панели пароля, кода из письма и биометрии), но одновременно монтируется только текущая панель. При переключении панели сначала отправляется `nomen:slot-unmount`, затем `nomen:slot` для новой панели — обязательно выполняйте очистку в unmount.
- **Скрипт может загрузиться позже ядра**: в этом случае сначала просканируйте существующие слоты через `querySelectorAll('[data-nomen-slot="..."]')`.
- **Слоты по умолчанию пусты**: не рассчитывайте, что плагин точно существует; ядро не выдаёт ошибку из-за пустого слота.
- Внешняя обёртка слота — `display: contents`, поэтому содержимое плагина напрямую участвует в раскладке родителя; не рассчитывайте, что это блочный контейнер.
- Монтируйте только свой интерфейс; не заменяйте и не удаляйте формы и кнопки ядра.

Новые слоты добавляются в эту таблицу; плагинам не следует угадывать имена `data-*`.
