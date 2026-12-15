<h1>Przegląd konfiguracji</h1>

Konfiguracja ma trzy poziomy, od najwyższego priorytetu do najniższego:

```
.env  →  config/installed.php  →  wartości literałowe w config/*.php
```

Pliki takie jak `config/app.php` czytają najpierw `.env`, potem `installed.php`, a wartości domyślne zapisane w pliku używane są tylko wtedy, gdy żaden z nich nie istnieje. To, co zmienia strona «Ustawienia» w panelu administracyjnym, trafia do tabeli `site_settings` w bazie danych, z **wyższym** priorytetem niż trzy poziomy powyżej (to nadpisanie w czasie działania).

## Co zarządza każde z trzech miejsc

| Miejsce | Kto zmienia | Czy trafia do git |
| --- | --- | --- |
| `.env` | operacje (ops), ręcznie | nie (blokuje `.gitignore`) |
| `config/installed.php` | tworzy instalator, później ręczne zmiany | nie (wykluczane przy wdrożeniu) |
| `config/*.php` | deweloperzy / administratorzy witryny zmieniają wartości domyślne | tak |
| `config/autoupdate.php` | administrator witryny konfiguruje źródło aktualizacji / kopie zapasowe / harmonogram | szablon tak; wersja zmieniona przez witrynę jest zachowywana przy aktualizacji |
| `config/passwords.php` | algorytm haszowania haseł / parametry / polityka aktualizacji | szablon tak; wersja zmieniona przez witrynę jest zachowywana przy aktualizacji |
| «Ustawienia» w panelu administracyjnym | administrator witryny | do bazy danych |

**Przy aktualizacji wyklucz `config/installed.php` i `.env`**, inaczej to jak ponowna instalacja; witryny, które zmieniły `config/autoupdate.php`, powinny też je wykluczyć (automatyczna aktualizacja sama go nie nadpisuje).

