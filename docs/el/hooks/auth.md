# Hook: Σύνδεση και λογαριασμοί

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγές στον κώδικα — οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγές: `docs-internal/docmeta/hooks.json` και τα σημεία κλήσης των `Hooks::filter` / `Hooks::emit` στον κώδικα

## Τα Hook αυτής της ομάδας

| Hook | Τύπος | Ορίσματα | Πότε |
|---|---|---|---|
| `auth.human_check` | filter | check, context | ανθρώπινη επαλήθευση κατά την απόδοση και την υποβολή των σελίδων σύνδεσης / εγγραφής· το `check` είναι `required` (αν χρειάζεται CAPTCHA) / `verified` (αν έχει ήδη επιτυχώς ολοκληρωθεί), το `context` έχει page (login / register), stage (render / verify), identifier, ip, user_agent. Τα plugins μπορούν να αντικαταστήσουν το βασικό αριθμητικό CAPTCHA με σχήματα όπως το PoW: όταν `verified=true` δεν απαιτείται πλέον CAPTCHA, και όταν `required=false` δεν εμφανίζεται ούτε το πεδίο εισαγωγής |
| `auth.login.accounts` | filter | accounts, identifier | Αφού η σύνδεση εντοπίσει τους υποψήφιους λογαριασμούς και πριν από τον έλεγχο κωδικού / κωδικού επαλήθευσης / προσωρινού κλειδιού· το `accounts` φέρει μόνο δημόσια πεδία (id / username / display_name / email / avatar / status / role / κατάσταση επαλήθευσης email και 2FA / locale / skin / as_primary, σκόπιμα χωρίς password_hash). Τα πρόσθετα μπορούν να αφαιρέσουν ή να αναδιατάξουν υποψηφίους κατά id· άγνωστα και διπλά id αγνοούνται και ο πυρήνας συμπληρώνει από τις αρχικές γραμμές |
| `auth.login.addresses` | filter | options, userId, context | Όταν η σύνδεση με όνομα χρήστη απαιτεί ο χρήστης να επιλέξει διεύθυνση αποστολής από πολλά συνδεδεμένα email· το `options` έχει μόνο id / διεύθυνση με μάσκα / is_primary και το `context` έχει is_ajax. Επιστρέψτε πίνακα για αντικατάσταση της λίστας υποψηφίων |
| `auth.login.candidates` | filter | options, accounts, context | Όταν ένα email ταιριάζει σε πολλούς λογαριασμούς και εμφανίζονται οι υποψήφιοι «επιλέξτε λογαριασμό»· το `options` είναι τα id / username / display_name / avatar / as_primary που στέλνονται στο frontend, το `accounts` είναι οι αρχικοί υποψήφιοι (χωρίς hashes) και το `context` έχει identifier / is_ajax. Επιστρέψτε πίνακα για αντικατάσταση της λίστας υποψηφίων |
| `auth.login.failed` | run | message, userId, context | η ενοποιημένη έξοδος αποτυχίας σύνδεσης (αφού γραφτεί η εγγραφή στο ημερολόγιο δραστηριότητας)· το `context` φέρει method, identifier, ip, is_ajax και επίσης decision όταν ένας έλεγχος κινδύνου απορρίπτει την προσπάθεια |
| `auth.login.pre` | filter | screen, context | σημεία εισόδου σύνδεσης βάσει διαπιστευτηρίων πριν από την επαλήθευση των διαπιστευτηρίων / τη δημιουργία της συνεδρίας (κωδικός πρόσβασης, κωδικός ηλεκτρονικού ταχυδρομείου, σύνδεση τρίτου μέρους). Το `screen` είναι `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, το `context` έχει method, identifier, accounts (μόνο id / username / email), ip, user_agent, is_ajax. Το `challenge` κάνει την επόμενη προσπάθεια να απαιτεί CAPTCHA εικόνας· τα plugins δεν βλέπουν ποτέ τον κωδικό πρόσβασης και δεν μπορούν να περάσουν τον χρήστη χωρίς επαλήθευση |
| `auth.notice` | filter | html | κάτω από την κεφαλίδα της σελίδας σύνδεσης / εγγραφής· η τιμή επιστροφής εξάγεται ως έχει και ισχύει και στις δύο διαδρομές απόδοσης, PHP και Vue |
| `auth.page` | run | page, context | πριν από την απόδοση της σελίδας σύνδεσης / εγγραφής / προσωρινού κλειδιού· το `page` είναι `login` / `register` / `fast-pass`, τα plugins μπορούν σε αυτό το βήμα να ορίσουν cookies συσκευής ή να προρυθμίσουν την κατάσταση πρόκλησης |
| `auth.register.pre` | filter | screen, context | πριν από την εγγραφή στη βάση δεδομένων της βασικής σελίδας εγγραφής και της δημιουργίας λογαριασμού τρίτου μέρους· το `screen` έχει την ίδια μορφή με το `auth.login.pre`, το `context` έχει username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | αφού αλλάξει το avatar και γραφτεί στη βάση δεδομένων· κανένα από τα δύο ονόματα αρχείων δεν φέρει το πρόθεμα `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Πριν η διαγραφή λογαριασμού γράψει το log δραστηριότητας και διαγράψει δεδομένα (διαγραφή από τον πίνακα διαχείρισης, sudo `user delete`, αυτοδιαγραφή μη ενεργοποιημένων λογαριασμών περνούν όλα από εδώ)· το `screen` έχει την ίδια μορφή με το hook ασφαλείας κωδικού / επαναφοράς (allow / block / degraded· σε block το message είναι η αιτία αποτυχίας) και το `context` έχει user_id, username, email, actor_id, actor_username, source (admin / self). Το block σταματά τη διαγραφή |
| `user.deleted` | run | userId, username, email | πριν από τη διαγραφή ενός μη επαληθευμένου λογαριασμού από τη βάση δεδομένων· λαμβάνει το στιγμιότυπο που λήφθηκε πριν από τη διαγραφή |
| `user.email.changed` | run | userId, oldEmail, newEmail | μετά την επιτυχή αλλαγή του κύριου email |
| `user.login.succeeded` | run | userId, username | μετά τη δημιουργία της συνεδρίας |
| `user.logout` | run | userId, username | πριν από τη διαγραφή της συνεδρίας |
| `user.password.change.pre` | filter | screen, context | πριν από την εγγραφή του νέου hash κωδικού πρόσβασης (αλλαγή από τη σελίδα ρυθμίσεων, αλλαγή στη ροή ανάκτησης, επαναφορά με κωδικό email, επαναφορά από διαχειριστή). Το `screen` είναι `decision` (`allow` / `block` / `degraded`) / `message` / `payload`· το `context` έχει user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (ο νέος κωδικός πρόσβασης σε απλό κείμενο), ip, user_agent, συν admin_id / admin_username σε επαναφορά από διαχειριστή. Το block διακόπτει την εγγραφή και επιστρέφει απόκριση αποτυχίας |
| `user.password.changed` | run | userId, source | μετά την εγγραφή του νέου hash κωδικού πρόσβασης· το `source` είναι `settings` (αλλαγή από τη σελίδα ρυθμίσεων) / `recovery` (ροή ανάκτησης) / `email_code` (επαναφορά με κωδικό email) |
| `user.profile.changed` | run | userId, profile, before | μετά την αποθήκευση του προφίλ (εμφανιζόμενο όνομα / βιογραφικό)· το `profile` είναι η νέα τιμή, το `before` η παλιά |
| `user.registered` | run | userId, username, email (μπορεί να είναι null) | μετά την επιτυχή εγγραφή και τον συγχρονισμό της εγγραφής email |

