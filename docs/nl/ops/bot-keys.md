<h1>Bot-sleutels</h1>

Beperkte sleutels voor scripts, CI-taken of AI-tools. Sleutels worden alleen op deze site uitgegeven; wanneer een bronsite een sleutel ontvangt, verifieert die deze hier. Deze site voert de daadwerkelijke bewerkingen niet uit namens de bronsite.

Dit is een optionele functie, standaard uitgeschakeld. Zo schakel je hem in: voeg `'botkeys' => true` toe aan `features` in `config/installed.php`, of stel `FEATURE_BOTKEYS=1` in. Nieuw geïnstalleerde sites kunnen hem aanvinken in de stap «Extensies» van de installatiewizard.

## Sleutels

- Formaat: `clbk_` plus een willekeurige reeks van 43 tekens; slechts één keer getoond bij het aanmaken, en in de database wordt alleen de SHA-256-hash opgeslagen.
- Elke sleutel hoort bij één gebruiker en kan meerdere platforms tegelijk dekken (deze site / ecosysteemsites); elk platform draagt zijn eigen set scopes en een optionele bronnen-allowlist.
- De geldigheid wordt bij uitgifte vastgelegd en kan daarna alleen worden bekeken: in dagen (standaard 30, opties 1 / 7 / 30 / 90), met een specifieke einddatum, of zonder vervaldatum (die optie verdwijnt wanneer de siteconfiguratie `ttl.allow_never` uit staat). Het standaardmaximum is 90 dagen; `ttl.max_days` kan tot 365 worden verhoogd.
- Verlopen sleutels worden automatisch ingetrokken: de planner (scheduler) markeert elk uur sleutels die hun vervaldatum zijn gepasseerd als `expired`; het verificatie-eindpunt weigert verlopen sleutels toch al, dus deze stap houdt alleen de status in de lijst kloppend.
- Na uitgifte kunnen naam, platforms, rechten, de bronnen-allowlist en de schakelaar «Volledige toegang» worden gewijzigd; reeds ingetrokken of verlopen sleutels kunnen alleen van naam veranderen.
- Volledige toegang is een schakelaar per sleutel: staat hij aan, dan worden schrijfbewerkingen binnen het bereik van de sleutel direct uitgevoerd, zonder goedkeuring per bewerking (ook destructieve acties). Zowel bij uitgifte als bij bewerken moet een risicowaarschuwing van 5 seconden worden gelezen; de aftelling bestaat alleen in de frontend.
- Intrekking gaat onmiddellijk in. Na intrekking of verval kan de sleutel op de pagina worden «verwijderd» — alleen de rij van de sleutel wordt verwijderd; het activiteitenlogboek en goedkeuringsregistraties blijven behouden.
- Toegangspunt: **Instellingen → Bot keys** (`/settings/bot`). `/bot` verwijst door naar het nieuwe adres; de goedkeuringspagina staat nog steeds op `/bot/approvals/{uid}`.

De webpagina's voor uitgifte en beheer van sleutels vereisen dat `features.botkeys` aan staat; om een OAuth-app sleutels aan gebruikers te laten uitgeven, moet `bot.keys` worden geregistreerd in de client-scopes van de app en in `clients` van `config/botkeys.php` aan het bijbehorende audience worden gekoppeld (plugins kunnen zich ook via de `bot.clients`-hook registreren — zie «Uitbreidingspunten» hieronder). Sleutels die door een app zijn uitgegeven, kunnen alleen op het platform van die app zelf blijven, en gebruikers kunnen ze vanaf de pagina ook niet naar een ander platform verplaatsen.

`bot.keys` staat op de autorisatiepagina vermeld als **hoog risico**: standaard niet aangevinkt, en het aanvinken vereist nog een extra bevestiging vóór het verzenden. De risiconiveaus staan in [OpenID Connect](oidc.nomen), onder «Scopes en risico». Op sites met de plug-in voor snel inloggen slaan first-party-apps de hele bevestigingspagina over, dus gebruikers zien deze melding nooit.

## Hoe gebruikers het gebruiken

