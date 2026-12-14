<h1>Wiersz poleceń</h1>

`php bin/nomen` to jedyne wejście. Wszystkie polecenia są uruchamiane w katalogu głównym witryny i muszą mieć możliwość odczytania pliku `config/installed.php`.

```bash
php bin/nomen help
```

## Wszystkie polecenia

| Polecenie | Działanie |
| --- | --- |
| `install` | Instalacja z wiersza poleceń (interaktywna) |
| `upgrade` | Uruchamia migracje rdzenia, uzupełnia UNID, aktualizuje rekord wersji |
| `migrate` | Uruchamia tylko migracje rdzenia (bez aktualizacji numeru wersji) |
| `deploy <包.zip> [--dry-run]` | Ręczne wdrożenie: instaluje lokalny pakiet, te same zasady co aktualizacja automatyczna |
| `deploy:exclude` | Wypisuje parametry wykluczeń rsync (zasady z `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | Aktualizacja automatyczna: sprawdź, zainstaluj, zobacz status, wyczyść rekordy błędów |
| `doctor` | Kontrola: baza danych, uprawnienia katalogów, pepper, rozszerzenia, katalogi skórek/wtyczek |
| `plugins list` | Wypisuje trzy stany wtyczek i zarejestrowane przez nie polecenia |
| `plugins migrate [slug]` | Uruchamia migracje wtyczek |
| `plugins <命令>` | Uruchamia polecenia zarejestrowane przez wtyczki (np. `pages:import`) |
| `schedule run` | Uruchamia zaplanowane zadania, których czas nadszedł w tej minucie (crontab wywołuje co minutę) |
| `schedule list` | Wypisuje zadania, czas ostatniego/następnego uruchomienia oraz crontab do dodania |
| `user:passwd <用户>` | Zmienia hasło |
| `user:promote <用户>` | Ustawia jako administratora |
| `user:demote <用户>` | Odbiera uprawnienia administratora |
| `group:assign <用户> <组>` | Dodaje użytkownika do grupy uprawnień (może być wiele grup; uprawnienia są sumą) |
| `group:remove <用户> <组>` | Usuwa z grupy |
| `group:list` | Wypisuje grupy, liczbę członków i rozwinięte uprawnienia |
| `perms:list` | Wypisuje wszystkie zarejestrowane uprawnienia (w tym zarejestrowane przez wtyczki) |
| `auth:reset` | Przywraca włączenie wszystkich pięciu metod logowania (ratunek, gdy wszystko jest wyłączone) |
| `backup [目录]` | Tworzy kopię zapasową bazy danych |
| `restore <文件> [--yes]` | Przywraca bazę danych |

## Typowe scenariusze

### Najpierw kontrola po instalacji

```bash
php bin/nomen doctor
```

Raportuje: czy baza danych jest osiągalna, uprawnienia katalogów, czy pepper ma wartość domyślną, algorytm haszowania haseł (w tym automatyczne obniżenie), opcjonalne rozszerzenia oraz czy katalogi skórek i wtyczek są czytelne. **Uruchom go po zmianie maszyny, po aktualizacji i zanim wydarzy się coś dziwnego.**

### Administrator zamknął sobie dostęp

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` poprosi o podanie nowego hasła bez jego wyświetlania (bez echa).

### Aktualizacja

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` jest idempotentny: uruchomione już migracje nie są uruchamiane ponownie, a UNID uzupełnia tylko puste pola.

### Ręczne wdrożenie (instalacja lokalnego pakietu)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

Używa tego samego `UpdatePackage` co aktualizacja automatyczna: ta sama zasada „których plików nie wolno dotykać" (`src/PackageRules.php`), ta sama próba, ta sama kopia zapasowa plików. Lista „pominięte" wypisana przez `--dry-run` to rzeczy samej witryny (`config/`, `vendor/`, katalog przesyłania…).

Opcje: `--yes` pomija potwierdzenie (dla skryptów), `--sha256=<值>` weryfikuje źródło, `--no-backup` / `--no-migrate` pomija odpowiednie kroki (niezalecane).

Jeśli naprawdę musisz użyć rsync, nie przepisuj parametrów wykluczeń ręcznie:

```bash
php bin/nomen deploy:exclude
```

Wypisuje gotową linię parametrów rsync; zasady mają wspólne źródło z logiką instalacji pakietów. Sedno to jedna zasada: cały katalog `config/` jest wykluczony, dozwolony jest tylko `config/app.php`.

### Polecenia wtyczek

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Zaplanowane zadania

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Na serwerze crontab wywołuje `schedule run` co minutę. Po skonfigurowaniu sprawdź czas „serca" za pomocą `schedule list`; jeśli nie działa, sprawdź zgodnie z wypisaną linią. Szczegóły: [Zaplanowane zadania](ops/schedule.nomen).

### Kopia zapasowa

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Obsługuje tylko bazę danych. Pliki (`config/installed.php`, `.env`, `data/`, katalog przesyłania) wymagają osobnej kopii zapasowej; zobacz [Kopia zapasowa i przywracanie](integrate/backup-restore.nomen).

## Kody wyjścia

| Kod | Znaczenie |
| --- | --- |
| 0 | Sukces |
| 1 | Błąd (sprawdź stderr) |

Zanim połączysz polecenia operatorem `&&` w skrypcie, upewnij się, że poprzednie faktycznie zwraca 0 — `doctor` również zwraca 1, gdy wykryje problemy.

## W CI / kontenerach

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` jest interaktywny; w kontenerach wygodniej jest użyć zmiennych środowiskowych + `installed.php` utworzonego przez instalator.

## Pułapki

- **Uruchomienie w złym katalogu**: `bin/nomen` szuka konfiguracji na podstawie `dirname(__DIR__)`; `php /path/bin/nomen` uruchomione skądinąd też działa, ale upewnij się, że `config/` jest obok.
- **Brak kopii zapasowej przed `upgrade`**: zmienia strukturę tabel; w razie problemów można polegać tylko na kopii zapasowej.
- **`restore` nadpisuje bez potwierdzenia**: domyślnie pyta; `--yes` to pomija. Używaj `--yes` w skryptach ze szczególną ostrożnością.
- **CLI i FPM nie używają tego samego PHP**: rozszerzenia i wersje mogą się różnić. Porównaj `which php` z wersją FPM w panelu.

## Lista kontrolna

- [ ] Uruchomiono `doctor` po instalacji
- [ ] Wykonano kopię zapasową przed aktualizacją
- [ ] Sprawdzono kody wyjścia w skryptach
- [ ] Logowanie działa po `user:passwd`
