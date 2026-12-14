<h1>Rechtenmodel</h1>

In Nomen is «wie wat mag doen» een systeem van **groepen + mogelijkheden**: de bepaling vraagt alleen naar mogelijkheden, niet naar rollen. Wie de twee verwart, denkt al snel dat «inloggen genoeg is om te zien» of dat «beheerpagina's vrij toegankelijk zijn voor elk plugin».

Van elk van de drie referentiesystemen één punt: mogelijkhedenbepaling naar WordPress (`current_user_can`), groepsstapeling naar MediaWiki (`$wgGroupPermissions`) en plugindeclaratie naar Flarum (de extensie registreert zelf zijn ability).

## Drielagenstructuur

| Laag | Waar bestaat hij | Wie wijzigt hem |
| --- | --- | --- |
| Mogelijkheid ability | geregistreerd in code, bijv. `users.manage` | de kern en plugins |
| Groep group | gedeclareerd in `config/permissions.php`; regels uit het beheerpaneel overschrijven de tabel `group_rules` | de sitebeheerder |
| Groepen van de gebruiker | tabel `user_groups` | gebruikersdetailpagina in het beheerpaneel / CLI |

Een gebruiker kan tegelijk in meerdere groepen zitten; mogelijkheden worden samengevoegd. De standaardgroepen staan in `config/permissions.php`:

- `*`: impliciete groep, alle aanvragers (inclusief niet-ingelogden). Zet hier geen gevoelige mogelijkheden neer.
- `user`: impliciete groep; elk ingelogd account met normale status zit er automatisch in.
- `administrator`: beheerders, standaard `*` (alle mogelijkheden, ook die plugins later registreren).

`users.role` bestaat nog, maar alleen als compatibiliteitsmomentopname: de bepaling gaat uit van groepen; `role = 'admin'` op een oude database zonder migraties geldt als het lidmaatschap van de groep `administrator`. `user:promote` / `user:demote` en «Beheerder toekennen» in het beheerpaneel wijzigen beide kanten tegelijk.

## Bepaling

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
```

De regels, in volgorde:

1. Alle groepen van de gebruiker worden samengevoegd; **als een groep de mogelijkheid expliciet weigert, is het een weigering**; anders mag het door als een willekeurige groep het toestaat.
1. Geen enkele groep noemt deze mogelijkheid → standaardweigering.
1. Mogelijkheden met geregistreerde checker gaan na de groepsbepaling ook door de checker («is dit record van mij?»).
1. De filterhook `gate.check` geeft plugins een laatste stem.

Het bepalingsresultaat wordt per verzoek gecachet, niet in de sessie: **groepen of regels wijzigen heeft direct effect op de huidige sessie**, zonder opnieuw in te loggen.

## Routemiddleware

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

Routes zonder middleware zijn openbaar en anoniem toegankelijk. Een fout geschreven middlewaresnaam geeft 500, nooit een standaarddoorgang.

De eigen endpoints van het beheerpaneel zijn per mogelijkheid gesplitst: de gebruikerspagina wil `users.manage`, de logpagina `logs.view`, de instellingenpagina `settings.manage`… de schil `/admin` wil alleen `admin.access`. De groep `administrator` is `*`, dus beheerders zien hetzelfde als voorheen.

## Site-API

De derde parameter van `Api::action/list/meta/prop`:

| access | wie |
| --- | --- |
| `public` | anoniem leesbaar |
| `admin` | `admin.access`: beheerderssessie, of een OAuth Bearer-token van een **beheerder** |
| naam van een mogelijkheid, bijv. `users.manage` | de gebruiker van sessie of token heeft die mogelijkheid |

Een fout geschreven access-naam geeft 500, nooit een standaarddoorgang.

## OAuth-/OIDC-scopes

| scope | wat hij geeft |
| --- | --- |
| `openid` | `sub` (identificatie op app-niveau) |
| `profile` | weergavenaam, avatar |
| `email` | geverifieerd e-mailadres |

**Scopes zijn voor de app om te zien, geen rechten die de gebruiker ziet**; ze vormen een orthogonale dimensie naast dit mogelijkhedensysteem. Op de bevestigingspagina ziet de gebruiker precies deze items; dingen als «kan de gebruiker het wachtwoord wijzigen» vallen niet onder de scope.

`sub` wordt per app gegenereerd (`user_app_subjects`), dus dezelfde gebruiker is in verschillende apps een andere identiteit — apps kunnen er geen accounts mee aan elkaar koppelen.

## Plugins: declareer mogelijkheden, oordeel niet zelf over beheerders

Plugins registreren hun eigen mogelijkheden (aangeroepen in `boot()`):

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Voor «alleen op je eigen inhoud werken» gebruik je het kant-en-klare `Permissions::owns()` in plaats van zelf een closure te schrijven. Het vergelijkt de auteur van de bron per veld en kan ook mensen met beheerrecht doorlaten:

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Wanneer de tweede parameter een naam van een beheermogelijkheid bevat, mag de houder ervan ook andermans inhoud bewerken; blijft hij leeg, dan telt alleen de auteur zelf. `owns()` accepteert zowel arrays als objecten.

Daarna:

```php
Gate::can('pages.edit', $page)   // false：不是作者
```

Deze kolom verschijnt automatisch op de pagina «Rechten» in het beheerpaneel; de sitebeheerder geeft hem aan welke groep hij wil, en die groep kan hem gebruiken — **het plugin hoeft de kern niet te wijzigen en geen schakelaar in het beheerpaneel toe te voegen**.

Plugins moeten de toebehoren van hun eigen bronnen nog steeds zelf controleren. `Gate` beantwoordt «mag ik dit soort dingen aanraken», niet «is dit record van jou» — dat laatste via een checker, of in de query met `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**De meest voorkomende manier om rechten te overschrijden** is: eerst de id pakken en dan verwijderen zonder de toebehoren te controleren. De kern van de code hierboven is de regel `$row['user_id'] !== $userId`.

