<h1>Rechtenmodel</h1>

In Nomen is «wie wat mag doen» een systeem van **groepen + mogelijkheden**: de bepaling vraagt alleen naar mogelijkheden, niet naar rollen. Wie de twee verwart, denkt al snel dat «inloggen genoeg is om te zien» of dat «beheerpagina's vrij toegankelijk zijn voor elk plugin».

Van elk van de drie referentiesystemen één punt: mogelijkhedenbepaling naar WordPress (`current_user_can`), groepsstapeling naar MediaWiki (`$wgGroupPermissions`) en plugindeclaratie naar Flarum (de extensie registreert zelf zijn ability).

## Drielagenstructuur

| Laag | Waar bestaat hij | Wie wijzigt hem |
| --- | --- | --- |
| Mogelijkheid ability | geregistreerd in code, bijv. `users.manage` | de kern en plugins |
| Groep group | Ingebouwde groepen worden gedeclareerd in `config/permissions.php`, groepen die je in het beheerpaneel aanmaakt staan in `permission_groups`; regeloverschrijvingen schrijf je in de tabel `group_rules` | Sitebeheerder |
| Groepen van de gebruiker | tabel `user_groups` | gebruikersdetailpagina in het beheerpaneel / CLI |

Een gebruiker kan tegelijk in meerdere groepen zitten; mogelijkheden worden samengevoegd. De standaardgroepen staan in `config/permissions.php`:

- `*`: impliciete groep, alle aanvragers (inclusief niet-ingelogden). Zet hier geen gevoelige mogelijkheden neer.
- `user`: impliciete groep; elk ingelogd account met normale status zit er automatisch in.
- `administrator`: beheerders, standaard `*` (alle mogelijkheden, ook die plugins later registreren).

`users.role` bestaat nog, maar alleen als compatibiliteitsmomentopname: de bepaling gaat uit van groepen; `role = 'admin'` op een oude database zonder migraties geldt als het lidmaatschap van de groep `administrator`. `user:promote` / `user:demote` en «Beheerder toekennen» in het beheerpaneel wijzigen beide kanten tegelijk.

## Bepaling

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // één van de capaciteiten is voldoende
```

De regels, in volgorde:

1. Alle groepen van de gebruiker worden samengevoegd; **als een groep de mogelijkheid expliciet weigert, is het een weigering**; anders mag het door als een willekeurige groep het toestaat.
1. Geen enkele groep noemt deze mogelijkheid → standaardweigering.
1. Mogelijkheden met geregistreerde checker gaan na de groepsbepaling ook door de checker («is dit record van mij?»).
1. De filterhook `gate.check` geeft plugins een laatste stem.

Het bepalingsresultaat wordt per verzoek gecachet, niet in de sessie: **groepen of regels wijzigen heeft direct effect op de huidige sessie**, zonder opnieuw in te loggen.

## Bekijken en privacy

Bekijken is ook een recht; lezen en schrijven zijn gescheiden:

| Capaciteit | Wat je ziet / wat je kunt doen |
| --- | --- |
| `users.view` | Gebruikerslijst en basisgegevens |
| `users.view.private` | E-mail, geboortedatum, land/regio, geslacht, login-/actieve IP's, plus inlogmethoden, geautoriseerde apps, herstelgegevens en familierelaties |
| `users.manage` | Accounts aanmaken, in-/uitschakelen, wachtwoord resetten, afleveringsschakelaar, tweestapsverificatiebeleid |
| `users.groups` | Groepen van gebruikers en de administrator-status wijzigen |
| `permissions.manage` | De rechtenmatrix en aangepaste groepen bekijken en wijzigen |

De gebruikerslijst en -details vereisen een van `users.view`, `users.manage` of `users.groups`; zonder `users.view.private` verwijdert de server privévelden direct en is ook zoeken op e-mail niet beschikbaar. Logs vereisen nog steeds apart `logs.view`; op de overzichtspagina worden logs, online gebruikers, sitegezondheid, Redis en statistiekkaarten getoond op basis van hun eigen capaciteiten.

## Routemiddleware

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Routes zonder middleware zijn openbaar en anoniem toegankelijk. Een verkeerd gespelde middlewaresnaam geeft een 500 en wordt niet standaard doorgelaten. `can:pages.view|pages.manage` betekent dat één van de capaciteiten voldoende is.

De eigen endpoints van het beheerpaneel zijn per capaciteit gesplitst: gebruikerslijst en -details vereisen `users.view`, `users.manage` of `users.groups`; de logpagina vereist `logs.view`; de instellingenpagina vereist `settings.manage`; de rechtenpagina vereist `permissions.manage`… de shell `/admin` vereist alleen `admin.access`. De groep `administrator` is `*`, dus beheerders zien hetzelfde als voorheen.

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
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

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
Gate::can('pages.edit', $page)
```

Deze kolom verschijnt automatisch op de pagina «Rechten» in het beheerpaneel; de sitebeheerder geeft hem aan welke groep hij wil, en die groep kan hem gebruiken — **het plugin hoeft de kern niet te wijzigen en geen schakelaar in het beheerpaneel toe te voegen**.

