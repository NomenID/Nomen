# config/assets.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne edycje zostaną nadpisane.
>
> Źródło: `config/assets.php`

Prefiksy URL przesłanych zasobów (awatary, ikony aplikacji, ikony logowania, załączniki odzyskiwania konta). Domyślnie zwraca ścieżki względne witryny /assets/...; po skonfigurowaniu zewnętrznej domeny zmieniają się tylko linki generowane przez Nomen — pliki nadal pozostają w public/assets/ na tej witrynie, a administrator musi sam je zsynchronizować lub ustawić proxy na tę domenę.

Łącznie 2 pozycje.

## Pozycje konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `base_url` | — | '' | Bazowy URL dla wszystkich typów przesyłania, zachowujący ścieżkę /assets/<type>/. Przykład: https://static.example.com -> https://static.example.com/assets/avatars/a.png Puste = adresy względne tej witryny. |
| `types` | — | pusta tablica | Prefiksy URL dla poszczególnych typów; zastępuje /assets/<type>/ dla tego typu. Przykład: 'avatars' => 'https://avatars.example.com/u' |
