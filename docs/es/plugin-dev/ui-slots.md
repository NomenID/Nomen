<h1>Slots de front-end</h1>

Las páginas de inicio de sesión, registro y verificación en dos pasos del núcleo dejan algunos slots vacíos. Un plugin solo tiene que insertar HTML en ellos: no hay que editar las páginas Vue del núcleo ni mantener un fork del front-end.

## Slots disponibles

| Nombre | Ubicación |
| --- | --- |
| `auth.login.before_submit` | Encima del botón principal de la página de inicio de sesión (compartido por los tres paneles: contraseña, código de correo electrónico y biometría) |
| `auth.register.before_submit` | Encima de «Completar registro» en el último paso del formulario de registro (solo se renderiza en ese último paso) |
| `auth.2fa.before_submit` | Encima del botón principal de la página de verificación en dos pasos |

## El contrato

El núcleo renderiza un contenedor vacío en la página:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Al montar y desmontar, se despachan dos eventos en `document`:

| Evento | `detail` | Cuándo |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Después de que el slot entra en el DOM |
| `nomen:slot-unmount` | `{ name, element }` | Antes de que se elimine el slot |

El script del plugin se carga con `Plugins::script('<slug>', 'js/your-slot.js')`. Dentro del script:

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

## Notas

- **La página de inicio de sesión tiene tres elementos con el mismo nombre** (los paneles de contraseña, código de correo electrónico y biometría), pero solo se monta el panel actual a la vez. Al cambiar de panel se despacha primero `nomen:slot-unmount` y luego `nomen:slot` para el panel nuevo; limpia siempre en unmount.
- **El script puede cargarse después del núcleo**: cuando ocurra, escanea primero los slots existentes con `querySelectorAll('[data-nomen-slot="..."]')`.
- **Los slots están vacíos por defecto**: no asumas que existe un plugin; el núcleo no da error por un slot vacío.
- El contenedor exterior del slot es `display: contents`, así que el contenido del plugin participa directamente en el diseño del elemento padre; no confíes en que sea una caja a nivel de bloque.
- Monta solo tu propia interfaz; no reemplaces ni elimines los formularios y botones del núcleo.

Los slots nuevos se añaden a esa tabla; los plugins no deben adivinar los nombres `data-*`.
