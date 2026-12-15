# Hooks: inhoud en site-API

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; wijzig je de code, genereer hem dan opnieuw — handmatige aanpassingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de aanroeplocaties van `Hooks::filter` / `Hooks::emit` in de code

## Hooks in deze groep

| Hook | Type | Parameters | Wanneer |
|---|---|---|---|
| `activity.levels` | filter | levels | vóór het schrijven / weergeven van activiteitenlogregels; plugins voegen hun eigen kleuren toe met "actienaam => white|blue|amber|red" |
| `api.request` | filter | params | nadat de `/nomen-api`-parameters (`$_GET` + `$_POST`) zijn samengevoegd en op type gefilterd, vóór de validatie van format / action; je kunt parameters wijzigen of per action routeren |
| `api.response` | filter | data | vóórdat een normale `/nomen-api`-respons naar JSON wordt gecodeerd; foutresponsen (`api.error`) passeren dit niet |
| `api.siteinfo` | filter | info, siprops, params | nadat de siteinfo van `/nomen-api` is samengesteld |
| `app.shell.props` | filter | props, userId, page | Nadat de SPA-shell van het applicatiegebied de volledige props (viewer / brand / footerHtml / csrf / locales / page) heeft samengesteld; `/api/app/*` en de eerste weergave delen ze, `page` is de page / data-array van de huidige pagina. Een niet-null retourwaarde vervangt de volledige props |
| `asset.base_url` | filter | base, kind, config | wanneer `Assets::url()` de basis voor een uploadtype bepaalt; `base` is de prefix berekend uit `config/assets.php` en `asset.kinds` (lege string = site-relatief pad), `config` is de geladen configuratiearray. Geef non-null terug om de basis te overschrijven |
| `asset.deleted` | run | kind, file, context | nadat een lokaal oud bestand daadwerkelijk is verwijderd; wordt momenteel geactiveerd bij een avatarchange, `context` bevat user_id |
| `asset.kinds` | filter | kinds | bij het lezen van de tabel met uploadtypen; `kinds` koppelt type => standaardprefix van de site (standaard avatars / develops / recovery); plugins kunnen typen toevoegen of hun prefix wijzigen |
| `asset.stored` | run | kind, file, context | nadat een geüpload bestand is geschreven; `file` is relatief ten opzichte van `/assets/<kind>/` (herstelbijlagen gebruiken `aanvraag-id/bestandsnaam`), `context` bevat broninformatie (avatars hebben user_id / previous; herstelbijlagen hebben request_id / name) |
| `asset.url` | filter | url, kind, path, context | wanneer een URL voor een uploadbestand wordt gegenereerd (avatars, app-pictogrammen / inlogpictogrammen, bijlagen bij accountherstel); `url` is de al samengestelde eind-URL, `kind` is `avatars` / `develops` / `recovery`, `path` is relatief ten opzichte van `/assets/<kind>/`, `context` bevat `base` (externe prefix, lege string = site-relatief). Geef non-null terug om de eind-URL te vervangen |
| `bot.action` | filter | actions | nadat de actielijst van de BotKey van deze site is samengesteld; plugins kunnen acties registreren, vervangen of verwijderen |
| `bot.action.approval` | filter | needs, action, key, input | vóórdat wordt bepaald of een actie goedkeuring nodig heeft; true retourneren dwingt goedkeuring af, false voert direct uit (destructive-acties worden ook direct uitgevoerd) |
| `bot.approval.decide` | run | approval, approved | nadat een gebruiker een BotKey-goedkeuring heeft goedgekeurd of afgewezen |
| `bot.approval.ttl` | filter | seconds, key, scope, action | bij het aanmaken van een goedkeuringsgebeurtenis; pas de geldigheidsduur aan, de kern begrenst deze op 60–3600 seconden |
| `bot.clients` | filter | clients | bij het lezen van de mapping "OAuth-client → uitgeefbaar platform"; plugins kunnen hun eigen clients toevoegen zonder de siteconfiguratie te wijzigen |
| `bot.event` | run | event | nadat een BotKey-gebeurtenis is weggeschreven; `event` is de onbewerkte array (zonder de originele sleutel) |
| `bot.key.create` | filter | plan, user, clientId | vóórdat een BotKey wordt aangemaakt; `plan` bevat name / platforms / expires_at / full_access, plugins kunnen dit aanscherpen of weigeren met een uitzondering; na wijzigingen valideert de kern het alsnog opnieuw |
| `bot.key.created` | run | key, user | nadat de BotKey in de database is weggeschreven; `key` is de databaseregel (zonder de originele sleutel), plugins kunnen in deze stap meldingen of synchronisatie doen |
| `bot.key.deleted` | run | key, userId | nadat een ingetrokken / verlopen BotKey is verwijderd; activiteitenlogregels en goedkeuringsrecords blijven behouden |
| `bot.key.revoked` | run | key | nadat een BotKey is ingetrokken |
| `bot.key.updated` | run | key, before, userId | nadat de naam / platforms / rechten van een BotKey zijn gewijzigd; `before` is de publicRow van vóór de wijziging |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | bij het controleren of een sleutel een resource mag gebruiken; resourcetypen anders dan sites (projecten / repositories / kanalen) gebruiken deze uitbreiding |
| `bot.resources` | filter | items, audience, user, meta | wanneer de uitgiftepagina de resourcelijst van een platform samenstelt; een array retourneren (mag leeg zijn) geeft de controle aan de plugin, alleen bij null wordt de provider uit de siteconfiguratie gebruikt |
| `bot.scopes` | filter | audiences | nadat de audience-/scope-catalogus van de BotKey is samengesteld; plugins kunnen scopes van ecosysteemsites toevoegen of label / risk wijzigen |
| `bot.verify` | filter | result, key, client | nadat de verificatierespons van de resource-site voor de BotKey is samengesteld en vóórdat deze wordt teruggegeven; plugins kunnen de beslissing wijzigen (IP-bereiken, risiconiveaus) |
| `brand.data` | filter | data | Nadat `Brand::all()` voor het eerst `config/brand.php` heeft geladen; `data` is de volledige merkconfiguratie-array, een array retourneren vervangt die; wordt slechts één keer gefilterd en gecachet |
| `error.page` | filter | html, code, message, id | Nadat de zelfstandige foutpagina HTML heeft gegenereerd en vóór de uitvoer (`ErrorPage::show()` / niet-afgevangen uitzondering / fatale fout); `id` bestaat alleen bij 5xx buiten de debugmodus. Een string retourneren vervangt de volledige pagina-HTML |
| `gate.check` | filter | allowed, ability, userId, context | nadat `Gate::userCan()` de groepsbeslissing heeft berekend; plugins kunnen de beslissing wijzigen (op basis van IP-bereik, op basis van site-schakelaar) en overschrijven het resultaat met een boolean |
| `gate.groups` | filter | groups, userId | Nadat `Gate::userGroups()` de groepen uit de database heeft gelezen en vóór de rechtenbeoordeling; `groups` is een lijst met groepsnamen (anoniem alleen `*`), plug-ins kunnen groepen toevoegen of verwijderen op basis van externe bronnen (bedrijfs-SSO-mapping, identiteit op IP-bereik enz.), een array retourneren vervangt die; ongeldige groepsnamen worden genegeerd |
| `http.headers` | filter | headers, kind | vóórdat de respons wordt uitgevoerd; `kind` is `view` / `json` / `redirect`. Geef een `naam => waarde`-array terug; als een waarde zelf een array is, worden er meerdere headers met dezelfde naam verzonden. Voeg alleen headers toe, wijzig de statuscode niet |
| `login.methods` | filter | methods | wanneer de aanmeldpagina aanmeldmethoden samenstelt; plugins retourneren items om hun eigen methode te registreren (id / kant-en-klare labeltekst / url-ingang / logo optioneel / by weergavenaam van de plugin), de aanmeldpagina rendert deze als eigen opties die als standaardmethode kunnen worden ingesteld |
| `nomencode.cache.key` | filter | key, text, context | vóórdat NomenCode wordt geparseerd; geef een aangepaste cachesleutel terug, standaard gegenereerd op basis van de instructietabel en een hash van de tekst |
| `nomencode.cache.ttl` | filter | ttl, context | vóórdat NomenCode wordt geparseerd; geef cacheseconden terug, 0 betekent: deze keer niet cachen. `context` is de context die de aanroeper heeft doorgegeven |
| `nomencode.directives` | filter | directives | wanneer de instructietabel van NomenCode wordt samengesteld; geef `name => ['bare' => bool, 'strip' => bool]` of een namenlijst terug; alleen geregistreerde instructies worden geparseerd |
| `nomencode.functions` | filter | functions | wanneer de functietabel van NomenCode wordt samengesteld; geef `name => callable` terug, plugins kunnen native `{name:arg|arg}`-functies toevoegen |
| `nomencode.link` | filter | url, target, context | wanneer een native interne link `{link:doel}` wordt opgelost; geef een URL-tekenreeks terug, null betekent dat de link niet is opgelost (gerenderd als rode link) |
| `nomencode.link.cache.key` | filter | key, target, context | cachesleutel voor het oplossen van interne links; voeg de context aan de sleutel toe wanneer deze het oplossingsresultaat beïnvloedt |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | cache voor het oplossen van interne links; geef seconden terug, 0 betekent: deze keer niet cachen |
| `nomencode.parse` | filter | parsed, context | nadat het NomenCode-parsen is voltooid of een cachetreffer; ontvangt de `text` / `directives`-structuur en kan het resultaat herschrijven |
| `nomencode.render` | filter | html, context | nadat NomenCode naar HTML heeft gerenderd en vóórdat het wordt teruggegeven; het hele resultaat kan worden gewijzigd |
| `nomencode.render.cache.key` | filter | key, text, context | rendersleutel van de NomenCode-cache; voeg de context aan de sleutel toe wanneer deze de uitvoer beïnvloedt |
| `nomencode.render.cache.ttl` | filter | ttl, context | cache voor het renderen van NomenCode; geef seconden terug, 0 betekent: deze keer niet cachen |
| `nomencode.tags` | filter | tags | wanneer de tagtabel van NomenCode wordt samengesteld; geef `name => callable` terug, plugins kunnen native `{name}...{/name}`-tags toevoegen |
| `nomencode.template` | filter | template, name, context | bij het uitvouwen van `{{naam\|args}}` wordt de sjabloontekst opgehaald; args zijn de sjabloonnaam en de context, geef een tekenreeks terug als brontekst, null betekent dat deze sjabloon niet bestaat (originele tekst behouden) |
| `nomencode.template.signature` | filter | signature | nadat de sjabloontekst is gewijzigd, oude parse- / rendercaches ongeldig maken; geef een tekenreeks terug die de huidige sjabloonversie vertegenwoordigt |
| `pages.admin.editor.extras` | filter | html, page | onder de Markdown-editor van de Pages-plugin in het beheerpaneel; de retourwaarde wordt ongewijzigd uitgevoerd en dient om extra formuliersegmenten aan de editor toe te voegen |
| `pages.content.before_save` | filter | data, existing, isNew | vóórdat de Pages-plugin naar de database schrijft; velden kunnen worden gewijzigd |
| `pages.content.deleted` | run | pageId, page, userId | vóór een verwijdering door de Pages-plugin |
| `pages.content.saved` | run | pageId, data, isNew, userId | na een opslag door de Pages-plugin |
| `permissions.changed` | run | event, context | Nadat een wijziging van rechtenregels / roltoepassing / aangepaste groepen / lidmaatschap van gebruikersgroepen in de database is opgeslagen; `event` is `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` bevat de bijbehorende velden group, ability, allowed, label, user_id, actor_id enz.; plug-ins kunnen hierop cache legen of externe systemen synchroniseren |
| `plugin.disabled` | run | slug, manifest | nadat de plugin is uitgeschakeld en de enabled-lijst is teruggeschreven; gegevens en instellingen zijn er nog |
| `plugin.enabled` | run | slug, manifest, firstTime | nadat de plugin is ingeschakeld en de enabled-lijst is teruggeschreven; `firstTime` geeft aan of dit de eerste installatie is |
| `plugin.installed` | run | slug, manifest | nadat een plugin voor het eerst is ingeschakeld en de install-callback is afgerond (`plugins enable`; niet bij elke aanvraag) |
| `plugin.settings.saved` | run | slug, changed, before | nadat plugininstellingen met succes zijn weggeschreven; `changed` bevat alleen de echt gewijzigde sleutels, `before` is de volledige waarde van vóór het opslaan |
| `plugin.uninstalled` | run | slug, purge | nadat de plugin is gedeïnstalleerd; `purge` true betekent dat het siteconfiguratiebestand hiervoor is verwijderd |
| `plugin.upgraded` | run | slug, from, to, manifest | nadat het versienummer van de plugin is gewijzigd en de migraties plus de upgrade-callback zijn afgerond (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | vóórdat een beheerder een actie uitvoert bij het beoordelen van een herstelverzoek (goedkeuren / afwijzen / link opnieuw verzenden); `context` heeft action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | vóórdat het herstelverzoek in de database wordt geschreven en meldingen worden verzonden; `context` heeft user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block keert terug naar de aanvraagpagina en behoudt de ingevulde inhoud |
| `response.html` | filter | html, layout | nadat de paginalayout is gerenderd en `Url::filterHtml` is uitgevoerd, vóór uitvoer; geschikt voor verwerking van hele pagina's, zoals het injecteren van analysescripts of het herschrijven van links op de hele site |
| `response.json` | filter | data, status, context | Voordat `Response::json()` codeert en uitvoert; alle JSON-endpoints die via Response lopen (inclusief /api/app/*, beheer-endpoints, uploadreacties, verificatiecodes) komen hierlangs. `context` is method / path / ajax; een niet-null retourwaarde vervangt de responsgegevens, de statuscode wijzig je hier niet |
| `response.minify` | filter | enabled, layout | vóórdat de HTML van de pagina wordt uitgevoerd; false retourneren slaat het minificeren van witruimte en inspringing tussen tags over; inhoud binnen `pre` / `textarea` / `script` / `style` wordt niet beïnvloed |
| `response.redirect` | filter | url, status, context | Voordat `Response::redirect()` de Location-header verstuurt; `url` is al door `Url::to()` gegaan, `context` is method / path / ajax. Een niet-lege string retourneren vervangt het uiteindelijke omleidingsadres |
| `robots.txt` | filter | body | vóórdat `/robots.txt` wordt uitgevoerd; geef de volledige inhoud terug |
| `schedule.budget` | filter | budget | wanneer `schedule run` start; geef het aantal seconden terug dat deze heartbeat mag innemen, met een ondergrens van 5 seconden |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | nadat `Schedule::soon()` een taak in de wachtrijtabel heeft geschreven; `rowId` is de id van de wachtrijregel |
| `schedule.handlers` | filter | handlers | vóórdat eenmalige wachtrijtaken worden uitgevoerd; geef `id => callable(payload)` terug, alleen geregistreerde taken kunnen met `Schedule::soon()` in de volgende minuut worden gepland |
| `schedule.run.after` | run | lines | wanneer `schedule run` eindigt; `lines` zijn de logregels die bij deze run moeten worden afgedrukt |
| `schedule.run.before` | run | budget | wanneer `schedule run` start, vóórdat taken worden uitgevoerd; `budget` is het tijdbudget van deze run |
| `schedule.task.after` | run | id, source, status, error, seconds | nadat een normale of wachtrijtaak is uitgevoerd; `status` is `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | vóórdat een normale of wachtrijtaak wordt uitgevoerd; `source` is `task` / `queue`, false retourneren slaat deze taak over |
| `schedule.tasks` | filter | tasks | wanneer de lijst van geplande taken wordt samengesteld (`schedule run`, instellingenpagina van het beheerpaneel); geef items terug die de eigen taken van de plugin registreren, id's gebruiken `slug.name`, intervallen worden geschreven als `every` (seconden) of `daily_at` (HH:MM), `run` is de callback |
| `site.settings.get` | filter | value, key, default | Wanneer `Settings::get()` één site-instelling leest; `value` is de databasewaarde of standaardwaarde, `key` is de instellingsnaam, `default` is de doorgegeven standaardwaarde; een niet-null retourwaarde vervangt het resultaat |
| `sitemap.xml` | filter | xml | vóórdat `/sitemap.xml` wordt uitgevoerd; geef de volledige XML terug |
| `sudo.commands` | filter | commands, actorId | wanneer de sudo-terminalcommandotabel wordt samengesteld (beheerterminal, `php bin/nomen sudo`); geef "commandonaam => tabelitem" terug om eigen commando's toe te voegen, de `run` van een item is `(Commander $shell, array $args, array $flags)`, `actorId` is het huidige account |
| `update.completed` | run | from, to, info | bij de eerste normale site-aanvraag na een geslaagde automatische update (plugins zijn met de nieuwe code gestart); wordt niet binnen het updateproces geactiveerd en gaat maar één keer per update af |
| `update.preflight` | filter | reason, offer, current | vóórdat de automatische update bestanden overschrijft na het downloaden en verifiëren van het pakket; een niet-lege tekenreeks retourneren breekt deze update af (op dat moment draaien plugins nog op oude code en zijn bestanden plus database intact, dus afbreken is veilig) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Voordat de upload de werkelijke MIME controleert (avatars kind=avatars, app- / loginiconen kind=develops, herstelbijlagen kind=recovery); retourneer een array met toegestane MIME's, een lege array of iets dat geen array is wordt als standaard behandeld |
| `upload.max_bytes` | filter | bytes, kind, context | Vóór de controle van de maximale uploadbestandsgrootte; `bytes` is de standaard- / geconfigureerde limiet (avatars en iconen 2MB, herstelbijlagen lezen `config/recovery.php`), retourneer een positief geheel getal om te overschrijven; 0 of niet-numeriek wordt als standaard behandeld |
| `view.data` | filter | data, template, layout | Voordat `Response::view()` de sjabloon rendert; `data` is de array met sjabloonvariabelen en kan worden uitgebreid, verwijderd of gewijzigd; is de retourwaarde geen array, dan wordt met de oorspronkelijke gegevens gerenderd |

## Aanroeplocaties

### activity.levels

- Type: filter
- Parameters: levels
- Wanneer: vóór het schrijven / weergeven van activiteitenlogregels; plugins voegen hun eigen kleuren toe met "actienaam => white|blue|amber|red"
- Aanroeplocaties:
  - `src/ActivityLog.php` (filter)

### api.request

- Type: filter
- Parameters: params
- Wanneer: nadat de `/nomen-api`-parameters (`$_GET` + `$_POST`) zijn samengevoegd en op type gefilterd, vóór de validatie van format / action; je kunt parameters wijzigen of per action routeren
- Aanroeplocaties:
  - `src/Api.php` (filter)

### api.response

- Type: filter
- Parameters: data
- Wanneer: vóórdat een normale `/nomen-api`-respons naar JSON wordt gecodeerd; foutresponsen (`api.error`) passeren dit niet
- Aanroeplocaties:
  - `src/Api.php` (filter)

### api.siteinfo

- Type: filter
- Parameters: info, siprops, params
- Wanneer: nadat de siteinfo van `/nomen-api` is samengesteld
- Aanroeplocaties:
  - `src/Api/Core.php` (filter)

### app.shell.props

- Type: filter
- Parameters: props, userId, page
- Wanneer: Nadat de SPA-shell van het applicatiegebied de volledige props (viewer / brand / footerHtml / csrf / locales / page) heeft samengesteld; `/api/app/*` en de eerste weergave delen ze, `page` is de page / data-array van de huidige pagina. Een niet-null retourwaarde vervangt de volledige props
- Aanroeplocaties:
  - `src/AppData.php` (filter)

### asset.base_url

- Type: filter
- Parameters: base, kind, config
- Wanneer: wanneer `Assets::url()` de basis voor een uploadtype bepaalt; `base` is de prefix berekend uit `config/assets.php` en `asset.kinds` (lege string = site-relatief pad), `config` is de geladen configuratiearray. Geef non-null terug om de basis te overschrijven
- Aanroeplocaties:
  - `src/Assets.php` (filter)

### asset.deleted

- Type: run
- Parameters: kind, file, context
- Wanneer: nadat een lokaal oud bestand daadwerkelijk is verwijderd; wordt momenteel geactiveerd bij een avatarchange, `context` bevat user_id
- Aanroeplocaties:
  - `src/Assets.php` (run)

### asset.kinds

- Type: filter
- Parameters: kinds
- Wanneer: bij het lezen van de tabel met uploadtypen; `kinds` koppelt type => standaardprefix van de site (standaard avatars / develops / recovery); plugins kunnen typen toevoegen of hun prefix wijzigen
- Aanroeplocaties:
  - `src/Assets.php` (filter)

### asset.stored

- Type: run
- Parameters: kind, file, context
- Wanneer: nadat een geüpload bestand is geschreven; `file` is relatief ten opzichte van `/assets/<kind>/` (herstelbijlagen gebruiken `aanvraag-id/bestandsnaam`), `context` bevat broninformatie (avatars hebben user_id / previous; herstelbijlagen hebben request_id / name)
- Aanroeplocaties:
  - `src/Assets.php` (run)

### asset.url

- Type: filter
- Parameters: url, kind, path, context
- Wanneer: wanneer een URL voor een uploadbestand wordt gegenereerd (avatars, app-pictogrammen / inlogpictogrammen, bijlagen bij accountherstel); `url` is de al samengestelde eind-URL, `kind` is `avatars` / `develops` / `recovery`, `path` is relatief ten opzichte van `/assets/<kind>/`, `context` bevat `base` (externe prefix, lege string = site-relatief). Geef non-null terug om de eind-URL te vervangen
- Aanroeplocaties:
  - `src/Assets.php` (filter)

### bot.action

- Type: filter
- Parameters: actions
- Wanneer: nadat de actielijst van de BotKey van deze site is samengesteld; plugins kunnen acties registreren, vervangen of verwijderen
- Aanroeplocaties:
  - `src/BotActions.php` (filter)

### bot.action.approval

- Type: filter
- Parameters: needs, action, key, input
- Wanneer: vóórdat wordt bepaald of een actie goedkeuring nodig heeft; true retourneren dwingt goedkeuring af, false voert direct uit (destructive-acties worden ook direct uitgevoerd)
- Aanroeplocaties:
  - `src/BotActions.php` (filter, 2 locaties)

### bot.approval.decide

- Type: run
- Parameters: approval, approved
- Wanneer: nadat een gebruiker een BotKey-goedkeuring heeft goedgekeurd of afgewezen
- Aanroeplocaties:
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Type: filter
- Parameters: seconds, key, scope, action
- Wanneer: bij het aanmaken van een goedkeuringsgebeurtenis; pas de geldigheidsduur aan, de kern begrenst deze op 60–3600 seconden
- Aanroeplocaties:
  - `src/BotApprovals.php` (filter)

### bot.clients

- Type: filter
- Parameters: clients
- Wanneer: bij het lezen van de mapping "OAuth-client → uitgeefbaar platform"; plugins kunnen hun eigen clients toevoegen zonder de siteconfiguratie te wijzigen
- Aanroeplocaties:
  - `src/BotScopes.php` (filter)

### bot.event

- Type: run
- Parameters: event
- Wanneer: nadat een BotKey-gebeurtenis is weggeschreven; `event` is de onbewerkte array (zonder de originele sleutel)
- Aanroeplocaties:
  - `src/BotEvents.php` (run)

### bot.key.create

- Type: filter
- Parameters: plan, user, clientId
- Wanneer: vóórdat een BotKey wordt aangemaakt; `plan` bevat name / platforms / expires_at / full_access, plugins kunnen dit aanscherpen of weigeren met een uitzondering; na wijzigingen valideert de kern het alsnog opnieuw
- Aanroeplocaties:
  - `src/BotKeys.php` (filter)

### bot.key.created

- Type: run
- Parameters: key, user
- Wanneer: nadat de BotKey in de database is weggeschreven; `key` is de databaseregel (zonder de originele sleutel), plugins kunnen in deze stap meldingen of synchronisatie doen
- Aanroeplocaties:
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Type: run
- Parameters: key, userId
- Wanneer: nadat een ingetrokken / verlopen BotKey is verwijderd; activiteitenlogregels en goedkeuringsrecords blijven behouden
- Aanroeplocaties:
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Type: run
- Parameters: key
- Wanneer: nadat een BotKey is ingetrokken
- Aanroeplocaties:
  - `src/BotKeys.php` (run)

### bot.key.updated

- Type: run
- Parameters: key, before, userId
- Wanneer: nadat de naam / platforms / rechten van een BotKey zijn gewijzigd; `before` is de publicRow van vóór de wijziging
- Aanroeplocaties:
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Type: filter
- Parameters: allowed, key, resource, audience
- Wanneer: bij het controleren of een sleutel een resource mag gebruiken; resourcetypen anders dan sites (projecten / repositories / kanalen) gebruiken deze uitbreiding
- Aanroeplocaties:
  - `src/BotScopes.php` (filter)

### bot.resources

- Type: filter
- Parameters: items, audience, user, meta
- Wanneer: wanneer de uitgiftepagina de resourcelijst van een platform samenstelt; een array retourneren (mag leeg zijn) geeft de controle aan de plugin, alleen bij null wordt de provider uit de siteconfiguratie gebruikt
- Aanroeplocaties:
  - `src/BotScopes.php` (filter)

### bot.scopes

- Type: filter
- Parameters: audiences
- Wanneer: nadat de audience-/scope-catalogus van de BotKey is samengesteld; plugins kunnen scopes van ecosysteemsites toevoegen of label / risk wijzigen
- Aanroeplocaties:
  - `src/BotScopes.php` (filter)

### bot.verify

- Type: filter
- Parameters: result, key, client
- Wanneer: nadat de verificatierespons van de resource-site voor de BotKey is samengesteld en vóórdat deze wordt teruggegeven; plugins kunnen de beslissing wijzigen (IP-bereiken, risiconiveaus)
- Aanroeplocaties:
  - `controllers/BotApiController.php` (filter)

### brand.data

- Type: filter
- Parameters: data
- Wanneer: Nadat `Brand::all()` voor het eerst `config/brand.php` heeft geladen; `data` is de volledige merkconfiguratie-array, een array retourneren vervangt die; wordt slechts één keer gefilterd en gecachet
- Aanroeplocaties:
  - `src/Brand.php` (filter)

### error.page

- Type: filter
- Parameters: html, code, message, id
- Wanneer: Nadat de zelfstandige foutpagina HTML heeft gegenereerd en vóór de uitvoer (`ErrorPage::show()` / niet-afgevangen uitzondering / fatale fout); `id` bestaat alleen bij 5xx buiten de debugmodus. Een string retourneren vervangt de volledige pagina-HTML
- Aanroeplocaties:
  - `src/ErrorPage.php` (filter)

### gate.check

- Type: filter
- Parameters: allowed, ability, userId, context
- Wanneer: nadat `Gate::userCan()` de groepsbeslissing heeft berekend; plugins kunnen de beslissing wijzigen (op basis van IP-bereik, op basis van site-schakelaar) en overschrijven het resultaat met een boolean
- Aanroeplocaties:
  - `src/Gate.php` (filter)

### gate.groups

- Type: filter
- Parameters: groups, userId
- Wanneer: Nadat `Gate::userGroups()` de groepen uit de database heeft gelezen en vóór de rechtenbeoordeling; `groups` is een lijst met groepsnamen (anoniem alleen `*`), plug-ins kunnen groepen toevoegen of verwijderen op basis van externe bronnen (bedrijfs-SSO-mapping, identiteit op IP-bereik enz.), een array retourneren vervangt die; ongeldige groepsnamen worden genegeerd
- Aanroeplocaties:
  - `src/Gate.php` (filter)

### http.headers

- Type: filter
- Parameters: headers, kind
- Wanneer: vóórdat de respons wordt uitgevoerd; `kind` is `view` / `json` / `redirect`. Geef een `naam => waarde`-array terug; als een waarde zelf een array is, worden er meerdere headers met dezelfde naam verzonden. Voeg alleen headers toe, wijzig de statuscode niet
- Aanroeplocaties:
  - `src/Response.php` (filter)

### login.methods

- Type: filter
- Parameters: methods
- Wanneer: wanneer de aanmeldpagina aanmeldmethoden samenstelt; plugins retourneren items om hun eigen methode te registreren (id / kant-en-klare labeltekst / url-ingang / logo optioneel / by weergavenaam van de plugin), de aanmeldpagina rendert deze als eigen opties die als standaardmethode kunnen worden ingesteld
- Aanroeplocaties:
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Type: filter
- Parameters: key, text, context
- Wanneer: vóórdat NomenCode wordt geparseerd; geef een aangepaste cachesleutel terug, standaard gegenereerd op basis van de instructietabel en een hash van de tekst
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Type: filter
- Parameters: ttl, context
- Wanneer: vóórdat NomenCode wordt geparseerd; geef cacheseconden terug, 0 betekent: deze keer niet cachen. `context` is de context die de aanroeper heeft doorgegeven
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Type: filter
- Parameters: directives
- Wanneer: wanneer de instructietabel van NomenCode wordt samengesteld; geef `name => ['bare' => bool, 'strip' => bool]` of een namenlijst terug; alleen geregistreerde instructies worden geparseerd
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Type: filter
- Parameters: functions
- Wanneer: wanneer de functietabel van NomenCode wordt samengesteld; geef `name => callable` terug, plugins kunnen native `{name:arg|arg}`-functies toevoegen
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.link

- Type: filter
- Parameters: url, target, context
- Wanneer: wanneer een native interne link `{link:doel}` wordt opgelost; geef een URL-tekenreeks terug, null betekent dat de link niet is opgelost (gerenderd als rode link)
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Type: filter
- Parameters: key, target, context
- Wanneer: cachesleutel voor het oplossen van interne links; voeg de context aan de sleutel toe wanneer deze het oplossingsresultaat beïnvloedt
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Type: filter
- Parameters: ttl, target, context
- Wanneer: cache voor het oplossen van interne links; geef seconden terug, 0 betekent: deze keer niet cachen
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Type: filter
- Parameters: parsed, context
- Wanneer: nadat het NomenCode-parsen is voltooid of een cachetreffer; ontvangt de `text` / `directives`-structuur en kan het resultaat herschrijven
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.render

- Type: filter
- Parameters: html, context
- Wanneer: nadat NomenCode naar HTML heeft gerenderd en vóórdat het wordt teruggegeven; het hele resultaat kan worden gewijzigd
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Type: filter
- Parameters: key, text, context
- Wanneer: rendersleutel van de NomenCode-cache; voeg de context aan de sleutel toe wanneer deze de uitvoer beïnvloedt
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Type: filter
- Parameters: ttl, context
- Wanneer: cache voor het renderen van NomenCode; geef seconden terug, 0 betekent: deze keer niet cachen
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Type: filter
- Parameters: tags
- Wanneer: wanneer de tagtabel van NomenCode wordt samengesteld; geef `name => callable` terug, plugins kunnen native `{name}...{/name}`-tags toevoegen
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### nomencode.template

- Type: filter
- Parameters: template, name, context
- Wanneer: bij het uitvouwen van `{{naam|args}}` wordt de sjabloontekst opgehaald; args zijn de sjabloonnaam en de context, geef een tekenreeks terug als brontekst, null betekent dat deze sjabloon niet bestaat (originele tekst behouden)
- Aanroeplocaties:
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Type: filter
- Parameters: signature
- Wanneer: nadat de sjabloontekst is gewijzigd, oude parse- / rendercaches ongeldig maken; geef een tekenreeks terug die de huidige sjabloonversie vertegenwoordigt
- Aanroeplocaties:
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Type: filter
- Parameters: html, page
- Wanneer: onder de Markdown-editor van de Pages-plugin in het beheerpaneel; de retourwaarde wordt ongewijzigd uitgevoerd en dient om extra formuliersegmenten aan de editor toe te voegen
- Let op: een hook van de Pages-plugin zelf; de kern activeert deze niet. Zonder ingeschakelde Pages bestaat deze hook niet.
- Aanroeplocaties: wordt aan de kant van de Pages-plugin geactiveerd; de broncode staat in de eigen repository ervan

### pages.content.before_save

- Type: filter
- Parameters: data, existing, isNew
- Wanneer: vóórdat de Pages-plugin naar de database schrijft; velden kunnen worden gewijzigd
- Aanroeplocaties: wordt aan de kant van de Pages-plugin geactiveerd; de broncode staat in de eigen repository ervan

### pages.content.deleted

- Type: run
- Parameters: pageId, page, userId
- Wanneer: vóór een verwijdering door de Pages-plugin
- Aanroeplocaties: wordt aan de kant van de Pages-plugin geactiveerd; de broncode staat in de eigen repository ervan

### pages.content.saved

- Type: run
- Parameters: pageId, data, isNew, userId
- Wanneer: na een opslag door de Pages-plugin
- Aanroeplocaties: wordt aan de kant van de Pages-plugin geactiveerd; de broncode staat in de eigen repository ervan

### permissions.changed

- Type: run
- Parameters: event, context
- Wanneer: Nadat een wijziging van rechtenregels / roltoepassing / aangepaste groepen / lidmaatschap van gebruikersgroepen in de database is opgeslagen; `event` is `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` bevat de bijbehorende velden group, ability, allowed, label, user_id, actor_id enz.; plug-ins kunnen hierop cache legen of externe systemen synchroniseren
- Aanroeplocaties:
  - `src/Permissions.php` (run, 8 plaatsen)

### plugin.disabled

- Type: run
- Parameters: slug, manifest
- Wanneer: nadat de plugin is uitgeschakeld en de enabled-lijst is teruggeschreven; gegevens en instellingen zijn er nog
- Aanroeplocaties:
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Type: run
- Parameters: slug, manifest, firstTime
- Wanneer: nadat de plugin is ingeschakeld en de enabled-lijst is teruggeschreven; `firstTime` geeft aan of dit de eerste installatie is
- Aanroeplocaties:
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Type: run
- Parameters: slug, manifest
- Wanneer: nadat een plugin voor het eerst is ingeschakeld en de install-callback is afgerond (`plugins enable`; niet bij elke aanvraag)
- Aanroeplocaties:
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Type: run
- Parameters: slug, changed, before
- Wanneer: nadat plugininstellingen met succes zijn weggeschreven; `changed` bevat alleen de echt gewijzigde sleutels, `before` is de volledige waarde van vóór het opslaan
- Aanroeplocaties:
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Type: run
- Parameters: slug, purge
- Wanneer: nadat de plugin is gedeïnstalleerd; `purge` true betekent dat het siteconfiguratiebestand hiervoor is verwijderd
- Aanroeplocaties:
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Type: run
- Parameters: slug, from, to, manifest
- Wanneer: nadat het versienummer van de plugin is gewijzigd en de migraties plus de upgrade-callback zijn afgerond (`plugins upgrade`)
- Aanroeplocaties:
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Type: filter
- Parameters: screen, context
- Wanneer: vóórdat een beheerder een actie uitvoert bij het beoordelen van een herstelverzoek (goedkeuren / afwijzen / link opnieuw verzenden); `context` heeft action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Aanroeplocaties:
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Type: filter
- Parameters: screen, context
- Wanneer: vóórdat het herstelverzoek in de database wordt geschreven en meldingen worden verzonden; `context` heeft user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block keert terug naar de aanvraagpagina en behoudt de ingevulde inhoud
- Aanroeplocaties:
  - `controllers/RecoveryController.php` (filter)

### response.html

- Type: filter
- Parameters: html, layout
- Wanneer: nadat de paginalayout is gerenderd en `Url::filterHtml` is uitgevoerd, vóór uitvoer; geschikt voor verwerking van hele pagina's, zoals het injecteren van analysescripts of het herschrijven van links op de hele site
- Aanroeplocaties:
  - `src/Response.php` (filter)

### response.json

- Type: filter
- Parameters: data, status, context
- Wanneer: Voordat `Response::json()` codeert en uitvoert; alle JSON-endpoints die via Response lopen (inclusief /api/app/*, beheer-endpoints, uploadreacties, verificatiecodes) komen hierlangs. `context` is method / path / ajax; een niet-null retourwaarde vervangt de responsgegevens, de statuscode wijzig je hier niet
- Aanroeplocaties:
  - `src/Response.php` (filter)

### response.minify

- Type: filter
- Parameters: enabled, layout
- Wanneer: vóórdat de HTML van de pagina wordt uitgevoerd; false retourneren slaat het minificeren van witruimte en inspringing tussen tags over; inhoud binnen `pre` / `textarea` / `script` / `style` wordt niet beïnvloed
- Aanroeplocaties:
  - `src/Response.php` (filter)

### response.redirect

- Type: filter
- Parameters: url, status, context
- Wanneer: Voordat `Response::redirect()` de Location-header verstuurt; `url` is al door `Url::to()` gegaan, `context` is method / path / ajax. Een niet-lege string retourneren vervangt het uiteindelijke omleidingsadres
- Aanroeplocaties:
  - `src/Response.php` (filter)

### robots.txt

- Type: filter
- Parameters: body
- Wanneer: vóórdat `/robots.txt` wordt uitgevoerd; geef de volledige inhoud terug
- Aanroeplocaties:
  - `public/index.php` (filter)

### schedule.budget

- Type: filter
- Parameters: budget
- Wanneer: wanneer `schedule run` start; geef het aantal seconden terug dat deze heartbeat mag innemen, met een ondergrens van 5 seconden
- Aanroeplocaties:
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Type: run
- Parameters: id, payload, dueAt, rowId
- Wanneer: nadat `Schedule::soon()` een taak in de wachtrijtabel heeft geschreven; `rowId` is de id van de wachtrijregel
- Aanroeplocaties:
  - `src/Schedule.php` (run)

### schedule.handlers

- Type: filter
- Parameters: handlers
- Wanneer: vóórdat eenmalige wachtrijtaken worden uitgevoerd; geef `id => callable(payload)` terug, alleen geregistreerde taken kunnen met `Schedule::soon()` in de volgende minuut worden gepland
- Aanroeplocaties:
  - `src/Schedule.php` (filter)

### schedule.run.after

- Type: run
- Parameters: lines
- Wanneer: wanneer `schedule run` eindigt; `lines` zijn de logregels die bij deze run moeten worden afgedrukt
- Aanroeplocaties:
  - `src/Schedule.php` (run)

### schedule.run.before

- Type: run
- Parameters: budget
- Wanneer: wanneer `schedule run` start, vóórdat taken worden uitgevoerd; `budget` is het tijdbudget van deze run
- Aanroeplocaties:
  - `src/Schedule.php` (run)

### schedule.task.after

- Type: run
- Parameters: id, source, status, error, seconds
- Wanneer: nadat een normale of wachtrijtaak is uitgevoerd; `status` is `ok` / `skipped` / `error`
- Aanroeplocaties:
  - `src/Schedule.php` (run, 2 locaties)

### schedule.task.before

- Type: run
- Parameters: id, source, payload
- Wanneer: vóórdat een normale of wachtrijtaak wordt uitgevoerd; `source` is `task` / `queue`, false retourneren slaat deze taak over
- Aanroeplocaties:
  - `src/Schedule.php` (run, 2 locaties)

### schedule.tasks

- Type: filter
- Parameters: tasks
- Wanneer: wanneer de lijst van geplande taken wordt samengesteld (`schedule run`, instellingenpagina van het beheerpaneel); geef items terug die de eigen taken van de plugin registreren, id's gebruiken `slug.name`, intervallen worden geschreven als `every` (seconden) of `daily_at` (HH:MM), `run` is de callback
- Aanroeplocaties:
  - `src/Schedule.php` (filter)

### site.settings.get

- Type: filter
- Parameters: value, key, default
- Wanneer: Wanneer `Settings::get()` één site-instelling leest; `value` is de databasewaarde of standaardwaarde, `key` is de instellingsnaam, `default` is de doorgegeven standaardwaarde; een niet-null retourwaarde vervangt het resultaat
- Aanroeplocaties:
  - `src/Settings.php` (filter)

### sitemap.xml

- Type: filter
- Parameters: xml
- Wanneer: vóórdat `/sitemap.xml` wordt uitgevoerd; geef de volledige XML terug
- Aanroeplocaties:
  - `public/index.php` (filter)

### sudo.commands

- Type: filter
- Parameters: commands, actorId
- Wanneer: wanneer de sudo-terminalcommandotabel wordt samengesteld (beheerterminal, `php bin/nomen sudo`); geef "commandonaam => tabelitem" terug om eigen commando's toe te voegen, de `run` van een item is `(Commander $shell, array $args, array $flags)`, `actorId` is het huidige account
- Aanroeplocaties:
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Type: run
- Parameters: from, to, info
- Wanneer: bij de eerste normale site-aanvraag na een geslaagde automatische update (plugins zijn met de nieuwe code gestart); wordt niet binnen het updateproces geactiveerd en gaat maar één keer per update af
- Aanroeplocaties:
  - `src/AutoUpdate.php` (run)

### update.preflight

- Type: filter
- Parameters: reason, offer, current
- Wanneer: vóórdat de automatische update bestanden overschrijft na het downloaden en verifiëren van het pakket; een niet-lege tekenreeks retourneren breekt deze update af (op dat moment draaien plugins nog op oude code en zijn bestanden plus database intact, dus afbreken is veilig)
- Aanroeplocaties:
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Type: filter
- Parameters: mimes, kind, context
- Wanneer: Voordat de upload de werkelijke MIME controleert (avatars kind=avatars, app- / loginiconen kind=develops, herstelbijlagen kind=recovery); retourneer een array met toegestane MIME's, een lege array of iets dat geen array is wordt als standaard behandeld
- Aanroeplocaties:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Type: filter
- Parameters: bytes, kind, context
- Wanneer: Vóór de controle van de maximale uploadbestandsgrootte; `bytes` is de standaard- / geconfigureerde limiet (avatars en iconen 2MB, herstelbijlagen lezen `config/recovery.php`), retourneer een positief geheel getal om te overschrijven; 0 of niet-numeriek wordt als standaard behandeld
- Aanroeplocaties:
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Type: filter
- Parameters: data, template, layout
- Wanneer: Voordat `Response::view()` de sjabloon rendert; `data` is de array met sjabloonvariabelen en kan worden uitgebreid, verwijderd of gewijzigd; is de retourwaarde geen array, dan wordt met de oorspronkelijke gegevens gerenderd
- Aanroeplocaties:
  - `src/Response.php` (filter)
