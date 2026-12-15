<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Wolna galaktyka kont.

Nomen to wolne oprogramowanie, które zapewnia system kont dla Twoich witryn: rejestracja, logowanie i autoryzacja — wszystkim się zajmuje. Wdrożysz jedną instancję, a kilka Twoich witryn może korzystać z tych samych kont — użytkownicy zachowują jedną tożsamość i nigdy nie muszą rejestrować się ponownie na każdej witrynie.

Dane kont są przechowywane na Twoim własnym serwerze i nigdy nie przechodzą przez podmiot trzeci. Kod jest wydawany na licencji GPL-3.0-only, więc możesz go samodzielnie wdrażać, modyfikować i rozpowszechniać.

Stos technologiczny to PHP + MySQL / MariaDB / SQLite.

## Oficjalne instancje

- [nomenid.org](https://nomenid.org/): oficjalna witryna z dokumentacją na miejscu (`/w`), plikami do pobrania i informacjami o wersjach
- [id.caellab.com](https://id.caellab.com/)

Obie instancje działają na tym samym rdzeniu.

## Jak to działa

Nomen zajmuje się tylko kontami i tożsamością; każda podłączona witryna prowadzi własną działalność. Gdy użytkownik loguje się na witrynie A, jest przekierowywany do Nomen, aby dokończyć uwierzytelnianie, po czym wraca na witrynę A z wynikiem; na witrynie B tożsamość, z którą już się zalogował, działa od razu.

Witryny łączą się z Nomen przez OAuth 2.0. Standardowy klient OIDC również może połączyć się bezpośrednio, czytając dokument wykrywania (`/.well-known/openid-configuration`).

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

To, czy witryna korzysta z Nomen i czy udostępnia konta innym witrynom, decyduje administrator tej witryny.

## Szybki start

1. Pobierz odpowiednią wersję z [pakietu wydaniowego](https://dl.caellab.com/file/nomen/) i rozpakuj ją do katalogu swojej witryny
1. Ustaw katalog główny (Web Root) na `public/`
1. Otwórz witrynę i ukończ kreatora instalacji

Można też zainstalować z wiersza poleceń: `php bin/nomen install`.

Po zakończeniu instalacji, a także po każdej aktualizacji, nazwa hosta witryny, wersja i typ zdarzenia (instalacja / aktualizacja) są jednorazowo raportowane do nomenid.org; witryny zainstalowane na lokalnej maszynie lub w sieci prywatnej nie wysyłają raportów. Jeśli nie chcesz raportowania, ustaw `enabled` na `false` w `config/report.php` — przed instalacją lub przed aktualizacją, obie opcje działają.

Nginx wymaga dodania reguły przepisywania adresów; środowisko serwera, zadania cron i aktualizacje opisano w sekcji [Wdrożenie](#wdrozenie) poniżej. Pozostałe szczegóły znajdują się w [INSTALL.nomen](INSTALL.nomen).

## Funkcje

**Konta**

- Do jednej nazwy użytkownika można przypisać maksymalnie 5 adresów e-mail, z których jeden jest ustawiany jako preferowany
- Sześć metod logowania: hasło, kod weryfikacyjny e-mail, klucz tymczasowy, Passkey (WebAuthn), logowanie przez zewnętrznych dostawców i logowanie kodem QR
- Logowanie przez zewnętrznych dostawców obsługuje GitHub, Google, Microsoft i CaelLabID oraz może łączyć się z dowolnym standardowym dostawcą OAuth 2.0
- Sesja logowania pozostaje aktywna domyślnie przez 30 dni, przedłużana przy każdym użyciu, maksymalnie do 90 dni. Gdy zaznaczono „To urządzenie publiczne”, sesja działa tylko przez czas sesji przeglądarki
- Przeglądaj aktywne urządzenia i wylogowuj pojedynczą sesję
- Awatar, preferencje języka i skórki, zarządzanie adresami e-mail, zmiana hasła i usuwanie konta

**Bezpieczeństwo**

- Logowanie bez hasła za pomocą Passkey; do weryfikacji dwuetapowej można użyć TOTP, kodu weryfikacyjnego e-mail, hasła konta lub włączonego logowania przez zewnętrznych dostawców, a kody odzyskiwania są zawsze dostępne
- Metody logowania i metody weryfikacji dwuetapowej można włączać i wyłączać pojedynczo w panelu administracyjnym; można też ustawić domyślną metodę logowania dla witryny, a wtyczki mogą rejestrować nowe metody
- Gdy poświadczenia zostaną utracone, działa procedura wniosków o odzyskanie: użytkownik składa wniosek, administrator go weryfikuje, a po zatwierdzeniu wysyłany jest jednorazowy link do odzyskania
- Arytmetyczna CAPTCHA, ograniczanie tempa logowania i interfejsów API oraz nagłówki bezpieczeństwa odpowiedzi, takie jak CSP

**Tożsamość i interfejsy API dla podmiotów zewnętrznych**

- Przepływ kodu autoryzacyjnego OAuth 2.0, z PKCE ograniczonym do S256
- OpenID Connect: `/oidc/jwks.json`, z nonce w id\_token
- `/api/userinfo` zwraca zgodnie z przyznanym zakresem (scope) `sub`, nazwę użytkownika, nazwę wyświetlaną, awatar i adres e-mail
- Deweloperzy mogą tworzyć własne aplikacje na otwartej platformie oraz konfigurować adresy zwrotne i zakresy
- Tylko do odczytu API witryny: `/nomen-api`
- Klucze bota (opcjonalnie): wydawaj ograniczone klucze skryptom, CI i podłączonym witrynom, autoryzowane według platformy i zakresu, z opcjonalnymi listami dozwolonych witryn i datami ważności; można je cofnąć w dowolnym momencie

**Rodzina i ochrona nieletnich (opcjonalnie)**

- Mechanizm zgody rodzica wymagający adresu e-mail rodzica
- Rodzice mogą zresetować hasło dziecka i tymczasowo zablokować konto, ale nie widzą innych danych osobowych dziecka
- Zasady wieku zgody są stosowane zgodnie z krajem lub regionem wybranym podczas rejestracji

**Dokumentacja i wyszukiwanie**

- Wbudowane strony dokumentacji: treść można pisać w Markdown lub NomenCode; dostępny jest spis treści, pasek boczny z drzewem stron oraz nawigacja poprzednia/następna; każda zmiana zachowuje migawkę z porównaniem wiersz po wierszu. Dokumenty można importować, a mapa witryny (sitemap) jest generowana automatycznie
- Wyszukiwanie w witrynie domyślnie korzysta z bazy danych i można je przełączyć na Meilisearch, OpenSearch lub Elasticsearch
- Powiadomienia w witrynie

**Zarządzanie i utrzymanie**

- Panel administracyjny jako aplikacja Vue single-page: strony użytkowników, aplikacji, punktów końcowych, wniosków o odzyskanie, uprawnień, dzienników, terminala, ustawień witryny i wtyczek
- Uprawnienia administracyjne są przypisywane grupami: skonfiguruj możliwości grupy na stronie „Uprawnienia” i zaznacz grupy w danych użytkownika — menu i interfejsy API działają wtedy razem
- Możliwości instalowania aktualizacji, uruchamiania zadań cron, czyszczenia dzienników, usuwania dowolnego konta i otwierania terminala nie można przyznać za pomocą symbolu wieloznacznego `*` — trzeba je zaznaczyć grupie osobno; grupa `superadmin` ma je wszystkie, a administrator utworzony podczas instalacji jest jej członkiem
- Administratorzy z uprawnieniem do terminala mogą wpisać `sudo` na stronie „Terminal” w panelu administracyjnym, aby wejść do Nomen Sudo Mode: otwórz link weryfikacyjny i zweryfikuj się za pomocą Passkey, TOTP, kodu weryfikacyjnego e-mail lub hasła. `php bin/nomen sudo` na serwerze otwiera ten sam zestaw poleceń
- Panel administracyjny może tworzyć konta, resetować hasła i wyłączać weryfikację dwuetapową konta; konta utworzone przez siebie w ciągu ostatnich 3 dni można usunąć, a wszystko inne usuwa się w Nomen Sudo Mode
- Dziennik aktywności jest podzielony na cztery poziomy ważności, z filtrowaniem według poziomu, typu, wykonawcy i celu, z porównaniem pól przed/po oraz eksportem do CSV
- Kontrola stanu witryny: PHP i rozszerzenia, baza danych, uprawnienia do katalogów, cron, e-mail, pamięć podręczna, aktualizacje, dysk i inne; wtyczki mogą dodawać własne kontrole
- Karty aktywności / wiadomości na pulpicie można sortować w górę i w dół, a zapis jest przechowywany per administrator
- Zadania cron wymagają tylko jednego wpisu. Brak skonfigurowanego cron nie wpływa na normalne użytkowanie — zadania po prostu nie będą uruchamiane o czasie
- Automatyczne aktualizacje w panelu administracyjnym: domyślnie włączone, a automatycznie instalowane są tylko wersje patch; przed aktualizacją baza danych i pliki są archiwizowane, nieudane aktualizacje są automatycznie wycofywane, a oficjalne pakiety wydaniowe są weryfikowane pod kątem podpisów
- Pamięć podręczna obsługuje Redis, pliki i bazę danych, z automatycznym degradowaniem, gdy Redis jest niedostępny
- Tytuł, przyciski i szablony strony głównej można edytować w panelu administracyjnym, a dowolną stronę witryny można wyznaczyć jako stronę główną

**Interfejs i rozszerzenia**

- 25 języków interfejsu; język domyślny oraz to, czy użytkownicy mogą go zmieniać, ustala właściciel witryny
- Skórki można wymieniać — dwie są dołączone do pakietu, a własną można napisać samemu; użytkownicy mogą wybrać, której używać, w swoich ustawieniach
- Funkcje są rozszerzane przez wtyczki
- Nazwa witryny, ikona, prawa autorskie, stopka i linki prawne są konfigurowalne

Niektóre funkcje są domyślnie wyłączone; możesz je wybrać podczas instalacji lub edytować `config/installed.php` po instalacji.

---

## Wdrożenie

### Środowisko

| Komponent | Wymaganie |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Baza danych | MySQL 8+, MariaDB 10.6+ lub SQLite 3.35+ — do wyboru jedno |
| Composer | Potrzebny tylko przy wdrażaniu ze źródeł; pakiet wydaniowy zawiera już `vendor/` |
| Redis | Opcjonalnie, do ograniczania tempa, pamięci podręcznej i wylogowywania sesji na innych urządzeniach |
| Node.js | 20.19+ lub 22.12+, tylko gdy pracujesz nad frontendem |

### Nginx

Wymagana jest reguła przepisywania adresów:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Bez niej zwykle otwiera się tylko strona główna. Jeśli serwer nie obsługuje przepisywania adresów, możesz wyłączyć „krótkie adresy” w kreatorze instalacji i używać adresów w formie `index.php?page=…`.

Przygotowanie bazy danych, uprawnienia do katalogów, e-mail, GeoIP i rozwiązywanie problemów opisano w [INSTALL.nomen](INSTALL.nomen).

### Zadania cron

Nomen działa bez cron, ale wstępne generowanie mapy witryny przez Pages, zadania cron wtyczek i sprawdzanie automatycznych aktualizacji są od niego zależne. Wystarczy jedna linia:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

W panelu BaoTa dodajesz je w „Zadania cron → Skrypt powłoki” i wybierasz okres co minutę.

Bez cron mapa witryny jest obliczana na żądanie, a zadania wtyczek można uruchamiać ręcznie w panelu administracyjnym.

### Aktualizacje

Od wersji 1.9.1 zaleca się instalowanie lokalnego pakietu za pomocą `bin/nomen deploy`: najpierw wykonuje próbne uruchomienie (dry-run), a po potwierdzeniu automatycznie wykonuje kopię zapasową, pomija prywatne pliki witryny i uruchamia migracje.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Ręczne nadpisywanie też działa — pamiętaj, aby zachować następujące elementy:

- `config/installed.php`
- `.env`
- `data/`
- Katalog przesyłania plików

Przy wdrażaniu przez Git wystarczy `git pull`. Po zaktualizowaniu kodu wykonaj:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Wdrożenie ze źródeł wymaga dodatkowo jednorazowego uruchomienia `composer install --no-dev`. `upgrade` wykonuje migracje bazy danych rdzenia i wtyczek; wymagania dotyczące kopii zapasowej przed aktualizacją opisano w [dokumentacji aktualizacji](INSTALL.nomen#upgrades).

Na witrynach z włączonymi automatycznymi aktualizacjami panel administracyjny wykonuje te kroki sam.

### Wsparcie wersji

Od wersji 1.20 każda wersja pomocnicza (x.y) ma stały okres wsparcia, liczony od dnia wydania x.y.0:

| Etap | Co obejmuje | Czas trwania |
| --- | --- | --- |
| Wsparcie funkcji | Poprawki, drobne funkcje, poprawki bezpieczeństwa | 1 miesiąc |
| Wsparcie bezpieczeństwa | Tylko poprawki bezpieczeństwa | Do 6 miesięcy po wydaniu |

Daty są ustalane w momencie wydania i mogą być tylko przesuwane, nigdy przyspieszane. Wersje pomocnicze ukazują się mniej więcej raz w miesiącu.

Wsparcie funkcji dla wersji 1.11–1.17 już się zakończyło; ich wsparcie bezpieczeństwa trwa do 6 miesięcy po wydaniu. Wersje sprzed 1.11 w pełni osiągnęły koniec życia. Daty dla każdej linii znajdują się w dokumencie [Cykl życia wersji](docs/ops/version-lifecycle.nomen).

Pozostanie na wersji, która nie jest już wspierana, oznacza brak poprawek bezpieczeństwa. Pozycja „Wsparcie Nomen” w sekcji „Stan witryny” w panelu administracyjnym pokazuje status bieżącej wersji.

---

## Operacje

`bin/nomen` to punkt wejścia wiersza poleceń, niezależny od środowiska webowego. Pełna dokumentacja znajduje się w [docs/cli.nomen](docs/cli.nomen); poniżej najczęściej używane polecenia:

| Polecenie | Przeznaczenie |
| --- | --- |
| `install` | Instalacja interaktywna: utworzenie bazy danych, import tabel, utworzenie administratora, zapisanie `config/installed.php` |
| `upgrade` | Uruchom po nadpisaniu plików nową wersją: migracje rdzenia + migracje wtyczek |
| `plugins enable <插件>` | Włącz wtyczkę: uruchom migracje, wykonaj callbacki instalacyjne, zapisz `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Zainstaluj lokalny pakiet wydaniowy: próbne uruchomienie, kopia zapasowa, pominięcie prywatnych plików witryny, uruchomienie migracji |
| `doctor` | Samokontrola: rozszerzenia, katalogi do zapisu, konfiguracja, połączenie z bazą danych, oczekujące migracje |
| `backup [目录]` | Kopia zapasowa bazy danych, domyślnie w `data/backups/` |
| `restore <文件>` | Przywracanie z kopii zapasowej; przed przywróceniem bieżąca baza danych jest jeszcze raz archiwizowana |
| `user:passwd <账号>` | Bezpośrednia zmiana hasła oraz cofnięcie tokenów tego użytkownika |
| `auth:reset` | Gdy wszystkie metody logowania są wyłączone i nie można wejść do panelu administracyjnego, użyj go, aby przywrócić ustawienia domyślne |
| `sudo [--as <账号>]` | Wejście do terminala wiersza poleceń Nomen Sudo Mode; współdzieli jeden zestaw poleceń z terminalem panelu |
| `schedule run` / `schedule list` | Uruchom zadania, które są w terminie / wyświetl zadania i ich następne czasy uruchomienia |
| `hooks [事件]` | Zobacz, kto subskrybuje hak, oraz jakie haki deklaruje wtyczka |
| `update status` / `check` / `run` / `reset` | Automatyczne aktualizacje: sprawdź status, sprawdź nowe wersje, zainstaluj teraz, wyczyść rekordy niepowodzeń |

Są też `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` i inne; zobacz dokumentację wiersza poleceń.

Bazę danych eksportujesz poleceniem `php bin/nomen backup`; pliki archiwizujesz, kopiując bezpośrednio katalog witryny, a pliki pamięci podręcznej i pliki tymczasowe można pominąć; pełna procedura jest opisana w dokumencie [Kopia zapasowa i przywracanie](docs/integrate/backup-restore.nomen).

Kontrole stanu znajdują się na stronie „Stan witryny” w panelu administracyjnym; można je też wywołać pod adresem `GET /api/admin/site-health`. Lokalizacje dzienników i adresy sond opisano w dokumentach [Codzienna obsługa](docs/ops/maintenance.nomen) i [Dzienniki i monitorowanie](docs/ops/logs.nomen).

---

## Rozwój i rozszerzenia

Funkcje dodaje się za pomocą wtyczek, a wygląd interfejsu zmienia się za pomocą skórek — żadne z nich nie wymaga dotykania kodu rdzenia.

### Wtyczki

Wtyczki znajdują się w `plugins/<slug>/` i są opisane przez `plugin.json`. Po umieszczeniu katalogu uruchom `php bin/nomen plugins enable <slug>`; uruchomi to migracje, wykona callbacki instalacyjne i zapisze do `config/plugins.php`. `plugins list`, `plugins disable` i `plugins uninstall` działają analogicznie.

Wtyczki łączą się z rdzeniem przez haki; manifest może deklarować uprawnienia, ustawienia, zasoby statyczne, zadania cron i callbacki cyklu życia; `php bin/nomen hooks` pokazuje bieżące subskrypcje.

Pakiet wydaniowy zawiera siedem:

| Wtyczka | Zaznaczona domyślnie podczas instalacji | Przeznaczenie |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Tak | Dokumentacja w witrynie |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Tak | Otwarta platforma dla deweloperów |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Tak | Logowanie kodem QR: użyj konta już zalogowanego na telefonie, aby zeskanować kod QR na komputerze |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Tak, z wyjątkiem instalacji z wiersza poleceń | Lokalne generowanie kodów QR do weryfikacji dwuetapowej |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Nie | Wyszukiwanie kraju i lokalizacji na podstawie IP (wymaga samodzielnej instalacji geoip2 i pliku mmdb) |
| [`search`](https://github.com/NomenID/plugin-search) | Nie | Wyszukiwanie w witrynie |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Nie | Wiązanie identyfikatorów, logowanie kodem przez interfejs HTTP API |

Trzy kolejne nie są dołączane do pakietu i instalujesz je sam, gdy są potrzebne: `attribution` (rejestruje źródło rejestracji), `quick-central-login` (logowanie bez potwierdzania dla aplikacji pierwszej strony) i `site-notice` (pasek informacyjny na stronach logowania / rejestracji).

Dokumentacja deweloperska: [rozwój wtyczek](docs/plugin-dev/index.nomen)

### Skórki

Skórki znajdują się w `skins/<slug>/` i są opisane przez `skin.json`; mogą nadpisywać dowolny szablon, więc cały wygląd systemu kont można zmienić. Oficjalne skórki są wydawane osobno, a pakiet wydaniowy zawiera dwie:

| Skórka | Opis |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Skórka domyślna (dołączona) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Dołączona, do wyboru w ustawieniach zaraz po instalacji; jasny / ciemny motyw podąża za systemem, z tłem gwiezdnym |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Lekka skórka (wymaga ręcznej instalacji) |

Dokumentacja deweloperska: [rozwój skórek](docs/skin-dev/index.nomen)

### Frontend i testowanie

Frontend używa Vue 3 + Vite; źródła znajdują się w `frontend/`, a wynik budowania trafia do `public/assets/dist/`. Przy wdrażaniu z pakietu wydaniowego nie musisz budować sam.

```bash
cd frontend
npm install
npm run build
```

Testy nie wymagają instalowania zależności Composer i obejmują logikę rdzenia, taką jak TOTP, UNID, kody weryfikacyjne i OIDC:

```bash
php tests/run.php
```

### Struktura katalogów

| Ścieżka | Zawartość |
| --- | --- |
| `src/` | Klasy rdzenia: routing, sesje, baza danych, e-mail, i18n, pamięć podręczna, dziennik aktywności |
| `controllers/` `templates/` | Obsługa żądań i szablony PHP |
| `frontend/` | Źródła frontendu Vue + Vite |
| `public/` | Katalog główny webu |
| `bin/nomen` | Narzędzie wiersza poleceń |
| `database/` | Schematy tabel, migracje, dane początkowe |
| `config/` | Konfiguracja aplikacji, marki, e-maila, otwartej platformy i inne |
| `locales/` | 25 plików językowych rdzenia (komunikaty wtyczek i skórek znajdują się w ich własnych katalogach `i18n/`) |
| `plugins/` `skins/` | Wtyczki i skórki |
| `docs/` | Dołączona dokumentacja |
| `tests/` | Testy |
| `code-scripts/` | Skrypty budowania i generowania dokumentacji (nie są dołączane do pakietu wydaniowego) |
| `scripts/` | Skrypty tła: kolejka powiadomień e-mail, uzupełnianie indeksu sesji |

---

## Dokumentacja

- [Dokumentacja w witrynie](https://nomenid.org/w): instalacja, konfiguracja, rozwój rozszerzeń i utrzymanie
- [docs/README.nomen](docs/README.nomen): indeks i kolejność czytania dołączonej dokumentacji
- [INSTALL.nomen](INSTALL.nomen): instalacja, wdrażanie i aktualizacje
- [Klucze bota](docs/ops/bot-keys.nomen): wydawanie ograniczonych kluczy skryptom i zewnętrznym witrynom
- [Dziennik zmian](https://nomenid.org/w/changelog) i [GitHub Releases](https://github.com/NomenID/Nomen/releases): co zmieniło się w każdej wersji oraz pliki do pobrania
- [SECURITY.nomen](SECURITY.nomen): zgłaszanie luk bezpieczeństwa

Pliki źródłowe dokumentacji są pisane w NomenCode (`README.nomen` i `docs/**/*.nomen`); pliki `.md` w repozytorium są generowane przez `php code-scripts/docs-build.php`.

## Opinie i udział

Pytania, sugestie i poprawki do dokumentacji można zgłaszać bezpośrednio jako Issue lub skontaktować się z nami przez [tę stronę](https://caellab.org/who-we-are/contact/).

Jeśli to kwestia bezpieczeństwa, najpierw przeczytaj [SECURITY.nomen](SECURITY.nomen) i nie publikuj jej publicznie.

---

## Licencja

| Zakres | Licencja |
| --- | --- |
| Kod, szablony, konfiguracja i komunikaty językowe (repozytorium rdzenia i pakiety wydaniowe) | [GPL-3.0-only](LICENSE) |
| Dokumentacja i teksty pomocy (`docs/`, `README.md`, `INSTALL.md` i inne) | [CZS v1](LICENSES/CZS-v1.txt) |
| Treść stron oficjalnej witryny [nomenid.org](https://nomenid.org/) (chyba że zaznaczono inaczej) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

Oprogramowanie jest licencjonowane na GPL-3.0-only — tylko wersja 3, bez klauzuli „lub dowolna wersja późniejsza”. Dokumentacja i teksty pomocy są licencjonowane na CaelLab Zero Subject License, Version 1 (CZS v1), a dokumentacja na miejscu oficjalnej witryny (`/w`) również podlega tej licencji.

Kod, wtyczki, skórki, dokumentacja i komunikaty językowe są wspólnym dziełem zespołu NomenID Team i innych współtwórców. Linia praw autorskich wymienia posiadacza praw, a nie pełną listę autorów.

### O dokumencie NOTICE

[NOTICE](NOTICE) nie jest licencją i nie dodaje żadnych warunków — to tylko zestaw sugestii:

- Zachowaj informację o prawach autorskich, informację o licencji i atrybucję autorów. GPLv3 już tego wymaga przy rozpowszechnianiu; przy wdrażaniu dla siebie jest to tylko sugestia.
- Zachowaj stronę wersji `/special/version`, która zawiera atrybucje programu, PHP, bazy danych, bibliotek zależnych, wtyczek i skórek. Licencje wtyczek i skórek mogą wymagać wyświetlania informacji — musisz to sprawdzić sam.
- Niezmodyfikowany Nomen może nadal nosić nazwę Nomen; forkowi, który zmienia kod, zaleca się wybranie innej nazwy. Nazwa i logo nie są objęte udzielonymi uprawnieniami GPLv3 — to prośba, a nie licencja na znak towarowy.
- Gdy rozpowszechniasz, wszystkie wymagania GPLv3 wchodzą ponownie w życie: udostępnij źródła, zachowaj informacje o prawach autorskich i licencji oraz oznacz swoje zmiany. Zmiana nazwy nie jest rozpowszechnianiem i nie zwalnia cię z tych obowiązków.

Informację „Powered by Nomen” na stronach można wyłączyć w `config/brand.php` — decyzja należy do ciebie.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