## Σημεία κλήσης

### auth.human_check

- Τύπος: filter
- Ορίσματα: check, context
- Πότε: ανθρώπινη επαλήθευση κατά την απόδοση και την υποβολή των σελίδων σύνδεσης / εγγραφής· το `check` είναι `required` (αν χρειάζεται CAPTCHA) / `verified` (αν έχει ήδη επιτυχώς ολοκληρωθεί), το `context` έχει page (login / register), stage (render / verify), identifier, ip, user_agent. Τα plugins μπορούν να αντικαταστήσουν το βασικό αριθμητικό CAPTCHA με σχήματα όπως το PoW: όταν `verified=true` δεν απαιτείται πλέον CAPTCHA, και όταν `required=false` δεν εμφανίζεται ούτε το πεδίο εισαγωγής
- Σημεία κλήσης:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Τύπος: filter
- Ορίσματα: accounts, identifier
- Πότε: Αφού η σύνδεση εντοπίσει τους υποψήφιους λογαριασμούς και πριν από τον έλεγχο κωδικού / κωδικού επαλήθευσης / προσωρινού κλειδιού· το `accounts` φέρει μόνο δημόσια πεδία (id / username / display_name / email / avatar / status / role / κατάσταση επαλήθευσης email και 2FA / locale / skin / as_primary, σκόπιμα χωρίς password_hash). Τα πρόσθετα μπορούν να αφαιρέσουν ή να αναδιατάξουν υποψηφίους κατά id· άγνωστα και διπλά id αγνοούνται και ο πυρήνας συμπληρώνει από τις αρχικές γραμμές
- Σημεία κλήσης:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Τύπος: filter
- Ορίσματα: options, userId, context
- Πότε: Όταν η σύνδεση με όνομα χρήστη απαιτεί ο χρήστης να επιλέξει διεύθυνση αποστολής από πολλά συνδεδεμένα email· το `options` έχει μόνο id / διεύθυνση με μάσκα / is_primary και το `context` έχει is_ajax. Επιστρέψτε πίνακα για αντικατάσταση της λίστας υποψηφίων
- Σημεία κλήσης:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Τύπος: filter
- Ορίσματα: options, accounts, context
- Πότε: Όταν ένα email ταιριάζει σε πολλούς λογαριασμούς και εμφανίζονται οι υποψήφιοι «επιλέξτε λογαριασμό»· το `options` είναι τα id / username / display_name / avatar / as_primary που στέλνονται στο frontend, το `accounts` είναι οι αρχικοί υποψήφιοι (χωρίς hashes) και το `context` έχει identifier / is_ajax. Επιστρέψτε πίνακα για αντικατάσταση της λίστας υποψηφίων
- Σημεία κλήσης:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Τύπος: run
- Ορίσματα: message, userId, context
- Πότε: η ενοποιημένη έξοδος αποτυχίας σύνδεσης (αφού γραφτεί η εγγραφή στο ημερολόγιο δραστηριότητας)· το `context` φέρει method, identifier, ip, is_ajax και επίσης decision όταν ένας έλεγχος κινδύνου απορρίπτει την προσπάθεια
- Σημεία κλήσης:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Τύπος: filter
- Ορίσματα: screen, context
- Πότε: σημεία εισόδου σύνδεσης βάσει διαπιστευτηρίων πριν από την επαλήθευση των διαπιστευτηρίων / τη δημιουργία της συνεδρίας (κωδικός πρόσβασης, κωδικός ηλεκτρονικού ταχυδρομείου, σύνδεση τρίτου μέρους). Το `screen` είναι `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, το `context` έχει method, identifier, accounts (μόνο id / username / email), ip, user_agent, is_ajax. Το `challenge` κάνει την επόμενη προσπάθεια να απαιτεί CAPTCHA εικόνας· τα plugins δεν βλέπουν ποτέ τον κωδικό πρόσβασης και δεν μπορούν να περάσουν τον χρήστη χωρίς επαλήθευση
- Σημεία κλήσης:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Τύπος: filter
- Ορίσματα: html
- Πότε: κάτω από την κεφαλίδα της σελίδας σύνδεσης / εγγραφής· η τιμή επιστροφής εξάγεται ως έχει και ισχύει και στις δύο διαδρομές απόδοσης, PHP και Vue
- Σημεία κλήσης:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Τύπος: run
- Ορίσματα: page, context
- Πότε: πριν από την απόδοση της σελίδας σύνδεσης / εγγραφής / προσωρινού κλειδιού· το `page` είναι `login` / `register` / `fast-pass`, τα plugins μπορούν σε αυτό το βήμα να ορίσουν cookies συσκευής ή να προρυθμίσουν την κατάσταση πρόκλησης
- Σημεία κλήσης:
  - `controllers/AuthController.php` (run, 3 σημεία)

### auth.register.pre

- Τύπος: filter
- Ορίσματα: screen, context
- Πότε: πριν από την εγγραφή στη βάση δεδομένων της βασικής σελίδας εγγραφής και της δημιουργίας λογαριασμού τρίτου μέρους· το `screen` έχει την ίδια μορφή με το `auth.login.pre`, το `context` έχει username, email, ip, user_agent, data
- Σημεία κλήσης:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Τύπος: run
- Ορίσματα: userId, oldAvatar, newAvatar
- Πότε: αφού αλλάξει το avatar και γραφτεί στη βάση δεδομένων· κανένα από τα δύο ονόματα αρχείων δεν φέρει το πρόθεμα `/assets/avatars/`
- Σημεία κλήσης:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Τύπος: filter
- Ορίσματα: screen, context
- Πότε: Πριν η διαγραφή λογαριασμού γράψει το log δραστηριότητας και διαγράψει δεδομένα (διαγραφή από τον πίνακα διαχείρισης, sudo `user delete`, αυτοδιαγραφή μη ενεργοποιημένων λογαριασμών περνούν όλα από εδώ)· το `screen` έχει την ίδια μορφή με το hook ασφαλείας κωδικού / επαναφοράς (allow / block / degraded· σε block το message είναι η αιτία αποτυχίας) και το `context` έχει user_id, username, email, actor_id, actor_username, source (admin / self). Το block σταματά τη διαγραφή
- Σημεία κλήσης:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Τύπος: run
- Ορίσματα: userId, username, email
- Πότε: πριν από τη διαγραφή ενός μη επαληθευμένου λογαριασμού από τη βάση δεδομένων· λαμβάνει το στιγμιότυπο που λήφθηκε πριν από τη διαγραφή
- Σημεία κλήσης:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Τύπος: run
- Ορίσματα: userId, oldEmail, newEmail
- Πότε: μετά την επιτυχή αλλαγή του κύριου email
- Σημεία κλήσης:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Τύπος: run
- Ορίσματα: userId, username
- Πότε: μετά τη δημιουργία της συνεδρίας
- Σημεία κλήσης:
  - `controllers/AuthController.php` (run)

### user.logout

- Τύπος: run
- Ορίσματα: userId, username
- Πότε: πριν από τη διαγραφή της συνεδρίας
- Σημεία κλήσης:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Τύπος: filter
- Ορίσματα: screen, context
- Πότε: πριν από την εγγραφή του νέου hash κωδικού πρόσβασης (αλλαγή από τη σελίδα ρυθμίσεων, αλλαγή στη ροή ανάκτησης, επαναφορά με κωδικό email, επαναφορά από διαχειριστή). Το `screen` είναι `decision` (`allow` / `block` / `degraded`) / `message` / `payload`· το `context` έχει user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (ο νέος κωδικός πρόσβασης σε απλό κείμενο), ip, user_agent, συν admin_id / admin_username σε επαναφορά από διαχειριστή. Το block διακόπτει την εγγραφή και επιστρέφει απόκριση αποτυχίας
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 σημεία)

### user.password.changed

- Τύπος: run
- Ορίσματα: userId, source
- Πότε: μετά την εγγραφή του νέου hash κωδικού πρόσβασης· το `source` είναι `settings` (αλλαγή από τη σελίδα ρυθμίσεων) / `recovery` (ροή ανάκτησης) / `email_code` (επαναφορά με κωδικό email)
- Σημεία κλήσης:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 σημεία)

### user.profile.changed

- Τύπος: run
- Ορίσματα: userId, profile, before
- Πότε: μετά την αποθήκευση του προφίλ (εμφανιζόμενο όνομα / βιογραφικό)· το `profile` είναι η νέα τιμή, το `before` η παλιά
- Σημεία κλήσης:
  - `controllers/DashboardController.php` (run)

### user.registered

- Τύπος: run
- Ορίσματα: userId, username, email (μπορεί να είναι null)
- Πότε: μετά την επιτυχή εγγραφή και τον συγχρονισμό της εγγραφής email
- Σημεία κλήσης:
  - `controllers/AuthController.php` (run, 2 σημεία)
  - `controllers/IdentityController.php` (run)
