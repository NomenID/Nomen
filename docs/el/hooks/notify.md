# Hook: Email και ειδοποιήσεις

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγές στον κώδικα — οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγή: `docs-internal/docmeta/hooks.json` και τα σημεία κλήσης `Hooks::filter` / `Hooks::emit` στον κώδικα

## Hook αυτής της ομάδας

| Hook | Τύπος | Ορίσματα | Πότε |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | πριν από την πραγματική παράδοση SMTP· ο πίνακας που επιστρέφεται τον αντικαθιστά |
| `email.sent` | run | to, subject, ok, error | μετά την ολοκλήρωση της παράδοσης SMTP (ενεργοποιείται σε επιτυχία ή αποτυχία)· το μη ρυθμισμένο SMTP / η απουσία vendor μετράει επίσης ως `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | αφού αποθηκευτεί η εντός ιστότοπου ειδοποίηση, πριν σταλεί το email |

## Σημεία κλήσης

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

### notification.created

- Τύπος: run
- Ορίσματα: userId, category, title, body, notificationId
- Πότε: αφού αποθηκευτεί η εντός ιστότοπου ειδοποίηση, πριν σταλεί το email
- Σημεία κλήσης:
  - `src/NotificationHelper.php` (run)

