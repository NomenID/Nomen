# config/activity.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne edycje zostaną nadpisane.
>
> Źródło: `config/activity.php`

Śledzenie ostatniej aktywności i lista online: ograniczanie zapisów, przełącznik karty «Użytkownicy online» w panelu administracyjnym oraz okno określania statusu online (sekundy). Tabela `user_activity` przechowuje tylko ostatni czas aktywności i IP; nie zmienia znacznika czasu w profilach użytkowników.

Łącznie 3 pozycje.

## Pozycje konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Sekundy między zapisami ostatniej aktywności dla zalogowanych użytkowników. 0 = każde żądanie; domyślnie 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Pokazuje kartę «Użytkownicy online» na pulpicie administracyjnym. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Sekundy, w których puls traktowany jest jako online; domyślnie 900 = 15 minut. |
