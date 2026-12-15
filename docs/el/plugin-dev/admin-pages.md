<h1>Σελίδες διαχείρισης</h1>

Ο φλοιός διαχείρισης είναι μια εφαρμογή Vue μοναδικής σελίδας· οι σελίδες πρόσθετων εξακολουθούν να είναι **HTML που επιστρέφει ο διακομιστής**: το frontend παίρνει το `{title, description, tabs, body}` από το `/api/admin/plugin/<slug>` και τοποθετεί το `body` στον πίνακα. Άρα το πρόσθετο δεν χρειάζεται να ξέρει Vue· αρκεί να εξάγει HTML.

## Καταχώριση

Γράψτε στο manifest:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Ή γράψτε κώδικα στο `boot` (ισοδύναμο):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Πεδίο | Περιγραφή |
| --- | --- |
| `title` | Όνομα σελίδας, γραμμένο ως το αγγλικό πρωτότυπο· περνά από το `t()` κατά την απόδοση |
| `description` | Η γραμμή περιγραφής κάτω από το όνομα της σελίδας· περνά επίσης από το `t()` |
| `handler` | Επιστρέφει συμβολοσειρά HTML |
| `menu` | Συμβολοσειρά = κείμενο μενού· `false` = δεν μπαίνει στο μενού, προσβάσιμο μόνο απευθείας στο `/admin/<slug>` |
| `ability` | Προαιρετικό. Η δυνατότητα που απαιτείται για να δείτε τη σελίδα και να καλέσετε τα API δεδομένων (π.χ. `bookmarks.manage`)· αν παραλειφθεί απαιτείται μόνο `admin.access`. Τα μενού, το `/api/admin/plugin/<slug>` και οι controllers ελέγχονται με βάση αυτό |
| `group` | Όνομα ομάδας πλευρικής στήλης· αν δεν δοθεί, εμφανίζεται μαζί με τις σελίδες του πυρήνα |
| `order` | Όσο μικρότερο, τόσο πιο μπροστά· οι σελίδες του πυρήνα χρησιμοποιούν 10–30 |

Το slug επιτρέπει μόνο `a-z`, `0-9` και παύλα· αν γραφτεί λάθος, καταγράφεται μία γραμμή στο log και η σελίδα δεν εγγράφεται. Τα POST endpoints υποβολής φορμών πρέπει να καταχωρίζουν τη διαδρομή τους με το ίδιο middleware δυνατότητας, όχι να βάζουν φραγμό μόνο στο API της σελίδας.

## Καρτέλες

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Όταν υπάρχει `tabs`, το `handler` δεν χρησιμοποιείται πλέον. Το frontend αλλάζει καρτέλα αλλάζοντας το `?tab=<id>` και ξαναπαίρνοντας το JSON, οπότε ο handler κάθε καρτέλας πρέπει να μπορεί να αποδίδει ανεξάρτητα.

## Φόρμες

Προσθέστε `data-admin-ajax` στη φόρμα· την υποβολή την αναλαμβάνει ο φλοιός: στέλνει POST στο `action` της φόρμας και μετά την επιτυχία ο πίνακας ανανεώνεται αυτόματα.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Για να εμφανιστεί πρώτα ένα παράθυρο επιβεβαίωσης: `data-admin-confirm="Delete this bookmark?"` (το κείμενο διαφεύγει, γράψτε το κείμενο κατευθείαν).
- Για να επιστρέψετε σε μια σελίδα διαχείρισης μετά την επεξεργασία: βάλτε στη φόρμα `<input type="hidden" name="_return" value="admin">` και κρίνετε το ίδιο στον ελεγκτή.
- **Το CSRF είναι υποχρεωτικό**: το `Csrf::field()` εξάγει κρυφό πεδίο· στη συνάρτηση επεξεργασίας `Csrf::verify()`.
- Οι σύνδεσμοι που δείχνουν σε `/admin/...` αναλαμβάνονται από το SPA· στους εξωτερικούς συνδέσμους προσθέστε `target="_blank"`.

## Στυλ

Η διαχείριση συνοδεύεται από ένα σύνολο κλάσεων· χρησιμοποιήστε τις απευθείας, μην αντιγράφετε άλλες:

| Κλάση | Χρήση |
| --- | --- |
| `a-card` | Λευκός περιέκτης καρτέλας |
| `a-table` | Πίνακας |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Κουμπιά |
| `a-input` / `a-select` / `a-textarea` | Στοιχεία ελέγχου φόρμας |
| `a-field` | Περίβλημα ετικέτας + στοιχείου ελέγχου |
| `a-tabs` | Γραμμή καρτελών |
| `a-empty` | Κενή κατάσταση |

Χρειάζεστε επιπλέον CSS / JS:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Και τα δύο εξάγονται μόνο στη διάταξη διαχείρισης. Οι διαδρομές είναι σχετικές ως προς τη ρίζα του ιστοτόπου, όχι τον κατάλογο του πρόσθετου.

## Τροποποίηση σελίδων του πυρήνα στη διαχείριση

Κάθε λίστα στη διαχείριση ανοίγει ένα `filter`· τα πρόσθετα μπορούν να προσθέτουν δεδομένα (χωρίς να αφαιρούν τη σημασιολογία των πεδίων του πυρήνα):

