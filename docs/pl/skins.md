<h1>Skórki</h1>

Skórka decyduje, jak wygląda witryna; nie dotyka routingu ani danych. Skórka to katalog `skins/<slug>/` plus plik `skin.json`.

## Włączanie i wybór

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: to, co widzą niezalogowani goście; zmienna środowiskowa `DEFAULT_SKIN` ma pierwszeństwo.
- `enabled`: to, co użytkownicy mogą wybrać na stronie ustawień. Pominięcie całego klucza oznacza brak ograniczeń.
- Gdy `default` wskazuje nieistniejącą skórkę, automatycznie pada na pierwszą użyteczną skórkę z listy.
- Wybór użytkownika wygrywa: ustawienia konta → ciasteczko `nomen_skin` → domyślna witryny.

## Wszystkie trzy layouty muszą istnieć

| Layout | Używany do |
| --- | --- |
| `default` | Wszystkich stron renderowanych bezpośrednio |
| `app` | Obszaru aplikacji po zalogowaniu (powłoka Vue) |
| `admin-app` | Obszar administracyjny (powłoka Vue) |

**Rdzeń nie ma zapasowego layoutu**: brakujący layout spada tylko na layout o tej samej nazwie skórki domyślnej; jeśli ta skórka jest sama skórką domyślną, strona zwraca bezpośrednio 500.

## Oficjalne skórki

| Skórka | Pozycjonowanie | Instalacja |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Domyślna: tło z gwiazdami, strony uwierzytelniania w stylu karty | W pakiecie |
| [nomen-ssr](skins/nomen-ssr.nomen) | Lekka: bez mapy gwiazd, tekst najpierw, wąska kolumna | Ręczna instalacja |

Od 2026-11-25 `nomen-ssr` nie jest już dystrybuowana z pakietem wydania; w razie potrzeby sklonuj ją ręcznie do `skins/nomen-ssr/`.

Obie używają `public/css/style.css` rdzenia; skórki nie mają własnego arkusza stylów — kolory zmienia się przez zmienne CSS.

## Pisanie własnej

Zacznij od szkieletu: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Temat | Dokumentacja |
| --- | --- |
| Katalog, instalacja, pierwsze zmiany | [Napisanie skórki](skin-dev/index.nomen) |
| Obowiązki layoutów i wymagane wywołania | [Layouty](skin-dev/layouts.nomen) |
| Kolejność wyszukiwania przy nadpisywaniu szablonów | [Nadpisywanie szablonów](skin-dev/templates.nomen) |
| Zmienne CSS, jasny/ciemny, RTL, `?v=` | [Statyczne zasoby](skin-dev/assets.nomen) |
| Zasady wydawania i włączania | [Wydanie skórki](skin-dev/release.nomen) |
