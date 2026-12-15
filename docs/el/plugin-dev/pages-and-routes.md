<h1>Σελίδες και διαδρομές</h1>

Ένα πρόσθετο μπορεί να εκθέσει διευθύνσεις με τρεις τρόπους, ο καθένας με διαφορετική χρήση:

| Τρόπος | Διεύθυνση | Κατάλληλο για |
| --- | --- | --- |
| Ειδική σελίδα | `/special/<slug>` | Σελίδες κατάστασης, επεξηγηματικές σελίδες, σελίδες ελέγχου για διαχειριστές |
| Σημείο προσάρτησης + διαδρομή | Το ορίζεις εσύ· από προεπιλογή `/example` | Η κανονική είσοδος του πρόσθετου· ο διαχειριστής του ιστοτόπου μπορεί να αλλάξει τη διαδρομή |
| Μόνο καταγραφή διαδρομής | Σταθερή διαδρομή | Εσωτερικές διεπαφές, έξοδοι πόρων, διευθύνσεις callback |

## Ειδική σελίδα

Αρκεί να την καταγράψεις στο manifest· δεν χρειάζεται να γράψεις διαδρομή:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

Το slug μπορεί να περιέχει καθέτους: `"pages/allpages"` αντιστοιχεί στο `/special/pages/allpages`· δεν απαιτείται δικό σου πρόθεμα του πρόσθετου.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- Η συνάρτηση χειρισμού επιστρέφει μια **συμβολοσειρά HTML**· ο πυρήνας τη βάζει μέσα στο περίβλημα `templates/special.php` (τον τίτλο και το breadcrumb τα αναλαμβάνει το περίβλημα).
- Το `access` είναι `public`, `auth`, `admin` ή `can:bookmarks.manage` (για πολλά γράφετε `can:a|b`). Το `auth` κάνει 302 στη σελίδα σύνδεσης με διεύθυνση επιστροφής όταν δεν έχετε συνδεθεί· το `admin` αποκλείει και τους μη διαχειριστές· το `can:` απαιτεί σύνδεση και την αντίστοιχη δυνατότητα.
- Το `styles` είναι μια λίστα διευθύνσεων επιπλέον φύλλων στυλ, που εμφανίζονται στο \<head\> της σελίδας· τα αρχεία στυλ τα εξυπηρετείς εσύ μέσω μιας διαδρομής ή ενός σημείου προσάρτησης.
- Το `title` γράφεται ως πρωτότυπη αγγλική φράση και περνά από το `t()` κατά την απόδοση.

Το πλεονέκτημα των ειδικών σελίδων είναι ότι δεν χρειάζεται να φροντίσεις τίποτα: σταθερή διεύθυνση, δεν πιάνουν θέση στην πλοήγηση και το περίβλημα συμφωνεί με το skin του ιστοτόπου. **Αν μπορείς να χρησιμοποιήσεις ειδική σελίδα, μην φτιάξεις δική σου διαδρομή.**

## Σημείο προσάρτησης + διαδρομή

Το σημείο προσάρτησης δηλώνει «ποια δημόσια διεύθυνση καταλαμβάνει αυτό το πρόσθετο»· ο διαχειριστής του ιστοτόπου μπορεί να το δει και να το αλλάξει στη σελίδα «Σημεία πρόσβασης» του πίνακα διαχείρισης:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

Το `config` αναφέρεται στο όνομα κλειδιού στο `config/plugins/<slug>.json`. Όταν ο διαχειριστής αλλάζει τη διαδρομή, τη γράφει σε αυτό το αρχείο και το πρόσθετο το ξαναδιαβάζει:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

Το `mountUrl()` επιστρέφει `null` όταν το πρόσθετο δεν είναι εγκατεστημένο· μέσα στον δικό σου ιστότοπο μπορείς απλώς να χρησιμοποιήσεις την προεπιλεγμένη τιμή.

