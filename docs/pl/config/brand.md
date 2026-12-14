# config/brand.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; po zmianie kodu wystarczy wygenerować ją ponownie — ręczne zmiany zostaną nadpisane.
>
> Źródło: `config/brand.php`

Wartości zapasowe związane z marką: nazwa witryny, adres, adres e-mail pomocy technicznej, ikona, prawa autorskie w stopce, linki prawne. Kreator instalacji i „Ustawienia" panelu administracyjnego zapisują do `installed.php` i bazy danych; literały tutaj to tylko wartości początkowe. Zmiany wprowadzone w panelu administracyjnym nie są zapisywane z powrotem tutaj.

Łącznie 18 pozycji.

## Elementy konfiguracji

| Klucz | Zmienna środowiskowa | Wartość domyślna | Opis |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Ikona witryny: używana w nagłówku, faviconie i stopce. Pusta = dołączona ikona Nomen. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Obraz podglądu społecznościowego (og:image). Wiele platform odrzuca SVG, więc jest on oddzielony od ikony witryny. Domyślnie: dołączona okładka 1200x630; ustaw własny obraz lub pozostaw puste, aby pominąć og:image. |
| `loading_logo` | — | false | Użyj ikony witryny jako znaku ładowania przy pierwszym renderowaniu. Domyślnie false: zawsze używaj dołączonego znaku Nomen, dzięki czemu animacja ładowania pozostaje rozpoznawalna po zastąpieniu ikony witryny. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Linia praw autorskich w stopce, wypełniania przez właściciela witryny. Pusta = ukryta. Linki używają [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Publiczne strony polityki i wytyczne dla programistów; puste wartości ukrywają odpowiednie linki. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | pusta tablica | Polityki witryny, maksymalnie trzy. role to privacy / terms / other i decyduje, jak pozycja jest używana w polu wyboru rejestracji i linkach do polityk; label może być pusty dla privacy / terms (używane są klucze słownika), ale jest wymagany dla other; pusty url ukrywa pozycję. Gdy strona ustawień administratora zostanie użyta, wygrywa baza danych; to są wartości domyślne. |
| `additional_terms` | — | pusta tablica | Dodatkowe warunki: dowolna liczba pozycji, wyświetlanych jako osobna grupa bez użycia trzech miejsc na polityki. Każda pozycja: ['label' => ..., 'url' => ...] |
| `legal_links` | — | pusta tablica | Linki prawne na stronach uwierzytelniania (logowanie / klucz tymczasowy), każdy ['label' => ..., 'url' => ...]. Etykiety są wyświetlane tak, jak zapisano; klucze słownika takie jak 'Privacy Policy' są tłumaczone. Pusty = powrót do privacy_url / terms_url / developer_guidelines_url w tej kolejności. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Nazwa zespołu pomocy używana na stronach logowania i odzyskiwania; pusta = "Support team". |
| `footer_links` | — | pusta tablica | Linki w stopce, dodawaj według potrzeb: ['label' => 'Privacy', 'url' => '/privacy'] Gdy wtyczka Pages jest włączona, Brand::footerLinks() dodaje również wpis dokumentacji. |
| `powered_by` | — | true | Atrybucja w stopce. Opcjonalna: wyłączenie jej nie wpływa na żadną licencję (NOTICE ma charakter informacyjny). Po włączeniu linkuje do /special/version; bez JS href wskazuje bezpośrednio stronę wersji. |
