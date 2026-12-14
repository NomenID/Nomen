<h1>Het pad dat een verzoek aflegt</h1>

Van het moment dat een bezoeker op een link klikt totdat de browser de HTML ontvangt, zitten er een tiental vaste stappen tussen. Bij het uitzoeken van "waarom werkt dit hier niet" of "waarom word ik naar een andere pagina gestuurd", is het sneller om deze volgorde na te lopen dan overal `var_dump` neer te zetten.

## Fasen

| # | Waar | Wat gebeurt er |
| --- | --- | --- |
| 1 | nginx | Statische bestanden worden direct verzonden; `try_files` geeft de overige verzoeken door aan `public/index.php` |
| 2 | `public/index.php` | Controleert of het is geïnstalleerd; zo niet, 302 naar `/nomen-install/` |
| 3 | Idem | Laadt `src/I18n.php`; de globale `t()` wordt hier gedefinieerd |
| 4 | Idem | Stuurt beveiligingsresponsheaders (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Leest cookies, herstelt de sessie en bepaalt op basis van `login_ttl` / `login_max_ttl` of verlenging nodig is |
| 6 | `I18n::init()` | Bepaalt de taal: `?lang` \> accountvoorkeur \> cookie \> browser \> standaard van de site |
| 7 | `Plugins::boot()` | Leest `config/plugins.php`, valideert `requires`, registreert autoload / hooks / speciale pagina's / adminpagina's / mountpoints en roept daarna de `boot` van elke plugin aan |
| 8 | Kern-`Nav::add()` enz. | Registreert de kernnavigatie en adminmenu's |
| 9 | De twee poorten | E-mail niet geverifieerd → `/activate`; herstelmodus → `/recovery/secure` |
| 10 | `new Router()` | Pluginroutes worden eerst geladen, kernroutes daarna (kern met dezelfde naam overschrijft); pluginroutes van adminpagina's komen vóór de kern |
| 11 | `Router::dispatch()` | Exacte match → match met parameters → als niets matcht, 404 |
| 12 | Controller | Raadpleegt de database, valideert CSRF, bereidt gegevens voor |
| 13 | `Response::view()` | `Skins::template()` zoekt een template → rendert naar `$content` → `Skins::layoutFile()` zoekt een layout → output |
| 14 | `Url::filterHtml()` | Herschrijft interne links in modus zonder URL-herschrijving en geeft ze dan aan de browser |

## De twee poorten (stap 9)

Deze twee blokken worden **vóór** het routen uitgevoerd, dus pluginpagina's vallen ook onder hun bereik.

**E-mailverificatiepoort**: een account dat is ingelogd maar nog geen enkel ontvangstadres heeft geverifieerd, wordt altijd met 302 naar `/activate` gestuurd, behalve de pagina's van het activatieproces zelf. De whitelist is `/activate*`, `/logout`, `/settings/emails/verify*`.

Twee uitzonderingen worden niet geblokkeerd:

- `/nomen-api*`: de site-API beoordeelt zelf de rechten op basis van tokens; als je naar de activatiepagina wordt gestuurd, is programmatische toegang niet meer mogelijk.
- `/.well-known/openid-configuration` en `/oidc/*`: het discovery-document en de publieke sleutels van OIDC moeten anoniem bereikbaar blijven.

**Herstelmoduspoort**: zodra een account het beveiligingsherstelproces ingaat, worden alle **GET-verzoeken van het paginatype** teruggetrokken naar `/recovery/secure`; er gaan alleen door: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`. POST / AJAX wordt niet geblokkeerd — de herstelactie zelf is een POST; als je die blokkeert, is de interface waardeloos.

Om deze twee toestanden zelf in je plugin te beoordelen:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Routevolgorde

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Pluginroutes worden eerst geregistreerd, maar de kern overschrijft ze bij latere registratie met **gelijknamige exacte paden**. Dus:

- een plugin kan kern-ingangen zoals `/login`, `/oauth/*` niet overschrijven — dat is bewust zo;
- omgekeerd kan een plugin met één heel brede wildcard-route heel veel adressen onderscheppen: doe dat niet.

## Rendering

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: huidige skin → standaardskin → de `templates/` van de kern.
1. Na `extract($data)` wordt de template `require`d en gebufferd tot `$content`.
1. `Skins::layoutFile('default')`: huidige skin → **standaardskin** (er is geen kern-valback, dus een skin moet drie layouts meebrengen).
1. De layout wordt gebufferd en uitgevoerd; het geheel gaat door `Url::filterHtml()` — alleen in de modus zonder URL-herschrijving worden interne links aangepast.

`Response::viewPartial()` doorloopt alleen de eerste en tweede stap, zonder layout, en geeft direct de string terug. Gebruik dit wanneer een plugin voor zichzelf fragmenten samenstelt.

## In welke stap zitten de hooks

| Hook | Moment |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | In de controller, rond de sessiewijziging |
| `nav.items` | Wanneer de layout `Nav::items()` aanroept |
| `layout.head` / `layout.body.start` / `layout.body.end` | Tijdens het renderen van de layout (aangeroepen door de skin) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | Rendering van de homepage |
| `admin.*` | Voordat `/api/admin/*` gegevens teruggeeft |
| `meta.tags` | Nadat de meta in de head is opgebouwd |

De volledige lijst staat in [hookreferentie](../hooks/index.nomen).

## Volgorde voor het opsporen van problemen

Bij een probleem eerst bepalen in welke stap het zit:

| Verschijnsel | Waarschijnlijk in welke stap |
| --- | --- |
| Steeds 302 naar `/activate` | Stap 9, e-mailpoort |
| Steeds 302 naar `/recovery/secure` | Stap 9, herstelmodus |
| 404 maar het adres klopt | Stap 11 matcht niet (pluginroute niet geregistreerd? URL-herschrijving niet geconfigureerd?) |
| 500 en de pagina bevat alleen platte tekst | `ErrorPage`-valback; bekijk het foutenlogboek |
| Stijlen worden niet geladen | Stap 1 (nginx blokkeert `/plugin-assets/`) of stap 13 (resource niet geregistreerd) |
| Alle interne links worden `?page=` | De modus zonder URL-herschrijving staat aan; dat is normaal |
