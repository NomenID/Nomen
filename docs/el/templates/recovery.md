# Πρότυπα: Σελίδες ανάκτησης λογαριασμού

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγές στον κώδικα — οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγή: σημεία κλήσης `Response::view()` στον κώδικα και `docs-internal/docmeta/templates.json`

### recovery

Η είσοδος για αιτήματα ανάκτησης. Συμπληρώστε στοιχεία λογαριασμού, στοιχεία επικοινωνίας και αποδεικτικά στοιχεία· με την υποβολή δημιουργείται ένα αίτημα.

- Αρχείο: `templates/recovery.php`
- Μεταβλητές: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Η σελίδα ανάκτησης που σχετίζεται με οικογενειακές ομάδες. Χρησιμοποιείται στη διαδρομή μέσω κηδεμόνα, ξεχωριστά από το κανονικό αίτημα.

- Αρχείο: `templates/recovery-family.php`
- Μεταβλητές: `username`, `maskedGuardian`, `error`

### recovery-secure

Η σελίδα ρύθμισης και εμφάνισης διαπιστευτηρίων ανάκτησης. Οι κωδικοί ανάκτησης και οι νέες συνδέσεις ελέγχου ταυτότητας δύο παραγόντων ολοκληρώνονται εδώ· ο κωδικός QR του `TotpSection` σχεδιάζεται τοπικά από την προσθήκη totp-qr.

- Αρχείο: `templates/recovery-secure.php`
- Μεταβλητές: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Η σελίδα ειδοποίησης μετά την επιτυχή υποβολή αιτήματος. Δεν αποκαλύπτει αν υπάρχει αίτημα, ώστε να μην χρησιμοποιείται για έλεγχο λογαριασμών.

- Αρχείο: `templates/recovery-sent.php`
- Μεταβλητές: `title`, `contact`