Plugins moeten de toebehoren van hun eigen bronnen nog steeds zelf controleren. `Gate` beantwoordt «mag ik dit soort dingen aanraken», niet «is dit record van jou» — dat laatste via een checker, of in de query met `WHERE user_id = :me`:

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**De meest voorkomende manier om rechten te overschrijden** is: eerst de id pakken en dan verwijderen zonder de toebehoren te controleren. De kern van de code hierboven is de regel `$row['user_id'] !== $userId`.

Ingangen waarmee een plug-in aansluit op het rechtensysteem:

- Voor beheerpagina's schrijf je `ability` (manifest `adminPages.<slug>.ability` of `Admin::page()['ability']`); menu's, endpointroutes en controllers worden allemaal daarop geblokkeerd.
- Voor speciale pagina's kan `access` `can:bookmarks.manage` zijn (of `can:a|b`); je hoeft geen eigen inlog- en beheerderscontroles te schrijven.
- In code gebruik je `Gate::canAny()` / `Gate::userCanAny()` voor “een van de capaciteiten”, en `Permissions::canManageTarget()` / `canGrantGroup()` voor de grenzen van de bewerking.
- De filterhook `gate.groups` voegt groepen aan een gebruiker toe of verwijdert ze vóór de beoordeling (SSO-mapping, externe map); `permissions.changed` wordt geactiveerd nadat regels, rollen, aangepaste groepen en lidmaatschappen zijn gewijzigd, om cache te legen of externe systemen te synchroniseren.
- Aangepaste groepen en regels kun je via de beheer-endpoints beheren of via `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (geef de id van de huidige actor mee; de validatie is dezelfde als in het paneel).

## Vooraf ingestelde rollen

De sitebeheerder hoeft mogelijkheden niet vakje voor vakje aan te vinken. Het onderdeel `roles` van `config/permissions.php` geeft gangbare combinaties een naam (bijv. `moderator` = gebruikers beheren + herstelverzoeken beoordelen + logs bekijken); op de pagina «Rechten» in het beheerpaneel kies je groep + rol en pas je ze in één klik toe.

Toepassen schrijft de mogelijkheden van de rol één voor één als allow-regels van die groep, **alleen toevoegen, nooit verwijderen** — daarna kun je een specifiek item nog apart wijzigen. Het doorloopt dezelfde controle als de tabel: impliciete groepen en de superadmin-groep zijn uitgezonderd, beschermde mogelijkheden vereisen nog steeds sudo om te geven. Het wijzigen van een roldefinitie heeft alleen invloed op latere toepassingen, niet op al toegepaste groepen.

## Aangepaste groepen

Op de pagina “Rechten” in het beheerpaneel kun je aangepaste groepen aanmaken, hernoemen en verwijderen (opgeslagen in `permission_groups`); ingebouwde groepen staan nog steeds in de configuratie. Alleen lege groepen kunnen worden verwijderd; ingebouwde groepen en `superadmin` niet; regels schrijf je zoals altijd in `group_rules`.

## Delegatiegrenzen

Een beheerder is niet automatisch rechtenbeheerder; elke actie moet tegelijk aan capaciteit en bereik voldoen:

- De rechtenmatrix wijzigen vereist `permissions.manage`. Je kunt alleen capaciteiten toekennen die je zelf hebt (wildcards worden uitgevouwen naar de momenteel geregistreerde capaciteiten en stuk voor stuk gecontroleerd), en regels van groepen met capaciteiten boven de jouwe kun je niet wijzigen; beschermde capaciteiten erkennen nog steeds alleen `sudo.access`.
- Groepen wijzigen vereist `users.groups`. Je kunt alleen groepen toevoegen die je zelf aankunt, accounts met hogere capaciteiten dan de jouwe kun je niet wijzigen (behalve superbeheerders), je eigen groepen kun je niet wijzigen en de laatste root kan niet worden ingetrokken.
- Het doelaccount van een accountwijziging (wachtwoord resetten, tweestapsverificatiebeleid, deactiveren enz.) mag geen hogere rechten hebben dan de actor; een beheerder verwijderen vereist nog steeds `users.delete.any`.

## Wat gebruikers zien

Onder «Instellingen → Wat ik kan doen» ziet de gebruiker de mogelijkhedenlijst die hij via zijn groepen krijgt en weet wat zijn account op deze site kan doen. Mogelijkheden met een toebehorencontrole worden gemarkeerd als «alleen je eigen inhoud» zonder de bepalingsdetails uit te klappen; beschermde mogelijkheden worden niet getoond.

## Opdrachtregel

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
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
- [ ] Endpoints om privévelden te bekijken vereisen apart `users.view.private`; het is niet “wie in het beheerpaneel kan, kan alles zien”
- [ ] Toekenningshandelingen controleren of de actor deze capaciteit heeft en of het doelaccount hoger is dan het zijne; ze kijken niet alleen naar menu of rolnaam
- [ ] Nieuwe pluginfuncties registreren mogelijkheden in plaats van de sitebeheerder het zelf te laten instellen
- [ ] Onbevoegde toegang tot private bronnen geeft 404 terug, niet 403
