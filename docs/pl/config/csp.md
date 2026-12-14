# config/csp.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/csp.php`

Polityka bezpieczeństwa treści: domyślnie tylko raportowanie (Content-Security-Policy-Report-Only); przełącz na enforce po tym, jak administrator witryny przejrzy logi `/csp-report`. Tryb enforce blokuje skrypty inline i atrybuty `onclick` bez nonce w skórkach / wtyczkach.

Łącznie 2 elementy.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Domyślna | Opis |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL raportu naruszeń. Puste = brak report-uri. |
