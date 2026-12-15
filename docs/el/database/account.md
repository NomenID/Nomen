# Πίνακες βάσης δεδομένων: λογαριασμοί και ταυτότητα

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγές στον κώδικα — οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγή: `database/schema.sql` και `docs-internal/docmeta/tables.json`

## Λογαριασμοί και ταυτότητα

### users

Κύριος πίνακας λογαριασμών. Μία γραμμή ανά λογαριασμό· το hash κωδικού, η κατάσταση, ο ρόλος και ο διακόπτης TOTP βρίσκονται όλα εδώ.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `unid` | CHAR(26) | Όχι | — | Δημόσιο αναγνωριστικό (ULID 26 χαρακτήρων· μόνο αυτό εμφανίζεται στη διεπαφή) |
| `oauth_id` | VARCHAR(100) | Ναι | NULL | Εξωτερικό ID από παλιά σύνδεση τρίτου μέρους· οι μεταγενέστερες ενσωματώσεις περνούν από το `user_identities` |
| `username` | VARCHAR(32) | Όχι | — | Όνομα σύνδεσης, μοναδικό· η διεπαφή προτιμά να εμφανίζει το `display_name` |
| `email` | VARCHAR(255) | Ναι | NULL | Κύριο email (παλιά στήλη· τα πραγματικά δεδομένα πολλαπλών email βρίσκονται στο `user_emails`) |
| `country` | CHAR(2) | Ναι | NULL | Κωδικός χώρας / περιοχής· συλλέγεται μόνο όταν είναι ενεργοποιημένη η προαιρετική λειτουργία `country` |
| `birth_date` | DATE | Ναι | NULL | Ημερομηνία γέννησης· συμμετέχει στον έλεγχο ηλικίας συναίνεσης |
| `gender` | VARCHAR(30) | Ναι | NULL | Φύλο· οι επιτρεπόμενες τιμές ορίζονται στο `config/genders.php` |
| `locale` | VARCHAR(16) | Ναι | NULL | Προτίμηση γλώσσας του λογαριασμού· υπερισχύει της γλώσσας του προγράμματος περιήγησης |
| `skin` | VARCHAR(32) | Ναι | NULL | Skin που επέλεξε ο λογαριασμός· οι μη συνδεδεμένες συσκευές χρησιμοποιούν το προεπιλεγμένο skin του ιστοτόπου |
| `timezone` | VARCHAR(64) | Ναι | NULL | Προσωπική ζώνη ώρας (όνομα IANA)· όταν είναι κενή, ακολουθεί τη ζώνη ώρας του ιστοτόπου από το `config/time.php` |
| `dashboard_order` | TEXT | Ναι | — | — |
| `admin_columns` | TEXT | Ναι | — | Προτίμηση στηλών για τη λίστα χρηστών στο πίνακα διαχείρισης (πίνακας JSON)· διαβάζεται μόνο στην περιοχή διαχείρισης, δεν επηρεάζει το frontend |
| `password_hash` | VARCHAR(255) | Όχι | '' | Hash κωδικού (με το pepper από το `config/app.php`) |
| `display_name` | VARCHAR(64) | Ναι | NULL | Όνομα εμφάνισης· όταν είναι κενό, η διεπαφή επιστρέφει στο όνομα χρήστη |
| `avatar` | VARCHAR(512) | Ναι | NULL | Διεύθυνση avatar· τα ανεβασμένα αποθηκεύονται στο `public/assets/avatars/` |
| `bio` | TEXT | Ναι | — | Προφίλ βιογραφικού |
| `email_verified` | TINYINT(1) | Όχι | 0 | Αν το κύριο email είναι επαληθευμένο· οι μη επαληθευμένοι λογαριασμοί σταματούν στο `/activate` |
| `email_send_disabled` | TINYINT(1) | Όχι | 0 | — |
| `email_verify_token` | VARCHAR(64) | Ναι | NULL | Κουπόνι ενεργοποίησης εγγραφής (μίας χρήσης) |
| `email_verify_token_expires_at` | DATETIME | Ναι | NULL | Χρόνος λήξης του κουπονιού ενεργοποίησης |
| `email_verify_last_sent_at` | DATETIME | Ναι | NULL | Τελευταία φορά που ξαναστάλθηκε το email ενεργοποίησης· χρησιμοποιείται για περιορισμό συχνότητας |
| `pending_email` | VARCHAR(255) | Ναι | NULL | Η νέα διεύθυνση που κρατιέται κατά την αλλαγή email· γράφεται στο `user_emails` μόνο μετά την επαλήθευση |
| `pending_email_token` | VARCHAR(64) | Ναι | NULL | Κουπόνι επιβεβαίωσης αλλαγής email |
| `pending_email_token_expires_at` | DATETIME | Ναι | NULL | Χρόνος λήξης του κουπονιού αλλαγής email |
| `status` | TINYINT(1) | Όχι | 1 | 1 ενεργό, 0 απενεργοποιημένο· οι απενεργοποιημένοι λογαριασμοί απορρίπτονται πάντα στη σύνδεση |
| `role` | ENUM('USER','ADMIN') | Όχι | user | `user` ή `admin` |
| `created_by` | INT | Ναι | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Όχι | new_device | Πολιτική ελέγχου δύο βημάτων: το `every_login` το απαιτεί σε κάθε σύνδεση, το `new_device` μόνο σε νέες συσκευές |
| `two_factor_disabled` | TINYINT(1) | Όχι | 0 | — |
| `last_login_at` | DATETIME | Ναι | NULL | Χρόνος τελευταίας σύνδεσης· γράφεται μόνο σε επιτυχημένη σύνδεση |
| `last_login_ip` | VARCHAR(45) | Ναι | NULL | Τελευταία IP σύνδεσης |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |
| `password_reset_code` | VARCHAR(6) | Ναι | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Ναι | NULL | Χρόνος |

