# Tabele bazy danych: konta i tożsamość

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne edycje zostaną nadpisane.
>
> Źródło: `database/schema.sql` i `docs-internal/docmeta/tables.json`

## Konta i tożsamość

### users

Główna tabela kont. Jeden wiersz na konto; hash hasła, status, rola i przełącznik TOTP znajdują się tutaj.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny automatycznie inkrementowany |
| `unid` | CHAR(26) | Nie | — | Publiczny identyfikator (26-znakowy ULID; tylko on jest pokazywany w interfejsie) |
| `oauth_id` | VARCHAR(100) | Tak | NULL | Zewnętrzny ID pozostały po wczesnym logowaniu przez stronę trzecią; późniejsze integracje idą przez `user_identities` |
| `username` | VARCHAR(32) | Nie | — | Nazwa logowania, unikalna; interfejs woli pokazywać `display_name` |
| `email` | VARCHAR(255) | Tak | NULL | Główny e-mail (stara kolumna; rzeczywiste dane wielu e-maili są w `user_emails`) |
| `country` | CHAR(2) | Tak | NULL | Kod kraju / regionu; zbierany tylko, gdy opcjonalna funkcja `country` jest włączona |
| `birth_date` | DATE | Tak | NULL | Data urodzenia; uczestniczy w ustalaniu wieku zgody |
| `gender` | VARCHAR(30) | Tak | NULL | Płeć; dozwolone wartości są zdefiniowane w `config/genders.php` |
| `locale` | VARCHAR(16) | Tak | NULL | Preferencja językowa konta; ma pierwszeństwo przed językiem przeglądarki |
| `skin` | VARCHAR(32) | Tak | NULL | Skórka wybrana przez konto; niezalogowane urządzenia używają domyślnej skórki serwisu |
| `timezone` | VARCHAR(64) | Tak | NULL | Osobista strefa czasowa (nazwa IANA); gdy pusta, podąża za strefą czasową serwisu z `config/time.php` |
| `dashboard_order` | TEXT | Tak | — | — |
| `admin_columns` | TEXT | Tak | — | Preferencja kolumn dla listy użytkowników w panelu administracyjnym (tablica JSON); czytana tylko w obszarze administracyjnym, bez wpływu na frontend |
| `password_hash` | VARCHAR(255) | Nie | '' | Hash hasła (z pieprzem z `config/app.php`) |
| `display_name` | VARCHAR(64) | Tak | NULL | Nazwa wyświetlana; gdy pusta, interfejs wraca do nazwy użytkownika |
| `avatar` | VARCHAR(512) | Tak | NULL | URL awatara; przesłane są przechowywane w `public/assets/avatars/` |
| `bio` | TEXT | Tak | — | Opis profilu |
| `email_verified` | TINYINT(1) | Nie | 0 | Czy główny e-mail jest zweryfikowany; niezweryfikowane konta są blokowane na `/activate` |
| `email_send_disabled` | TINYINT(1) | Nie | 0 | — |
| `email_verify_token` | VARCHAR(64) | Tak | NULL | Token aktywacji rejestracji (jednorazowy) |
| `email_verify_token_expires_at` | DATETIME | Tak | NULL | Czas wygaśnięcia tokenu aktywacji |
| `email_verify_last_sent_at` | DATETIME | Tak | NULL | Kiedy ostatnio ponownie wysłano e-mail aktywacyjny; używany do ograniczania tempa |
| `pending_email` | VARCHAR(255) | Tak | NULL | Nowy adres przechowywany podczas zmiany e-maila; zapisywany do `user_emails` dopiero po weryfikacji |
| `pending_email_token` | VARCHAR(64) | Tak | NULL | Token potwierdzenia zmiany e-maila |
| `pending_email_token_expires_at` | DATETIME | Tak | NULL | Czas wygaśnięcia tokenu zmiany e-maila |
| `status` | TINYINT(1) | Nie | 1 | 1 włączone, 0 wyłączone; wyłączone konta są zawsze odrzucane przy logowaniu |
| `role` | ENUM('USER','ADMIN') | Nie | user | `user` lub `admin` |
| `created_by` | INT | Tak | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Nie | new_device | Polityka weryfikacji dwustopniowej: `every_login` wymaga jej przy każdym logowaniu, `new_device` tylko na nowych urządzeniach |
| `two_factor_disabled` | TINYINT(1) | Nie | 0 | — |
| `last_login_at` | DATETIME | Tak | NULL | Czas ostatniego logowania; zapisywany tylko przy udanym logowaniu |
| `last_login_ip` | VARCHAR(45) | Tak | NULL | Ostatnie IP logowania |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |
| `password_reset_code` | VARCHAR(6) | Tak | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Tak | NULL | Czas |