## Vooraf ingestelde rollen

De sitebeheerder hoeft mogelijkheden niet vakje voor vakje aan te vinken. Het onderdeel `roles` van `config/permissions.php` geeft gangbare combinaties een naam (bijv. `moderator` = gebruikers beheren + herstelverzoeken beoordelen + logs bekijken); op de pagina «Rechten» in het beheerpaneel kies je groep + rol en pas je ze in één klik toe.

Toepassen schrijft de mogelijkheden van de rol één voor één als allow-regels van die groep, **alleen toevoegen, nooit verwijderen** — daarna kun je een specifiek item nog apart wijzigen. Het doorloopt dezelfde controle als de tabel: impliciete groepen en de superadmin-groep zijn uitgezonderd, beschermde mogelijkheden vereisen nog steeds sudo om te geven. Het wijzigen van een roldefinitie heeft alleen invloed op latere toepassingen, niet op al toegepaste groepen.

## Wat gebruikers zien

Onder «Instellingen → Wat ik kan doen» ziet de gebruiker de mogelijkhedenlijst die hij via zijn groepen krijgt en weet wat zijn account op deze site kan doen. Mogelijkheden met een toebehorencontrole worden gemarkeerd als «alleen je eigen inhoud» zonder de bepalingsdetails uit te klappen; beschermde mogelijkheden worden niet getoond.

## Opdrachtregel

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
```

De tabel in het beheerpaneel staat toe de groep `administrator` op «niets mag» te zetten — dat is de vrijheid van de sitebeheerder. Ben je echt buitengesloten, red jezelf dan met de laatste opdracht.

## Gezinnen en minderjarigen

Het inschakelen van de functie `guardians` voegt een laag **relaties** toe, die geen mogelijkheid is:

- Minderjarige accounts behoren tot een gezinsgroep; voogden kunnen een deel van de kindgegevens zien en namens het kind toestemming geven.
- Heeft het kindaccount geen eigen verificatie-e-mail, dan geldt de bevestiging van de ouder (`consent_at`) ook als het passeren van de verificatiepoort.
- Deze relaties leven in `family_members`; `FamilyHelper` bevat kant-en-klare controleafuncties.

Voor wat in een plugin «alleen voor voogden zichtbaar» moet zijn, gebruik je `FamilyHelper`; schrijf geen eigen SQL om relaties te bepalen.

## Wat het niet is

- **Hooks zijn geen rechten**. Een `run`-hook die `false` teruggeeft, kan latere callbacks onderbreken, maar niet bepalen «of deze persoon kan inloggen».
- **Skins zijn geen rechten**. Een skin bepaalt alleen het uiterlijk; de gegevens in de template komen van de controller; een skin kan een knop verbergen, maar niet het endpoint.
- **Een menu verbergen is geen recht**. `menu => false` houdt het alleen uit de zijbalk; het adres blijft toegankelijk; om het te blokkeren heb je middleware of `access` nodig.
- **`users.role` is geen bron van rechten**. Het is een compatibiliteitsmomentopname; de bepaling kijkt naar groepen; bij verschil geldt de vereniging van groepen en `role`.

## Checklist

- [ ] Elke route die gegevens wijzigt heeft `auth` (of strenger)
- [ ] Elke POST roept `Csrf::verify()` aan
- [ ] Elke gegevensophaling op id controleert de toebehoren
- [ ] Beheerendpoints gebruiken middleware (`can:xxx` / `admin`), geen handgeschreven `if (!isAdmin()) return 404;` binnen functies
- [ ] Nieuwe pluginfuncties registreren mogelijkheden in plaats van de sitebeheerder het zelf te laten instellen
- [ ] Onbevoegde toegang tot private bronnen geeft 404 terug, niet 403
