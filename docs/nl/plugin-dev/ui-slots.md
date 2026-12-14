<h1>Front-end-slots</h1>

De aanmeld-, registratie- en tweestapsverificatiepagina's van de kern laten een paar lege slots vrij. Een plugin hoeft er alleen HTML in te plaatsen — geen Vue-pagina's van de kern aanpassen, geen front-end-fork onderhouden.

## Beschikbare slots

| Naam | Locatie |
| --- | --- |
| `auth.login.before_submit` | Boven de hoofdknop van de aanmeldpagina (gedeeld door de drie panelen: wachtwoord, e-mailcode en biometrie) |
| `auth.register.before_submit` | Boven «Registratie voltooien» in de laatste stap van het registratieformulier (alleen in die laatste stap gerenderd) |
| `auth.2fa.before_submit` | Boven de hoofdknop van de tweestapsverificatiepagina |

## Het contract

De kern rendert een lege container op de pagina:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Bij mounten en unmounten worden twee events op `document` verstuurd:

| Event | `detail` | Wanneer |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Nadat de slot in de DOM komt |
| `nomen:slot-unmount` | `{ name, element }` | Voordat de slot wordt verwijderd |

Het plugin-script wordt geladen met `Plugins::script('<slug>', 'js/your-slot.js')`. Binnen het script:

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

## Opmerkingen

- **De aanmeldpagina heeft drie elementen met dezelfde naam** (de panelen wachtwoord, e-mailcode en biometrie), maar er wordt maar één paneel tegelijk gemount. Bij het schakelen van paneel wordt eerst `nomen:slot-unmount` verstuurd en daarna `nomen:slot` voor het nieuwe paneel — ruim altijd op in unmount.
- **Het script kan later dan de kern laden**: als dat gebeurt, scan dan eerst de bestaande slots met `querySelectorAll('[data-nomen-slot="..."]')`.
- **Slots zijn standaard leeg**: ga er niet van uit dat een plugin bestaat; de kern geeft geen fout voor een lege slot.
- De buitenste laag van de slot is `display: contents`, dus de plugin-inhoud neemt direct deel aan de layout van de parent; reken er niet op dat het een block-level box is.
- Mount alleen je eigen UI; vervang of verwijder geen formulieren en knoppen van de kern.

Nieuwe slots worden in deze tabel opgenomen; plugins moeten `data-*`-namen niet gokken.
