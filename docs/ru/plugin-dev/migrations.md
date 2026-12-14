<h1>Миграции и команды</h1>

Если плагину нужно хранить данные, создавайте **собственные таблицы**. Структура таблиц ядра — это не API плагина; она меняется от версии к версии, и плагинам её трогать нельзя.

## Файлы миграций

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Правило именования: `<дата>_<что сделано>.sql`; если нужно различать базы данных, используйте суффиксы `.mysql.sql` / `.sqlite.sql`.

| Суффикс | Когда выполняется |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` считается `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Выполняется на обеих (SQL должен быть написан в форме, понятной обеим) |

Файлы выполняются в **алфавитном порядке имён файлов**, поэтому префикс даты должен иметь фиксированную длину, например `YYYYMMDD`, а не `2026-1-3`.

Запуск:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Выполненные файлы записываются в таблицу `plugin_migrations` (первичный ключ `plugin` + `filename`). Опубликованные файлы миграций **не изменяйте** — повторно они не выполняются. Правка не даст никакого эффекта на сайтах, где они уже выполнены, а только сделает структуру таблиц новых сайтов отличной от старых. Нужно что-то изменить — добавьте новый файл.

## Заметки по написанию миграций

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

Несколько советов:

- Без префикса в именах таблиц (ядро тоже использует «голые» имена).
- Нужен номер наружу — добавляйте `unid`, генерируйте его через `\Nomen\Src\Unid::generate()`; автоинкрементный id пользователям не показывайте.
- `user_id` может ссылаться на `users.id` ядра (ссылка, а не изменение), но **не добавляйте ограничения внешнего ключа**: ядро при удалении пользователей не хочет, чтобы плагины его блокировали, поэтому плагин сам прибирается после удаления пользователя или оставляет осиротевшие строки.
- Время всегда `datetime`, не `timestamp` (проблемы с часовыми поясами и 2038 годом в MySQL).
- Индексы стройте под запросы; такие, как `user_id`, нужны почти всегда.

## Команды

Плагины могут регистрировать CLI-команды — для дозаполнения данных, пересборки индексов или одноразовых исправлений:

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

Договорённость о возвращаемом значении:

| Возврат | Вывод |
| --- | --- |
| Строка | Печатается как есть |
| Целое число | `完成（N）` |
| `null` | Ничего не печатается |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Имена команд по обычаю — `<slug>:<действие>`. Обработку параметров делаете сами: в `$argv` лежит вся команда; запись вроде `php bin/nomen plugins example:sync --dry-run` требует, чтобы вы сами разобрали `$GLOBALS['argv']` в функции-обработчике.

## Отличие от миграций ядра

|  | Ядро | Плагин |
| --- | --- | --- |
| Каталог | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Команда | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Таблица записей | Версия записывается в `app_meta` | `plugin_migrations` |
| Кто отвечает | Сопровождающие ядра | Автор плагина |

`upgrade` делает и другие вещи — запись номера версии, дозаполнение данных (например, добор номеров UNID) — плагину об этом думать не нужно.

## Резервная копия

Перед миграцией сделайте резервную копию базы данных; это очевидно, но стоит записать в README плагина:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Не кладите резервную копию в web root**: файлы `.sql` можно будет скачать напрямую.

## Контрольный список

- [ ] Написаны оба файла — `.mysql.sql` и `.sqlite.sql`, оба прогнаны локально
- [ ] Имя файла начинается с `YYYYMMDD_`
- [ ] Нет ALTER по таблицам ядра
- [ ] Нет внешних ключей на таблицы ядра
- [ ] Команда по завершении выдаёт понятный вывод (число или одну фразу)
