<h1>Szablony i zasoby</h1>

HTML wtyczki ma tylko dwie drogi: plik PHP w `templates/` albo sklejanie stringów bezpośrednio w funkcji obsługi. **HTML dłuższy niż dwadzieścia linii nie powinien być sklejany** — włóż go do szablonu, a skórka będzie mogła go nadpisać.

## Szablony

```
plugins/example/
├── templates/
│   ├── status.php        treść panelu
│   └── list.php          strona listy
├── layouts/
│   └── wide.php          własny układ wtyczki (opcjonalnie)
└── assets/
    └── example.css
```

Renderowanie:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // użyj domyślnego układu serwisu
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // użyj własnego układu wtyczki
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // tylko fragment, bez układu
```

Po `@` jest slug wtyczki. Zmienne dostępne w szablonie to klucze tablicy z drugiego parametru (przepuszczonej przez `extract()`), więc:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

Komentarz `@var` na początku pliku jest dla ludzi — nie jest wymagany, ale edytory PHP używają go do podpowiadania, więc warto go pisać.

**Cały wynik musi być escapowany.** Szablon to czysty PHP, bez automatycznego escapowania; `<?= $row['title'] ?>` to XSS.

### Skórka może nadpisać

Kolejność wyszukiwania (`Skins::template()`):

1. Aktualna skórka `skins/<skin>/templates/@example/list.php`
1. Skórka domyślna `skins/<skin>/templates/@example/list.php`
1. Sama wtyczka `plugins/example/templates/list.php`

Własny układ wtyczki działa tak samo; skórka umieszcza go w `skins/<skin>/layouts/@example/wide.php`. Więc wtyczka odpowiada za treść, a skórka za wygląd; gdy administrator zmieni skórkę, strony wtyczki zmienią się razem z nią.

### Nie kopiuj wspólnych fragmentów

Fragmenty, które już są w serwisie, bierz z rdzenia, nie kopiuj własnej wersji do wtyczki:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // wybór języka
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // szuflada mobilna
```

`Skins::template()` zwraca ścieżkę; zrób `require` i zmienne są brane z bieżącego zakresu. Skórka też może nadpisać te fragmenty.

## Zasoby statyczne

Umieść je w `plugins/example/assets/`; są serwowane przez `/plugin-assets/<slug>/<ścieżka>`, który rdzeń już zarejestrował.

Najpierw zadeklaruj je w manifeście — układ wypisze je automatycznie, a przy okazji można podać zależności i strony, na których mają być ładowane:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` to wildcard ścieżek; puste oznacza cały serwis. Szczegóły pól znajdziesz w [polach manifestu](manifest.md#assets).

Jeśli musisz decydować o ładowaniu na podstawie wartości w czasie działania, zarejestruj to w `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Oba sposoby są łączone i deduplikowane; te zadeklarowane w manifeście są pierwsze.

Pobranie adresu zasobu (gdy piszesz `<img>` ręcznie w szablonie):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` generuje `/plugin-assets/example/icon.svg?v=<pierwsze 8 znaków hasha treści>` — zmiana pliku zmienia adres, więc nie trzeba ręcznie podmieniać `?v=`.

### Co można serwować

| Typ | Rozszerzenie |
| --- | --- |
| Style | css |
| Skrypty | js |
| Obrazy | svg png jpg jpeg gif webp ico |
| Czcionki | woff woff2 ttf |
| Dane | json |

Każdy inny typ zawsze daje 404. `.php`, `.sql`, `.env` i tym podobne nigdy nie zostaną wysłane, a ścieżka nie może wyjść poza `assets/`.

Odpowiedź zasobu ma nagłówek `Cache-Control: public, max-age=604800` (7 dni). **Jeśli zmienisz plik, ale numer wersji się nie zmieni**, CDN i przeglądarka mogą dalej pobierać stary; numer wersji mtime z `assetUrl()` rozwiązuje ten problem — przy ręcznie wpisanym adresie dodaj własne `?v=<8 losowych znaków>`.

### CSS z użyciem zmiennych serwisu

Styl wtyczki ma podążać za jasnym/ciemnym trybem serwisu, nie wpisuj kolorów na sztywno:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

Drugi parametr `var()` to wartość zapasowa, używana, gdy skórka nie definiuje tej zmiennej. Pełną tabelę zmiennych znajdziesz w [zasobach statycznych skórek](../skin-dev/assets.nomen). Kolor marki tylko jako akcent, nie na całe bloki.

## Dodawanie możliwości innym komponentom

Zdarza się, że wtyczka nie wypisuje strony, tylko dodaje możliwość jakiemuś komponentowi rdzenia. Konwencja to **obiekt globalny + wykrywanie możliwości**; jeśli rdzeń go nie dostanie, degradacja:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // rdzeń rysuje <svg> na podstawie tych dwóch pól
    }
};
```

Strona rdzenia:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // użyj możliwości dostarczonej przez wtyczkę
} else {
    // degradacja: pokaż tekst, żeby użytkownik wpisał ręcznie
}
```

Istniejącym przykładem jest wtyczka `totp-qr`: rysuje w przeglądarce kod QR weryfikacji dwustopniowej; sekret nie opuszcza serwisu; bez tej wtyczki strona ustawień pokazuje tylko tekst sekretu. Pisząc takie wtyczki, pamiętaj: **rdzeń musi działać nawet, gdy nie wie, że istniejesz** — nie dopuść, by brak wtyczki zostawiał biały ekran.

## Lista kontrolna

- [ ] Każde `<?=` w szablonie ma `htmlspecialchars()`
- [ ] `@<slug>` zgadza się z nazwą katalogu
- [ ] Wszystkie zasoby zarejestrowane przez `Plugins::style()` / `script()`, bez ręcznego `<link>` w szablonach
- [ ] Kolory używają zmiennych CSS; sprawdzone w trybie jasnym i ciemnym
- [ ] Otworzone na telefonie (strony list wtyczek najłatwiej wychodzą poza ekran w poziomie)
