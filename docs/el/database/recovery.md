# Πίνακες βάσης δεδομένων: ανάκτηση λογαριασμού και οικογένεια

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγή κώδικα — οι χειροκίνητες αλλαγές θα αντικατασταθούν.
>
> Πηγή: `database/schema.sql` και `docs-internal/docmeta/tables.json`

## Ανάκτηση λογαριασμού και οικογένεια

### account_recovery_requests

Δελτίο αίτησης ανάκτησης λογαριασμού. Τα στοιχεία που συμπλήρωσε ο χρήστης, τα αποδεικτικά που ανέβασε, το αποτέλεσμα της αξιολόγησης από τον διαχειριστή και το εφάπαξ διακριτικό ανάκτησης βρίσκονται όλα εδώ.

| Στήλη | Τύπος | Μπορεί να είναι κενό | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτόματο πρωτεύον κλειδί αύξησης |
| `unid` | CHAR(26) | Όχι | — | Δημόσιο αναγνωριστικό (ULID 26 χαρακτήρων· μόνο αυτό εμφανίζεται στη διεπαφή) |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `username` | VARCHAR(64) | Όχι | — | — |
| `account_email` | VARCHAR(255) | Ναι | NULL | — |
| `birth_date_input` | DATE | Ναι | NULL | — |
| `gender_input` | VARCHAR(32) | Ναι | NULL | — |
| `birth_date_match` | TINYINT(1) | Ναι | NULL | — |
| `gender_match` | TINYINT(1) | Ναι | NULL | — |
| `description` | TEXT | Ναι | — | — |
| `contact_email` | VARCHAR(255) | Όχι | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | Όχι | pending | Σημαία κατάστασης |
| `admin_note` | TEXT | Ναι | — | — |
| `skip_extra_methods` | TINYINT(1) | Όχι | 0 | — |
| `reviewed_by` | INT | Ναι | NULL | — |
| `reviewed_at` | DATETIME | Ναι | NULL | Χρόνος |
| `recovery_token_hash` | CHAR(128) | Ναι | NULL | — |
| `recovery_token_expires_at` | DATETIME | Ναι | NULL | Χρόνος |
| `recovery_token_used_at` | DATETIME | Ναι | NULL | Χρόνος |
| `completed_at` | DATETIME | Ναι | NULL | Χρόνος |
| `admin_email_notify_at` | DATETIME | Ναι | NULL | Χρόνος |
| `ip_address` | VARCHAR(45) | Ναι | NULL | IP πελάτη |
| `user_agent` | VARCHAR(500) | Ναι | NULL | User agent πελάτη |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |

Ευρετήρια: μοναδικό `uk_unid` (unid); πρωτεύον κλειδί `PRIMARY` (id); κοινό `idx_user` (user_id); κοινό `idx_status_created` (status, created_at); κοινό `idx_token` (recovery_token_hash)

### family_groups

Οικογενειακές ομάδες. Χρησιμοποιούνται μόνο όταν είναι ενεργοποιημένη η προαιρετική λειτουργία `guardians`· ένας λογαριασμός ανηλίκου ανήκει σε μία οικογενειακή ομάδα.

| Στήλη | Τύπος | Μπορεί να είναι κενό | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτόματο πρωτεύον κλειδί αύξησης |
| `unid` | CHAR(26) | Όχι | — | Δημόσιο αναγνωριστικό (ULID 26 χαρακτήρων· μόνο αυτό εμφανίζεται στη διεπαφή) |
| `status` | VARCHAR(16) | Όχι | unclaimed | Σημαία κατάστασης |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `claimed_at` | DATETIME | Ναι | NULL | Χρόνος |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |

Ευρετήρια: μοναδικό `uk_unid` (unid); πρωτεύον κλειδί `PRIMARY` (id)

### family_members

Μέλη οικογένειας και σχέσεις κηδεμονίας. Καταγράφει ποιος είναι κηδεμόνας ποιου, αν η πρόσκληση έγινε αποδεκτή και αν η σχέση έχει λυθεί.

| Στήλη | Τύπος | Μπορεί να είναι κενό | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτόματο πρωτεύον κλειδί αύξησης |
| `group_id` | INT | Όχι | — | — |
| `kind` | VARCHAR(8) | Όχι | — | — |
| `user_id` | INT | Ναι | NULL | Λογαριασμός κατόχου (`users.id`) |
| `email` | VARCHAR(255) | Ναι | NULL | — |
| `relationship` | VARCHAR(16) | Ναι | NULL | — |
| `status` | VARCHAR(16) | Όχι | — | Σημαία κατάστασης |
| `consent_at` | DATETIME | Ναι | NULL | Χρόνος |
| `release_requested_at` | DATETIME | Ναι | NULL | Χρόνος |
| `independent_at` | DATETIME | Ναι | NULL | Χρόνος |
| `independent_reason` | VARCHAR(16) | Ναι | NULL | — |
| `left_at` | DATETIME | Ναι | NULL | Χρόνος |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id); κοινό `idx_group` (group_id); κοινό `idx_user_kind` (user_id, kind); κοινό `idx_guardian_email` (email)
