<h1>API του ιστοτόπου</h1>

Το `/nomen-api` είναι μια διεπαφή μόνο ανάγνωσης για την άντληση δεδομένων από εξωτερικά προγράμματα· οι παράμετροι ακολουθούν τη σύμβαση του MediaWiki: `action=query` συν `meta` / `list` / `titles`. Ο πυρήνας παρέχει τις μονάδες πληροφοριών ιστότοπου και έκδοσης· οι μονάδες σελίδων καταχωρούνται από το ίδιο το πρόσθετο Pages — και άλλα πρόσθετα μπορούν να προσαρτήσουν τις δικές τους μονάδες στο `boot` με τον ίδιο τρόπο.

## Καταχώριση

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

Οι τέσσερις μέθοδοι καταχώρισης έχουν την ίδια υπογραφή: `(name, callback, access, description, parameters)`. Το `parameters` αντιστοιχίζει όνομα παραμέτρου σε αγγλική περιγραφή και εμφανίζεται όπως είναι στο `action=help`· γράψε περιγραφές και μηνύματα σφάλματος στα αγγλικά — η έξοδος του API δεν μεταφράζεται. Η πρόσβαση έχει τρεις τιμές:

| Τιμή | Ποιος μπορεί να διαβάσει |
| --- | --- |
| `public` | Οποιοσδήποτε, ακόμη και ανώνυμος |
| `admin` | Συνεδρία διαχειριστή, ή `Authorization: Bearer` με token OAuth διαχειριστή |
| Όνομα ικανότητας, π.χ. `users.manage` | Ο λογαριασμός που αντιστοιχεί στη συνεδρία ή στο token διαθέτει αυτή την ικανότητα (καταχωρίστε την πρώτα με `Permissions::register()`) |

**Ένα λάθος όνομα δικαιώματος δίνει κατευθείαν 500** και δεν αντιμετωπίζεται ως public. Αυτό είναι σκόπιμο: τα σφάλματα στον έλεγχο δικαιωμάτων πρέπει να είναι εκκωφαντικά.

Τα ονόματα ικανοτήτων καταχωρίζονται στο `boot()` του plugin· τότε εμφανίζεται μια επιπλέον στήλη στη σελίδα «Δικαιώματα» του πίνακα διαχείρισης, και ο διαχειριστής του ιστοτόπου αποφασίζει σε ποια ομάδα θα τη δώσει:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Τέσσερις τύποι modules

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

Ο πίνακας που επιστρέφεται χρησιμοποιείται απευθείας ως σώμα της απόκρισης.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

Ο πίνακας που επιστρέφεται ενσωματώνεται στο `query`. Ένα κλειδί `continue` ανυψώνεται στο ανώτερο επίπεδο (όπως στο MediaWiki) και ο πελάτης το χρησιμοποιεί για σελιδοποίηση.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

Ο πυρήνας συνθέτει το `query.pages` με τη σειρά του `titles`· όσα δεν υπάρχουν στην απόκριση σημειώνονται ως `missing`. **Τη σειρά την εγγυάται ο πυρήνας** — εσύ απλώς δίνεις τον πίνακα.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Συγχωνεύεται στο ίδιο επίπεδο με το `query`· ταιριάζει για «μικρά στατιστικά σε επίπεδο ιστοτόπου».

## Παράμετροι

Το `$params` περιέχει τις συνενωμένες ωμές παραμέτρους συμβολοσειρών (`$_GET` + `$_POST`)· ανάλυσε και περιόρισε μόνος σου τα `limit`, `offset` κ.λπ. **Μην υποθέτεις ότι υπάρχουν κλειδιά που δεν στάλθηκαν** — δώσε σε όλα προεπιλογή. Μόνο ένα callback `prop` λαμβάνει τον χωρισμένο πίνακα `titles` (με `|`).

Βάλε μόνος σου ανώτατο όριο στο `limit`. Μην αφήσεις ένα μόνο αίτημα να τραβήξει ολόκληρο τον πίνακα — το API είναι δημόσιο και θα σκαναριστεί.

## Σφάλματα

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Η έξοδος είναι ομοιόμορφη:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

Το `error()` καλεί κατευθείαν `exit`, οπότε δεν χρειάζεται άλλο `return`.

## Εγγραφές (write)

Ο πυρήνας αναλαμβάνει μόνο το δικαίωμα**ανάγνωσης**. Για να προσφέρεις διεπαφή εγγραφής, κάνε μόνος σου την επαλήθευση:

- Συνεδρία + CSRF: το `Api::requireAdmin()` αναλαμβάνει το δικαίωμα· το CSRF το επαληθεύεις μόνος σου με `Csrf::verify()`
- Token Bearer: σχεδίασε το δικό σου· μην επαναχρησιμοποιείς tokens άλλων μέσα στο `oauth_access_tokens`

Η τοποθέτηση διεπαφής εγγραφής στο `/nomen-api` θέλει προσοχή: ο γενικός διακόπτης του είναι σχεδιασμένος για «δεδομένα μόνο ανάγνωσης»· αν τον απενεργοποιήσει ο διαχειριστής, οι διεπαφές εγγραφής σου εξαφανίζονται μαζί του. Αν χρειάζεσαι εγγραφές, συνήθως είναι πιο καθαρό να ανοίξεις μια ξεχωριστή συνηθισμένη διαδρομή.

## Γενικός διακόπτης

Στις «Ρυθμίσεις» του πίνακα διαχείρισης υπάρχει το `api.nomen_api`, ενεργό από προεπιλογή. Μόλις απενεργοποιηθεί, όλο το `/nomen-api` επιστρέφει 404, συμπεριλαμβανομένων των modules που καταχώρισες.

Το `action=help` απαριθμεί κάθε εγκατεστημένη μονάδα με περιγραφή, πρόσβαση και τεκμηρίωση παραμέτρων — **γράψε την περιγραφή (τέταρτο όρισμα) και την τεκμηρίωση παραμέτρων (πέμπτο όρισμα) στα αγγλικά**· περιγραφές και μηνύματα σφάλματος δεν περνούν από το `t()`.

## Δοκιμή

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Χωρίς καθαρές διευθύνσεις τοπικά, η διαδρομή είναι `/index.php?page=nomen-api&action=...` (δείτε [λειτουργία χωρίς καθαρές διευθύνσεις](../config.nomen)).

## Λίστα ελέγχου

- [ ] Κάθε module έχει περιγραφή κατανοητή στο `action=help`
- [ ] Το `limit` έχει ανώτατο όριο
- [ ] Το `titles` δεν καταρρέει με 200 τιμές ταυτόχρονα (ερώτηση κατά παρτίδες)
- [ ] Τα δημόσια modules δεν εκθέτουν προσωπικά δεδομένα χρηστών (ούτε email, ούτε IP, ούτε εσωτερικά id)
