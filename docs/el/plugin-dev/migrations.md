<h1>Μεταναστεύσεις και εντολές</h1>

Αν ένα πρόσθετο χρειάζεται να αποθηκεύει δεδομένα, δημιουργήστε **δικούς του πίνακες**. Η δομή των πινάκων του πυρήνα δεν είναι API προσθέτων — αλλάζει με κάθε έκδοση και τα πρόσθετα δεν πρέπει να την αγγίζουν.

## Αρχεία μεταναστεύσεων

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Κανόνας ονομασίας: `<ημερομηνία>_<τι>.sql`; όταν χρειάζεται να διακρίνετε τη βάση δεδομένων, χρησιμοποιήστε το επίθημα `.mysql.sql` / `.sqlite.sql`.

| Επίθημα | Πότε εκτελείται |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (το `mariadb` αντιμετωπίζεται ως `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Εκτελείται και στα δύο (το SQL πρέπει να γραφεί σε μορφή που καταλαβαίνουν και τα δύο) |

Εκτελούνται με **λεξικογραφική σειρά του ονόματος αρχείου**, άρα το πρόθεμα ημερομηνίας πρέπει να έχει σταθερό μήκος, όπως `YYYYMMDD`· μη γράφετε `2026-1-3`.

Εκτέλεση:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Τα αρχεία που έχουν εκτελεστεί καταγράφονται στον πίνακα `plugin_migrations` (πρωτεύον κλειδί `plugin` + `filename`). **Μην τροποποιείτε** ένα ήδη δημοσιευμένο αρχείο μετανάστευσης — δεν θα εκτελεστεί ξανά, και η αλλαγή του δεν έχει κανένα αποτέλεσμα σε ιστοτόπους που το έχουν ήδη εκτελέσει· απλώς κάνει τη δομή πινάκων των νέων ιστοτόπων να διαφέρει από εκείνη των παλαιών. Για αλλαγή, προσθέστε ένα νέο.

## Σημειώσεις για τη συγγραφή μεταναστεύσεων

```sql
-- MySQL
CREATE TABLE `bookmarks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `unid` char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int unsigned NOT NULL,
  `url` varchar(2048) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_unid` (`unid`),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

```sql
-- SQLite
CREATE TABLE bookmarks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL UNIQUE,
  user_id INTEGER NOT NULL,
  url TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_bookmarks_user ON bookmarks (user_id);
```

Μερικές εμπειρίες:

- Τα ονόματα πινάκων δεν έχουν πρόθεμα (και ο πυρήνας χρησιμοποιεί γυμνά ονόματα πινάκων).
- Αν θέλετε να εκθέσετε έναν αριθμό προς τα έξω, προσθέστε `unid`, που παράγεται με `\Nomen\Src\Unid::generate()`· μην εκθέτετε το αυτοαυξανόμενο id στους χρήστες.
- Το `user_id` μπορεί να δείχνει στο `users.id` του πυρήνα (είναι αναφορά, όχι τροποποίηση), αλλά **μην προσθέτετε περιορισμούς ξένων κλειδιών**: ο πυρήνας δεν θέλει να τον εμποδίζει ένα πρόσθετο όταν διαγράφει χρήστες, το πρόσθετο καθαρίζει μόνο του μετά τη διαγραφή του χρήστη ή αφήνει ορφανές γραμμές.
- Χρησιμοποιήστε ομοιόμορφα `datetime` για τους χρόνους, όχι `timestamp` (ζητήματα ζώνης ώρας και του 2038 στο MySQL).
- Δημιουργήστε ευρετήρια ανάλογα με τα ερωτήματα· τύπου `user_id` χρειάζονται σχεδόν πάντα.

## Εντολές

Τα πρόσθετα μπορούν να καταχωρίζουν εντολές CLI για να συμπληρώνουν δεδομένα, να ξαναχτίζουν ευρετήρια ή να εκτελούν εφάπαξ επιδιορθώσεις:

```php
public static function boot(): void
{
    Plugins::command('example:prune', [Commands::class, 'prune'], '删掉三天前的书签');
}
```

```php
final class Commands
{
    public static function prune(): int
    {
        $db = \Nomen\Src\Database::getInstance();
        $stmt = $db->prepare('DELETE FROM bookmarks WHERE created_at < :cut');
        $stmt->execute([':cut' => gmdate('Y-m-d H:i:s', time() - 3 * 86400)]);

        return $stmt->rowCount();       // 返回整数会打印「完成（N）」
    }
}
```

Σύμβαση τιμής επιστροφής:

| Επιστροφή | Έξοδος |
| --- | --- |
| Συμβολοσειρά | Εκτυπώνεται αυτούσια |
| Ακέραιος | `Ολοκληρώθηκε (N)` |
| `null` | Δεν εκτυπώνεται τίποτα |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Τα ονόματα εντολών ακολουθούν τη συνήθεια `<slug>:<ενέργεια>`. Ο χειρισμός των παραμέτρων είναι δικός σας: το `$argv` περιέχει ολόκληρη την εντολή· για μια γραφή όπως `php bin/nomen plugins example:sync --dry-run`, θα πρέπει να αναλύσετε μόνοι σας το `$GLOBALS['argv']` στη συνάρτηση χειρισμού.

## Διαφορές από τις μεταναστεύσεις του πυρήνα

|  | Πυρήνας | Πρόσθετο |
| --- | --- | --- |
| Κατάλογος | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Εντολή | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Πίνακας καταγραφής | Η έκδοση καταγράφεται στο `app_meta` | `plugin_migrations` |
| Ποιος είναι υπεύθυνος | Συντάκτες του πυρήνα | Συγγραφείς προσθέτων |

Το `upgrade` κάνει επίσης καταγραφή του αριθμού έκδοσης και συμπλήρωση δεδομένων (π.χ. συμπλήρωση αριθμών UNID)· τα πρόσθετα δεν χρειάζεται να ασχοληθούν.

## Αντίγραφα ασφαλείας

Δημιουργήστε αντίγραφο ασφαλείας της βάσης πριν από τη μετανάστευση — είναι αυτονόητο, αλλά αξίζει να γράφεται στο README του πρόσθετου:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Μην τοποθετείτε τα αντίγραφα στη ρίζα web**· τα αρχεία `.sql` μπορούν να μεταφορτωθούν απευθείας.

## Λίστα ελέγχου

- [ ] Γράφτηκαν και τα δύο αρχεία `.mysql.sql` και `.sqlite.sql` και εκτελέστηκαν και τα δύο τοπικά
- [ ] Το όνομα αρχείου αρχίζει με `YYYYMMDD_`
- [ ] Χωρίς ALTER σε πίνακες του πυρήνα
- [ ] Χωρίς ξένα κλειδιά που δείχνουν σε πίνακες του πυρήνα
- [ ] Η εντολή δίνει κατανοητή έξοδο όταν τελειώσει (έναν αριθμό ή μια πρόταση)
