<h1>Lista kontrolna aktualizacji i wydania</h1>

Kod gotowy, pakiet zbudowany — krokiem, na którym naprawdę dochodzi do awarii, jest 'wdrożenie' (deployment). Przejdź tę listę kontrolną po kolei, a powstrzymasz większość incydentów.

## 1. Przed wydaniem

- [ ] `git status` czyste, bez obcych plików tymczasowych (`.tmp_*`, skrypty debug)
- [ ] Numer wersji zmieniony tylko w jednym miejscu: `version` w `config/app.php`
- [ ] `php code-scripts/docgen.php --check` przechodzi
- [ ] `php docs-internal/i18n/extract.php --check` przechodzi
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` nie zgłasza błędów składni
- [ ] Jeśli zmieniono frontend, został zbudowany (`npm run build`), a wynik jest w `public/assets/dist/`
- [ ] Pakowanie: `php code-scripts/build-dist.php --priority=normal --min-supported=<minimalna wspierana wersja>` (dodaj `--skip-frontend`, jeśli frontend się nie zmienił)
- [ ] `dist/release.json` umieszczony jako `data/releases.json` na oficjalnej stronie (czyta to kanał automatycznych aktualizacji)
- [ ] Pakiet zawiera `vendor/` i `public/assets/dist/` (gdy ich brak, pakiet jest znacznie mniejszy — widać to od razu)
- [ ] Pakiet zawiera `.nomen-package.json` (automatyczne aktualizacje używają go do weryfikacji manifestu plików)
- [ ] Rozmiar pakietu zbliżony do poprzedniej wersji (zbyt duża różnica oznacza, że czegoś brakuje)

## 2. Wgrywanie

### Preferowane: niech program zainstaluje sam (zalecane)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Przechodzi przez ten sam `UpdatePackage` co automatyczne aktualizacje: te same zasady 'których plików nie wolno dotykać', ten sam dry run, ta sama kopia zapasowa i rollback. Lista 'pominięte', którą wypisuje `--dry-run`, to dokładnie rzeczy należące do witryny (`config/`, `vendor/`, katalogi wgrywania…); ani jeden bajt nie zostanie ruszony. Ta ścieżka **nie wymaga zapamiętywania listy wykluczeń**.

Dodaj `--sha256=<wartość>`, aby przy okazji zweryfikować pochodzenie pakietu; bez tego używana jest wartość policzona lokalnie i gwarantowana jest tylko spójność pakietu.

### Alternatywa: rsync (tylko przy potrzebie precyzyjnej kontroli)

Jedyną pułapką ręcznego rsync jest to, że `--delete` traktuje jednocześnie 'jest w pakiecie i na stronie, ale inna wersja' oraz 'jest na stronie, ale nie ma go w pakiecie'. **Nie przepisuj listy wykluczeń ręcznie** — wygeneruj ją poleceniem:

```bash
php bin/nomen deploy:exclude
```

Wyjście zawiera jeden wiersz gotowych argumentów rsync. Zasady pochodzą z `src/PackageRules.php`, są współdzielone z automatycznymi aktualizacjami, więc nie mogą się rozjechać. Sedno jest jedno: `config/` wykluczyć w całości, przepuścić tylko `config/app.php` (to tędy trafiają numer wersji i nowe klucze konfiguracji).

Jakąkolwiek ścieżkę wybierzesz, przed wgraniem:

- [ ] Zrób kopię zapasową wersji produkcyjnej: baza + pliki, **kopia w `/tmp`, nie w web root**
- [ ] Jeśli strona ma włączone automatyczne aktualizacje, najpierw upewnij się, że w `data/updates/` nie ma trwającej aktualizacji (`update.lock` / `maintenance.json`), albo tymczasowo wyłącz główny przełącznik, żeby ręczne wdrożenie i automatyczne aktualizacje się nie zderzyły
- [ ] Porównaj md5 plików produkcyjnych, aby potwierdzić, że nikt inny nie wprowadza zmian (równoległe zmiany są częste)

## 3. Kolejność wgrywania

1. **Najpierw zasoby, potem szablony**. Wgraj wszystkie CSS/JS, a na końcu dopiero szablony odwołujące się do nowego `?v=`. Odwrotnie powstanie sytuacja 'szablon odwołuje się do nowej wersji, zasoby są jeszcze stare', a odwiedzający dostaną stare bajty.
1. Pliki rozpakowane z pakietu mają uprawnienia 666; po wgraniu ujednolić wszystkie:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Po wgraniu weryfikuj md5 plik po pliku — nie polegaj tylko na kodzie wyjścia rsync.

## 4. Po wdrożeniu

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` pokazuje nowy numer wersji
- [ ] Strona główna / logowanie / dokumentacja / strona wersji — wszystko 200
- [ ] Zasoby wtyczek 200 (`/plugin-assets/<slug>/...`)
- [ ] W logu błędów nie ma nowych `[nomen]` / `[Plugins]`
- [ ] Zaloguj się raz (naprawdę wejść), nie tylko zobaczyć, że strona się otwiera
- [ ] Panel administracyjny się otwiera, a dane pulpitu wyglądają poprawnie

