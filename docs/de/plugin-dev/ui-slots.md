<h1>Frontend-Slots</h1>

Die Anmelde-, Registrierungs- und Zwei-Faktor-Seiten des Kerns lassen ein paar leere Slots frei. Ein Plugin muss nur HTML einhängen – keine Vue-Seiten des Kerns zu ändern, kein Frontend-Fork zu pflegen.

## Verfügbare Slots

| Name | Position |
| --- | --- |
| `auth.login.before_submit` | Über dem Hauptknopf der Anmeldeseite (von den drei Panels Passwort, E-Mail-Code und biometrische Erkennung gemeinsam genutzt) |
| `auth.register.before_submit` | Über „Registrierung abschließen“ beim letzten Schritt des Registrierungsformulars (wird nur im letzten Schritt gerendert) |
| `auth.2fa.before_submit` | Über dem Hauptknopf der Zwei-Faktor-Seite |

## Der Vertrag

Der Kern rendert einen leeren Container auf der Seite:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Beim Ein- und Aushängen werden zwei Ereignisse auf `document` ausgelöst:

| Ereignis | `detail` | Wann |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Nachdem der Slot ins DOM gelangt |
| `nomen:slot-unmount` | `{ name, element }` | Bevor der Slot entfernt wird |

Das Plugin-Skript wird mit `Plugins::script('<slug>', 'js/your-slot.js')` geladen. Im Skript:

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

## Hinweise

- **Die Anmeldeseite hat drei Elemente mit demselben Namen** (die Panels für Passwort, E-Mail-Code und biometrische Erkennung), aber nur das aktuelle Panel wird gleichzeitig eingehängt. Beim Wechsel des Panels wird zuerst `nomen:slot-unmount` ausgelöst, dann `nomen:slot` für das neue Panel – unbedingt in unmount aufräumen.
- **Das Skript kann später als der Kern geladen werden**: Wenn das passiert, scannt es zuerst die vorhandenen Slots mit `querySelectorAll('[data-nomen-slot="..."]')`.
- **Slots sind standardmäßig leer**: Geh nicht davon aus, dass ein Plugin existiert; der Kern meldet keinen Fehler wegen eines leeren Slots.
- Die äußere Hülle des Slots ist `display: contents`, der Plugin-Inhalt nimmt also direkt am Layout des Elternelements teil; verlass dich nicht darauf, dass es eine Blockbox ist.
- Häng nur deine eigene UI ein; ersetze oder entferne keine Formulare und Knöpfe des Kerns.

Neue Slots werden in dieser Tabelle ergänzt; Plugins sollten `data-*`-Namen nicht erraten.
