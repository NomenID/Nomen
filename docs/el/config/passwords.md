# config/passwords.php

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· μετά από αλλαγή στον κώδικα απλώς αναδημιουργήστε τη — οι χειροκίνητες αλλαγές θα αντικατασταθούν.
>
> Πηγή: `config/passwords.php`

Κατακερματισμός κωδικών. Από προεπιλογή επιλέγεται αυτόματα Argon2id ανάλογα με τις δυνατότητες του διακομιστή· όταν η PHP δεν έχει Argon2 ή το `memory_limit` δεν αρκεί, χρησιμοποιείται αυτόματα bcrypt. Οι αλλαγές επηρεάζουν μόνο τους νέους κατακερματισμούς που γράφονται μετά· οι υπάρχοντες ξαναγράφονται αυτόματα κατά την επόμενη σύνδεση του χρήστη σύμφωνα με το `upgrade`.

Συνολικά 3 στοιχεία.

## Στοιχεία ρύθμισης

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | κενός πίνακας | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