Indeksy: unikalny `uk_unid` (unid); klucz główny `PRIMARY` (id); unikalny `username` (username); unikalny `email` (email); unikalny `uk_oauth_id` (oauth_id); zwykły `idx_email` (email); zwykły `idx_username` (username); zwykły `idx_email_verify_token` (email_verify_token); zwykły `idx_pending_email_token` (pending_email_token); zwykły `idx_created_by` (created_by)

### user_activity

Ostatni czas aktywności i IP. Zapisywane przez zalogowane żądania w interwale ograniczania tempa z `config/activity.php`; lista online w panelu administracyjnym również czyta tę tabelę i nie zmienia `users.updated_at`.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `last_active_at` | DATETIME | Nie | — | Czas |
| `last_active_ip` | VARCHAR(45) | Tak | NULL | IP przy ostatniej aktywności; pokazywany tylko na stronie szczegółów w panelu administracyjnym |

Indeksy: klucz główny `PRIMARY` (user_id); zwykły `idx_last_active` (last_active_at)

### user_emails

E-maile konta. Konto może mieć kilka e-maili, z których jeden jest główny; logowanie, powiadomienia i odzyskiwanie sprawdzają status weryfikacji tutaj.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny automatycznie inkrementowany |
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `email` | VARCHAR(255) | Nie | — | — |
| `is_primary` | TINYINT(1) | Nie | 0 | — |
| `verified` | TINYINT(1) | Nie | 0 | — |
| `verify_token` | VARCHAR(64) | Tak | NULL | — |
| `verify_token_expires_at` | DATETIME | Tak | NULL | Czas |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `verified_at` | DATETIME | Tak | NULL | Czas |
| `secondary_email` | VARCHAR(255) | Tak | — | — |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uniq_user_email` (user_id, email); unikalny `uniq_secondary_email` (secondary_email); zwykły `idx_email` (email)

### pending_registrations

Rejestracje oczekujące na aktywację. Przechowywane tutaj po wypełnieniu formularza rejestracyjnego, zanim kliknięto link aktywacyjny; usuwane po aktywacji lub wygaśnięciu.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | BIGINT | Nie | — | Klucz główny automatycznie inkrementowany |
| `email` | VARCHAR(255) | Nie | — | — |
| `username` | VARCHAR(32) | Nie | — | — |
| `password_hash` | VARCHAR(255) | Nie | — | Hash hasła (z pieprzem z `config/app.php`) |
| `country` | CHAR(2) | Tak | NULL | — |
| `birth_date` | DATE | Tak | NULL | — |
| `gender` | VARCHAR(30) | Tak | NULL | — |
| `is_under_16` | TINYINT(1) | Nie | 0 | — |
| `code_hash` | CHAR(128) | Nie | — | — |
| `attempts` | TINYINT | Nie | 0 | — |
| `last_sent_at` | DATETIME | Tak | NULL | Czas |
| `expires_at` | DATETIME | Nie | — | Czas |
| `ip_address` | VARCHAR(45) | Tak | NULL | IP klienta |
| `user_agent` | VARCHAR(500) | Tak | NULL | User agent klienta |
| `created_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | DATETIME | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_email` (email); zwykły `idx_expires` (expires_at)

### user_devices

Urządzenia, które się logowały. Rozróżniane po `device_id`; zapisywane są IP i UA, a niepusty `trusted_at` oznacza, że administrator serwisu lub użytkownik zaufał temu urządzeniu.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny automatycznie inkrementowany |
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `device_id` | VARCHAR(64) | Nie | — | — |
| `device_name` | VARCHAR(200) | Nie | '' | — |
| `ip_address` | VARCHAR(45) | Nie | '' | IP klienta |
| `user_agent` | TEXT | Tak | — | User agent klienta |
| `first_seen_at` | TIMESTAMP | Tak | CURRENT_TIMESTAMP | Czas |
| `last_seen_at` | TIMESTAMP | Tak | NULL | Czas |
| `trusted_at` | TIMESTAMP | Tak | NULL | Czas |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_device` (user_id, device_id)

### user_biometrics

Poświadczenia WebAuthn / biometryczne. Klucz publiczny jest przechowywany tutaj, klucz prywatny zostaje na urządzeniu użytkownika, a logowanie wykonuje jedną weryfikację podpisu.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | BIGINT | Nie | — | Klucz główny automatycznie inkrementowany |
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `credential_id` | TEXT | Nie | — | — |
| `public_key` | TEXT | Nie | — | — |
| `sign_count` | INT | Tak | 0 | — |
| `transports` | TEXT | Tak | — | — |
| `device_type` | VARCHAR(50) | Tak | NULL | — |
| `revoked` | TINYINT | Tak | 0 | — |
| `created_at` | DATETIME | Tak | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); zwykły `idx_user_id` (user_id)

