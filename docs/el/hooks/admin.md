# Hook: Διαχείριση

> Αυτή η σελίδα δημιουργείται από το `code-scripts/docgen.php`· αναδημιουργήστε την μετά από αλλαγές στον κώδικα — οι χειροκίνητες επεξεργασίες θα αντικατασταθούν.
>
> Πηγή: `docs-internal/docmeta/hooks.json` και τα σημεία κλήσης `Hooks::filter` / `Hooks::emit` στον κώδικα

## Hook αυτής της ομάδας

| Hook | Τύπος | Ορίσματα | Πότε |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | πριν επιστραφούν τα στοιχεία της εφαρμογής |
| `admin.apps.list` | filter | apps | πριν επιστραφεί η λίστα εφαρμογών |
| `admin.dashboard.cards` | filter | cards, stats | κάρτες στατιστικών πίνακα ελέγχου |
| `admin.dashboard.data` | filter | data, admin | πριν επιστραφούν τα πλήρη δεδομένα του πίνακα ελέγχου |
| `admin.dashboard.news` | filter | items, context | κάρτα ειδήσεων πίνακα ελέγχου |
| `admin.dashboard.online` | filter | online | συνδεδεμένοι χρήστες πίνακα ελέγχου |
| `admin.dashboard.recent_logs` | filter | rows | πρόσφατη δραστηριότητα πίνακα ελέγχου |
| `admin.dashboard.site` | filter | site | μπλοκ πληροφοριών ιστότοπου στον πίνακα ελέγχου |
| `admin.dashboard.stats` | filter | stats, context | αφού συγκεντρωθούν τα στατιστικά του πίνακα ελέγχου (το context.today είναι σήμερα 00:00 UTC στη ζώνη ώρας του ιστότοπου) |
| `admin.logs.rows` | filter | rows | πριν επιστραφεί η λίστα αρχείου καταγραφής δραστηριότητας |
| `admin.menu.items` | filter | items | αφού συγκεντρωθεί το μενού πλευρικής γραμμής διαχείρισης |
| `admin.mounts.list` | filter | mounts | πριν επιστραφεί η λίστα σημείων προσάρτησης |
| `admin.permissions.grid` | filter | grid | αφού συγκεντρωθούν τα δεδομένα μήτρας για τη σελίδα «Δικαιώματα» στη διαχείριση· ο πίνακας που επιστρέφεται χρησιμοποιείται άμεσα ως απόκριση API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | πριν αποδοθεί η σελίδα διαχείρισης προσθηκών |
| `admin.recovery.detail` | filter | payload, request, user | πριν επιστραφούν τα στοιχεία του αιτήματος ανάκτησης |
| `admin.settings.data` | filter | payload | δεδομένα σελίδας ρυθμίσεων ιστότοπου |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | αφού αποθηκευτούν οι ρυθμίσεις ιστότοπου |
| `admin.shell.props` | filter | props, adminId | αρχικά δεδομένα SPA διαχείρισης |
| `admin.site_health.tests` | filter | tests, context | λίστα ελέγχων υγείας ιστότοπου |
| `admin.user.created` | run | userId, adminId | αφού ένας διαχειριστής δημιουργήσει λογαριασμό απευθείας στην περιοχή διαχείρισης |
| `admin.user.detail` | filter | payload, userId, user, admin | πριν επιστραφούν τα στοιχεία χρήστη |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | αφού αλλάξουν οι ομάδες ενός χρήστη στην περιοχή διαχείρισης· το `groups` είναι η νέα λίστα ονομάτων ομάδων, το `oldGroups` ό,τι ήταν πριν |
| `admin.user.role_changed` | run | userId, role, adminId | αφού ένας διαχειριστής χορηγήσει ή ανακαλέσει τον ρόλο διαχειριστή |
| `admin.user.status_changed` | run | userId, status, adminId | αφού ένας διαχειριστής ενεργοποιήσει ή απενεργοποιήσει έναν λογαριασμό |
| `admin.users.data` | filter | data, admin | πριν επιστραφούν τα πλήρη δεδομένα της λίστας χρηστών |
| `admin.users.filters` | filter | filters, context | επιλογές φίλτρου λίστας χρηστών |
| `admin.users.query` | filter | query, admin | πριν από το ερώτημα λίστας χρηστών (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | πριν επιστραφεί η λίστα χρηστών |
| `admin.users.sorts` | filter | sorts, context | επιλογές ταξινόμησης λίστας χρηστών |

## Σημεία κλήσης

### admin.apps.detail

- Τύπος: filter
- Ορίσματα: app, clientId
- Πότε: πριν επιστραφούν τα στοιχεία της εφαρμογής
- Σημεία κλήσης:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Τύπος: filter
- Ορίσματα: apps
- Πότε: πριν επιστραφεί η λίστα εφαρμογών
- Σημεία κλήσης:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Τύπος: filter
- Ορίσματα: cards, stats
- Πότε: κάρτες στατιστικών πίνακα ελέγχου
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Τύπος: filter
- Ορίσματα: data, admin
- Πότε: πριν επιστραφούν τα πλήρη δεδομένα του πίνακα ελέγχου
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Τύπος: filter
- Ορίσματα: items, context
- Πότε: κάρτα ειδήσεων πίνακα ελέγχου
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Τύπος: filter
- Ορίσματα: online
- Πότε: συνδεδεμένοι χρήστες πίνακα ελέγχου
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Τύπος: filter
- Ορίσματα: rows
- Πότε: πρόσφατη δραστηριότητα πίνακα ελέγχου
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Τύπος: filter
- Ορίσματα: site
- Πότε: μπλοκ πληροφοριών ιστότοπου στον πίνακα ελέγχου
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Τύπος: filter
- Ορίσματα: stats, context
- Πότε: αφού συγκεντρωθούν τα στατιστικά του πίνακα ελέγχου (το context.today είναι σήμερα 00:00 UTC στη ζώνη ώρας του ιστότοπου)
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Τύπος: filter
- Ορίσματα: rows
- Πότε: πριν επιστραφεί η λίστα αρχείου καταγραφής δραστηριότητας
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Τύπος: filter
- Ορίσματα: items
- Πότε: αφού συγκεντρωθεί το μενού πλευρικής γραμμής διαχείρισης
- Σημεία κλήσης:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Τύπος: filter
- Ορίσματα: mounts
- Πότε: πριν επιστραφεί η λίστα σημείων προσάρτησης
- Σημεία κλήσης:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Τύπος: filter
- Ορίσματα: grid
- Πότε: αφού συγκεντρωθούν τα δεδομένα μήτρας για τη σελίδα «Δικαιώματα» στη διαχείριση· ο πίνακας που επιστρέφεται χρησιμοποιείται άμεσα ως απόκριση API
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Τύπος: filter
- Ορίσματα: html, slug, page, tab
- Πότε: πριν αποδοθεί η σελίδα διαχείρισης προσθηκών
- Σημεία κλήσης:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Τύπος: filter
- Ορίσματα: payload, request, user
- Πότε: πριν επιστραφούν τα στοιχεία του αιτήματος ανάκτησης
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Τύπος: filter
- Ορίσματα: payload
- Πότε: δεδομένα σελίδας ρυθμίσεων ιστότοπου
- Σημεία κλήσης:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Τύπος: run
- Ορίσματα: policy, backend, adminId, apiEnabled
- Πότε: αφού αποθηκευτούν οι ρυθμίσεις ιστότοπου
- Σημεία κλήσης:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Τύπος: filter
- Ορίσματα: props, adminId
- Πότε: αρχικά δεδομένα SPA διαχείρισης
- Σημεία κλήσης:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Τύπος: filter
- Ορίσματα: tests, context
- Πότε: λίστα ελέγχων υγείας ιστότοπου
- Σημεία κλήσης:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Τύπος: run
- Ορίσματα: userId, adminId
- Πότε: αφού ένας διαχειριστής δημιουργήσει λογαριασμό απευθείας στην περιοχή διαχείρισης
- Σημεία κλήσης:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Τύπος: filter
- Ορίσματα: payload, userId, user, admin
- Πότε: πριν επιστραφούν τα στοιχεία χρήστη
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Τύπος: run
- Ορίσματα: userId, groups, oldGroups, actorId
- Πότε: αφού αλλάξουν οι ομάδες ενός χρήστη στην περιοχή διαχείρισης· το `groups` είναι η νέα λίστα ονομάτων ομάδων, το `oldGroups` ό,τι ήταν πριν
- Σημεία κλήσης:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Τύπος: run
- Ορίσματα: userId, role, adminId
- Πότε: αφού ένας διαχειριστής χορηγήσει ή ανακαλέσει τον ρόλο διαχειριστή
- Σημεία κλήσης:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Τύπος: run
- Ορίσματα: userId, status, adminId
- Πότε: αφού ένας διαχειριστής ενεργοποιήσει ή απενεργοποιήσει έναν λογαριασμό
- Σημεία κλήσης:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Τύπος: filter
- Ορίσματα: data, admin
- Πότε: πριν επιστραφούν τα πλήρη δεδομένα της λίστας χρηστών
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Τύπος: filter
- Ορίσματα: filters, context
- Πότε: επιλογές φίλτρου λίστας χρηστών
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Τύπος: filter
- Ορίσματα: query, admin
- Πότε: πριν από το ερώτημα λίστας χρηστών (select / from / where / params / order / limit / offset)
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Τύπος: filter
- Ορίσματα: rows
- Πότε: πριν επιστραφεί η λίστα χρηστών
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Τύπος: filter
- Ορίσματα: sorts, context
- Πότε: επιλογές ταξινόμησης λίστας χρηστών
- Σημεία κλήσης:
  - `controllers/AdminController.php` (filter)

