<h1>Marka i wygląd</h1>

Nazwa witryny, logo, prawa autorskie, linki prawne, stopka i strona główna pochodzą z dwóch miejsc: wartości domyślnych w `config/brand.php` oraz rzeczywistych wartości w "Ustawieniach" panelu administracyjnego. **Nie zapisuj tych rzeczy na sztywno w layoutach i szablonach** — inaczej zmiana nazwy witryny oznacza edycję mnóstwa plików.

## Wszystkie klucze brand.php

| Klucz | Zmienna środowiskowa | Opis |
| --- | --- | --- |
| `name` | `BRAND_NAME` | nazwa witryny; używana w tytule, nagłówku, stopce i prefiksie tematu wiadomości |
| `base_url` | `APP_URL` | adres bezwzględny (`https://example.com`, bez ukośnika na końcu) |
| `support_email` | `SUPPORT_EMAIL` | publiczny adres e-mail pomocy, pokazywany na stronach |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | odbiorca powiadomień o zgłoszeniach administracyjnych, oddzielny od powyższego |
| `session_name` | `SESSION_NAME` | nazwa ciasteczka sesji |
| `logo` | `BRAND_LOGO` | logo witryny; używane w nagłówku / favicon / stopce; puste oznacza ikonę z pakietu |
| `copyright` | `BRAND_COPYRIGHT` | linia praw autorskich w stopce; pusta nie jest wyświetlana |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | odpowiednie zmienne środowiskowe | strony polityki; puste nie są wyświetlane |
| `policies` | — | maksymalnie trzy polityki; `role` przyjmuje `privacy` / `terms` / `other` |
| `additional_terms` | — | dodatkowe warunki, bez limitu liczby, pokazywane jako osobna grupa |
| `legal_links` | — | lista linków do oświadczeń prawnych na stronach uwierzytelniania |
| `support_name` | `BRAND_SUPPORT_NAME` | nazwa zespołu wsparcia; pusta wpisuje "zespół wsparcia" |
| `footer_links` | — | tablica linków stopki |
| `powered_by` | — | `Powered by Nomen` w stopce; `false` wyłącza |

## Linia praw autorskich może zawierać link

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[tekst](link)` jest renderowane jako `<a>`; reszta jest escapowana. Obsługiwana jest tylko ta jedna składnia — nie wkładaj tu HTML-a.

## Różnica między trzema rodzajami linków prawnych

| Klucz | Gdzie się pojawia | Liczba |
| --- | --- | --- |
| `policies` | pole wyboru na stronie rejestracji, stopka | maksymalnie 3, `role` decyduje o przeznaczeniu |
| `additional_terms` | osobna grupa | bez limitu |
| `legal_links` | dół stron logowania / klucza tymczasowego | bez limitu; puste przechodzi na trzy z `privacy_url` |

Gdy `label` pozycji `policies` jest puste, `privacy` / `terms` używają kluczy słownikowych (które są tłumaczone), a `other` musi mieć własny label.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Liczy się to, co zmieniono w panelu administracyjnym**; `brand.php` zawiera tylko wartości domyślne.

## Logo

Dwie drogi:

1. Wgraj je w "Ustawieniach" panelu administracyjnego (135×135, limit 2 MB, ląduje w `public/assets/develops/`).
1. Podaj adres bezpośrednio: `BRAND_LOGO=/assets/brand/icon.svg`.

Gdy serwerowi brakuje GD lub katalog nie jest zapisywalny, wgrywanie automatycznie degraduje do "wypełnienia linkiem". **favicon również używa tego samego pliku**, więc najlepiej, by był to kwadratowy SVG lub PNG.

## Trzy tryby strony głównej

Wybiera się je w "Stronie głównej" panelu administracyjnego:

| Tryb | Renderowanie | Kiedy użyć |
| --- | --- | --- |
| Domyślny | `templates/home.php` | większość witryn |
| Wskazana strona Pages | `templates/home-page.php` | gdy strona główna jest jednym dokumentem |
| Własny szablon | `templates/home-custom.php` + `config/home-*.php` | gdy układ ma być w pełni własny |

Przykład własnego szablonu (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一段话说明这是干什么的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

W tablicy zwracanej przez plik szablonu `sections` jest tablicą fragmentów HTML. **Ten HTML nie jest escapowany**, więc pisz tylko ciągi, nad którymi masz kontrolę.

## Tytuł / podtytuł / przyciski strony głównej

Te elementy domyślnej strony głównej są odczytywane z panelu; gdy są puste, przechodzą na wartości domyślne ze słownika:

| Ustawienie | Gdy puste |
| --- | --- |
| Tytuł | nazwa witryny |
| Podtytuł | "Galaktyka wolnych kont" (tłumaczone per język) |
| Główny przycisk | "Pobierz", prowadzący do `/w/download` |
| Drugi przycisk | "Demo", prowadzący do `/login` |

Dolny rząd linków (dokumentacja / informacje o wersji / GitHub) można ukrywać pojedynczo, można też dodać własne linki.

## Stopka

Wszystko przechodzi przez `Footer::render()`: najpierw szuka `config/footer.php`, a jeśli go nie ma, używa `partials/footer.php` bieżącej skórki.

```bash
cp config/footer.example.php config/footer.php
```

Fragment może używać `$brand` / `$links` / `$layout`. Wtyczki dodają linki przez `footer.links` i zmieniają końcowy HTML przez `footer.html`.

`config/footer.php` **nie trafia do gita** (zawiera rzeczy specyficzne dla witryny) i nie jest nadpisywany podczas aktualizacji.

## Inne miejsca używające marki

Wartości `Brand` są również używane przez:

- prefiks tematu wiadomości (`EmailTemplate::subjectPrefix()`)
- issuer TOTP (nazwa pokazywana w aplikacjach uwierzytelniających)
- nazwę RP WebAuthn (nazwę w oknie biometrycznym)
- prefiks tytułu powiadomień w witrynie

Po zmianie nazwy witryny wszystko to zmienia się razem; nie trzeba edytować każdego osobno.

## Pułapki

- **`base_url` z ukośnikiem na końcu**: składane linki stają się `//login`, a callbacki OAuth również przestają się zgadzać.
- **Nazwa witryny zmieniona w panelu, a e-maile wciąż pokazują starą**: prefiks wiadomości czyta tę samą konfigurację marki — sprawdź `app.name` w `installed.php`.
- **HTML w linii praw autorskich**: obsługiwane jest tylko `[tekst](link)`; rzeczy takie jak `<br>` wyświetlą się dosłownie jako tekst.
- **Po wyłączeniu `powered_by`**: stopka nie ma już wejścia do strony wersji, więc czysty HTML nie ma linku do `/special/version`.

## Lista kontrolna

- [ ] Nazwa witryny, `base_url` i adres pomocy są wypełnione
- [ ] Logo jest kwadratowe, a favicon wyświetla się poprawnie
- [ ] Wszystkie linki prawne otwierają prawdziwe strony
- [ ] Każdy z trzech trybów strony głównej został raz wypróbowany
- [ ] Linia praw autorskich i linki w stopce są poprawne
- [ ] Otworzono na telefonie
