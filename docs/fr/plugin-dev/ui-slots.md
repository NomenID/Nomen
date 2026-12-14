<h1>Emplacements de l&#39;interface</h1>

Les pages de connexion, d'inscription et de double vérification du noyau laissent quelques emplacements vides. Un plugin n'a qu'à y déposer du HTML — pas de pages Vue du noyau à modifier, pas de fork du front-end à maintenir.

## Emplacements disponibles

| Nom | Emplacement |
| --- | --- |
| `auth.login.before_submit` | Au-dessus du bouton principal de la page de connexion (partagé par les trois panneaux : mot de passe, code e-mail et biométrie) |
| `auth.register.before_submit` | Au-dessus de « Terminer l'inscription » à la dernière étape du formulaire d'inscription (rendu uniquement à cette dernière étape) |
| `auth.2fa.before_submit` | Au-dessus du bouton principal de la page de double vérification |

## Le contrat

Le noyau rend un conteneur vide sur la page :

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Au montage et au démontage, deux événements sont émis sur `document` :

| Événement | `detail` | Quand |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Après l'entrée de l'emplacement dans le DOM |
| `nomen:slot-unmount` | `{ name, element }` | Avant le retrait de l'emplacement |

Le script du plugin se charge avec `Plugins::script('<slug>', 'js/your-slot.js')`. Dans le script :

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

## Remarques

- **La page de connexion contient trois éléments portant le même nom** (les panneaux mot de passe, code e-mail et biométrie), mais seul le panneau courant est monté à la fois. Changer de panneau émet d'abord `nomen:slot-unmount`, puis `nomen:slot` pour le nouveau panneau — pensez toujours à nettoyer dans unmount.
- **Le script peut se charger après le noyau** : s'il se charge en retard, commencez par scanner les emplacements existants avec `querySelectorAll('[data-nomen-slot="..."]')`.
- **Les emplacements sont vides par défaut** : ne supposez pas qu'un plugin existe ; le noyau ne signale pas d'erreur pour un emplacement vide.
- L'enveloppe de l'emplacement est en `display: contents`, le contenu du plugin participe donc directement à la mise en page du parent ; ne comptez pas sur le fait que ce soit une boîte de niveau bloc.
- Montez uniquement votre propre interface ; ne remplacez ni ne supprimez les formulaires et boutons du noyau.

Les nouveaux emplacements seront ajoutés à ce tableau ; les plugins ne doivent pas deviner les noms `data-*`.
