# config/csp.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/csp.php`

Polityka bezpieczeństwa treści: domyślnie tylko raportowanie (Content-Security-Policy-Report-Only); przełącz na enforce po tym, jak administrator witryny przejrzy logi `/csp-report`. Tryb enforce blokuje skrypty inline i atrybuty `onclick` bez nonce w skórkach / wtyczkach.

Łącznie 4 elementy.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Domyślna | Opis |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL raportu naruszeń. Puste = brak report-uri. |
| `script_src` | — | pusta tablica | Dodatkowe źródła dopisywane do `script-src`, np. `['https://verify.example.com']`. Puste = tylko ta witryna i skrypty inline z nonce żądania. |
| `connect_src` | — | pusta tablica | Dodatkowe źródła dopisywane do `connect-src`, np. `['https://api.example.com']`. Puste = tylko żądania same-origin. |
