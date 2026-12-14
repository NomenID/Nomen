# config/skins.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/skins.php`

Skins: których witryna używa domyślnie i które mogą wybierać użytkownicy. Własny wybór użytkownika jest przechowywany w `users.skin`; urządzenia bez zalogowania używają `default`.

Łącznie 2 elementy.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `default` | `DEFAULT_SKIN` | nomen-2026 | Domyślny skin witryny (zmienna środowiskowa DEFAULT_SKIN ma pierwszeństwo). |
| `enabled` | — | nomen-2027 | Włączone skiny. Usuń wpis, aby wyłączyć ten skin; pomiń klucz, aby zezwolić na wszystkie. |
