# config/email-policy.php

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· μετά από αλλαγή στον κώδικα απλώς αναδημιουργήστε τη — οι χειροκίνητες αλλαγές θα αντικατασταθούν.
>
> Πηγή: `config/email-policy.php`

Μαύρη λίστα τομέων email. Η εγγραφή και η αλλαγή email μπλοκάρονται εδώ· τα μπλοκαρισμένα αιτήματα λαμβάνουν όλα το ίδιο κείμενο, χωρίς διάκριση αιτίας ανά τομέα — το να τα ξεχωρίσεις σημαίνει ότι λες στον άλλο ότι του λείπει μόνο ένας τομέας.

Συνολικά 11 στοιχεία.

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## Άλλα

| Κλειδί | Μεταβλητή περιβάλλοντος | Προεπιλογή | Περιγραφή |
|---|---|---|---|
| `blocked_domains` | — | κενός πίνακας | Add extra blocked domains here; the message stays the same. |
