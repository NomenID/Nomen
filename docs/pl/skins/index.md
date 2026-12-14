<h1>Oficjalne skórki</h1>

Wszystkie są niezależnymi repozytoriami na licencji Apache-2.0. `nomen-2026` jest dołączany do pakietu; `nomen-ssr` od 2026-11-25 wymaga ręcznej instalacji:

| Skórka | Rola | Instalacja |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Domyślna skórka: gwiezdne tło, strony uwierzytelniania w stylu kart | Dołączony do pakietu |
| [nomen-ssr](nomen-ssr.nomen) | Lekki: bez gwiazd, czysty wynik PHP, czytanie w wąskiej kolumnie | Instalacja ręczna |

Instalacja `nomen-ssr`: sklonuj do `skins/nomen-ssr/`, a następnie dodaj `nomen-ssr` do `enabled` w `config/skins.php`.

## Włączanie i przełączanie

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: skórka widziana przez niezalogowanych gości; zmienna środowiskowa `DEFAULT_SKIN` ma pierwszeństwo.
- `enabled`: te, które użytkownicy mogą wybrać na stronie ustawień. Pominięcie całego klucza oznacza brak ograniczeń.
- Gdy `default` wskazuje nieistniejącą skórkę, automatycznie wybierana jest pierwsza dostępna z listy.

Wybór użytkownika ma pierwszeństwo przed domyślnym ustawieniem witryny: ustawienia konta → cookie `nomen_skin` → ustawienie domyślne witryny. Dlatego zmiana domyślnej skórki **nie wpływa na istniejących użytkowników**.

## Wspólna struktura

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Wszystkie style korzystają z `public/css/style.css` rdzenia; skórka sama nie zawiera plików CSS — kolory zmienia się przez zmienne CSS, a nie przez nadpisywanie arkuszy stylów.

## Stworzenie własnej

Zobacz [Pisanie skórki](../skin-dev/index.nomen) i repozytorium szkieletowe [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
