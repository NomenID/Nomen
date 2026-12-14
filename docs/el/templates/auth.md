# Πρότυπο: σελίδες σύνδεσης και εγγραφής

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· μετά από αλλαγές στον κώδικα, απλώς αναδημιουργήστε τη· οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγή: τα σημεία κλήσης `Response::view()` στον κώδικα και το `docs-internal/docmeta/templates.json`

### login

Σελίδα σύνδεσης. Πέντε τρόποι εναλλάσσονται σε μία σελίδα: κωδικός πρόσβασης, κωδικός επαλήθευσης μέσω email, προσωρινό κλειδί, βιομετρική επαλήθευση και σύνδεση μέσω τρίτου παρόχου· ποιοι εμφανίζονται το καθορίζει ο διακόπτης «Τρόπος σύνδεσης» του διαχειριστή.

- Αρχείο: `templates/login.php`
- Μεταβλητές: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Σημείωση: τοποθετείται το νησί `LoginApp` που αναλαμβάνει ολόκληρη τη σελίδα· χωρίς JavaScript εμφανίζεται μόνο ένα αγγλικό μήνυμα και δεν παρέχεται καθαρή φόρμα σύνδεσης HTML.

### register

Σελίδα εγγραφής. Όταν η εγγραφή με κωδικό είναι απενεργοποιημένη, μένει μόνο το κουμπί σύνδεσης μέσω τρίτου παρόχου· αυτός ο έλεγχος βρίσκεται στην ιδιότητα `passwordRegistration` του `RegisterApp`.

- Αρχείο: `templates/register.php`
- Μεταβλητές: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Σελίδα υπενθύμισης «πήγαινε στο email σου και πάτησε τον σύνδεσμο ενεργοποίησης» μετά την ολοκλήρωση της εγγραφής.

- Αρχείο: `templates/register-verify.php`
- Μεταβλητές: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Η σελίδα προορισμού του συνδέσμου ενεργοποίησης. Και τα τρία αποτελέσματα — επιτυχία, αποτυχία, ήδη ενεργοποιημένο — χρησιμοποιούν αυτή τη σελίδα και διακρίνονται μέσω μεταβλητών.

- Αρχείο: `templates/activate.php`
- Μεταβλητές: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Σελίδα εισαγωγής για τον έλεγχο δύο βημάτων. Εδώ σταματά μετά την επιτυχή επαλήθευση σύνδεσης· μια πραγματική συνεδρία δημιουργείται μόνο με σωστό TOTP ή κωδικό ανάκτησης.

- Αρχείο: `templates/2fa-verify.php`
- Μεταβλητές: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Σελίδα επιβεβαίωσης εξουσιοδότησης OAuth. Παραθέτει το όνομα της εφαρμογής, τα ζητούμενα scopes και τον τρέχοντα συνδεδεμένο λογαριασμό· με `prompt=none` ή εάν η εξουσιοδότηση έχει ήδη δοθεί, αυτή η σελίδα δεν αποδίδεται.

- Αρχείο: `templates/authorize.php`
- Μεταβλητές: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Σημείωση: χωρίς JavaScript εμφανίζεται μόνο ένα αγγλικό μήνυμα και δεν αποδίδεται η φόρμα εξουσιοδότησης.

### fast-pass

Σελίδα προσωρινού κλειδιού (Fast Pass). Δημιουργεί διαπιστευτήρια μίας χρήσης για περιπτώσεις όπου η πληκτρολόγηση κωδικού είναι δύσκολη.

- Αρχείο: `templates/fast-pass.php`
- Μεταβλητές: `error`, `success`, `redirect_to`
- Σημείωση: τοποθετείται το νησί `FastPassApp`· χωρίς JavaScript εμφανίζεται μόνο ένα αγγλικό μήνυμα και δεν παρέχεται καθαρή φόρμα HTML.