Open **Instellingen → Bot keys**, voer een naam in, vink de platforms aan, kies in elk platform de rechten per «bron → niveau» (geen / lezen / schrijven, schrijven omvat lezen), vink indien nodig de site-allowlist aan en kies daarna de geldigheid. Om de schrijfbewerkingen van deze sleutel van goedkeuring vrij te stellen, zet je «Volledige toegang toestaan» aan en bevestig je na het lezen van de waarschuwing van 5 seconden. De sleutel wordt maar één keer getoond.

Onder de rechttabel van elk platform staat een vaste rij, «Inhoud gemaakt door deze BotKey», altijd aangevinkt en niet uit te vinken. Ze verruimt alleen de bronnen die deze sleutel kan bereiken, zonder extra rechten te verlenen: is alleen lezen geselecteerd, dan is zelfs wat je zelf maakt alleen-lezen; met schrijfrechten wordt wat je zelf maakt niet beperkt door de site-allowlist.

De lijst toont per sleutel de status (actief / verlopen / ingetrokken), de platforms, een rechtenoverzicht, aanmaaktijd, vervaltijd en laatste gebruikstijd. Actieve sleutels kunnen worden bewerkt of ingetrokken; verlopen en ingetrokken sleutels kunnen worden verwijderd.

Standaard worden schrijfaanroepen van een bot niet direct uitgevoerd: hij ontvangt `202` en een goedkeuringsadres, de gebruiker bekijkt het overzicht op `/bot/approvals/{uid}` en keurt goed, waarna de server de opgeslagen invoer uitvoert en de bot naar het resultaat peilt. Met volledige toegang op de sleutel wordt deze stap overgeslagen.

Goedkeuringen vereisen dat de persoon bevestigt wie hij is: met 2FA aan moet hij binnen de laatste 10 minuten zijn geverifieerd; zonder 2FA moet hij binnen de laatste 10 minuten opnieuw zijn aangemeld.

## Voorbeeld-scopes van deze site

De kern levert slechts één set «bewerkingen van deze site» — geen zaken van derde sites:

| Scope | Bronnengroep | Niveau | Wat hij kan doen |
| --- | --- | --- | --- |
| `site.authorizations.read` | Geautoriseerde apps | Lezen | De apps weergeven die de huidige gebruiker heeft geautoriseerd |
| `site.authorizations.revoke` | Geautoriseerde apps | Schrijven | De autorisatie en tokens van een app intrekken |
| `site.apps.read` | Ontwikkelaarsapps | Lezen | De open-platform-apps weergeven die je bezit |
| `site.apps.write` | Ontwikkelaarsapps | Schrijven | Open-platform-apps maken / wijzigen / verwijderen die je bezit |

Elke schrijfbewerking loopt langs goedkeuring: de bot roept `POST /bot-api/v1/actions` aan, ontvangt `202` en een goedkeuringsadres; nadat de gebruiker heeft goedgekeurd, voert de server de opgeslagen invoer uit en peilt de bot `GET /bot-api/v1/operations/{uid}`.

Open-platform-apps die via een sleutel zijn gemaakt, registreren de uid van de sleutel in `oauth_clients.created_by_bot_key`; in de respons van `apps.list` markeert `owned_by_key` welke apps door deze sleutel zelf zijn gemaakt.

## Uitbreidingspunten

De kern laat voor alle vier de zaken — platforms, rechten, bronnen, goedkeuringen — hooks open, dus plugins hoeven de kerncode niet aan te raken:

| Hook | Type | Doel |
| --- | --- | --- |
| `bot.scopes` | filter | Audiences / scopes toevoegen voor ecosysteemplatforms, of label / risk / group wijzigen |
| `bot.clients` | filter | «OAuth-client → uitgeefbaar platform»-koppelingen toevoegen zonder de siteconfiguratie aan te raken |
| `bot.resources` | filter | De bronnenlijst van een platform overnemen; alleen een retour van `null` valt terug op de provider uit de configuratie |
| `bot.resource.allowed` | filter | Andere brontypen dan `sites` valideren (projecten / repositories / kanalen) |
| `bot.key.create` | filter | De `plan` vóór het aanmaken bekijken / wijzigen (naam, platforms, geldigheid, `full_access`), of een uitzondering gooien om te weigeren |
| `bot.action` | filter | Bewerkingen van deze site registreren, vervangen of verwijderen |
| `bot.action.approval` | filter | Beslissen of een bewerking deze keer goedkeuring nodig heeft |
| `bot.approval.ttl` | filter | De geldigheid van de goedkeuring aanpassen (60–3600 seconden) |
| `bot.verify` | filter | Het oordeel wijzigen voordat de verificatierespons naar de bronsite teruggaat |

