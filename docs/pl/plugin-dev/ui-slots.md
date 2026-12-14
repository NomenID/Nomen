<h1>Sloty interfejsu</h1>

Strony logowania, rejestracji i weryfikacji dwuetapowej rdzenia zostawiają kilka pustych slotów. Wtyczka wystarczy, że wstawi tam HTML — nie trzeba edytować stron Vue rdzenia ani utrzymywać fork frontendu.

## Dostępne sloty

| Nazwa | Położenie |
| --- | --- |
| `auth.login.before_submit` | Nad głównym przyciskiem strony logowania (wspólny dla trzech paneli: hasła, kodu e-mail i biometrii) |
| `auth.register.before_submit` | Nad przyciskiem «Zakończ rejestrację» w ostatnim kroku formularza rejestracji (renderowany tylko w tym kroku) |
| `auth.2fa.before_submit` | Nad głównym przyciskiem strony weryfikacji dwuetapowej |

## Kontrakt

Rdzeń renderuje na stronie pusty kontener:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Podczas montowania i odmontowywania na `document` wysyłane są dwa zdarzenia:

| Zdarzenie | `detail` | Kiedy |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Gdy slot trafi do DOM |
| `nomen:slot-unmount` | `{ name, element }` | Przed usunięciem slotu |

Skrypt wtyczki ładuje się przez `Plugins::script('<slug>', 'js/your-slot.js')`. W skrypcie:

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

## Uwagi

- **Strona logowania ma trzy elementy o tej samej nazwie** (panele hasła, kodu e-mail i biometrii), ale jednocześnie montowany jest tylko bieżący panel. Przełączenie panelu najpierw wysyła `nomen:slot-unmount`, a potem `nomen:slot` dla nowego panelu — zawsze sprzątaj w unmount.
- **Skrypt może załadować się później niż rdzeń**: jeśli tak się stanie, najpierw przeskanuj istniejące sloty przez `querySelectorAll('[data-nomen-slot="..."]')`.
- **Sloty są domyślnie puste**: nie zakładaj, że wtyczka na pewno istnieje; rdzeń nie zgłasza błędu z powodu pustego slotu.
- Zewnętrzna warstwa slotu ma `display: contents`, więc zawartość wtyczki uczestniczy bezpośrednio w układzie rodzica; nie polegaj na tym, że to blokowy box.
- Montuj tylko własny interfejs; nie zastępuj ani nie usuwaj formularzy i przycisków rdzenia.

Nowe sloty dopisywane są do tej tabeli; wtyczki nie powinny zgadywać nazw `data-*`.
