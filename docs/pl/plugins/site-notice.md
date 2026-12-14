<h1>Site Notice: pasek komunikatu strony logowania</h1>

Wiesza komunikat pod nagłówkiem strony logowania i strony rejestracji. Oficjalna witryna demonstracyjna używa go, aby wyjaśnić, że «konta na tej witrynie należą tylko do tej witryny, a nie do CaelLabID».

**Nie jest dystrybuowany z pakietem wydania**. Tekst jest zapisany w kodzie i przeznaczony dla witryny demonstracyjnej; inne witryny powinny zmienić tekst lub napisać własny.

## Instalacja

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Wymaga rdzenia **≥ 1.5.0**.

## Co robi

Podczepia się do `auth.notice`: wypisuje fragment HTML pod nagłówkiem stron logowania / rejestracji. Jeśli ktoś już napisał treść, nie nadpisuje (zwraca pierwotną wartość).

Rejestruje też hak `homepage.notice`, ale **rdzeń obecnie nie wysyła tego zdarzenia**, więc jest uśpiony — komunikat na stronie głównej idzie inną drogą (element ustawień «Strona główna» w panelu administracyjnym); nie oczekuj, że ta wtyczka cokolwiek pokaże na stronie głównej.

## Zmiana tekstu

Tekst jest w `src/Plugin.php`, jako klucz `t()`:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Aby go zmienić, trzeba zmienić też 25 wpisów pod `i18n/` (kluczem jest dokładnie to angielskie zdanie). Po zmianie uruchom:

```bash
php docs-internal/i18n/extract.php --check
```

## Styl

`assets/notice.css`: bierze kolory ze zmiennych witryny i podąża za motywami jasnym i ciemnym. Aby zmienić wygląd, zmień ten plik; dla różnego wyglądu na różnych stronach przekazywane klasy to `site-notice` i `site-notice--plain`.

## Pułapki

- **Nie używaj tego jako prawdziwego systemu ogłoszeń**. Pojawia się tylko na stronach logowania / rejestracji, nie ma przycisku «zamknij» ani śledzenia «przeczytano». Do ogłoszeń napisz własny hak `auth.notice` lub użyj ustawienia strony głównej w panelu administracyjnym.
- **Po wyłączeniu wtyczki komunikat znika natychmiast**, bez czyszczenia cache.
- **Domena w tekście** (`id.caellab.com`) jest zaszyta na stałe; jeśli witryna zmieni domenę, trzeba ją zmienić.

## Użycie jako szablonu

Jeśli chcesz napisać własną wtyczkę komunikatu: ta wtyczka to najmniejszy kompletny przykład — jeden hak + jeden CSS + 25 wpisów, bez tras, bez tabel. Skopiowanie jej i zmiana tekstu jest szybsze niż zaczynanie od szkieletu.