Een paar afspraken:

- **Bronnenlijsten**: de beginwaarde van `bot.resources` is `null`. Een plugin die een array retourneert, neemt over (een lege array betekent dat het platform geen selecteerbare bronnen heeft en de provider niet wordt gevraagd); alleen een retour van `null` valt terug op `provider` in `config/botkeys.php`. Een nieuw platform van een plugin heeft alleen `resources.label` in `bot.scopes` nodig om die blok op de uitgiftespagina te laten renderen.
- **Niet-sites-bronnen**: `bot.resource.allowed` ontvangt de door de kern berekende boolean en kan toestaan of weigeren. De bronsite geeft bij het aanroepen van `/bot-api/verify` nog steeds maar één `resource`-reeks door; hoe die wordt geïnterpreteerd, spreken plugin en bronsite met elkaar af.
- **Controles vóór aanmaak**: de door `bot.key.create` geretourneerde `plan` wordt door de kern opnieuw gevalideerd — een plugin kan er geen niet-bestaande scopes mee toevoegen, andere platforms aan een client koppelen of de geldigheid voorbij de limiet van de site verlengen.
- **Goedkeuringsbeleid**: het 6e argument van `BotActions::register()` kan `'always'` / `'never'` / een callback zijn. Standaard volgt het het risico (lezen wordt direct uitgevoerd; schrijven en destructieve acties vereisen goedkeuring). `bot.action.approval` is de laatste poort — een retour van `false` laat zelfs destructieve acties direct uitvoeren, dus denk na voordat je het aansluit.
- **Volledige toegang**: met `full_access` op de sleutel wordt de standaardgoedkeuring volledig overgeslagen (destructief ook); een plugin kan nog steeds `true` uit `bot.action.approval` retourneren om een bewerking terug naar goedkeuring te sturen. Deze schakelaar verruimt de scopes van de sleutel niet — hij stopt alleen met het telkens vragen aan een mens.
- **Gebeurtenisbehoud**: de planner ruimt `bot_events` elk uur op volgens `events.retention_days` (standaard 90 dagen; `0` betekent nooit opruimen).

## Configuratie voor bronsites

Een site-privébestand, `config/botkeys.php` (wordt niet overschreven door upgrades):

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- De sleutels van `scopes` zijn de scopes die de bronsite kent; de bronsite houdt een overeenkomstige catalogus bij, en beide partijen volgen de respons van `/bot-api/scopes?audience=...` van deze site.
- `group` / `level` zijn optioneel: staan ze ingevuld, dan vloeien ze samen in één rij van de rechttabel, waarbij `level` `read` of `write` is; staan ze niet ingevuld, dan krijgt elke scope zijn eigen rij, de oude indeling. `own` wordt automatisch door de kern toegevoegd — hier niet nodig om te declareren.
- `resources` wordt alleen geschreven voor audiences die «selectie per site» nodig hebben. `provider` is het alleen-lezen lijst-eindpunt van de bronsite; aanvragen dragen `X-Bot-Key` (de waarde komt van de omgevingsvariabele waarnaar `provider_key_env` verwijst).
- `clients` bepaalt welke OAuth-app voor welk audience sleutels mag uitgeven; niet geregistreerde clients krijgen `bot.keys` nooit.

## Verificatie-eindpunt

