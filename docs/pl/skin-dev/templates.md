<h1>Nadpisywanie szablonów</h1>

Sposobem skórki na zmianę wyglądu jest **umieszczenie pliku o tej samej nazwie**. Gdy rdzeń renderuje `login`, najpierw szuka w katalogu skórki; jeśli znajdzie, używa Twojego, jeśli nie, używa rdzenia.

## Kolejność wyszukiwania

`Response::view('login', $data)`:

1. `skins/<skin>/templates/login.php` bieżącej skórki
1. `skins/<default>/templates/login.php` domyślnej skórki
1. `templates/login.php` rdzenia

Szablony wtyczek (`@<slug>/<name>`) mają dodatkowy poziom:

1. Bieżąca skórka `skins/<skin>/templates/@example/list.php`
1. Domyślna skórka `skins/<default>/templates/@example/list.php`
1. Własny szablon wtyczki `plugins/example/templates/list.php`

Dzięki temu **szablony wtyczek też mogą uzyskać spójny wygląd dzięki skórce** — to klucz do tego, że wtyczki i skórki można utrzymywać osobno.

## Co nadpisywać

| Co zmienić | Nadpisanie | Opis |
| --- | --- | --- |
| Układ strony logowania | `templates/login.php` | Nazw pól formularza i `action` nie można zmieniać; po zmianie logowanie przestanie działać |
| Strona rejestracji | `templates/register.php` | Jak wyżej |
| Strona główna | `templates/home.php` | Jeśli chodzi tylko o układ, tytuł i przyciski łatwiej zmienić w „Stronie głównej" w panelu administracyjnym |
| Powłoka stron specjalnych | `templates/special.php` | Używają jej zarówno strony wersji, jak i strony licencji |
| Cztery strony odzyskiwania konta | `templates/recovery*.php` | Cztery strony to jedna grupa; zmieniasz jedną, zmieniasz wszystkie |

Których zmiennych może używać każdy szablon, sprawdź w [referencji szablonów](../templates/index.nomen) — ten dokument jest generowany ze wszystkich miejsc wywołania `Response::view()` i jest bardziej wiarygodny niż lista pisana ręcznie.

## Zmienne pochodzą od wywołującego

Zmienne w szablonie pochodzą z tablicy w `Response::view('login', [...])`; skórka nie może ot tak zażądać dodatkowej. Żeby szablon miał dodatkową zmienną, trzeba zmienić kod rdzenia — dlatego **nadpisując szablon, używaj oryginalnych zmiennych**, nie dodawaj własnych.

Konkretny przykład (zmienne `templates/login.php`):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Zmieniając wygląd, zachowaj wszystkie te zmienne i ruszaj tylko strukturę HTML oraz klasy.

## Powłoka strony i hierarchia treści

Layouty (`layouts/`) odpowiadają za powłokę, szablony (`templates/`) za treść. Te dwie rzeczy są rozdzielone:

- Zmieniasz tylko nagłówek/stopkę → ruszasz layout
- Zmieniasz tylko wnętrze jednej strony → ruszasz szablon
- Zmieniasz kolorystykę → ruszasz zmienne CSS (zobacz [Zasoby statyczne](assets.nomen))

Skopiowanie całego HTML strony do szablonu i zostawienie layoutowi tylko `$content` też zadziała, ale wtedy gdy rdzeń zaktualizuje layout (np. doda nowy meta), zostaniesz w tyle. **Jeśli możesz zmienić tylko layout, nie kopiuj szablonu.**

## Trzy tryby strony głównej

Strona główna nie ma jednego stałego szablonu; zależy od tego, jak skonfigurujesz „Stronę główną" w panelu administracyjnym:

| Tryb | Renderowanie |
| --- | --- |
| Domyślny | `templates/home.php` |
| Wskazana strona Pages | `templates/home-page.php` (treść pochodzi z zawartości strony) |
| `config/home-*.php` | `templates/home-custom.php` (powłoka; treść zwraca ten plik) |

Nadpisanie `home.php` wpływa tylko na pierwszy tryb. Gdy administrator zmieni tryb, Twoje nadpisanie przestaje działać — to zamierzone zachowanie, nie błąd.

## Własne fragmenty skórki

Skórka może mieć własny katalog `partials/`, a layout może je bezpośrednio `require`ować:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Fragmenty, których nie zamierzasz nadpisywać, możesz tak pisać bez problemu**; jeśli chcesz, żeby ten fragment też mógł być zastąpiony przez inną skórkę zamiast „bieżącej skórki" (np. zrobiłeś rodzinę skórek), umieść go w `templates/` i pobieraj przez `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Dwa publiczne fragmenty rdzenia (`_lang_picker`, `_mobile_menu`) działają właśnie w ten sposób; skórki mogą je nadpisywać, a wtyczki wykorzystywać ponownie.

## Nie zmieniaj plików rdzenia

`templates/` i `public/css/` należą do rdzenia; jeśli skórka je zmieni, następna aktualizacja nadpisze zmiany. Wszystkie zmiany umieszczaj w katalogu skórki:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Lista kontrolna

- [ ] W nadpisanym szablonie nie brakuje żadnej zmiennej
- [ ] `method` / `action` / nazwy pól / pole CSRF formularza są nietknięte
- [ ] Wszystkie trzy tryby strony głównej przełączono po razie i sprawdzono
- [ ] Po powrocie do domyślnej skórki strona nadal działa (dowód, że nadpisanie nie zanieczyszcza rdzenia)
