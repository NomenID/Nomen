<h1>মাইগ্রেশন ও কমান্ড</h1>

প্লাগইনকে ডেটা সংরক্ষণ করতে হলে **নিজের টেবিল** তৈরি করুন। কোরের টেবিল কাঠামো প্লাগইন API নয় — এটি সংস্করণের সাথে বদলায়, প্লাগইন সেটি ছুঁতে পারে না।

## মাইগ্রেশন ফাইল

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

নামকরণের নিয়ম: `<তারিখ>_<কী>.sql`; ডেটাবেস আলাদা করতে হলে `.mysql.sql` / `.sqlite.sql` সাফিক্স ব্যবহার করুন।

| সাফিক্স | কখন চলে |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` কে `mysql` হিসেবে গণ্য করা হয়) |
| `.sqlite.sql` | SQLite |
| `.sql` | দুটোতেই চলে (SQL এমন আকারে লিখতে হবে যা দুটোই বোঝে) |

ফাইলগুলো **ফাইলের নামের অভিধানিক ক্রমে** চলে, তাই তারিখের উপসর্গ `YYYYMMDD` এর মতো নির্দিষ্ট-দৈর্ঘ্যের ফরম্যাট হতে হবে, `2026-1-3` লিখবেন না।

চালান:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

চালিয়ে ফেলা ফাইলগুলো `plugin_migrations` টেবিলে নথিভুক্ত হয় (প্রাথমিক কী `plugin` + `filename`)। আগেই প্রকাশিত মাইগ্রেশন ফাইল **বদলাবেন না** — এটি আবার চালানো হবে না, আর বদলালে যেসব সাইট ইতিমধ্যে চালিয়েছে তাদের উপর কোনো প্রভাব পড়ে না; শুধু নতুন সাইটের টেবিল কাঠামো পুরোনো সাইটের থেকে আলাদা হয়ে যায়। বদলাতে হলে নতুন একটি যোগ করুন।

## মাইগ্রেশন লেখার নোট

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

কয়েকটি অভিজ্ঞতা:

- টেবিলের নামে উপসর্গ নেই (কোরও উপসর্গ ছাড়া টেবিলের নাম ব্যবহার করে)।
- বাইরে নম্বর দেখাতে হলে `unid` যোগ করুন, `\Nomen\Src\Unid::generate()` দিয়ে তৈরি; অটো-ইনক্রিমেন্ট id ব্যবহারকারীদের সামনে আনবেন না।
- `user_id` কোরের `users.id` এর দিকে ইঙ্গিত করা যায় (এটি রেফারেন্স, পরিবর্তন নয়), কিন্তু **ফরেন কী বাধা যোগ করবেন না**: ব্যবহারকারী মুছলে কোর চায় না প্লাগইন তাকে আটকাক, প্লাগইন নিজেই ব্যবহারকারী মুছে ফেলার পর পরিষ্কার করবে, বা এতিম সারি রেখে দেবে।
- সময়ের জন্য একই রকম `datetime` ব্যবহার করুন, `timestamp` নয় (MySQL-এ টাইমজোন ও ২০৩৮-এর সমস্যা)।
- কোয়েরি অনুযায়ী ইনডেক্স তৈরি করুন; `user_id` এর মতো প্রায় সব সময়ই লাগে।

## কমান্ড

প্লাগইন CLI কমান্ড নিবন্ধন করতে পারে — ডেটা পূরণ, ইনডেক্স পুনর্নির্মাণ বা এককালীন মেরামত চালাতে:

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

ফেরতের মানের রীতি:

| ফেরত | আউটপুট |
| --- | --- |
| স্ট্রিং | যেমন আছে তেমনই ছাপা হয় |
| পূর্ণসংখ্যা | `সম্পন্ন (N)` |
| `null` | কিছুই ছাপা হয় না |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

কমান্ডের নামের রীতি `<slug>:<কাজ>`। আর্গুমেন্ট প্রক্রিয়াকরণ নিজে করুন: `$argv` তে পুরো কমান্ড পাওয়া যায়; `php bin/nomen plugins example:sync --dry-run` এর মতো লেখার জন্য নিজের হ্যান্ডলিং ফাংশনে `$GLOBALS['argv']` নিজে পার্স করতে হবে।

## কোর মাইগ্রেশনের সাথে পার্থক্য

|  | কোর | প্লাগইন |
| --- | --- | --- |
| ডিরেক্টরি | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| কমান্ড | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| রেকর্ড টেবিল | সংস্করণ `app_meta` এ নথিভুক্ত হয় | `plugin_migrations` |
| কার দায়িত্ব | কোরের রক্ষণাবেক্ষণকারী | প্লাগইন লেখক |

`upgrade` সংস্করণ নম্বর নথিভুক্ত করা ও ডেটা পূরণ (যেমন UNID নম্বর সম্পূর্ণ করা) এসবও করে; প্লাগইনকে এসব নিয়ে ভাবতে হয় না।

## ব্যাকআপ

মাইগ্রেশনের আগে ডেটাবেসের ব্যাকআপ নিন — এটা সাধারণ জ্ঞান, তবে প্লাগইনের README-এ লেখা উচিত:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**ব্যাকআপ web root-এ রাখবেন না**; `.sql` ফাইল সরাসরি ডাউনলোড হয়ে যেতে পারে।

## যাচাইয়ের তালিকা

- [ ] `.mysql.sql` এবং `.sqlite.sql` দুটোই লেখা হয়েছে, আর দুটোই লোকালে চালানো হয়েছে
- [ ] ফাইলের নাম `YYYYMMDD_` দিয়ে শুরু হয়
- [ ] কোর টেবিলে কোনো ALTER নেই
- [ ] কোর টেবিলের দিকে ইঙ্গিত করা কোনো ফরেন কী নেই
- [ ] কমান্ড শেষে বোধগম্য আউটপুট দেয় (সংখ্যা বা একটি বাক্য)
