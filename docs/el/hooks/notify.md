# Hook: Email και ειδοποιήσεις

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγές στον κώδικα — οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγή: `docs-internal/docmeta/hooks.json` και τα σημεία κλήσης `Hooks::filter` / `Hooks::emit` στον κώδικα

## Hook αυτής της ομάδας

| Hook | Τύπος | Ορίσματα | Πότε |
|---|---|---|---|
| `email.recipients` | filter | to, subject | Το `Email::sendDetailed()` μετά το `email.sending` και πριν από τον έλεγχο σήμανσης καταστολής και την παράδοση· το `to` είναι η τρέχουσα διεύθυνση παραλήπτη· επιστρέψτε μη κενό string για αλλαγή παραλήπτη (π.χ. σε περιβάλλον δοκιμών αποστολή όλων σε ένα γραμματοκιβώτιο) |
| `email.sending` | filter | payload (to / subject / body), embedded | πριν από την πραγματική παράδοση SMTP· ο πίνακας που επιστρέφεται τον αντικαθιστά |
| `email.sent` | run | to, subject, ok, error | μετά την ολοκλήρωση της παράδοσης SMTP (ενεργοποιείται σε επιτυχία ή αποτυχία)· το μη ρυθμισμένο SMTP / η απουσία vendor μετράει επίσης ως `ok=false` |
| `email.template.data` | filter | opts, locale | Πριν το `EmailTemplate::render()` μεταφράσει το κείμενο και συναρμολογήσει HTML· το `opts` είναι title / subtitle / preheader / badge / blocks / button / footnote / prefs_url και το `locale` η γλώσσα παραλήπτη. Επιστρέψτε πίνακα για αντικατάσταση των δεδομένων προτύπου |
| `notification.created` | run | userId, category, title, body, notificationId | αφού αποθηκευτεί η εντός ιστότοπου ειδοποίηση, πριν σταλεί το email |
| `notification.recipient` | filter | to, userId, context | Αφού μια ειδοποίηση συστήματος πρόκειται να στείλει email και έχει καθοριστεί η διεύθυνση παραλήπτη (συμπεριλαμβανομένης της αλλαγής ανήλικων λογαριασμών σε email κηδεμόνα)· το `context` έχει category / title / email. Επιστρέψτε μη κενό string για αντικατάσταση της διεύθυνσης παραλήπτη |

## Σημεία κλήσης

### email.recipients

- Τύπος: filter
- Ορίσματα: to, subject
- Πότε: Το `Email::sendDetailed()` μετά το `email.sending` και πριν από τον έλεγχο σήμανσης καταστολής και την παράδοση· το `to` είναι η τρέχουσα διεύθυνση παραλήπτη· επιστρέψτε μη κενό string για αλλαγή παραλήπτη (π.χ. σε περιβάλλον δοκιμών αποστολή όλων σε ένα γραμματοκιβώτιο)
- Σημεία κλήσης:
  - `src/Email.php` (filter)

### email.sending

- Τύπος: filter
- Ορίσματα: payload (to / subject / body), embedded
- Πότε: πριν από την πραγματική παράδοση SMTP· ο πίνακας που επιστρέφεται τον αντικαθιστά
- Σημεία κλήσης:
  - `src/Email.php` (filter)

### email.sent

- Τύπος: run
- Ορίσματα: to, subject, ok, error
- Πότε: μετά την ολοκλήρωση της παράδοσης SMTP (ενεργοποιείται σε επιτυχία ή αποτυχία)· το μη ρυθμισμένο SMTP / η απουσία vendor μετράει επίσης ως `ok=false`
- Σημεία κλήσης:
  - `src/Email.php` (run)

### email.template.data

- Τύπος: filter
- Ορίσματα: opts, locale
- Πότε: Πριν το `EmailTemplate::render()` μεταφράσει το κείμενο και συναρμολογήσει HTML· το `opts` είναι title / subtitle / preheader / badge / blocks / button / footnote / prefs_url και το `locale` η γλώσσα παραλήπτη. Επιστρέψτε πίνακα για αντικατάσταση των δεδομένων προτύπου
- Σημεία κλήσης:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Τύπος: run
- Ορίσματα: userId, category, title, body, notificationId
- Πότε: αφού αποθηκευτεί η εντός ιστότοπου ειδοποίηση, πριν σταλεί το email
- Σημεία κλήσης:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Τύπος: filter
- Ορίσματα: to, userId, context
- Πότε: Αφού μια ειδοποίηση συστήματος πρόκειται να στείλει email και έχει καθοριστεί η διεύθυνση παραλήπτη (συμπεριλαμβανομένης της αλλαγής ανήλικων λογαριασμών σε email κηδεμόνα)· το `context` έχει category / title / email. Επιστρέψτε μη κενό string για αντικατάσταση της διεύθυνσης παραλήπτη
- Σημεία κλήσης:
  - `src/NotificationHelper.php` (filter)
