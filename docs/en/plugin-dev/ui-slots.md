<h1>Front-end slots</h1>

The core's sign-in / registration / two-factor pages leave a few empty slots. A plugin just drops HTML into them — no core Vue pages to edit, no front-end fork to maintain.

## Available slots

| Name | Location |
| --- | --- |
| `auth.login.before_submit` | Above the main button on the sign-in page (shared by the password, email-code and biometric panels) |
| `auth.register.before_submit` | Above "Complete registration" on the last step of the registration form (only rendered on that last step) |
| `auth.2fa.before_submit` | Above the main button on the two-factor page |

## The contract

The core renders an empty container on the page:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

On mount and unmount, two events are dispatched on `document`:

| Event | `detail` | When |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | After the slot enters the DOM |
| `nomen:slot-unmount` | `{ name, element }` | Before the slot is removed |

Load the plugin's script with `Plugins::script('<slug>', 'js/your-slot.js')`. Inside the script:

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

## Notes

- **The sign-in page has three elements with the same name** (the password, email-code and biometric panels), but only the current panel mounts at a time. Switching panels dispatches `nomen:slot-unmount` first, then `nomen:slot` for the new panel — always clean up in unmount.
- **Your script may load after the core**: when it does, first scan existing slots with `querySelectorAll('[data-nomen-slot="..."]')`.
- **Slots are empty by default**: don't assume a plugin exists; the core doesn't error on an empty slot.
- The slot's wrapper is `display: contents`, so your content participates directly in the parent layout; don't rely on it being a block box.
- Mount only your own UI; don't replace or remove core forms and buttons.

New slots get added to that table; plugins shouldn't guess `data-*` names.