Ευρετήρια: μοναδικό `uk_unid` (unid)· πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `username` (username)· μοναδικό `email` (email)· μοναδικό `uk_oauth_id` (oauth_id)· απλό `idx_email` (email)· απλό `idx_username` (username)· απλό `idx_email_verify_token` (email_verify_token)· απλό `idx_pending_email_token` (pending_email_token)· απλό `idx_created_by` (created_by)

### user_activity

Τελευταίος χρόνος δραστηριότητας και IP. Γράφεται από συνδεδεμένα αιτήματα στο διάστημα περιορισμού του `config/activity.php`· η λίστα online στο πίνακα διαχείρισης διαβάζει επίσης αυτόν τον πίνακα και δεν αλλάζει το `users.updated_at`.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `last_active_at` | DATETIME | Όχι | — | Χρόνος |
| `last_active_ip` | VARCHAR(45) | Ναι | NULL | IP στην τελευταία δραστηριότητα· εμφανίζεται μόνο στη σελίδα λεπτομερειών διαχείρισης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (user_id)· απλό `idx_last_active` (last_active_at)

### user_emails

Τα email ενός λογαριασμού. Ένας λογαριασμός μπορεί να έχει πολλά email, ένα από τα οποία είναι κύριο· η σύνδεση, οι ειδοποιήσεις και η ανάκτηση ελέγχουν όλα την κατάσταση επαλήθευσης εδώ.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `email` | VARCHAR(255) | Όχι | — | — |
| `is_primary` | TINYINT(1) | Όχι | 0 | — |
| `verified` | TINYINT(1) | Όχι | 0 | — |
| `verify_token` | VARCHAR(64) | Ναι | NULL | — |
| `verify_token_expires_at` | DATETIME | Ναι | NULL | Χρόνος |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `verified_at` | DATETIME | Ναι | NULL | Χρόνος |
| `secondary_email` | VARCHAR(255) | Ναι | — | — |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uniq_user_email` (user_id, email)· μοναδικό `uniq_secondary_email` (secondary_email)· απλό `idx_email` (email)

### pending_registrations

Εγγραφές που περιμένουν ενεργοποίηση. Κρατούνται εδώ μετά τη συμπλήρωση της φόρμας εγγραφής και πριν από το κλικ στον σύνδεσμο ενεργοποίησης· διαγράφονται μετά την ενεργοποίηση ή τη λήξη.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | BIGINT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `email` | VARCHAR(255) | Όχι | — | — |
| `username` | VARCHAR(32) | Όχι | — | — |
| `password_hash` | VARCHAR(255) | Όχι | — | Hash κωδικού (με το pepper από το `config/app.php`) |
| `country` | CHAR(2) | Ναι | NULL | — |
| `birth_date` | DATE | Ναι | NULL | — |
| `gender` | VARCHAR(30) | Ναι | NULL | — |
| `is_under_16` | TINYINT(1) | Όχι | 0 | — |
| `code_hash` | CHAR(128) | Όχι | — | — |
| `attempts` | TINYINT | Όχι | 0 | — |
| `last_sent_at` | DATETIME | Ναι | NULL | Χρόνος |
| `expires_at` | DATETIME | Όχι | — | Χρόνος |
| `ip_address` | VARCHAR(45) | Ναι | NULL | IP πελάτη |
| `user_agent` | VARCHAR(500) | Ναι | NULL | User agent πελάτη |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_email` (email)· απλό `idx_expires` (expires_at)