Opcjonalne pliki konfiguracyjne (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **przy braku używają wbudowanych wartości domyślnych** bez błędu; `config/app.php` (wraz z połączeniem z bazą) i `installed.php` pozostają wymagane.

## Lokalne modyfikacje witryny: `config/NomenModification.php`

Gdy nie chcesz pisać wtyczki dla drobnej zmiany, umieść kod w tym pliku. Wykonywany jest po załadowaniu wtyczek i może bezpośrednio używać `Nomen\Src\Hooks::add()` i `Nomen\Src\Nav::add()` — haki i nawigacja działają dokładnie tak jak we wtyczkach. Aktualizacje go nie nadpisują (jak inne pliki `config/*.php`, wersja witryny jest zachowywana).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Pozycje nawigacji są rejestrowane przed nawigacją rdzenia; pozycje o tej samej nazwie co pozycje rdzenia przejmuje rdzeń. Aby zmienić tekst / widoczność pozycji nawigacji rdzenia, użyj haka `nav.items`. Ten plik działa wcześnie w żądaniu; nie umieszczaj w nim wyników, ciężkich prac ani logiki zależnej od stanu logowania.

## Zewnętrzna domena dla przesłanych zasobów

Awatary, ikony aplikacji i logowania oraz załączniki odzyskiwania konta domyślnie korzystają z `/assets/...` tej witryny. Aby przeglądarki ładowały te pliki z innej domeny, skonfiguruj ją w `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` podmienia tylko domenę i zachowuje ścieżkę `/assets/<type>/...`; `types` zastępuje cały prefiks dla danego typu (w przeciwnym razie używany jest `base_url`). Nomen zmienia tylko generowane linki; **pliki nadal zostają na tej witrynie**: musisz samodzielnie skopiować, ustawić reverse proxy lub zsynchronizować odpowiednie katalogi z `public/assets/` na tę domenę, także nowe przesłane pliki, inaczej zwrócą 404. Dla zewnętrznej domeny zalecane jest HTTPS: domyślny CSP `img-src` dopuszcza tylko `https:`; domena http zostanie zablokowana przez przeglądarkę po przełączeniu na enforce. Awatary będące już linkami `http(s)://` pozostają bez zmian i nie korzystają z zewnętrznej domeny. Wtyczki mogą nadpisywać adresy URL przez hooki `asset.*`; zobacz dokumentację hooków.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 losowe znaki>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<hasło>
# Dla SQLite użyj tej linii, ustaw driver na sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<hasło>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` w formacie CRLF jest w porządku** (przycinany podczas parsowania), ale nie umieszczaj spacji w wartościach poza cudzysłowami.

## installed.php

Co pisze instalator, mniej więcej:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 losowe znaki>',
    'secret' => '<losowy>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Kilka kluczy, które łatwo przeoczyć:

| Klucz | Opis |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` OAuth i linki mailowe wszystkie go używają — **zmiana domeny wymaga zmiany tutaj** |
| `app.pretty_urls` | `false` używa `index.php?page=`; ustaw to, gdy przyjazne adresy URL nie są skonfigurowane |
| `app.features` | opcjonalne funkcje `guardians` / `country`, domyślnie wyłączone |
| `pepper` | uczestniczy w haszowaniu haseł; **nigdy nie zmieniaj, gdy istnieją już użytkownicy** |
| `redis.db` | gdy kilka programów dzieli jeden Redis, daj każdej witrynie własną bazę |

## config/\*.php

Szczegółowe wyjaśnienie każdego klucza każdego pliku ma własne strony w [referencji konfiguracji](config/index.nomen). Tutaj tylko jak je zmieniać:

```php
// config/brand.php: zmiana wartości domyślnych
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Zmiana literałów tutaj wpływa tylko na przypadek «żaden z dwóch pierwszych poziomów nie istnieje». Wartości już ustawione w panelu administracyjnym nie są nadpisywane wstecz.

## Ustawienia administracyjne

Administracja → strona «Ustawienia», zapisywane w `site_settings`:

| Klucz | Opis |
| --- | --- |
| `security.login_2fa` | polityka weryfikacji dwustopniowej dla całej witryny |
| `cache.backend` | backend pamięci podręcznej |
| `api.nomen_api` | główny przełącznik API witryny |
| `homepage.*` | tryb strony głównej, tytuł, przyciski, linki |
| `login.method_*` | przełączniki pięciu metod logowania |
| `security.2fa_method_*` | przełączniki metod weryfikacji dwustopniowej (`oauth_<slug>` odpowiada dostawcom zewnętrznym) |

Zmiany administracyjne działają **natychmiast** (następne żądanie czyta bazę); nie trzeba przeładowywać PHP.

## Kiedy zmiany działają

| Co zmieniono | Jak działa |
| --- | --- |
| `.env` / `config/*.php` | następne żądanie. Przy aktywnym opcache i wyłączonej kontroli znacznika czasu przeładuj PHP-FPM |
| Ustawienia administracyjne | następne żądanie |
| Frontend `frontend/` | przebuduj (`npm run build`); nic nie trzeba przy wdrożeniu z pakietu wydania |
| Skórka / wtyczka | następne żądanie |
| nginx | najpierw `nginx -t`, potem `reload` |

## Weryfikacja działania konfiguracji

```bash
# Wersja faktycznie działająca na tej witrynie
curl -s https://your-site.example/api/version

# Oficjalne źródło wydań (wtyczka official; tylko oficjalna witryna je ma)
curl -s https://nomenid.org/official-api/releases/latest

# Strona wersji pokazuje nazwę witryny, skórkę i język
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Gdy błędna konfiguracja uniemożliwia uruchomienie witryny, włącz tymczasowo `APP_DEBUG=1` (**wyłącz natychmiast po weryfikacji**), aby zobaczyć dokładnie, który plik i która linia.

## Pułapki

- **Zmieniłem `config/app.php`, ale nie działa**: klucz o tej samej nazwie istnieje w `.env` lub `installed.php` (wyższy priorytet).
- **Zmieniłem domenę tylko w nginx**: `base_url` nietknięty, więc callbacki logowania i linki mailowe wskazują starą domenę.
- **`config('app.pepper')` nic nie zwraca**: pliki konfiguracji są dołączane w całości przez `require`; czytaj klucze przez `$config['pepper']`.
- **`installed.php` nadpisany pakietem aktualizacji**: to ponowna instalacja — baza się nie łączy, a `pepper` się zmienił.

## Lista kontrolna

- [ ] `.env` i `installed.php` są oba w kopiach zapasowych
- [ ] `base_url` zgadza się z rzeczywistym adresem (wraz z https)
- [ ] `APP_PEPPER` zapisany w bezpiecznym miejscu
- [ ] `APP_DEBUG` wyłączony na produkcji
- [ ] Po zmianach konfiguracji zweryfikowane przez `/api/version`
