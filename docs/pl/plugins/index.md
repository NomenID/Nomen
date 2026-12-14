<h1>Oficjalne wtyczki</h1>

Sześć jest dołączonych do pakietu wydania: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` i `api-code`. Pozostałe dwie (`quick-central-login` i `site-notice`) nie są w pakiecie; zainstaluj je samodzielnie w razie potrzeby.

Każda wtyczka jest **osobnym repozytorium, Apache-2.0**, we własnym rytmie wydań niezależnym od rdzenia. Włączanie działa tak samo dla wszystkich: umieść katalog w `plugins/` i dodaj nazwę do `enabled` w `config/plugins.php`.

| Wtyczka | Włączona domyślnie | Co robi | Dodatkowe wymagania |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Tak | Dokumentacja w witrynie: pisanie stron Markdown wewnątrz witryny | Brak |
| [open-platform](open-platform.nomen) | Tak | Portal deweloperów: pozwól innym samodzielnie tworzyć aplikacje OAuth | Brak |
| [geoip](geoip.nomen) | Tak | Wyszukiwanie kraju / lokalizacji po IP | **Musisz samodzielnie zainstalować geoip2 i mmdb** |
| [totp-qr](totp-qr.nomen) | Tak | Rysuje kod QR weryfikacji dwustopniowej w przeglądarce | Brak |
| [search](search.nomen) | **Nie** | Wyszukiwanie w witrynie | Opcjonalna zewnętrzna wyszukiwarka |
| [api-code](../api-code.nomen) | **Nie** | Wiązanie identyfikatora + logowanie kodem przez punkt końcowy HTTP | Punkt końcowy HTTP zdolny wysyłać kody |
| [quick-central-login](quick-central-login.nomen) | Nie w pakiecie | Logowanie bez zgody dla aplikacji pierwszej strony | Rdzeń ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Nie w pakiecie | Pasek komunikatu na stronie logowania | Rdzeń ≥ 1.5.0 |

## Instalacja wtyczki spoza pakietu

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Następnie dodaj ją do `enabled` i uruchom:

```bash
php bin/nomen plugins list      # potwierdź, że jest «włączona», a nie «włączona, ale ładowanie nieudane»
```

## Trzy ogólne kroki rozwiązywania problemów

1. `php bin/nomen plugins list` — czy się załadowała, i jaki warunek ją pominął (wersja / rozszerzenie PHP).
1. Sprawdź `error_log`; nieudane ładowanie wtyczki zapisuje linię z powodem.
1. Sprawdź strony wtyczki: ścieżki `mounts` i slugi `specialPages` w manifeście.

Najczęstszym powodem pominięcia jest niespełnienie `requires.Nomen`. Jeśli wtyczka nagle «przestaje reagować» po aktualizacji rdzenia, najpierw sprawdź to.