### user_devices

Συσκευές που έχουν συνδεθεί. Διακρίνονται από το `device_id`· καταγράφουν IP και UA, και ένα μη κενό `trusted_at` σημαίνει ότι ο διαχειριστής του ιστοτόπου ή ο χρήστης εμπιστεύτηκε αυτή τη συσκευή.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `device_id` | VARCHAR(64) | Όχι | — | — |
| `device_name` | VARCHAR(200) | Όχι | '' | — |
| `ip_address` | VARCHAR(45) | Όχι | '' | IP πελάτη |
| `user_agent` | TEXT | Ναι | — | User agent πελάτη |
| `first_seen_at` | TIMESTAMP | Ναι | CURRENT_TIMESTAMP | Χρόνος |
| `last_seen_at` | TIMESTAMP | Ναι | NULL | Χρόνος |
| `trusted_at` | TIMESTAMP | Ναι | NULL | Χρόνος |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_device` (user_id, device_id)

### user_biometrics

Διαπιστευτήρια WebAuthn / βιομετρικά. Το δημόσιο κλειδί αποθηκεύεται εδώ, το ιδιωτικό κλειδί μένει στη συσκευή του χρήστη, και η σύνδεση εκτελεί έναν έλεγχο υπογραφής.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | BIGINT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `credential_id` | TEXT | Όχι | — | — |
| `public_key` | TEXT | Όχι | — | — |
| `sign_count` | INT | Ναι | 0 | — |
| `transports` | TEXT | Ναι | — | — |
| `device_type` | VARCHAR(50) | Ναι | NULL | — |
| `revoked` | TINYINT | Ναι | 0 | — |
| `created_at` | DATETIME | Ναι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· απλό `idx_user_id` (user_id)

### user_totp_secrets

Κλειδιά και κατάσταση ενεργοποίησης του ελέγχου δύο βημάτων (TOTP). Τα κλειδιά βρίσκονται σε ξεχωριστό πίνακα· η διαγραφή μιας γραμμής ισοδυναμεί με απενεργοποίηση του ελέγχου δύο βημάτων του λογαριασμού.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `secret` | VARCHAR(64) | Όχι | — | — |
| `verified` | TINYINT(1) | Όχι | 0 | — |
| `created_at` | TIMESTAMP | Ναι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `updated_at` | TIMESTAMP | Ναι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_user` (user_id)

### user_recovery_codes

