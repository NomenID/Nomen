<h1>Kopia zapasowa i przywracanie</h1>

Kopia zapasowa obejmuje dwie części: **bazę danych** i **pliki**. Przywrócić można nawet mając tylko jedną z nich, ale coś się straci — bez bazy danych znikną wszystkie konta; bez plików znikną awatary, materiały dowodowe i cała konfiguracja witryny.

## Co jest w bazie danych

Tabele, które należy kopiować: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Można odtworzyć: `cache_items` (pamięć podręczna) i `plugin_migrations` (rekordy migracji; jeśli zginą, migracje zostaną uruchomione ponownie).

## Co jest w plikach

| Ścieżka | Co się stanie, jeśli zginie |
| --- | --- |
| `config/installed.php` | Informacje o instalacji, dane logowania do DB i pepper przepadną; witryna staje się od razu nieużywalna |
| `.env` | Nadpisania środowiskowe znikną i nastąpi powrót do wartości domyślnych (może wyglądać jak „zresetowana konfiguracja”) |
| `data/` | Klucz prywatny OIDC, kopie zapasowe i pliki pamięci podręcznej; **utrata klucza prywatnego OIDC równa się wymianie klucza** — wszystkie wydane id\_tokeny nie przejdą weryfikacji |
| `public/assets/avatars/` | Awatary użytkowników |
| `public/assets/recovery/` | Materiały dowodowe do zgłoszeń odzyskiwania |
| `public/assets/develops/` | Ikony witryny i ikony dostawców |
| `config/plugins/*.json` | Konfiguracja wtyczek (ścieżki punktów montowania itd.) |
| `config/skins.php` | Wybór skórki |

`vendor/` i `public/assets/dist/` nie wymagają kopii — są w pakiecie wydania.

## Korzystanie z CLI

```bash
php bin/nomen backup                  # domyślnie zapisuje do data/backups/
php bin/nomen backup /tmp/nomen-bak    # wskazanie katalogu
```

Eksportowana jest tylko baza danych: MySQL daje plik `.sql`, a SQLite plik `.sqlite`. Plik ostrzeże, że „zawiera wszystkie konta i hasła-hashe całej witryny — nie umieszczaj go w katalogu web”.

Przywracanie:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <plik> --yes      # nie pyta już o potwierdzenie
```

Przywracanie**nadpisuje istniejące dane**, więc najpierw zatrzymaj witrynę — albo przynajmniej wstrzymaj zapisy.

## Ręczna kopia zapasowa (bezpieczniejsza)

CLI obsługuje tylko bazę danych; na hoście częściej używa się tego zestawu:

```bash
# 1. baza danych
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<użytkownik> -p<pw> <nazwa bazy> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. pliki (z wyłączeniem tych, których nie trzeba kopiować)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` sprawia, że InnoDB eksportuje spójny snapshot bez blokowania tabel — **nie usuwaj go**.
- Plików kopii**nie wolno nigdy umieszczać w web root** — plik `.sql` może zostać pobrany bezpośrednio.
- Zaraz po eksporcie sprawdź rozmiar: plik `.sql` o wielkości kilku KB jest praktycznie pusty (błędne dane logowania lub nazwa bazy).

## Witryny SQLite

`database/nomen.sqlite` to**pojedynczy plik** — wystarczy go skopiować, ale upewnij się, że nic nie zapisuje:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Użyj `.backup` zamiast `cp` — skopiowanie za pomocą `cp` bazy, do której właśnie się zapisuje, może dać niespójny wynik.

## Ćwiczenia przywracania

Kopia bez ćwiczenia to brak kopii. **Raz na kwartał przeprowadź je w środowisku testowym**:

1. Utwórz nową pustą bazę danych i zaimportuj plik `.sql`.
1. Wskaż na nią sekcję `db` w `config/installed.php` (albo skopiuj całą witrynę).
1. Otwórz stronę główną i potwierdź, że działa.
1. Zaloguj się raz znanym kontem — **ten krok pokaże, czy pepper się zgadza**. Przy złym pepper wszystkie hasła nie przejdą weryfikacji.
1. Otwórz `/special/version` i sprawdź, czy numer wersji zgadza się z dniem kopii.

Krok 4 jest najczęściej pomijany: baza została skopiowana, a pliki nie, albo pepper w `installed.php` nie jest tym użytym do hashy haseł w bazie — witryna się otwiera, ale nikt nie może się zalogować.

## Kolejność przywracania

```
1. Zatrzymaj witrynę (lub tryb konserwacji)
2. Przywróć pliki (na razie nie ruszaj config/installed.php, chyba że też przywracasz go z kopii)
3. Przywróć bazę danych
4. Wyczyść pamięć podręczną (data/cache/ lub z panelu administracyjnego)
5. php bin/nomen upgrade        # kopia może być starsza niż kod; uruchom migracje
6. Uruchom witrynę; sprawdź stronę główną / logowanie / stronę wersji
```

Krok 5 jest nie do pominięcia: kopia jest z zeszłego tygodnia, kod z dzisiaj, a między nimi mogą być nowe migracje. `upgrade` je uzupełni.

## Kopie poza maszyną i przechowywanie

- Trzymaj co najmniej trzy kopie: lokalną, na innym komputerze i w magazynie obiektowym.
- Politykę przechowywania ustal według „jak długo w najgorszym wypadku zajęłoby zauważenie problemu”; typowy układ to 7 kopii dziennych + 4 tygodniowe + 12 miesięcznych.
- **Kopie należy szyfrować**. Zawierają wszystkie konta i hashe haseł całej witryny; hashe haseł są co prawda hashami, ale wyciek razem z pepper to katastrofa.
- Umieść datę w nazwie pliku kopii; nie nadpisuj tej samej kopii.

## Lista kontrolna

- [ ] Skopiowane są i baza danych, i pliki
- [ ] `config/installed.php` i `.env` są w kopii
- [ ] `data/` (wraz z kluczem prywatnym OIDC) jest w kopii
- [ ] Katalogi przesyłania są w kopii
- [ ] Kopia nie jest w web root
- [ ] Przeprowadzono ćwiczenie przywracania i można się zalogować
- [ ] Kopia ma egzemplarz poza maszyną
