<h1>Zaplanowane zadania</h1>

Jeden wiersz crontab na serwerze wywołuje rdzeń co minutę; to, co faktycznie się wykonuje, określa interwał, który każde zadanie deklaruje dla siebie.

## Konfiguracja

Dodaj jeden wiersz do crontab, zastępując ścieżkę katalogiem głównym witryny:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

Panel BT: Zaplanowane zadania → Skrypt Shell → raz na minutę, polecenie `php /www/wwwroot/.../bin/nomen schedule run`. Wersja PHP wybrana w panelu musi być zgodna z wersją witryny; gdy polecenie `php` nie jest w PATH, podaj pełną ścieżkę (`/www/server/php/83/bin/php`).

Po skonfigurowaniu poczekaj minutę — w panelu administracyjnym, „Ustawienia → Zaplanowane zadania“, widać czas sygnału; jeśli nie wystartował, pokazuje, kiedy był ostatni sygnał.

## Co się stanie bez konfiguracji

Witryna działa normalnie dalej. Bez cron zadania nie uruchamiają się o czasie: sitemap Pages wraca do obliczania na żądanie, a zadania zarejestrowane przez wtyczki wymagają, aby właściciel witryny kliknął „Uruchom teraz“ w panelu administracyjnym. Funkcje nie znikają bez cron — po prostu się starzeją.

## Skąd pochodzą zadania

- Rdzeń: `core.tick`, raz na minutę, sam nic nie robi — jego `last_run_at` jest sygnałem zdrowia cron.
- Rdzeń: `update.check` jest wywoływany co godzinę, ale to, czy faktycznie sprawdzi, określa `config/autoupdate.php` (`interval` / `check_at`) w [Automatyczna aktualizacja](auto-update.nomen); przy wyłączonym przełączniku administracyjnym tylko sprawdza, nie instaluje.
- Wtyczki: rejestrują hook `schedule.tasks`; zobacz [Dokumentacja hooków](../hooks/index.nomen).

Identyfikatory zadań zawierają kropki (`pages.sitemap`); dla tego samego identyfikatora liczy się pierwszy zarejestrowany, a zadań rdzenia nie da się wyprzeć wtyczkami.

## Podgląd stanu / uruchamianie ręczne

```bash
php bin/nomen schedule list
```

Wymienia interwał każdego zadania, czas ostatniego / następnego uruchomienia, liczbę niepowodzeń oraz wiersz crontab do dodania. Panel administracyjny „Ustawienia → Zaplanowane zadania“ pokazuje te same dane; „Uruchom teraz“ tylko kolejkuje zadanie do następnego sygnału — nie wykonuje go w żądaniu sieciowym.

## Zachowanie

- Przed uruchomieniem pobiera wiersz blokady w `scheduled_tasks`, trzymany najwyżej 10 minut; jeśli dwa procesy wystartują w tej samej minucie, wykona się tylko jeden.
- Jedno `schedule run` działa najwyżej 45 sekund; pozostałe zadania czekają na następną minutę (`NOMEN_SCHEDULE_BUDGET` można zmienić).
- Zadanie, które nie powiodło się, zapisuje tylko `last_error` i liczbę niepowodzeń — nie jest automatycznie wyłączane ani nie powoduje błędu witryny.
- Pominięte zadania nie są nadrabiane: po dniu przestoju zadanie uruchamia się raz, a następnie odmierza czas na nowo według własnego interwału.
- `daily_at` jest obliczany w strefie czasowej PHP (`date_default_timezone_get()`), a nie UTC.

## Tabela

`scheduled_tasks`, tworzona przez `php bin/nomen upgrade`. Kolumny czasu to znaczniki czasu Unix. Aby tymczasowo zatrzymać zadanie, ustaw jego `next_run_at` daleko w przyszłości (na przykład za rok) — sygnał tylko uzupełnia brakujące wiersze, nie zmienia tej wartości; usunięcie całego wiersza sprawia, że następny sygnał utworzy go ponownie, traktowany jako „wymagalny teraz“.

## Związek z kolejką e-mail

Ponowne wysyłki e-maili powiadamiających nadal przechodzą przez proces rezydentny `scripts/mail-drain.php` (zobacz sekcję „E-mail“ w [dokumentacji instalacji](../install.nomen)), a nie przez ten harmonogram.