Οι διαδρομές καταγράφονται στο `boot` και η διαδρομή παίρνεται από το `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Παράμετροι διαδρομής

Το `{name}` ταιριάζει με ένα τμήμα (χωρίς `/`), ενώ το `{path:.*}` ταιριάζει με πολλά τμήματα. Οι παράμετροι περνούν στη συνάρτηση χειρισμού με το **όνομά** τους:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

Το όνομα πρέπει να συμπίπτει ακριβώς με εκείνο μέσα στα `{}`. Αν γράψεις `$name` ενώ στη διαδρομή είναι `{slug}`, θα προκύψει σφάλμα παραμέτρων.

Δύο τρόποι γραφής:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

Η τρίτη παράμετρος είναι πίνακας middleware:

| Όνομα | Αποτέλεσμα |
| --- | --- |
| `auth` | Χωρίς σύνδεση: 302 στο `/login`, με διεύθυνση επιστροφής |
| `admin` | Πάνω από το `auth` απαιτεί και διαχειριστή, αλλιώς 403 |
| `can:<δυνατότητα>` | Απαιτεί ο τρέχων χρήστης να έχει αυτή τη δυνατότητα, αλλιώς 403· για πολλά γράφετε `can:a\|b` και αρκεί οποιοδήποτε |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

Στους χειρισμούς POST πρέπει να επαληθεύεις μόνος σου το CSRF (`Csrf::verify()`)· το επίπεδο δρομολόγησης δεν το κάνει.

## Δύο καθολικοί φύλακες

Οι δύο φύλακες (μη επιβεβαιωμένο email και «λειτουργία ανάκτησης») εκτελούνται πριν από τις διαδρομές:

- Λογαριασμοί με μη επιβεβαιωμένο email ανακατευθύνονται με 302 στο `/activate`. Οι σελίδες του πρόσθετου δεν είναι στη λίστα επιτρεπόμενων, **οπότε μην υπολογίζεις στο ότι θα προσφέρεις σελίδες σε μη επιβεβαιωμένους χρήστες**.
- Όταν η λειτουργία ανάκτησης είναι ενεργή, οι κανονικές σελίδες μπλοκάρονται, αλλά τα POST endpoints του πρόσθετου παραμένουν προσβάσιμα. Αν χρειάζεται πραγματικά να μπλοκάρεις κάτι, κρίνε μόνος σου:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Σειρά των διαδρομών

Οι διαδρομές του πρόσθετου καταγράφονται **πριν** από αυτές του πυρήνα· μια ακριβής διαδρομή με το ίδιο όνομα υπερκαλύπτεται από τον πυρήνα. Άρα:

- το να υπερκαλύψεις μια διεύθυνση δεν είναι δυνατό για το πρόσθετο (είναι σκόπιμο)·
- μια πολύ γενική wildcard διαδρομή (π.χ. `/{path:.*}`) θα παρασύρει όλες τις διευθύνσεις του πυρήνα· μην το κάνεις.

## Στατικοί πόροι

Δύο τρόποι:

1. Ο κατάλογος `assets/` + `/plugin-assets/<slug>/<path>`: ο πυρήνας τον έχει ήδη καταγράψει, αρκεί να δηλώσεις τα στυλ:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Να καταγράψεις δική σου διαδρομή για την εξυπηρέτηση αρχείων (όταν χρειάζεται έλεγχος δικαιωμάτων ή το αρχείο δεν είναι κάτω από το `assets/`). Το `/plugin-assets/` του πυρήνα εξυπηρετεί μόνο τύπους της λίστας επιτρεπόμενων (css, js, εικόνες, γραμματοσειρές, json) και η διαδρομή δεν μπορεί να βγει έξω από το `assets/`.

Λεπτομέρειες στο [Πρότυπα και πόροι](templates-and-assets.nomen).

## Ένα πλήρες παράδειγμα

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

Το `Response::view('@<slug>/<模板>', $数据, 'default')` χρησιμοποιεί την προεπιλεγμένη διάταξη του ιστοτόπου· αν θέλεις το πρόσθετο να έχει δική του διάταξη, γράψε `'@<slug>/<布局名>'`· το skin μπορεί ακόμα να την υπερκαλύψει.
