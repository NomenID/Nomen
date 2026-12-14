# Πίνακας δεδομένων: κλειδιά Bot

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· δημιουργήστε την ξανά μετά από αλλαγές στον κώδικα· οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγή: `database/schema.sql` και `docs-internal/docmeta/tables.json`

## Κλειδιά Bot

### bot_keys

Ο κύριος πίνακας του BotKey. Αποθηκεύει μόνο τον κατακερματισμό SHA-256 του αρχικού κλειδιού· η πλατφόρμα, τα scopes, η λίστα επιτρεπόμενων πόρων και η ημερομηνία λήξης βρίσκονται όλα εδώ. Ένα μόνο κλειδί μπορεί να καλύπτει πολλές πλατφόρμες ταυτόχρονα.

| Πεδίο | Τύπος | Μπορεί να είναι κενό | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `key_uid` | CHAR(26) | Όχι | — | Δημόσιο αναγνωριστικό (ULID 26 χαρακτήρων), που χρησιμοποιείται σε διευθύνσεις και αρχεία καταγραφής· δεν εκθέτει τον κατακερματισμό |
| `token_hash` | VARCHAR(128) | Όχι | — | Κατακερματισμός SHA-256 του αρχικού κλειδιού· το απλό κείμενο επιστρέφεται μόνο μία φορά, κατά τη δημιουργία |
| `token_prefix` | VARCHAR(16) | Όχι | — | Πρόθεμα κλειδιού, που χρησιμοποιείται στις σελίδες για να αναγνωρίζεται ποιο κλειδί είναι· δεν συμμετέχει στην επικύρωση |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `name` | VARCHAR(80) | Όχι | — | — |
| `audience` | VARCHAR(32) | Όχι | — | Κύρια πλατφόρμα (η πρώτη όταν υπάρχουν πολλές)· η πλήρης λίστα στα κλειδιά των scopes |
| `scopes` | TEXT | Όχι | — | Αντιστοίχιση JSON πλατφόρμας → λίστα scopes, π.χ. `{"local":["site.apps.read","own"]}`· τα παλιά δεδομένα είναι πίνακας scopes, που μετατρέπεται βάσει audience κατά την ανάγνωση |
| `resources` | TEXT | Ναι | NULL | Λίστα επιτρεπόμενων πόρων ομαδοποιημένη κατά πλατφόρμα (JSON, π.χ. `{"space":{"sites":["my-site"]}}`)· τα παλιά δεδομένα είναι `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Όχι | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Ναι | NULL | Ποια εφαρμογή OAuth το εξέδωσε· αν δεν είναι κενό, αυτό το κλειδί μπορεί να παραμείνει μόνο σε εκείνη την πλατφόρμα |
| `expires_at` | DATETIME | Όχι | — | Χρόνος |
| `last_used_at` | DATETIME | Ναι | NULL | Χρόνος |
| `last_ip` | VARCHAR(45) | Ναι | NULL | — |
| `revoked_at` | DATETIME | Ναι | NULL | Χρόνος |
| `revoked_reason` | VARCHAR(16) | Ναι | NULL | `manual` = ανάκληση με το χέρι, `expired` = αυτόματη ανάκληση κατά τη λήξη |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |
| `updated_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος τελευταίας τροποποίησης |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_bot_keys_uid` (key_uid)· μοναδικό `uk_bot_keys_hash` (token_hash)· κανονικό `idx_bot_keys_user` (user_id)· κανονικό `idx_bot_keys_expires` (expires_at)

### bot_approvals

Γεγονότα έγκρισης BotKey αυτού του ιστότοπου. Το payload και ο κατακερματισμός καθορίζονται κατά τη δημιουργία· μετά την έγκριση εκτελείται ακριβώς αυτή η εκδοχή.

| Πεδίο | Τύπος | Μπορεί να είναι κενό | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | INT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `approval_uid` | CHAR(26) | Όχι | — | — |
| `key_id` | INT | Όχι | — | — |
| `key_uid` | CHAR(26) | Όχι | — | — |
| `user_id` | INT | Όχι | — | Λογαριασμός κατόχου (`users.id`) |
| `audience` | VARCHAR(32) | Όχι | — | — |
| `scope` | VARCHAR(96) | Όχι | — | — |
| `action` | VARCHAR(64) | Όχι | — | — |
| `summary` | TEXT | Όχι | — | — |
| `payload` | TEXT | Όχι | — | — |
| `payload_hash` | CHAR(64) | Όχι | — | Κατακερματισμός SHA-256 της ενέργειας συν το περιεχόμενο εισόδου· τόσο η έγκριση όσο και η εκτέλεση βασίζονται σε αυτό |
| `status` | VARCHAR(16) | Όχι | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Ναι | NULL | — |
| `user_agent` | VARCHAR(255) | Ναι | NULL | UA πελάτη |
| `expires_at` | DATETIME | Όχι | — | Χρόνος |
| `decided_at` | DATETIME | Ναι | NULL | Χρόνος |
| `decided_ip` | VARCHAR(45) | Ναι | NULL | — |
| `executed_at` | DATETIME | Ναι | NULL | Χρόνος |
| `result` | MEDIUMTEXT | Ναι | NULL | — |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· μοναδικό `uk_bot_approvals_uid` (approval_uid)· κανονικό `idx_bot_approvals_key` (key_id)· κανονικό `idx_bot_approvals_user_status` (user_id, status)· κανονικό `idx_bot_approvals_hash` (payload_hash)· κανονικό `idx_bot_approvals_expires` (expires_at)

### bot_events

Ελαφρύ αρχείο καταγραφής γεγονότων του BotKey. Καταγράφει κλήσεις κλειδιών, εγκρίσεις, αποτελέσματα εκτέλεσης και IP προέλευσης· το αρχικό κλειδί δεν αποθηκεύεται ποτέ στη βάση δεδομένων.

| Πεδίο | Τύπος | Μπορεί να είναι κενό | Προεπιλογή | Περιγραφή |
|---|---|---|---|---|
| `id` | BIGINT | Όχι | — | Αυτο-αυξανόμενο πρωτεύον κλειδί |
| `key_id` | INT | Ναι | NULL | — |
| `key_uid` | CHAR(26) | Ναι | NULL | — |
| `user_id` | INT | Ναι | NULL | Λογαριασμός κατόχου (`users.id`) |
| `audience` | VARCHAR(32) | Όχι | '' | — |
| `scope` | VARCHAR(96) | Όχι | '' | — |
| `action` | VARCHAR(64) | Όχι | '' | — |
| `status` | VARCHAR(16) | Όχι | '' | Δείκτης κατάστασης |
| `detail` | TEXT | Ναι | NULL | — |
| `ip` | VARCHAR(45) | Ναι | NULL | — |
| `user_agent` | VARCHAR(255) | Ναι | NULL | UA πελάτη |
| `created_at` | DATETIME | Όχι | CURRENT_TIMESTAMP | Χρόνος δημιουργίας |

Ευρετήρια: πρωτεύον κλειδί `PRIMARY` (id)· κανονικό `idx_bot_events_user` (user_id)· κανονικό `idx_bot_events_key` (key_id)· κανονικό `idx_bot_events_created` (created_at)
