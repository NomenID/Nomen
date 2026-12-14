# config/assets.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne edycje zostaną nadpisane.
>
> Źródło: `config/assets.php`

Prefiksy URL przesłanych zasobów (awatary, ikony aplikacji, ikony logowania, załączniki odzyskiwania konta). Domyślnie zwraca ścieżki względne witryny /assets/...; po skonfigurowaniu zewnętrznej domeny zmieniają się tylko linki generowane przez Nomen — pliki nadal pozostają w public/assets/ na tej witrynie, a administrator musi sam je zsynchronizować lub ustawić proxy na tę domenę. Typy w `buckets` zapisują nowe pliki w dwuznakowym podkatalogu hasha (obecnie avatars); istniejące pliki zostają na miejscu.

Łącznie 3 pozycje.

## Pozycje konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `base_url` | — | '' | Bazowy URL dla wszystkich typów przesyłania, zachowujący ścieżkę /assets/<type>/. Przykład: https://static.example.com -> https://static.example.com/assets/avatars/a.png Puste = adresy względne tej witryny. |
| `types` | — | pusta tablica | Prefiksy URL dla poszczególnych typów; zastępuje /assets/<type>/ dla tego typu. Przykład: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Typy przesyłanych plików zapisywane w dwuznakowych podkatalogach hasha (obecnie avatars). Przykład: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Puste = płaskie katalogi /assets/<type>/; istniejące pliki nie są przenoszone. |