Εφεδρικοί κωδικοί ανάκτησης. Κάθε κωδικός χρησιμοποιείται μία φορά· μετά τη χρήση σημειώνεται ο χρόνος, και όταν εξαντληθούν όλοι πρέπει να δημιουργηθούν νέοι.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `code_hash` | VARCHAR(255) | Όχι | — | — |
| `batch_id` | VARCHAR(32) | Όχι | — | — |
| `used_at` | TIMESTAMP | Ναι | NULL | Χρόνος |
| `created_at` | TIMESTAMP | Ναι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· απλό `idx_user` (user_id)· απλό `idx_user_used` (user_id, used_at)· απλό `idx_batch` (batch_id)

### user_temp_keys

Προσωρινά κλειδιά. Διαπιστευτήρια μίας χρήσης που εκδίδονται για περιπτώσεις όπου η πληκτρολόγηση κωδικού είναι άβολη· λήγουν και παύουν να ισχύουν.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `key_hash` | VARCHAR(255) | Όχι | — | — |
| `label` | VARCHAR(50) | Ναι | NULL | — |
| `expires_at` | DATETIME | Όχι | — | Χρόνος |
| `last_used_at` | DATETIME | Ναι | NULL | Χρόνος |
| `created_at` | DATETIME | Ναι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· απλό `idx_user_temp_keys_user` (user_id)· απλό `idx_user_temp_keys_expires` (expires_at)

### user_groups

Συμμετοχή χρηστών σε ομάδες δικαιωμάτων. Ένας χρήστης μπορεί να είναι ταυτόχρονα σε πολλές ομάδες και οι ικανότητες ενώνονται· οι σιωπηρές ομάδες (`*` / `user`) δεν γράφονται εδώ.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `user_id` | INT | Όχι | — | ID λογαριασμού, αντιστοιχεί στο `users.id` |
| `grp` | VARCHAR(64) | Όχι | — | Όνομα ομάδας. Οι ομάδες και οι προεπιλεγμένες παραχωρήσεις τους ορίζονται στο `config/permissions.php` |
| `granted_by` | INT | Όχι | 0 | ID του λογαριασμού που έκανε την παραχώρηση· 0 σημαίνει ότι το έγραψε ο εγκαταστάτης ή η γραμμή εντολών |
| `granted_at` | TIMESTAMP | Όχι | CURRENT_TIMESTAMP | Χρόνος παραχώρησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (user_id, grp)· απλό `idx_user_groups_grp` (grp)

### group_rules

Κανόνες παράκαμψης που γράφονται στη σελίδα «Δικαιώματα» του πίνακα διαχείρισης· υπερισχύουν των προεπιλεγμένων τιμών του `config/permissions.php`, και η διαγραφή μιας γραμμής επιστρέφει στη διαμόρφωση.

> `allowed` = 0 είναι ρητή άρνηση και υπερισχύει της έγκρισης οποιασδήποτε άλλης ομάδας.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Όχι | — | Όνομα ομάδας |
| `ability` | VARCHAR(128) | Όχι | — | Όνομα ικανότητας, π.χ. `users.manage`· υποστηρίζονται επίσης τα μπαλαντέρ `*` και `users.*` |
| `allowed` | TINYINT | Όχι | 1 | 1 έγκριση, 0 άρνηση |
| `updated_at` | TIMESTAMP | Όχι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (grp, ability)

### permission_groups

Προσαρμοσμένες ομάδες δικαιωμάτων που δημιουργήθηκαν στη σελίδα «Δικαιώματα» του πίνακα διαχείρισης· οι ενσωματωμένες ομάδες ορίζονται ακόμη στο `config/permissions.php`.

> Η ιδιότητα μέλους βρίσκεται στο `user_groups` και οι κανόνες δυνατοτήτων στο `group_rules`· μόνο κενές ομάδες διαγράφονται.

| Στήλη | Τύπος | Επιτρέπει NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Όχι | — | Όνομα ομάδας, μοναδικό· πεζά λατινικά γράμματα, ψηφία και παύλες |
| `label` | VARCHAR(191) | Όχι | — | Το όνομα ομάδας που εμφανίζεται στον πίνακα διαχείρισης |
| `created_by` | INT | Όχι | 0 | id λογαριασμού δημιουργού |
| `created_at` | TIMESTAMP | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (name)
