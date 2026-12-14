<h1>Ścieżka, którą pokonuje żądanie</h1>

Od kliknięcia linku przez odwiedzającego do otrzymania HTML-a przez przeglądarkę mija kilkanaście stałych kroków. Podczas szukania odpowiedzi na pytania „dlaczego to tu nie działa" albo „dlaczego jestem przekierowywany na inną stronę" sprawdzenie po kolei według tej kolejności jest szybsze niż rozstawianie `var_dump` wszędzie.

## Etapy

| # | Gdzie | Co robi |
| --- | --- | --- |
| 1 | nginx | Pliki statyczne są wysyłane bezpośrednio; `try_files` przekazuje pozostałe żądania do `public/index.php` |
| 2 | `public/index.php` | Sprawdza, czy jest zainstalowany; jeśli nie, 302 do `/nomen-install/` |
| 3 | Jw. | Ładuje `src/I18n.php`; globalna `t()` jest definiowana tutaj |
| 4 | Jw. | Wysyła nagłówki odpowiedzi związane z bezpieczeństwem (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Czyta cookies, przywraca sesję, na podstawie `login_ttl` / `login_max_ttl` decyduje, czy przedłużyć |
| 6 | `I18n::init()` | Ustala język: `?lang` \> preferencje konta \> cookie \> przeglądarka \> domyślny witryny |
| 7 | `Plugins::boot()` | Czyta `config/plugins.php`, waliduje `requires`, rejestruje autoload / haki / specjalne strony / strony admina / punkty montowania, a następnie wywołuje `boot` każdego pluginu |
| 8 | `Nav::add()` rdzenia itd. | Rejestruje nawigację rdzenia i menu admina |
| 9 | Dwie bramki | E-mail niezweryfikowany → `/activate`; tryb odzyskiwania → `/recovery/secure` |
| 10 | `new Router()` | Najpierw ładowane są trasy pluginów, potem trasy rdzenia (rdzeń o tej samej nazwie nadpisuje); trasy stron admina pluginów przed rdzeniem |
| 11 | `Router::dispatch()` | Dokładne dopasowanie → dopasowanie z parametrami → jeśli żadne nie pasuje, 404 |
| 12 | Kontroler | Odpytuje bazę, waliduje CSRF, przygotowuje dane |
| 13 | `Response::view()` | `Skins::template()` znajduje szablon → renderuje do `$content` → `Skins::layoutFile()` znajduje layout → wyjście |
| 14 | `Url::filterHtml()` | Przepisuje wewnętrzne linki w trybie bez przepisywania URL-i, po czym przekazuje je przeglądarce |

## Dwie bramki (krok 9)

Te dwa fragmenty wykonują się **przed** routingiem, więc strony pluginów również podlegają ich działaniu.

**Bramka weryfikacji e-maila**: konto zalogowane, które nie zweryfikowało jeszcze żadnego adresu odbiorczego, jest zawsze przekierowywane 302 do `/activate`, z wyjątkiem stron samego procesu aktywacji. Biała lista to `/activate*`, `/logout`, `/settings/emails/verify*`.

Dwa wyjątki nie są blokowane:

- `/nomen-api*`: API witryny samo ocenia uprawnienia na podstawie tokena; jeśli zostanie przekierowane na stronę aktywacji, dostęp programowy przestanie działać.
- `/.well-known/openid-configuration` i `/oidc/*`: dokument discovery i klucze publiczne OIDC muszą być osiągalne anonimowo.

**Bramka trybu odzyskiwania**: gdy konto wchodzi w proces naprawy bezpieczeństwa, wszystkie **GET-y typu strona** są ściągane z powrotem do `/recovery/secure`; przepuszczane są tylko `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`. POST / AJAX nie są blokowane — sama czynność naprawy jest POST-em; zablokowanie ich unieruchomiłoby interfejs.

Jak samemu sprawdzić te dwa stany w pluginie:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Kolejność tras

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Trasy pluginów są rejestrowane jako pierwsze, ale rdzeń rejestrowany później nadpisuje je **dokładnymi ścieżkami o tej samej nazwie**. Więc:

- plugin nie może nadpisać wejść rdzenia takich jak `/login`, `/oauth/*` — to zamierzone;
- odwrotnie, plugin może jedną bardzo szeroką trasą wildcard przechwycić mnóstwo adresów — nie rób tego.

## Renderowanie

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: obecny skin → domyślny skin → `templates/` rdzenia.
1. Po `extract($data)` szablon jest `require`owany i buforowany do `$content`.
1. `Skins::layoutFile('default')`: obecny skin → **domyślny skin** (nie ma fallbacku rdzenia, więc skin musi mieć trzy layouty).
1. Layout jest buforowany i wypisywany; całość przechodzi przez `Url::filterHtml()` — tylko w trybie bez przepisywania URL-i zmienia wewnętrzne linki.

`Response::viewPartial()` przechodzi tylko pierwszy i drugi krok, nie nakłada layoutu i bezpośrednio zwraca string. Używaj tego, gdy plugin składa dla siebie fragmenty.

## W którym kroku są haki

| Hak | Moment |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | W kontrolerze, przed/po zmianie sesji |
| `nav.items` | Gdy layout wywołuje `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | Podczas renderowania layoutu (wywoływane przez skin) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | Renderowanie strony głównej |
| `admin.*` | Zanim `/api/admin/*` zwróci dane |
| `meta.tags` | Gdy meta w sekcji head jest już złożona |

Pełna lista: [referencja haków](../hooks/index.nomen).

## Kolejność przydatna przy diagnozowaniu

Gdy coś nie działa, najpierw ustal, w którym kroku jest problem:

| Objaw | Mniej więcej w którym kroku |
| --- | --- |
| Ciągłe 302 do `/activate` | Krok 9, bramka e-maila |
| Ciągłe 302 do `/recovery/secure` | Krok 9, tryb odzyskiwania |
| 404, ale adres jest poprawny | Krok 11 nie dopasowuje (trasa pluginu niezarejestrowana? przepisywanie URL-i nieskonfigurowane?) |
| 500 i strona zawiera tylko czysty tekst | Fallback `ErrorPage`; zajrzyj do logu błędów |
| Style się nie ładują | Krok 1 (nginx blokuje `/plugin-assets/`) lub krok 13 (zasób niezarejestrowany) |
| Wszystkie wewnętrzne linki zmieniają się w `?page=` | Tryb bez przepisywania URL-i jest włączony — to normalne |
