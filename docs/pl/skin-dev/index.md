<h1>Tworzenie skórki</h1>

Skórka decyduje o tym, jak wygląda strona — nie dotyka tras ani danych. Skórka to katalog `skins/<slug>/`, w którym znajduje się `skin.json`.

Ten artykuł zaczyna się od szkieletu. Następne opisują układy, nadpisywanie szablonów, zasoby statyczne i publikowanie wersji.

## 1. Pobranie szkieletu

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

Szkielet zawiera wszystkie trzy układy, a także fragment stopki i dwa pliki językowe:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Włączanie:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Aby stała się domyślnym wyglądem nowej strony, zmień także `default` na `example`. Osobisty wybór użytkownika jest przechowywany w `users.skin`, a niezalogowani goście otrzymują `default`.

## 2. Wszystkie trzy układy są obowiązkowe

| Układ | Kto używa |
| --- | --- |
| `default` | Wszystkie strony renderowane bezpośrednio: strona główna, logowanie, rejestracja, dokumentacja, strony specjalne i strony wtyczek |
| `app` | Obszar aplikacji po zalogowaniu (panel, ustawienia, wiadomości); zawartość jest punktem montażowym aplikacji Vue typu single-page |
| `admin-app` | Panel administracyjny, również aplikacja typu single-page (Vue) |

**Brakujący układ nie jest zastępowany przez rdzeń** (rdzeń nie ma układów), tylko przez układ o tej samej nazwie z **domyślnej skórki**. Jeśli ta skórka sama jest domyślna, ta strona zwróci po prostu 500. Napisz więc wszystkie trzy, nawet jeśli `app` / `admin-app` są tylko skopiowane ze szkieletu.

## 3. Do czego skórka ma dostęp

| Można | Nie można |
| --- | --- |
| Zmiana układów, kolorów i typografii | Zmiana tras i logiki przetwarzania POST |
| Nadpisywanie dowolnego szablonu rdzenia | Omijanie CSRF |
| Nadpisywanie szablonów wtyczek, aby wtyczki pasowały do wyglądu strony | Zakładanie, że wtyczka na pewno jest zainstalowana |
| Dodawanie własnych CSS / JS | Wpisywanie danych biznesowych do szablonów |

Szablony skórki to PHP ładowane bezpośrednio przez `require` — **to jak uprawnienia do kodu strony**. Instalowanie skórki innej firmy wymaga takiej samej ostrożności jak instalowanie wtyczki innej firmy.

## 4. Pierwsza zmiana

Zmiana sekcji `<header>` w `layouts/default.php` od razu pokazuje efekt — wystarczy zapisać i odświeżyć, nie trzeba czyścić pamięci podręcznej.

Kolory ustawiaj przez zmienne CSS, nie zmieniaj każdego koloru osobno:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Nazwy zmiennych biorą wzór z rdzenia — `public/css/style.css` (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary` itd.; pełna lista znajduje się w [Zasoby statyczne](assets.nomen)). **Nie zmieniaj plików CSS rdzenia** — są wspólne dla wszystkich skórek.

## 5. Weryfikacja

- Otwórz raz każdą z tych stron: stronę główną, `/login`, `/register`, `/w/*` (tylko gdy zainstalowano Pages) i `/special/version`.
- Po zalogowaniu wejdź na `/dashboard` i `/settings` — korzystają z układu `app`.
- Wejdź na `/admin` — korzysta z układu `admin-app`.
- Otwórz stronę raz na telefonie — nawigacja i tabele najłatwiej się tam psują.
- Przełącz raz na arabski i sprawdź, czy RTL nie odwraca czegoś błędnie.

## 6. Najpierw przeczytaj te trzy artykuły

| Czego szukasz | Gdzie |
| --- | --- |
| Które haki wywołać w układzie i jakie są zmienne | [Układy](layouts.nomen) |
| Kolejność wyszukiwania przy nadpisywaniu szablonów | [Nadpisywanie szablonów](templates.nomen) |
| Gdzie umieścić CSS / JS i jak generowane są adresy zasobów | [Zasoby statyczne](assets.nomen) |
| Zasady publikowania wersji i włączania | [Publikowanie wersji](release.nomen) |
