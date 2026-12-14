# config/time.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/time.php`

Czas i strefa czasowa: strefa witryny (nazwa IANA lub stałe przesunięcie), czy użytkownicy mogą wybrać własną strefę czasową, strefa źródłowa używana do konwersji starych danych na UTC oraz wywołanie zwrotne `resolver` dla specjalnych reguł. Baza danych zawsze przechowuje UTC.

Łącznie 4 elementy.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Domyślnie | Opis |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Podczas aktualizacji stare dane są jednorazowo konwertowane na UTC przy użyciu tej strefy. Ustaw ją przed aktualizacją istniejącej witryny na strefę, której faktycznie używały stare dane; świeże instalacje nie wymagają uwagi. Puste = najpierw użyj `timezone`; jeśli nadal jest to domyślne UTC, jako zapas użyj domyślnej strefy przed startem PHP. Gdy strefa serwera MySQL i PHP się różnią, należy to wpisać jawnie. Przed konwersją baza danych jest automatycznie archiwizowana, a w `app_meta` zapisywany jest znacznik; przebiega tylko raz. |
| `resolver` | — | null | Niestandardowe reguły stref czasowych: przyjmuje bieżący moment UTC i zwraca `DateTimeZone` lub nazwę strefy / ciąg przesunięcia. Odpowiednie do logiki opartej na datach historycznych lub nietypowym DST; gdy zwraca null / nieprawidłową wartość, powraca do `timezone`. |

