<h1>Hooks</h1>

Hooks zijn de openingen die de kernel actief biedt, in twee varianten: `run` is "er is iets gebeurd, even melden", `filter` is "deze waarde kun je nog aanpassen".

**Of wachtwoordcontrole, tweestapsverificatie en herstelbeoordeling mogen doorgaan, wordt nog steeds door de kernel bepaald**; een plug-in kan een gebruiker niet zonder verificatie laten slagen. Wanneer je op basis van IP, apparaat of risicoscore wilt bepalen of deze aanmelding eerst geblokkeerd moet worden, gebruik dan `auth.login.pre` / `auth.register.pre`: ze kunnen alleen toestaan, weigeren of een extra menselijke verificatie eisen; ze krijgen het wachtwoord niet te zien en kunnen de tweede factor niet omzeilen.

## Twee betekenissen

|  | Wat de callback krijgt | Wat de callback retourneert | Wie erdoor wordt beïnvloed |
| --- | --- | --- | --- |
| `run` | Gebeurtenisparameters | `null` / `true` gaat verder, `false` onderbreekt | Alleen latere callbacks |
| `filter` | Huidige waarde + contextparameters | `null` wijzigt niets, andere waarden vervangen | Het resultaat dat de kernel krijgt |

Een `run`-callback **mag alleen `null`, `true` of `false` retourneren**. Retourneer je een andere waarde, zoals een array of string, dan wordt er een `UnexpectedValueException` gegooid en eindigt de hele request in een 500 — dit is de meest gemaakte fout; een schrijfwijze als `return $this->log(...)` is dus fout.

`run`-gebeurtenissen kunnen standaard worden onderbroken (de eerste callback die `false` retourneert stopt alle volgende callbacks). In een gebeurtenis die als `abortable: false` is gedeclareerd, gooit `false` direct een `RuntimeException`.

## Registreren in het manifest

Drie schrijfwijzen; de prioriteit is standaard 10, hoe lager het getal, hoe eerder het draait:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

