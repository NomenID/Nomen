<h1>माइग्रेशन और कमांड</h1>

प्लगइन को डेटा स्टोर करना हो तो वह **अपनी खुद की टेबल** बनाए। कोर की टेबल संरचना प्लगइन API नहीं है — यह वर्ज़न के साथ बदलती है, प्लगइन उसे छू नहीं सकते।

## माइग्रेशन फ़ाइलें

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

नामकरण नियम: `<तारीख>_<क्या>.sql`; जब डेटाबेस में अंतर करना ज़रूरी हो तो `.mysql.sql` / `.sqlite.sql` सफ़िक्स इस्तेमाल करें।

| सफ़िक्स | कब चलता है |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` को `mysql` की तरह माना जाता है) |
| `.sqlite.sql` | SQLite |
| `.sql` | दोनों पर चलता है (SQL ऐसे रूप में लिखा जाए जो दोनों समझें) |

फ़ाइलें **फ़ाइलनाम के शब्दकोश क्रम** में चलती हैं, इसलिए तारीख का उपसर्ग `YYYYMMDD` जैसे निश्चित-लंबाई फ़ॉर्मैट का होना चाहिए, `2026-1-3` न लिखें।

चलाना:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

चल चुकी फ़ाइलें `plugin_migrations` टेबल में दर्ज होती हैं (प्राथमिक कुंजी `plugin` + `filename`)। पहले से जारी माइग्रेशन फ़ाइल को **बदलें नहीं** — वह दोबारा नहीं चलेगी, और बदलने का उन साइटों पर कोई असर नहीं होता जो उसे पहले ही चला चुकी हैं; इससे सिर्फ़ नई साइट की टेबल संरचना पुरानी साइट से अलग हो जाती है। बदलना हो तो नई फ़ाइल जोड़ें।

## माइग्रेशन लिखने के नोट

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

कुछ अनुभव:

- टेबल नाम में उपसर्ग नहीं (कोर भी बिना उपसर्ग टेबल नाम रखता है)।
- बाहर नंबर दिखाना हो तो `unid` जोड़ें, जो `\Nomen\Src\Unid::generate()` से बनता है; ऑटो-इन्क्रीमेंट id उपयोगकर्ता को न दिखाएँ।
- `user_id` का कोर की `users.id` की ओर इशारा करना ठीक है (यह संदर्भ है, बदलाव नहीं), लेकिन **विदेशी कुंजी बाधा न जोड़ें**: कोर उपयोगकर्ता हटाते समय नहीं चाहता कि प्लगइन उसे रोके, प्लगइन उपयोगकर्ता हटने के बाद खुद सफ़ाई करे, या अनाथ पंक्तियाँ छोड़ दे।
- समय के लिए एक समान `datetime` इस्तेमाल करें, `timestamp` नहीं (MySQL में टाइमज़ोन और 2038 की समस्या)।
- इंडेक्स क्वेरी के हिसाब से बनाएँ; `user_id` जैसे इंडेक्स लगभग हमेशा चाहिए होते हैं।

## कमांड

प्लगइन CLI कमांड पंजीकृत कर सकते हैं, ताकि डेटा भरा जा सके, इंडेक्स फिर से बनाए जा सकें, या एक बार की मरम्मत चलाई जा सके:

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

वापसी मान का सम्मेलन:

| वापसी | आउटपुट |
| --- | --- |
| स्ट्रिंग | ज्यों का त्यों छपता है |
| पूर्णांक | `पूर्ण (N)` |
| `null` | कुछ नहीं छपता |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

कमांड नाम की आदत `<slug>:<क्रिया>` है। तर्कों की हैंडलिंग आप खुद करें: `$argv` में पूरी कमांड मिलती है; `php bin/nomen plugins example:sync --dry-run` जैसी लिखावट के लिए आपको अपने हैंडलिंग फ़ंक्शन में `$GLOBALS['argv']` खुद पार्स करना होगा।

## कोर माइग्रेशन से अंतर

|  | कोर | प्लगइन |
| --- | --- | --- |
| निर्देशिका | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| कमांड | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| रिकॉर्ड टेबल | वर्ज़न `app_meta` में दर्ज होता है | `plugin_migrations` |
| किसकी ज़िम्मेदारी | कोर के अनुरक्षक | प्लगइन लेखक |

`upgrade` वर्ज़न नंबर दर्ज करने और डेटा फिर से भरने (जैसे UNID नंबर पूरे करना) जैसे काम भी करता है; प्लगइन को इनसे सरोकार नहीं।

## बैकअप

माइग्रेशन से पहले डेटाबेस का बैकअप लें — यह सामान्य समझ की बात है, लेकिन प्लगइन के README में लिखना उचित है:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**बैकअप को web root में न रखें**; `.sql` फ़ाइलें सीधे डाउनलोड की जा सकती हैं।

## जाँच सूची

- [ ] `.mysql.sql` और `.sqlite.sql` दोनों लिखी गईं, और दोनों लोकल में चलाई गईं
- [ ] फ़ाइलनाम `YYYYMMDD_` से शुरू होता है
- [ ] कोर टेबल पर कोई ALTER नहीं
- [ ] कोर टेबल की ओर इशारा करने वाली कोई विदेशी कुंजी नहीं
- [ ] कमांड पूरा होने पर समझ में आने वाला आउटपुट देता है (संख्या या एक वाक्य)
