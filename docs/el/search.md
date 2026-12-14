<h1>Αναζήτηση</h1>

Η αναζήτηση είναι πρόσθετο που συνοδεύει το πακέτο (`plugins/search/`) και **δεν είναι ενεργοποιημένη από προεπιλογή**. Αναζητά στις δημοσιευμένες σελίδες του πρόσθετου Pages· τα προσχέδια δεν εμφανίζονται.

## Ενεργοποίηση

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

Το `base_path` είναι το σημείο προσάρτησης· μπορεί επίσης να αλλάξει από τα «Σημεία πρόσβασης» στην περιοχή διαχείρισης.

## Μηχανές

| `engine` | Περιγραφή |
| --- | --- |
| `db` (προεπιλογή) | Εκτελεί `LIKE` στον πίνακα `pages`· τα αποτελέσματα με τίτλο έρχονται πρώτα. Δεν χρειάζεται εγκατάσταση τίποτα |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Όπως το OpenSearch, η διαμόρφωση γράφεται στην ενότητα `elasticsearch` |

Όταν η εξωτερική μηχανή δεν είναι προσβάσιμη, **γίνεται αυτόματη επαναφορά στο `db`**· γράφεται μόνο μία γραμμή στο αρχείο καταγραφής και το πεδίο αναζήτησης δεν επιστρέφει 500.

## Δημιουργία ευρετηρίου

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

Το `db` δεν χρειάζεται δημιουργία ευρετηρίου. Το `--fresh` έχει ένα παράθυρο (πρώτα καθαρισμός, μετά συμπλήρωση)· πώς επιτυγχάνουν οι μεγάλοι ιστότοποι μηδενική διακοπή, δείτε [Μηχανές αναζήτησης υποδομής](integrate/search-backends.nomen).

## Διεπαφή

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Επιστρέφει `total`, `engine`, `results` από το `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Λεπτομέρειες

Επιλογές διαμόρφωσης, cache, τμηματοποίηση κινεζικών λέξεων, παράθυρο αναδημιουργίας: δείτε [Επίσημο πρόσθετο / Search](plugins/search.nomen) και [Μηχανές αναζήτησης υποδομής](integrate/search-backends.nomen).