Je kunt ze ook in code schrijven (in `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Wat in het manifest kan worden uitgedrukt, hoef je niet in code te zetten: registraties in code zijn moeilijker te vinden en bij het opsporen van problemen moet je op twee plekken kijken.

## Callbacks van anderen verwijderen of vervangen

Plug-ins hoeven elkaars code niet aan te passen: wie later wordt geladen, kan weghalen wat de ander heeft geregistreerd:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` retourneert of er daadwerkelijk iets is verwijderd. Oude namen die via een alias (`Hooks::alias()`) zijn geregistreerd tellen mee; je hoeft niet op twee plekken te verwijderen.

Kerngedrag vervangen doe je door je eigen implementatie op `Hooks::EARLY` te hangen en daarna de callback van de kernel met `remove()` weg te halen. Callbacks van de kernel krijgen de bron `core` en met `php bin/nomen hooks` zie je wie er op elke gebeurtenis zit.

Prioriteitsconstanten: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Getallen mag je ook gewoon schrijven.

## Context in de callback bepalen

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: het aantal triggers in de huidige request, inclusief de onderbroken trigger.
- `Hooks::doing($event)`: of je nu in de callback-stack van deze gebeurtenis zit (handig bij geneste triggers).
- `Hooks::current()`: de naam van de gebeurtenis die nu wordt uitgevoerd; buiten een callback `null`.

## all: een hook die alle gebeurtenissen ziet

Bij het debuggen, het volgen van events of het verzamelen van statistieken hoef je niet elke gebeurtenis apart te registreren:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Hij wordt aangeroepen voordat elke gebeurtenis wordt getriggerd en krijgt de gebeurtenisnaam en de parameterarray. **De retourwaarde wordt altijd genegeerd** en onderbreken kan ook niet — wil je een waarde aanpassen, hang dan aan een specifieke gebeurtenis. `all` zelf triggert `all` niet opnieuw; er is geen recursie.

## Een filter schrijven

Het eerste argument is de huidige waarde; de argumenten daarna zijn de context:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

`null` retourneren betekent "niet wijzigen". Wil je "anderen eerst laten aanpassen en zelf als laatste afronden", zet `priority` dan hoger.

**De retourwaarde van een `filter` wordt ongewijzigd gebruikt**; als je dus strings in hooks als `meta.tags` of `layout.head` stopt, moet je de gebruikersinvoer daarin zelf escapen: `htmlspecialchars()`.

## Een paar veelgebruikte

### `auth.notice` / `homepage.sections`: iets in een pagina stoppen

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` zit onder de kop van de aanmeld- en registratiepagina en werkt in zowel de PHP- als de Vue-rendering; het is de makkelijkste plek om "een mededeling op te hangen". `homepage.sections` is een array: retourneer een array van HTML-fragmenten, die wordt toegevoegd aan de standaardinhoud van de startpagina.

### `nav.items`: links aan de navigatie toevoegen

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

De PHP-layout en de Vue-schaal gebruiken hetzelfde resultaat; één keer toevoegen en het staat op beide plekken. `href` moet een interne site-URL of een volledig absoluut adres zijn.

### `user.registered` / `user.login.succeeded`: je eigen registratie bijhouden

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Een `run`-callback **zonder retourwaarde** retourneert gewoon `null`; schrijf geen andere expressie dan `return true;`.

### `meta.tags`: meta-tags toevoegen

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Tags die met `og:` beginnen worden als `property` uitgevoerd, de rest als `name`. De waarden worden één keer geëscaped.

### `oauth.authorize.quick`: de bevestigingspagina overslaan

Dit is een productstrategie-hook; het eerste argument is `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

De geretourneerde string wordt als `spicallogin`-parameter naar de integrator gestuurd, dus stop er geen gebruikersinformatie in. De beoordelingslogica moet je zelf duidelijk schrijven; standaard `null` retourneren is het veiligst.

Apps die al zijn geautoriseerd worden direct doorgestuurd (de gebruiker heeft eerder akkoord gegeven); apps die nog niet zijn geautoriseerd krijgen eerst een tussenpagina te zien (met een vinkje-animatie) en worden daarna automatisch verzonden. De tussenpagina bevat geen `spicallogin`, zodat de integrator niet nog een keer een melding hoeft te tonen.

### `oauth.authorize.quick.settings`: de instellingenlink op de tussenpagina

Op de tussenpagina staat de zin "je kunt snel inloggen op elk moment in de instellingen uitschakelen"; deze hook bepaalt waar de link naartoe wijst:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Hij wordt alleen getriggerd als `oauth.authorize.quick` snel inloggen goedkeurt én er een tussenpagina wordt gerenderd. De kernel legt geen instellingenpagina-adressen van plug-ins vast.

### `oauth.scopes`: de plug-in voegt zijn eigen scopes toe

Retourneer de volledige tabel "scope =\> beschrijving op de autorisatiepagina". De kernel heeft `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` ingebouwd; de plug-in voegt gewoon zijn eigen items toe. De autorisatiepagina, de app-registratie en het OIDC-detectiedocument lezen dit allemaal:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Een scope bepaalt alleen "of je het mag krijgen"; de gegevens zelf moet je toevoegen in `userinfo.claims` (`/api/userinfo`) of `oidc.claims` (id\_token). Aan de app-kant moet de scope bij de registratie ook worden aangevinkt, anders wordt hij uit het autorisatieverzoek weggelaten.

## Risicoscreening bij aanmelding / registratie: `auth.login.pre` / `auth.register.pre`

Dit zijn de "eerst even tegenhouden"-hooks; ze retourneren een array:

| Sleutel | Betekenis |
| --- | --- |
| `decision` | `allow` (toestaan), `block` (weigeren), `challenge` (menselijke verificatie eisen), `degraded` (afhankelijke dienst niet beschikbaar) |
| `message` | De afgewerkte tekst die aan de gebruiker wordt getoond; laat je hem leeg, dan gebruikt de kernel de ingebouwde terugvaltekst |
| `payload` | Wordt alleen aan het AJAX-foutantwoord toegevoegd, voor de frontend om zelf af te handelen (bijv. proof-of-work triggeren) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` dekt wachtwoord, e-mailverificatiecode en aanmelding via derden; `auth.register.pre` dekt de centrale registratiepagina en de eerste accountaanmaak via derden. `context` bevat `identifier`, `accounts` (alleen `id` / `username` / `email`), `ip` en `user_agent`, **geen wachtwoord**. `challenge` retourneren zorgt ervoor dat deze client bij de volgende poging om een afbeeldings-CAPTCHA wordt gevraagd.

Wanneer de risicoscreeningsdienst zelf niet beschikbaar is, moet je expliciet een strategie kiezen: retourneer `allow` (toestaan) of `degraded` (weigeren en melden dat de dienst niet beschikbaar is). Laat geen uitzonderingen buiten de hook ontsnappen — dat zou voor iedereen de aanmelding op een 500 laten stuklopen.

Om het aantal mislukte pogingen bij te houden of het risicoscreeningsresultaat te rapporteren, gebruik je `auth.login.failed` (`message, userId, context`). Bij een geslaagde aanmelding gebruik je `user.login.succeeded`, bij een geslaagde registratie `user.registered`.

`auth.page` (`page, context`) wordt getriggerd voordat de aanmeld-, registratie- of tijdelijke-sleutelpagina wordt gerenderd; geschikt om apparaatcookies te plaatsen of de challenge-status vooraf in te stellen. Hij draait alleen wanneer deze pagina's daadwerkelijk worden gerenderd, niet bij elke request.

## Interceptie in wachtwoord- / herstelprocessen: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Deze drie hooks gebruiken dezelfde beslissingsstructuur als de risicoscreening bij aanmelding, maar **hebben geen `challenge`** — wachtwoord- en herstelprocessen hebben geen ingang voor menselijke verificatie. `decision` kan alleen `allow` (toestaan), `block` (deze actie stoppen) of `degraded` (afhankelijke dienst niet beschikbaar) zijn, `message` is de afgewerkte tekst en `payload` wordt alleen aan het AJAX-foutantwoord toegevoegd.

`user.password.change.pre` wordt getriggerd voordat het nieuwe wachtwoord-hash wordt weggeschreven en dekt vier ingangen, te onderscheiden via `context.source`: `settings` (wachtwoord wijzigen op de instellingenpagina), `recovery` (wachtwoord wijzigen in het herstelproces), `email_code` (reset via e-mailverificatiecode) en `admin` (reset door een beheerder; daarnaast `admin_id` / `admin_username`). `context.new_password` is **het nieuwe wachtwoord in platte tekst**, geschikt om op zwakke wachtwoorden of een lijst van gelekte wachtwoorden te controleren; let er als plug-in zelf op dat je het niet in een log schrijft. De controles van de kernel op lengte, bevestigingswachtwoord en oud wachtwoord zijn hiervoor al afgerond; wat de plug-in onderschept is het geval "controle geslaagd maar het beleid staat het niet toe".

`recovery.submit.pre` wordt getriggerd voordat de herstelmelding naar de database wordt geschreven en de melding wordt verstuurd; `context` heeft `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` en `user_agent`. Bij onderschepping keert de gebruiker terug naar de meldingspagina met de ingevulde inhoud bewaard en wordt er geen ticket aangemaakt.

`recovery.review.pre` wordt getriggerd voordat een beheerder de herstellink goedkeurt, afwijst of opnieuw verstuurt; `context.action` is `approve` / `reject` / `resend`, en daarnaast krijg je `request` (de ticketrij), `user` (de accountrij), `admin_id`, `admin_username` en `note`. Geschikt voor sitebeleid zoals "hoogrisicotickets moeten door twee personen worden beoordeeld".

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## Menselijke verificatie: `auth.human_check`

Als je site PoW, challenges van derden of iets dergelijks wil gebruiken in plaats van de reken-CAPTCHA van de kernel, gebruik dan deze filter:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: of er deze keer een captcha nodig is; bij `false` toont de pagina geen invoerveld.
- `verified`: de plug-in heeft de menselijke verificatie al afgerond; bij `true` controleert de kernel de captcha niet meer.
- `context.page` is `login` / `register`; `context.stage` is `render` (pagina renderen) / `verify` (bij verzenden).
- De standaardwaarde is het oorspronkelijke gedrag van de kernel: bij aanmelding wordt op basis van de IP-frequentie beslist, bij registratie is hij altijd vereist. Geen array retourneren of een uitzondering gooien wordt als standaardwaarde behandeld.

## SEO en response headers

### `meta.robots`: noindex beheren

Retourneer een array van richtlijnen. De beheerlayout is standaard al `noindex, nofollow`; voor andere pagina's kun je per pad beslissen:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

De richtlijnen worden samengevoegd tot `<meta name="robots" content="noindex, nofollow">`; een lege array betekent dat deze regel niet wordt uitgevoerd. `meta.tags` kan `robots` ook aanpassen, maar `meta.robots` is explicieter; gebruik die bij voorkeur als je per pad beslissingen neemt.

### `http.headers`: response headers zoals CSP en HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` is `view` / `json` / `redirect`. Een array van waarden wordt als meerdere headers met dezelfde naam verstuurd; regeleinden in headernamen en -waarden worden verwijderd.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): vóór de volledige HTML-pagina wordt uitgevoerd; geschikt om analysescripts te injecteren of links uniform aan te passen.
- `robots.txt` (`body`): retourneer de volledige inhoud; je kunt `Disallow`-regels toevoegen.
- `sitemap.xml` (`xml`): retourneer de volledige XML.

