<h1>Migracje i polecenia</h1>

Jeśli wtyczka ma przechowywać dane, utwórz **własne tabele**. Struktura tabel rdzenia nie jest API dla wtyczek — zmienia się wraz z wersjami i wtyczki nie powinny jej dotykać.

## Pliki migracji

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Zasada nazewnictwa: `<data>_<co zrobiono>.sql`; jeśli trzeba odróżnić bazy danych, użyj przyrostków `.mysql.sql` / `.sqlite.sql`.

| Przyrostek | Kiedy jest uruchamiany |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` traktowane jak `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Uruchamiany na obu (SQL musi być napisany w formie, którą obie rozpoznają) |

Pliki są wykonywane w **porządku alfabetycznym nazw plików**, więc prefiks daty musi mieć stałą długość, np. `YYYYMMDD` — nie pisz `2026-1-3`.

Uruchamianie:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Wykonane pliki są zapisywane w tabeli `plugin_migrations` (klucz główny `plugin` + `filename`). Opublikowanych plików migracji **nie zmieniaj** — nie zostaną uruchomione ponownie. Zmiana nie ma żadnego wpływu na strony, które już je wykonały, a tylko sprawia, że struktura tabel nowych stron różni się od starych. Chcesz coś zmienić — dodaj nowy plik.

## Uwagi przy pisaniu migracji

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

Kilka rad:

- Bez prefiksu w nazwach tabel (rdzeń też używa gołych nazw).
- Jeśli chcesz wystawić numer na zewnątrz, dodaj `unid` generowany przez `\Nomen\Src\Unid::generate()`; nie wystawiaj użytkownikom id z autoinkrementacją.
- `user_id` może wskazywać `users.id` rdzenia (odniesienie, nie modyfikacja), ale **nie dodawaj kluczy obcych**: rdzeń nie chce być blokowany przez wtyczki przy usuwaniu użytkowników, więc wtyczka sama sprząta po usunięciu użytkownika albo zostawia osierocone wiersze.
- Czas zawsze jako `datetime`, nie `timestamp` (problem stref czasowych i roku 2038 w MySQL).
- Indeksy buduj pod zapytania; takie jak `user_id` są prawie zawsze potrzebne.

## Polecenia

Wtyczki mogą rejestrować polecenia CLI do uzupełniania danych, przebudowy indeksów lub jednorazowych napraw:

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

Umowa co do wartości zwracanej:

| Zwracane | Wynik |
| --- | --- |
| Ciąg znaków | Drukowany dosłownie |
| Liczba całkowita | `完成（N）` |
| `null` | Nic nie jest drukowane |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Nazwy poleceń zwykle mają postać `<slug>:<akcja>`. Obsługę parametrów robisz sam: `$argv` zawiera całe polecenie; zapis taki jak `php bin/nomen plugins example:sync --dry-run` wymaga, abyś sam sparsował `$GLOBALS['argv']` w funkcji obsługującej.

## Różnica względem migracji rdzenia

|  | Rdzeń | Wtyczka |
| --- | --- | --- |
| Katalog | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Polecenie | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Tabela zapisu | Wersja zapisywana w `app_meta` | `plugin_migrations` |
| Kto odpowiada | Opiekunowie rdzenia | Autor wtyczki |

`upgrade` robi też inne rzeczy — zapis numeru wersji, dopełnianie danych (np. numerów UNID) — wtyczka nie musi się tym zajmować.

## Backup

Przed migracją zrób backup bazy danych; to oczywistość, ale warto zapisać to w README wtyczki:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Nie umieszczaj backupu w web root**; pliki `.sql` mogą zostać pobrane bezpośrednio.

## Lista kontrolna

- [ ] Napisane zarówno `.mysql.sql`, jak i `.sqlite.sql`, i oba uruchomione lokalnie
- [ ] Nazwa pliku zaczyna się od `YYYYMMDD_`
- [ ] Brak ALTER na tabelach rdzenia
- [ ] Brak kluczy obcych wskazujących tabele rdzenia
- [ ] Polecenie po zakończeniu daje zrozumiały wynik (liczbę lub jedno zdanie)
