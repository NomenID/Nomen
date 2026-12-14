# Πίνακες δεδομένων: OAuth και ανοικτή πλατφόρμα

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· μετά από αλλαγές στον κώδικα, απλώς αναδημιουργήστε την· οι χειροκίνητες τροποποιήσεις θα αντικατασταθούν.
>
> Πηγή: `database/schema.sql` και `docs-internal/docmeta/tables.json`

## OAuth και ανοικτή πλατφόρμα

### oauth_clients

Εφαρμογές OAuth. Το `client_id` / `client_secret`, η λευκή λίστα των URL ανακατεύθυνσης, τα επιτρεπόμενα scope και ο ιδιοκτήτης προγραμματιστής βρίσκονται όλα σε αυτόν τον πίνακα.

| Πεδίο | Τύπος | Nullable | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Πρωτεύον κλειδί αυτόματης αύξησης |
| `client_id` | VARCHAR(64) | Όχι | — | Δημόσιο αναγνωριστικό εφαρμογής που εμφανίζεται στον σύνδεσμο εξουσιοδότησης |
| `client_secret` | VARCHAR(128) | Όχι | — | Μυστικό κλειδί εφαρμογής· αποθηκεύεται μόνο ως κατακερματισμός (hash)· εμφανίζεται μία φορά στον διαχειριστή του ιστότοπου κατά τη δημιουργία |
| `client_type` | VARCHAR(20) | Όχι | confidential | — |
| `pkce_required` | TINYINT(1) | Όχι | 0 | — |
| `name` | VARCHAR(128) | Όχι | — | — |
| `icon` | VARCHAR(255) | Ναι | NULL | — |
| `description` | TEXT | Ναι | — | — |
| `homepage_url` | VARCHAR(512) | Ναι | NULL | — |
| `logo_url` | VARCHAR(512) | Ναι | NULL | — |
| `redirect_uris` | TEXT | Όχι | — | Λευκή λίστα διευθύνσεων ανακατεύθυνσης· πολλές χωρίζονται με αλλαγές γραμμής και πρέπει να συμφωνούν byte προς byte |
| `scopes` | VARCHAR(512) | Όχι | openid profile email | — |
| `owner_id` | INT | Ναι | NULL | — |
| `developer_id` | INT | Ναι | NULL | Ιδιοκτήτης προγραμματιστής (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Ναι | NULL | Από ποιο BotKey δημιουργήθηκε (αποθηκεύεται στο `bot_keys.key_uid`)· το «περιεχόμενο που δημιουργήθηκε από αυτό το BotKey» αποδίδεται βάσει αυτού |
| `status` | TINYINT(1) | Όχι | 1 | Δείκτης κατάστασης |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `client_id` (client_id)· κανονικό `idx_client_id` (client_id)· κανονικό `owner_id` (owner_id)· κανονικό `idx_developer_id` (developer_id)

### oauth_authorization_codes

Κωδικοί εξουσιοδότησης μίας χρήσης. Ισχύουν για 10 λεπτά· ακυρώνονται αμέσως όταν ανταλλάσσονται με token· κάθε κωδικός μπορεί να χρησιμοποιηθεί μόνο μία φορά.

| Πεδίο | Τύπος | Nullable | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Πρωτεύον κλειδί αυτόματης αύξησης |
| `code` | VARCHAR(128) | Όχι | — | — |
| `client_id` | VARCHAR(64) | Όχι | — | Εφαρμογή στην οποία ανήκει (`oauth_clients.client_id`) |
| `user_id` | INT | Όχι | — | Λογαριασμός στον οποίο ανήκει (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Όχι | — | — |
| `scopes` | VARCHAR(512) | Όχι | — | — |
| `code_challenge` | VARCHAR(256) | Ναι | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Ναι | NULL | — |
| `nonce` | VARCHAR(255) | Ναι | NULL | — |
| `expires_at` | DATETIME | Όχι | — | Ώρα |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `code` (code)· κανονικό `idx_code` (code)· κανονικό `idx_expires` (expires_at)· κανονικό `client_id` (client_id)· κανονικό `user_id` (user_id)

### oauth_access_tokens

Διακριτικά πρόσβασης που έχουν εκδοθεί. Ο πίνακας περιέχει μόνο τον κατακερματισμό· το καθαρό κείμενο επιστρέφεται στην εφαρμογή μόνο μία φορά, κατά την έκδοση.

| Πεδίο | Τύπος | Nullable | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Πρωτεύον κλειδί αυτόματης αύξησης |
| `token_hash` | VARCHAR(128) | Όχι | — | — |
| `client_id` | VARCHAR(64) | Όχι | — | Εφαρμογή στην οποία ανήκει (`oauth_clients.client_id`) |
| `user_id` | INT | Όχι | — | Λογαριασμός στον οποίο ανήκει (`users.id`) |
| `scopes` | VARCHAR(512) | Όχι | — | — |
| `expires_at` | DATETIME | Όχι | — | Ώρα |
| `revoked` | TINYINT(1) | Όχι | 0 | — |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `token_hash` (token_hash)· κανονικό `idx_token_hash` (token_hash)· κανονικό `idx_expires` (expires_at)· κανονικό `client_id` (client_id)· κανονικό `user_id` (user_id)

### oauth_refresh_tokens

Διακριτικά ανανέωσης. Αποθηκεύονται επίσης μόνο ως κατακερματισμός· μετά από μία ανανέωση, το παλιό ακυρώνεται αμέσως και εκδίδεται νέο.

| Πεδίο | Τύπος | Nullable | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Πρωτεύον κλειδί αυτόματης αύξησης |
| `token_hash` | VARCHAR(128) | Όχι | — | — |
| `access_token_id` | INT | Όχι | — | — |
| `client_id` | VARCHAR(64) | Όχι | — | Εφαρμογή στην οποία ανήκει (`oauth_clients.client_id`) |
| `user_id` | INT | Όχι | — | Λογαριασμός στον οποίο ανήκει (`users.id`) |
| `scopes` | VARCHAR(512) | Όχι | — | — |
| `expires_at` | DATETIME | Όχι | — | Ώρα |
| `revoked` | TINYINT(1) | Όχι | 0 | — |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `token_hash` (token_hash)· κανονικό `idx_token_hash` (token_hash)· κανονικό `access_token_id` (access_token_id)· κανονικό `client_id` (client_id)· κανονικό `user_id` (user_id)

### developers

Προφίλ προγραμματιστή εφαρμογών. Στην ανοικτή πλατφόρμα, ένας προγραμματιστής μπορεί να έχει πολλές εφαρμογές· η εφαρμογή παραπέμπει πίσω σε αυτόν μέσω του `developer_id`.

| Πεδίο | Τύπος | Nullable | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Πρωτεύον κλειδί αυτόματης αύξησης |
| `user_id` | INT | Όχι | — | Λογαριασμός στον οποίο ανήκει (`users.id`) |
| `name` | VARCHAR(128) | Όχι | — | — |
| `icon` | VARCHAR(255) | Ναι | NULL | — |
| `api_token_hash` | VARCHAR(128) | Ναι | NULL | — |
| `status` | TINYINT(1) | Όχι | 1 | Δείκτης κατάστασης |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_user` (user_id)

### user_authorizations

Εγγραφές εξουσιοδότησης των χρηστών σε εφαρμογές. Χρησιμοποιούνται για να καθορίζεται ότι αν έχει ήδη δοθεί εξουσιοδότηση δεν χρειάζεται νέα επιβεβαίωση, καθώς και για να μπορεί ο χρήστης να ανακαλεί την εξουσιοδότηση από τη σελίδα ρυθμίσεων.

| Πεδίο | Τύπος | Nullable | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Πρωτεύον κλειδί αυτόματης αύξησης |
| `user_id` | INT | Όχι | — | Λογαριασμός στον οποίο ανήκει (`users.id`) |
| `client_id` | VARCHAR(64) | Όχι | — | Εφαρμογή στην οποία ανήκει (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Όχι | — | — |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Ώρα τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_user_client` (user_id, client_id)· κανονικό `client_id` (client_id)

### user_app_subjects

Αντιστοίχιση του `sub` σε επίπεδο εφαρμογής. Το `sub` του OIDC δημιουργείται ανά εφαρμογή· το ίδιο άτομο λαμβάνει διαφορετικές τιμές σε διαφορετικές εφαρμογές.

| Πεδίο | Τύπος | Nullable | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Πρωτεύον κλειδί αυτόματης αύξησης |
| `user_id` | INT | Όχι | — | Λογαριασμός στον οποίο ανήκει (`users.id`) |
| `client_id` | VARCHAR(64) | Όχι | — | Εφαρμογή στην οποία ανήκει (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Όχι | — | Το αναγνωριστικό χρήστη που βλέπει αυτή η εφαρμογή· καθολικά μοναδικό και αμετάβλητο όταν μετονομάζεται ο λογαριασμός |
| `created_at` | TIMESTAMP | Ναι | CURRENT_TIMESTAMP | Ώρα δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uq_user_client` (user_id, client_id)· μοναδικό `uq_subject` (subject_id)· κανονικό `client_id` (client_id)