## Levenscyclus van een request

Deze hooks gaan niet over specifieke functionaliteit; ze geven je de aansluitpunten van **de request zelf**:

| Hook | Type | Parameters | Gebruik |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Vóór het matchen van routes; `false` retourneren betekent dat je al een response hebt gestuurd en er niet meer wordt gematcht |
| `route.not_found` | run | `method, path` | Wanneer geen enkele route matcht, vóór de algemene 404; `false` retourneren betekent dat jij het hebt afgehandeld |
| `api.request` | filter | `params` | Na het samenvoegen van de `/nomen-api`-parameters en vóór de validatie; parameters kunnen worden aangepast |
| `api.response` | filter | `data` | Vóór het coderen van een normale `/nomen-api`-response |

`request.before` is geschikt voor onderhoudspagina's, IP-blokkering en omleidingen over de hele site; `route.not_found` voor aangepaste permalinks en omleidingen van oude adressen. Wanneer beide `false` retourneren, **moet je zelf de response versturen** (`Response::redirect()` / `Response::view()` / `echo` werken allemaal), anders ziet de bezoeker een lege 200.

## Meldingen bij accountwijzigingen

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) en `user.deleted` (`userId, username, email`) worden getriggerd nadat de bijbehorende actie slaagt. `source` is `settings` / `recovery` / `email_code`; gebruik het wanneer je de bron van een wachtwoordwijziging wilt onderscheiden. De avatar-hook geeft alleen de bestandsnaam, zonder het voorvoegsel `/assets/avatars/`. Deze hooks draaien na de databasewrite; die voor het verwijderen van een account draait vóór het verwijderen.

