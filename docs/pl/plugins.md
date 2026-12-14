<h1>Wtyczki</h1>

Wtyczka to katalog `plugins/<slug>/` plus plik `plugin.json`. Instalacja wtyczki nie zmienia kodu rdzenia: katalog trafia do `plugins/`, a nazwa jest wpisywana do `enabled` w `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Trzy stany

| Stan | Znaczenie |
| --- | --- |
| Włączona | Ładowana normalnie |
| Niewłączona | Jest w `plugins/`, ale nie ma jej w `enabled` |
| Włączona, ale ładowanie nieudane | Jest w `enabled`, ale została pominięta; powyższy wiersz podaje przyczynę (niespełniona wersja / brak rozszerzenia PHP / klasa nie jest wywoływalna) |

Nieudane ładowanie** nie powoduje błędu strony**; zapisywany jest tylko jeden wiersz w `error_log`. Jeśli wtyczka „nagle nie reaguje", najpierw sprawdź ten stan.

## Dołączone i samodzielne

- Sześć jest dołączonych: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` i `api-code` są domyślnie wyłączone po instalacji).
- Niedołączone: `quick-central-login`, `site-notice` – sklonuj je samodzielnie.
- Każda jest niezależnym repozytorium na licencji Apache-2.0, niezwiązanym z rytmem wersji rdzenia.

Lista znajduje się w [oficjalne wtyczki](plugins/index.nomen).

## Rdzeń pozostaje uniwersalny

Rdzeń Nomen zawiera tylko to, czego używają wszystkie strony. Specyficzne dla danej strony procesy, strony, metody logowania i komponenty weryfikacji należy robić jako wtyczki, a nie modyfikując rdzeń – inaczej ta strona będzie musiała utrzymywać fork przy każdej aktualizacji. Strony first-party również się tym kierują: rdzeń jest zależnością upstream, a dostosowania strony znajdują się w `plugins/`. Punkty rozszerzeń front-end dla stron logowania, rejestracji i weryfikacji dwuetapowej znajdziesz w [slotach front-end](plugin-dev/ui-slots.nomen).

## Gdzie umieścić plik konfiguracyjny

Konfiguracja wtyczki znajduje się w `config/plugins/<slug>.json`, a nie w katalogu wtyczki. Aktualizacja wtyczki nie nadpisuje ustawień administratora strony.

```json
{"base_path": "/w"}
```

Podczas odczytu jest scalana z wartościami domyślnymi; jeśli plik nie istnieje, używane są wartości domyślne. To ten plik zapisuje wpis „punkt dostępu" w panelu administracyjnym, gdy zmienia się ścieżkę.

## Pisanie własnej

Zacznij od szkieletu: [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Temat | Dokumentacja |
| --- | --- |
| Katalog, manifest, pierwsza zmiana | [Pisanie wtyczki](plugin-dev/index.nomen) |
| Każde pole manifestu | [Pola manifestu](plugin-dev/manifest.nomen) |
| Hooks | [Hooks](plugin-dev/hooks.nomen) |
| Strony i trasy | [Strony i trasy](plugin-dev/pages-and-routes.nomen) |
| Strony administracyjne | [Strony administracyjne](plugin-dev/admin-pages.nomen) |
| Szablony i zasoby | [Szablony i zasoby](plugin-dev/templates-and-assets.nomen) |
| Tabele i polecenia | [Migracje i polecenia](plugin-dev/migrations.nomen) |
| API strony | [API strony](plugin-dev/api.nomen) |
| Wielojęzyczność | [Wielojęzyczność](plugin-dev/i18n.nomen) |
| Wydanie | [Publikowanie wtyczki](plugin-dev/release.nomen) |

Pełna lista hooków znajduje się w [dokumentacji hooks](hooks/index.nomen) (jest ona generowana; CI zgłosi błąd, jeśli hook zostanie usunięty z kodu, a dokumentacja nie nadąży).

## Czego nie robić

- **Nie używaj ALTER na tabelach rdzenia**. Struktura tabel rdzenia nie jest API wtyczek i zmienia się przy aktualizacjach.
- **Nie wkładaj `vendor/` do katalogu wtyczki**. Zależności instaluj w katalogu głównym projektu.
- **Nie zapisuj kluczy ani tokenów w dzienniku aktywności ani w treści powiadomień**.
- **Wtyczki działają z pełnymi uprawnieniami PHP**. Instaluj tylko takie, którym ufasz.
