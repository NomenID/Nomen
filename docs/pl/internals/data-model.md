<h1>Model danych</h1>

Jest 30 tabel, a w centrum `users`. Między tabelami **nie ma ograniczeń kluczy obcych** — relacje utrzymuje warstwa aplikacji, dzięki czemu usuwanie użytkowników, przenoszenie bazy ani wgrywanie danych testowych nie blokują żadne ograniczenia. Ceną jest to, że osierocone wiersze trzeba sprzątać samemu.

## Konta

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

Do uprawnień dochodzi tabela `group_rules`: nadpisujące autoryzacje zapisywane na stronie «Uprawnienia» w panelu (grupa × możliwość = zezwól / odmów), powiązane z `user_groups` po nazwie grupy, a nie przypisane do konkretnego użytkownika.

Kilka rzeczy, o które łatwo się potknąć:

- `users.email` to**przestarzałe pole**; prawdziwe dane wielu adresów e-mail są w `user_emails`. Aby ustalić, czy istnieje zweryfikowany adres e-mail, trzeba spojrzeć na oba miejsca.
- `users.unid` to 26-znakowy ULID i **jedyna wartość ujawniana na zewnątrz**; `users.id` pozostaje kluczem głównym z autoinkrementacją — pluginy i haki zawsze widzą int.
- `email_verified` dotyczy tylko głównego adresu e-mail. Gdy konto dziecka nie ma własnego adresu, weryfikacja przechodzi przez rodzica (`FamilyHelper::guardianConfirmed()`).
- Urządzenia są «zapamiętywane, gdy się pojawią», to nie lista zaufanych: `trusted_at` wpływa tylko na decyzję polityki przy weryfikacji dwuetapowej.

## Tożsamości zewnętrzne i sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` to sedno OIDC: **`sub` jest generowane per aplikacja** — ten sam użytkownik dostaje inne sub w różnych aplikacjach, więc aplikacje nie mogą połączyć kont przez sub. Nie wysyłaj `users.id` podmiotom integrującym.

Tożsamość zewnętrzna ze zweryfikowanym adresem e-mail jest automatycznie łączona z kontem o tym samym adresie; bez weryfikacji lub bez podanego adresu tworzone jest nowe konto.

## Otwarta platforma

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

W tabelach tokenów **nie ma tekstu jawnego**. Jawny tekst wraca do aplikacji tylko raz, przy wydaniu; jeśli później go zgubisz, pozostaje tylko ponowna autoryzacja.

## Rodzina i odzyskiwanie

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` zawiera jednorazowy token odzyskiwania (hash) oraz ścieżkę do dokumentów potwierdzających. Po zatwierdzeniu zgłoszenia wysyłany jest jednorazowy link ważny 7 dni; użycie unieważnia go.

## Działanie witryny

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` i `plugin_migrations` **można utracić**: czyszczenie cache nie wpływa na działanie, a jeśli zniknie zapis migracji, następne `plugins migrate` uruchomi ją ponownie (dlatego skrypty migracji muszą być wykonywalne wielokrotnie albo trzeba potwierdzić, że nie zostały jeszcze uruchomione).

## Co trzeba archiwizować

| Tabela | Co się stanie, gdy zginie |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Wszystkie konta znikną |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | Weryfikacja dwuetapowa i biometria użytkowników przestają działać; zostaje tylko proces odzyskiwania |
| `oauth_clients` | Wszystkie podmioty integrujące natychmiast tracą dostęp |
| `site_settings` | Ustawienia panelu wracają do wartości domyślnych z `config/` |
| `activity_logs` / `notifications` | Historia ginie, ale działanie nie zostaje naruszone |

Utrata `cache_items` / `plugin_migrations` jest praktycznie niezauważalna.

## Kompromis UNID

Klucz główny pozostaje int z autoinkrementacją: zmiana klucza głównego ruszyłaby wszystkie powiązane tabele, kontrakty pluginów i parametry haków — zbyt destrukcyjne. Dlatego dodano osobną kolumnę `unid`:

- W `schema.sql` nowej instalacji jest `NOT NULL` i generowany jawnie przez kod wstawiania (`Unid::generate()`).
- Istniejące witryny dostają przy aktualizacji kolumnę**nullable** przez migrację; `Unid::backfill()` w `php bin/nomen upgrade` uzupełnia ją partiami (po 500 wierszy).
- URL-e, logi i CSV w panelu używają UNID; pluginy nadal otrzymują int.

Które tabele mają `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Pozostałe tabele nie ujawniają identyfikatorów na zewnątrz, więc nie dostają go.

## Dwie bazy danych

`database/schema.sql` (MySQL/MariaDB) i `database/schema.sqlite.sql` (SQLite) są **utrzymywane równolegle**; skrypty migracji też występują w parach (`*.mysql.sql` / `*.sqlite.sql`).

Pisząc SQL, zwróć uwagę na różnice między obiema stronami:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | brak |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + walidacja w warstwie aplikacji |

Zmieniając strukturę tabeli, **trzeba zmienić obie wersje**; przed oddaniem uruchom obie lokalnie. CI odpala tylko SQLite (`tests/run.php`); błędy składniowe MySQL musisz sprawdzić lokalnie.

## Zapytania

Pluginy pobierają PDO przez `Database::getInstance()` do zapytań o własne tabele i podążają za sterownikiem witryny:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Trzy zasady:

- **Zawsze używaj prepared statements**; nie wstawiaj danych od użytkownika do SQL.
- Nie odpytuj bazy w pętli (takiej, która pyta ponownie, zanim poprzednie zapytanie się skończy); pobierz wszystko naraz przez `IN (...)` albo użyj cache.
- Do stronicowania dużych tabel używaj `WHERE id < :last ORDER BY id DESC LIMIT n`, nie `LIMIT offset, n` — im głębiej w listę, tym wolniej.
