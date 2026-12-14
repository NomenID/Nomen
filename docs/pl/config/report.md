# config/report.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/report.php`

Raportowanie wychodzące. Raz po ukończeniu instalacji i raz po każdej aktualizacji raportowane są nazwa hosta witryny, wersja Nomen i typ zdarzenia (`install` / `upgrade`); adresy localhost, prywatne i zastrzeżone nie są wysyłane. `enabled` jest włączone, gdy jest pominięte, i wyłączone, gdy ma wartość `false`; pusty `endpoint` również je wyłącza.

Łącznie 1 element.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | Adres odbierający raporty. Pusty lub nieprawidłowy adres = nie wysyłane; domyślnie jest to `/official-api/install` oficjalnej witryny. |