## Eigen hooks van een plug-in

Een plug-in kan ook eigen hooks aanbieden waar andere plug-ins op kunnen inhaken. Declareer ze eerst in `plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

Een string als waarde is gewoon een omschrijving; met een object kun je `type` (`run` / `filter`), `args` en `since` meegeven.

Regels:

- Een hooknaam moet beginnen met de plug-inslug gevolgd door een punt (`bookmarks.`); de kernel logt namen die niet voldoen en slaat ze over.
- De declaratie is alleen een registratie; het daadwerkelijk triggeren gebeurt nog steeds via `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Je kunt ze ook in `boot` via code registreren; het effect is hetzelfde:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Andere plug-ins abonneren zich als op een gewone hook; dat kan in de `hooks`-sectie van het manifest of in `boot`.
- `php bin/nomen hooks` geeft de catalogus van kernelhooks (typen, parameters), de luisteraars **op runtime**, welke hooks plug-ins hebben gedeclareerd en welke zijn verouderd; `php bin/nomen hooks bookmarks.saved` toont het type, de parameters en de luisteraars van één hook. De kerncatalogus wordt geleverd door `src/HookCatalog.php`, docgen genereert hem uit `hooks.json` en de CI controleert of hij verouderd is.

### Hernoemen en verouderd maken: `Hooks::alias()`

Wanneer een hooknaam moet veranderen, verwijder de oude naam dan niet zomaar — oude plug-ins falen dan stil. Voeg een alias toe:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Het werkt beide kanten op: bij het triggeren van de nieuwe naam draaien oude luisteraars gewoon mee, en bij het triggeren van de oude naam draaien nieuwe luisteraars ook; bij het eerste gebruik van de oude naam wordt er een verouderingsmelding naar `error_log` geschreven. **De parameters moeten compatibel blijven**; een alias verandert alleen de naam, niet de volgorde of de betekenis van de parameters.

## Alle hooks

De volledige lijst, gegroepeerd per domein (typen, parameters, moment en triggerbestand), staat in [Hooks-referentie](../hooks/index.nomen). Die is gegenereerd; wordt er een hook uit de code verwijderd zonder dat de documentatie wordt bijgewerkt, dan geeft de CI een fout.

## Debuggen

Controleer eerst of de plug-in is geladen:

```bash
php bin/nomen plugins list
```

Kijk daarna of de hook is geregistreerd. De snelste manier is tijdelijk op de eerste regel van je eigen callback te zetten:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` schrijft naar de foutlog van de server en verschijnt niet op de pagina. Vergeet het na het debuggen niet te verwijderen.

Werkt een hook niet op een door Vue gerenderde pagina, bepaal dan eerst welk renderpad het is: `auth.notice` loopt over beide paden, `admin.*` die reeks beïnvloedt alleen de gegevens die `/api/admin/*` teruggeeft; cache of frontend-state op de pagina kan ervoor zorgen dat het lijkt alsof hij niet werkt.