## 5. CDN

- [ ] `?v=` zasobów statycznych się zmienił, a `cf-cache-status` nie jest starym `HIT`
- [ ] Strony HTML są `DYNAMIC` (nie cache'owane)
- [ ] Po nadpisaniu pliku o tej samej nazwie (np. `nomen-x.y.z.zip`) publiczny sha256 zgadza się z originem; jeśli nie, poproś użytkownika o wyczyszczenie tego URL w panelu CF

## 6. Rollback

Pomyśl o tym, zanim cokolwiek ruszysz:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Migracje mogą nie dać się cofnąć** (dodanie kolumny da się znieść, usunięcie nie). Dlatego destrukcyjne migracje idą w osobnej wersji — najpierw wyślij rundę 'tylko dodawanie, bez usuwania'.
- Po rollbacku uruchom `php bin/nomen upgrade`, aby wyrównać zapis wersji; inaczej `/api/version` poda zły numer.

## 7. Notatki do wydania

Dziennik zmian dla użytkowników jest grupowany według 'Dodano / Ulepszono / Naprawiono', każdy wpis to jedno proste zdanie o **zmianie, którą użytkownik może odczuć** — bez tytułów commitów, bez nazw wewnętrznych modułów.

Na końcu dołącz fakty o artefakcie: nazwa pliku, rozmiar, SHA-256, adres pobierania.

## Częste incydenty i zapobieganie

| Incydent | Zapobieganie |
| --- | --- |
| Usunięto prywatne pliki witryny (`config/home-*.php`, ręcznie zainstalowane zależności w `vendor/`) | Najpierw sprawdź przez `php bin/nomen deploy --dry-run`; nie łącz `rsync --delete` z ręcznie przepisaną listą |
| Katalogi wgrywania usunięte przez `--delete` | Jeśli koniecznie rsync: wygeneruj argumenty przez `php bin/nomen deploy:exclude` i najpierw sprawdź 'would delete' w `--dry-run` |
| `config/installed.php` / `config/plugins.php` nadpisane | Oba są w `PackageRules::PROTECTED_FILES`; instalacja pakietu nigdy ich nie dotyka |
| Po wdrożeniu zniknęły wszystkie style | Najpierw zasoby, potem szablony; sprawdź, czy `/plugin-assets/` jest przepuszczany |
| Migracja zawiodła w połowie | Najpierw kopia zapasowa; pisz migracje jako re-entrant |
| Tylko we własnej przeglądarce widać nowość | Sprawdź CDN i `?v=` |
| Zapomniano uruchomić migracje | `bin/nomen deploy` uruchomi je automatycznie; przy ręcznym wgrywaniu zawsze je dodaj, a na koniec curl numer wersji |