### user_totp_secrets

Klucze i stan włączenia weryfikacji dwustopniowej (TOTP). Klucze są w osobnej tabeli; usunięcie wiersza równa się wyłączeniu weryfikacji dwustopniowej tego konta.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny automatycznie inkrementowany |
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `secret` | VARCHAR(64) | Nie | — | — |
| `verified` | TINYINT(1) | Nie | 0 | — |
| `created_at` | TIMESTAMP | Tak | CURRENT_TIMESTAMP | Czas utworzenia |
| `updated_at` | TIMESTAMP | Tak | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (id); unikalny `uk_user` (user_id)

### user_recovery_codes

Zapasowe kody odzyskiwania. Każdy kod jest jednorazowy; po użyciu odnotowuje się czas, a gdy wszystkie się wyczerpią, trzeba wygenerować nowe.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny automatycznie inkrementowany |
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `code_hash` | VARCHAR(255) | Nie | — | — |
| `batch_id` | VARCHAR(32) | Nie | — | — |
| `used_at` | TIMESTAMP | Tak | NULL | Czas |
| `created_at` | TIMESTAMP | Tak | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); zwykły `idx_user` (user_id); zwykły `idx_user_used` (user_id, used_at); zwykły `idx_batch` (batch_id)

### user_temp_keys

Tymczasowe klucze. Jednorazowe poświadczenia wydawane w sytuacjach, gdy wpisywanie hasła jest niewygodne; wygasają i przestają działać.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `id` | INT | Nie | — | Klucz główny automatycznie inkrementowany |
| `user_id` | INT | Nie | — | Konto właściciela (`users.id`) |
| `key_hash` | VARCHAR(255) | Nie | — | — |
| `label` | VARCHAR(50) | Tak | NULL | — |
| `expires_at` | DATETIME | Nie | — | Czas |
| `last_used_at` | DATETIME | Tak | NULL | Czas |
| `created_at` | DATETIME | Tak | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (id); zwykły `idx_user_temp_keys_user` (user_id); zwykły `idx_user_temp_keys_expires` (expires_at)

### user_groups

Przynależność użytkowników do grup uprawnień. Użytkownik może należeć do kilku grup jednocześnie, a uprawnienia się sumują; grupy ukryte (`*` / `user`) nie są tutaj zapisywane.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `user_id` | INT | Nie | — | ID konta, odpowiada `users.id` |
| `grp` | VARCHAR(64) | Nie | — | Nazwa grupy. Grupy i ich domyślne nadania są zdefiniowane w `config/permissions.php` |
| `granted_by` | INT | Nie | 0 | ID konta, które dokonało nadania; 0 oznacza zapis przez instalatora lub wiersz poleceń |
| `granted_at` | TIMESTAMP | Nie | CURRENT_TIMESTAMP | Czas nadania |

Indeksy: klucz główny `PRIMARY` (user_id, grp); zwykły `idx_user_groups_grp` (grp)

### group_rules

Reguły nadpisujące zapisywane na stronie «Uprawnienia» w panelu administracyjnym; mają pierwszeństwo przed wartościami domyślnymi z `config/permissions.php`, a usunięcie wiersza wraca do konfiguracji.

> `allowed` = 0 to wyraźna odmowa i ma pierwszeństwo nad zezwoleniem jakiejkolwiek innej grupy.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Nie | — | Nazwa grupy |
| `ability` | VARCHAR(128) | Nie | — | Nazwa uprawnienia, np. `users.manage`; obsługuje też symbole wieloznaczne `*` i `users.*` |
| `allowed` | TINYINT | Nie | 1 | 1 zezwól, 0 odmów |
| `updated_at` | TIMESTAMP | Nie | CURRENT_TIMESTAMP | Czas ostatniej modyfikacji |

Indeksy: klucz główny `PRIMARY` (grp, ability)

### permission_groups

Niestandardowe grupy uprawnień utworzone na stronie „Uprawnienia” w panelu administracyjnym; grupy wbudowane nadal definiuje się w `config/permissions.php`.

> Przynależność jest w `user_groups`, reguły zdolności w `group_rules`; usuwać można tylko puste grupy.

| Kolumna | Typ | Dopuszczający NULL | Domyślna | Opis |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Nie | — | Nazwa grupy, unikalna; małe litery, cyfry i myślniki |
| `label` | VARCHAR(191) | Nie | — | Nazwa grupy wyświetlana w panelu administracyjnym |
| `created_by` | INT | Nie | 0 | id konta twórcy |
| `created_at` | TIMESTAMP | Nie | CURRENT_TIMESTAMP | Czas utworzenia |

Indeksy: klucz główny `PRIMARY` (name)
