# Πίνακας δεδομένων: Σύνδεση τρίτων

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγές στον κώδικα· οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγές: `database/schema.sql` και `docs-internal/docmeta/tables.json`

## Σύνδεση τρίτων

### identity_providers

Ρυθμίσεις των παρόχων σύνδεσης τρίτων. Οι GitHub / Google / Microsoft / CaelLabID είναι προεπιλεγμένοι, αλλά μπορείτε να προσθέσετε και δικό σας πάροχο OAuth2.

| Πεδίο | Τύπος | Επιτρέπεται NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `slug` | VARCHAR(32) | Όχι | — | — |
| `name` | VARCHAR(64) | Όχι | — | — |
| `logo` | VARCHAR(255) | Όχι | '' | — |
| `type` | VARCHAR(16) | Όχι | oauth2 | — |
| `client_id` | VARCHAR(255) | Όχι | '' | Η εφαρμογή στην οποία ανήκει (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Όχι | '' | — |
| `authorize_url` | VARCHAR(500) | Όχι | '' | — |
| `token_url` | VARCHAR(500) | Όχι | '' | — |
| `userinfo_url` | VARCHAR(500) | Όχι | '' | — |
| `emails_url` | VARCHAR(500) | Όχι | '' | — |
| `scopes` | VARCHAR(500) | Όχι | '' | — |
| `subject_field` | VARCHAR(64) | Όχι | sub | — |
| `email_field` | VARCHAR(64) | Όχι | email | — |
| `name_field` | VARCHAR(64) | Όχι | name | — |
| `avatar_field` | VARCHAR(64) | Όχι | picture | — |
| `email_verified_field` | VARCHAR(64) | Όχι | '' | — |
| `token_auth` | VARCHAR(8) | Όχι | post | — |
| `extra_authorize_params` | VARCHAR(500) | Όχι | '' | — |
| `enabled` | TINYINT(1) | Όχι | 1 | — |
| `sort_order` | INT | Όχι | 0 | — |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_identity_providers_slug` (slug)

### user_identities

Σχέση σύνδεσης μεταξύ χρήστη και ταυτότητας τρίτου μέρους. Ένας λογαριασμός μπορεί να συνδεθεί με πολλούς παρόχους· μόνο οι ταυτότητες με επιβεβαιωμένο email συγχωνεύονται αυτόματα με τον λογαριασμό του ίδιου email.

| Πεδίο | Τύπος | Επιτρέπεται NULL | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | BIGINT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `user_id` | INT | Όχι | — | Ο λογαριασμός στον οποίο ανήκει (`users.id`) |
| `provider_id` | INT | Όχι | — | — |
| `subject` | VARCHAR(191) | Όχι | — | — |
| `email` | VARCHAR(255) | Ναι | NULL | — |
| `display_name` | VARCHAR(191) | Ναι | NULL | — |
| `avatar_url` | VARCHAR(500) | Ναι | NULL | — |
| `raw` | MEDIUMTEXT | Ναι | — | — |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_user_identities_provider_subject` (provider_id, subject)· μοναδικό `uk_user_identities_user_provider` (user_id, provider_id)· κανονικό ευρετήριο `idx_user_identities_user` (user_id)
