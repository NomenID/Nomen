<h1>Slot dell&#39;interfaccia</h1>

Le pagine di accesso, registrazione e verifica in due passaggi del core lasciano alcuni slot vuoti. Un plugin deve solo inserirvi dell'HTML: niente pagine Vue del core da modificare, nessun fork del front-end da mantenere.

## Slot disponibili

| Nome | Posizione |
| --- | --- |
| `auth.login.before_submit` | Sopra il pulsante principale della pagina di accesso (condiviso dai tre pannelli: password, codice email e biometria) |
| `auth.register.before_submit` | Sopra «Completa la registrazione» nell'ultimo passaggio del modulo di registrazione (renderizzato solo in quel passaggio) |
| `auth.2fa.before_submit` | Sopra il pulsante principale della pagina di verifica in due passaggi |

## Il contratto

Il core renderizza un contenitore vuoto sulla pagina:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Al montaggio e allo smontaggio, due eventi vengono emessi su `document`:

| Evento | `detail` | Quando |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Dopo che lo slot entra nel DOM |
| `nomen:slot-unmount` | `{ name, element }` | Prima che lo slot venga rimosso |

Lo script del plugin viene caricato con `Plugins::script('<slug>', 'js/your-slot.js')`. All'interno dello script:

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

## Note

- **La pagina di accesso ha tre elementi con lo stesso nome** (i pannelli password, codice email e biometria), ma viene montato solo il pannello corrente. Cambiando pannello viene emesso prima `nomen:slot-unmount`, poi `nomen:slot` per il nuovo pannello: fai sempre la pulizia in unmount.
- **Lo script potrebbe caricarsi dopo il core**: in quel caso, scansiona prima gli slot esistenti con `querySelectorAll('[data-nomen-slot="..."]')`.
- **Gli slot sono vuoti per impostazione predefinita**: non dare per scontato che esista un plugin; il core non segnala errori per uno slot vuoto.
- Il contenitore esterno dello slot è `display: contents`, quindi il contenuto del plugin partecipa direttamente al layout del genitore; non fare affidamento sul fatto che sia una scatola a livello di blocco.
- Monta solo la tua interfaccia; non sostituire o eliminare i moduli e i pulsanti del core.

I nuovi slot vengono aggiunti a questa tabella; i plugin non devono indovinare i nomi `data-*`.