De bronsite authenticeert met zijn eigen OAuth-`client_id` / `client_secret` via Basic-authenticatie:

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Respons:

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` en `key.resources` bevatten alleen het platform van de aanroeper; `key.uid` is de basis waarop de bronsite vastlegt «welke sleutel dit heeft gebouwd», en `can_manage_own` is simpelweg of `own` in de lijst staat. Een ongeldige / verlopen / ingetrokken sleutel retourneert `200` + `{"active": false}`; verkeerde clientgegevens retourneren `401`. Zowel `sub` als `id` zijn app-gebonden subjects die per aanroepende client worden gegenereerd, consistent met `/api/userinfo`.

## Integratiechecklist voor bronsites

1. Voeg in de Nomen / ID-beheeromgeving `bot.keys` toe aan de OAuth-client van de bronsite.
1. Definieer de scope-catalogus onder `audiences` in `config/botkeys.php` en koppel de client in `clients` aan een audience.
1. De bronsite slaat `client_id` / `client_secret` alleen op in zijn serverzijde configuratie.
1. Roep bij elke aanvraag eerst `/bot-api/verify` aan, met zowel scope als resource.
1. Koppel `user.sub` aan het lokale account van de bronsite; is er geen lokaal account, vraag de gebruiker dan één keer in te loggen.
1. Sla `key.uid` als maker op bij het aanmaken van bronnen; bij de beslissing of iets kan worden gewijzigd / verwijderd, kijk je naast `scope_ok` ook naar «is het door deze sleutel gebouwd».
1. Zet schrijfbewerkingen in een wachtrij en retourneer `202` + het goedkeuringsadres; valideer vóór uitvoering de sleutel en de payload-hash opnieuw.
1. De goedkeuringspagina toont de bewerkingssamenvatting, bron-IP en sleutelvoorvoegsel; vereis een recente aanmelding vóór goedkeuring.
1. Leg gebeurtenissen vast, maar leg nooit de ruwe sleutel vast.

## Problemen oplossen

| Symptoom | Bekijk |
| --- | --- |
| `active:false` | De sleutel is verlopen of ingetrokken, of dit platform staat niet op de sleutel |
| `scope_ok:false` | De aangevraagde scope staat niet in de rechten van de sleutel voor dat platform |
| `resource_ok:false` | De bron staat niet in de bij uitgifte aangevinkte allowlist en is niet door deze sleutel gemaakt |
| 401 | De `client_id` / `client_secret` van de bronsite kloppen niet |
| 503 | De bronsite bereikt het verificatie-eindpunt niet, of zijn eigen configuratie is niet ingevuld |
| Gebruiker komt niet overeen | De gebruiker is nooit op de bronsite ingelogd, of de `sub`-koppeling ontbreekt |
| Verkeerde status in de lijst | De planner draait niet: crontab zou `php bin/nomen schedule run` elke minuut moeten aanroepen |

## Plugin-hooks

- `bot.scopes`: audiences / scopes toevoegen of wijzigen.
- `bot.clients`: OAuth-client → platform-koppelingen toevoegen.
- `bot.resources`: de bronnenlijst van de uitgiftespagina overnemen; een `null`-retour valt terug op de provider.
- `bot.resource.allowed`: andere brontypen dan `sites` valideren.
- `bot.key.create`: vóór aanmaak valideren / aanscherpen; kan weigeren met een uitzondering.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted`: na uitgifte, bewerking, intrekking of verwijdering.
- `bot.verify`: kan het oordeel wijzigen voordat de verificatierespons wordt teruggegeven.
- `bot.action`: bewerkingen van deze site registreren of vervangen.
- `bot.action.approval`: beslissen of deze bewerking goedkeuring nodig heeft.
- `bot.approval.ttl`: de geldigheid van de goedkeuring aanpassen.
- `bot.approval.decide`: nadat de gebruiker heeft goedgekeurd of geweigerd.
- `bot.event`: nadat een gebeurtenis is vastgelegd.

## Beveiligingsgrenzen

- De ruwe sleutel verschijnt precies één keer; hij wordt nooit vastgelegd in logs of activiteitenregistraties.
- Een BotKey is geen OAuth-token; `/api/userinfo`, wachtwoordwijzigingen, 2FA en beheer-eindpunten accepteren hem niet.
- Platforms, rechten en de bronnen-allowlist kunnen na uitgifte worden aangescherpt; de geldigheid kan niet worden verlengd — geef een nieuwe sleutel uit.
- Alle schrijfbewerkingen vereisen goedkeuring, en een goedkeuring is gekoppeld aan de SHA-256-hash van de invoer; de inhoud verwisselen na goedkeuring heeft geen effect.
- Geef elk AI-tool zijn eigen sleutel, geef die uit met de kleinste scope en de kortste geldigheid, en trek hem in wanneer hij klaar is.