| Hook | Παίρνει | Προσθέτει |
| --- | --- | --- |
| `admin.menu.items` | Στοιχεία μενού πλευρικής στήλης | Προσαρμοσμένα στοιχεία μενού (αυτά που δεν μπαίνουν στο μητρώο `pages`) |
| `admin.dashboard.stats` | Στατιστικά της σύνοψης | Αφαίρεση ειδικών λογαριασμών σύμφωνα με τα κριτήρια του ιστοτόπου |
| `admin.dashboard.cards` | Κάρτες στατιστικών της σύνοψης | Δικές του κάρτες μετρητών του πρόσθετου |
| `admin.dashboard.online` | Συνδεδεμένοι χρήστες | Φιλτράρισμα της λίστας συνδεδεμένων |
| `admin.dashboard.recent_logs` | Πρόσφατη δραστηριότητα | Φιλτράρισμα πρόσφατων καταγραφών |
| `admin.dashboard.site` | Μπλοκ πληροφοριών ιστοτόπου στη σύνοψη | Συμπληρώσεις όπως κατάσταση λειτουργίας, έκδοση |
| `admin.dashboard.news` | Κάρτα νέων στη σύνοψη | Δικές του ανακοινώσεις / ενημερώσεις του πρόσθετου |
| `admin.dashboard.data` | Ολόκληρα τα δεδομένα της σύνοψης | Τελευταία ασφάλεια: αλλαγή πεδίων ή σελιδοποίησης |
| `admin.site_health.tests` | Λίστα ελέγχων υγείας ιστοτόπου | Δικοί του έλεγχοι υγείας του πρόσθετου |
| `admin.users.query` | Ερώτημα λίστας χρηστών | Προσάρτηση `where` / `from` / `order` |
| `admin.users.filters` | Επιλογές φίλτρων λίστας χρηστών | Προσάρτηση επιλογών φίλτρων |
| `admin.users.sorts` | Επιλογές ταξινόμησης λίστας χρηστών | Προσάρτηση τρόπων ταξινόμησης |
| `admin.users.rows` | Γραμμές λίστας χρηστών | Μια στήλη δεδομένων ανά χρήστη |
| `admin.users.data` | Ολόκληρα τα δεδομένα της λίστας χρηστών | Τελευταία ασφάλεια: αλλαγή πεδίων ή σελιδοποίησης |
| `admin.user.detail` | Payload λεπτομερειών χρήστη | Ένα μπλοκ στη σελίδα λεπτομερειών |
| `admin.apps.list` / `admin.apps.detail` | Λίστα εφαρμογών / λεπτομέρειες | Όπως παραπάνω |
| `admin.logs.rows` | Γραμμές καταγραφής δραστηριότητας | Όπως παραπάνω |
| `admin.settings.data` | Δεδομένα σελίδας ρυθμίσεων | Προσθήκη ενότητας στη σελίδα ρυθμίσεων |
| `admin.settings.saved` | Αποθηκευμένες τιμές ρυθμίσεων | Αποθήκευση ή εκκαθάριση cache αναλόγως |
| `admin.plugin.page.body` | HTML σελίδας διαχείρισης πρόσθετου | Προσθήκη πραγμάτων σε σελίδες άλλων πρόσθετων (σπάνια) |

### Ερώτημα λίστας χρηστών

Το `admin.users.query` λαμβάνει `select`, `from`, `where`, `params`, `order`, `limit`, `offset` και `search` / `filter` / `sort` / `page` και επιστρέφει την ίδια δομή. Το `where` είναι πίνακας SQL τμημάτων, το `params` είναι ονομασμένα placeholders· το `from` και το `order` μπαίνουν στο SQL ως έχουν, το πρόσθετο εξασφαλίζει μόνο του την ασφάλεια. Για φιλτράρισμα με σχετικό πίνακα χρησιμοποιήστε `EXISTS`, όχι JOIN ένα-προς-πολλά, αλλιώς το σύνολο της σελιδοποίησης θα διπλασιαστεί. Προσαρτήστε επιλογές φίλτρων στο `admin.users.filters` και στο ερώτημα προσθέστε το αντίστοιχο `where` βάσει του `filter`.

### Μορφή ελέγχων υγείας ιστοτόπου

Κάθε στοιχείο που προστίθεται στο `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

Το `label` / `description` τα μεταφράζει το ίδιο το πρόσθετο· ο πυρήνας μόνο κατηγοριοποιεί και εμφανίζει.

Τα στοιχεία νέων της σύνοψης (`admin.dashboard.news`) χρησιμοποιούν `{id, title, date, url, priority, summary}`· το `priority` χρησιμοποιεί `security` / `critical` / `normal` / `feature` και επηρεάζει μόνο το χρώμα του σήματος.

Όταν προσθέτετε πεδία στο `admin.users.rows` προσέξτε: **μην βάζετε ευαίσθητες τιμές**· οι λίστες της διαχείρισης εξάγονται σε CSV.

## Ένα πλήρες παράδειγμα

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

Η διεύθυνση του `save` δεν είναι σελίδα `/admin/...` αλλά μια κανονική διαδρομή POST, που καταχωρίζεται στο `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

Ο στόχος POST μιας φόρμας διαχείρισης μπορεί να είναι οποιαδήποτε διεύθυνση· το `data-admin-ajax` απαιτεί μόνο να επιστρέφεται JSON.
