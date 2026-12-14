<h1>Υποδοχές διεπαφής</h1>

Οι σελίδες σύνδεσης, εγγραφής και ελέγχου δύο βημάτων του πυρήνα αφήνουν μερικές κενές υποδοχές. Ένα πρόσθετο απλώς εισάγει HTML σε αυτές — δεν χρειάζεται να επεξεργαστείτε τις σελίδες Vue του πυρήνα ούτε να διατηρήσετε ένα fork του front-end.

## Διαθέσιμες υποδοχές

| Όνομα | Θέση |
| --- | --- |
| `auth.login.before_submit` | Πάνω από το κύριο κουμπί της σελίδας σύνδεσης (κοινό για τα τρία πάνελ: κωδικός πρόσβασης, κωδικός email και βιομετρικά) |
| `auth.register.before_submit` | Πάνω από το «Ολοκλήρωση εγγραφής» στο τελευταίο βήμα της φόρμας εγγραφής (αποδίδεται μόνο σε εκείνο το βήμα) |
| `auth.2fa.before_submit` | Πάνω από το κύριο κουμπί της σελίδας ελέγχου δύο βημάτων |

## Η σύμβαση

Ο πυρήνας αποδίδει ένα κενό δοχείο στη σελίδα:

```html
<div data-nomen-slot="auth.login.before_submit"></div>
```

Κατά την προσάρτηση και την αποπροσάρτηση, αποστέλλονται δύο συμβάντα στο `document`:

| Συμβάν | `detail` | Πότε |
| --- | --- | --- |
| `nomen:slot` | `{ name, element }` | Αφού η υποδοχή μπει στο DOM |
| `nomen:slot-unmount` | `{ name, element }` | Πριν αφαιρεθεί η υποδοχή |

Το σενάριο του πρόσθετου φορτώνεται με `Plugins::script('<slug>', 'js/your-slot.js')`. Μέσα στο σενάριο:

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

## Σημειώσεις

- **Η σελίδα σύνδεσης έχει τρία στοιχεία με το ίδιο όνομα** (τα πάνελ κωδικού πρόσβασης, κωδικού email και βιομετρικών), αλλά προσαρτάται μόνο το τρέχον πάνελ κάθε φορά. Όταν αλλάζετε πάνελ, πρώτα αποστέλλεται το `nomen:slot-unmount` και μετά το `nomen:slot` για το νέο πάνελ — κάνετε πάντα καθαρισμό στο unmount.
- **Το σενάριο μπορεί να φορτωθεί αργότερα από τον πυρήνα**: σε αυτή την περίπτωση, σαρώστε πρώτα τις υπάρχουσες υποδοχές με `querySelectorAll('[data-nomen-slot="..."]')`.
- **Οι υποδοχές είναι κενές από προεπιλογή**: μην υποθέτετε ότι υπάρχει πρόσθετο· ο πυρήνας δεν βγάζει σφάλμα για κενή υποδοχή.
- Το εξωτερικό περίβλημα της υποδοχής είναι `display: contents`, οπότε το περιεχόμενο του πρόσθετου συμμετέχει άμεσα στη διάταξη του γονέα· μην βασίζεστε στο ότι είναι κουτί επιπέδου μπλοκ.
- Προσαρτάτε μόνο το δικό σας UI· μην αντικαθιστάτε ή αφαιρείτε φόρμες και κουμπιά του πυρήνα.

Οι νέες υποδοχές προστίθενται σε αυτόν τον πίνακα· τα πρόσθετα δεν πρέπει να μαντεύουν ονόματα `data-*`.
