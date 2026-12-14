<h1>Міграції та команди</h1>

Якщо плагін має зберігати дані, створюйте **власні таблиці**. Структура таблиць ядра — це не API плагінів: вона змінюється з версіями, і плагіни не повинні її чіпати.

## Файли міграцій

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Правило іменування: `<дата>_<що зроблено>.sql`; коли потрібно розрізняти бази даних, використовуйте суфікси `.mysql.sql` / `.sqlite.sql`.

| Суфікс | Коли виконується |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` обробляється як `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Виконується в обох випадках (SQL має бути написаний у формі, зрозумілій обом базам) |

Виконуються в **лексикографічному порядку назв файлів**, тому префікс дати має бути фіксованої довжини, як `YYYYMMDD` — не пишіть `2026-1-3`.

Запуск:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Виконані файли записуються в таблицю `plugin_migrations` (первинний ключ `plugin` + `filename`). Опубліковані файли міграцій **не змінюйте** — вони не виконуються повторно, тож зміна нічого не дасть сайтам, які вже їх застосували, а лише зробить структуру таблиць на нових і старих сайтах різною. Якщо потрібно щось змінити — додайте новий файл.

## Зауваження щодо написання міграцій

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

Кілька порад із практики:

- Не додавайте префіксів до назв таблиць (ядро теж використовує голі назви).
- Якщо потрібно показувати ідентифікатор назовні, додайте `unid`, згенерований через `\Nomen\Src\Unid::generate()`; не показуйте користувачам автоінкрементні id.
- `user_id`, що посилається на `users.id` ядра, — це нормально (посилання, а не зміна), але **не додавайте обмежень зовнішнього ключа**: ядро не хоче, щоб плагіни блокували видалення користувача, плагін сам очищає свої дані після видалення користувача або лишає рядки-сироти.
- Для часу використовуйте `datetime`, а не `timestamp` (проблеми MySQL із часовими поясами та 2038 роком).
- Створюйте індекси під свої запити; такі, як `user_id`, потрібні майже завжди.

## Команди

Плагін може реєструвати CLI-команди, щоб доповнювати дані, перебудовувати індекси або виконувати одноразові виправлення:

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

Домовленості про значення, що повертається:

| Значення, що повертається | Вивід |
| --- | --- |
| Рядок | Друкується як є |
| Ціле число | `Готово (N)` |
| `null` | Нічого не друкується |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Назви команд за звичай мають вигляд `<slug>:<дія>`. Обробку аргументів робіть самі: `$argv` містить увесь рядок команди, а такий запис, як `php bin/nomen plugins example:sync --dry-run`, потребує, щоб ви самостійно розбирали `$GLOBALS['argv']` у функції-обробнику.

## Відмінності від міграцій ядра

|  | Ядро | Плагін |
| --- | --- | --- |
| Каталог | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Команда | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Таблиця записів | версії записуються в `app_meta` | `plugin_migrations` |
| Хто відповідає | розробники ядра | автори плагінів |

`upgrade` також записує номер версії та виконує зворотне заповнення даних (наприклад, дописує UNID) — плагінам про це піклуватися не потрібно.

## Резервна копія

Перед міграцією зробіть резервну копію бази даних — це очевидно, але варто записати в README плагіна:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Не кладіть резервні копії в web root** — `.sql`-файли звідти можна завантажити напряму.

## Контрольний список

- [ ] Написані обидва файли `.mysql.sql` і `.sqlite.sql`, обидва запускалися локально
- [ ] Ім'я файлу починається з `YYYYMMDD_`
- [ ] Жодного ALTER таблиць ядра
- [ ] Жодних зовнішніх ключів, що вказують на таблиці ядра
- [ ] Команда після завершення дає зрозумілий вивід (число або одне речення)
