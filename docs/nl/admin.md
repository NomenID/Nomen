<h1>Beheerpaneel</h1>

`/admin` is de ingang van het beheerpaneel. De interface is een Vue single-page-app, de gegevens lopen via `/api/admin/*`, maar **plug-inpagina's worden nog steeds als HTML door de server gerenderd**, en door de shell in het paneel geplaatst.

## Zijbalk

| Menu | Adres | Waarvoor |
| --- | --- | --- |
| Overzicht | `/admin` | statistieken, versie, recente activiteit, plug-instatus |
| Rechten | `/admin/permissions` | groep × capaciteitsraster, drie standen: toestaan / weigeren / standaard |
| Startpagina | `/admin/homepage` | startpaginamodus, titel, knoppen, links onderaan |
| Gebruikers | `/admin/users` | lijst, zoeken, in-/uitschakelen, rol wijzigen, groepen toewijzen, details bekijken |
| Apps | `/admin/apps` | OAuth-apps: aanmaken, wijzigen, secret resetten, verwijderen |
| Aanmeldmethoden | `/admin/identities` | schakelaars voor vijf aanmeldmethoden, standaard aanmeldmethode, methode voor tweestapsverificatie, beheer van externe providers |
| Koppelpunten | `/admin/mounts` | openbare adressen die plug-ins bezetten, pad is wijzigbaar |
| Herstelverzoeken | `/admin/recovery` | beoordeling van bezwaarschriften |
| Activiteitenlog | `/admin/logs` | aanmeldingen en acties, exporteren naar CSV |
| Instellingen | `/admin/settings` | beleid voor tweestapsverificatie, cache-backend en legen, schakelaar voor de site-API |
| Plug-inpagina's | `/admin/<slug>` | pagina's die plug-ins registreren, onder groepen als 'Content' |

Plug-inpagina's worden geregistreerd via `adminPages` of `Admin::page()`; de menutekst en de groep levert de plug-in.

Het menu verschijnt alleen als de bijbehorende capaciteit bestaat (zonder `users.manage` zie je bijvoorbeeld geen 'Gebruikers'), maar de echte afscherming zit op de API: elke `/api/admin/*` heeft zijn eigen `can:<能力>`-middleware. Zie [Rechtenmodel](internals/permissions.nomen) voor details.

## Rechtenpagina

Raster van groepen en capaciteiten. Rijen zijn groepen, kolommen zijn capaciteiten (die van de kern zitten erin, door plug-ins geregistreerde verschijnen automatisch).

- De drie standen van een cel wisselen door: standaard → toestaan → weigeren → standaard. **Weigeren gaat altijd boven toestaan**, ook bij meerdere groepen tegelijk.
- 'Standaard' komt uit `config/permissions.php`; regels die je aanklikt worden weggeschreven naar de `group_rules`-tabel; cellen met een stip zijn overschreven door een databaseregel.
- Impliciete groepen (`*` / `user`) zijn alleen ter weergave: niet toe te wijzen, geen regels te wijzigen.
- Ook als je de `administrator`-groep op 'niets toegestaan' zet, wordt dat opgeslagen — dat is de vrijheid van de sitebeheerder; terugkomen kan daarna alleen met `php bin/nomen group:assign <账号> administrator`.

## Gebruikerspagina

- De lijst toont UNID — **autoincrement-ids verschijnen niet in de interface**.
- Zoeken op gebruikersnaam / e-mail / UNID is mogelijk.
- 'Nieuwe gebruiker' maakt direct een account aan: gebruikersnaam, e-mail, weergavenaam, wachtwoord (leeg laten genereert automatisch); land / regio, geboortedatum en geslacht zijn optioneel. Accounts die een beheerder aanmaakt gelden als geactiveerd; er hoeft geen verificatie-e-mail te komen.
- Bij een leeg e-mailveld wordt `用户名@0user.nomenid.org` als tijdelijke adres gebruikt (het e-mailveld van OAuth mag niet leeg zijn), en dit adres wordt automatisch als 'nooit verzenden' behandeld.
- Bij het aanmaken kun je 'beschouw dit e-mailadres als geactiveerd, maar verstuur er nooit naar' aanvinken. Staat het aan, dan geldt `users.email_send_disabled = 1`; **er wordt dan sitebreed geen enkele e-mail meer naar dit adres bezorgd** (`Email::sendDetailed()` vangt het overal af); geschikt voor niet-bestaande testadressen. Zodra de gebruiker zelf een nieuw adres instelt en verifieert, wordt de markering automatisch gewist; een beheerder kan hem ook handmatig op de detailpagina omzetten.
- Acties per rij: uitschakelen / inschakelen, beheerder maken / beheerder afnemen. Deze twee acties sturen de hooks `admin.user.status_changed` en `admin.user.role_changed`.
- Detailpagina: profiel, e-maillijst, apparaten, tweestapsstatus, externe koppelingen, **rechten groepen** (aanvinken en opslaan stuurt `admin.user.groups_changed`), recente activiteit.
- Op de detailpagina kun je het **wachtwoord resetten**: nieuw wachtwoord invullen of leeg laten voor automatische generatie, met de optie 'stuur het nieuwe wachtwoord naar diens e-mail'. Wordt er niet verzonden omdat het adres als 'nooit verzenden' is gemarkeerd, of omdat het account geen bruikbaar adres heeft, dan legt de interface de reden uit. Een reset trekt alle OAuth-tokens en andere sessies van dat account in.
- Het **tweestapsverificatie**-keuzemenu op de detailpagina biedt 'nooit inschakelen' (`users.two_factor_disabled = 1`). Deze optie gaat boven het sitebeleid; geschikt voor accounts waarvan het e-mailadres een tijdelijke is en er geen codes aankomen; wijzigt de gebruiker zelf het beleid in zijn instellingen, dan vervalt deze overschrijving.
- **Account verwijderen** staat alleen op de detailpagina en alleen voor gewone accounts binnen 7 dagen na aanmaak (jezelf verwijderen kan niet, andere beheerders ook niet). Voor het verwijderen worden gebruikersnaam, e-mail, land, geboortedatum en geslacht in het activiteitenlog geschreven (`admin.user_delete`); daarna worden runtime-tabellen zonder foreign keys volgens de afmeldprocedure leeggehaald; de hook `user.deleted` werkt zoals altijd.
- De kolomnamen van de CSV-export zijn '编号 / 操作者编号 / 目标编号'; de waarden zijn allemaal UNID's.

## Appspagina

Een app aanmaken vraagt: naam, callback-URL's (meerdere op eigen regels), scopes, en of PKCE verplicht is.

- `client_secret` wordt **maar één keer getoond**; daarna kan je alleen resetten.
- Een secret resetten maakt het oude secret direct ongeldig.
- Een app verwijderen **trekt al uitgegeven tokens niet in** (tokens vervallen vanzelf).

## Activiteitenlog

Legt aanmeldingen, wachtwoordwijzigingen, beheeracties en tweestapsveranderingen vast. Filteren kan op actie, categorie en tijd.

**Schrijf er geen gevoelige waarden in**: geen wachtwoorden, tokens of secrets — het log wordt geëxporteerd en geback-upt. `ActivityLog` heeft een zwarte lijst van velden; ook plug-ins moeten die velden vermijden wanneer ze loggen.

## Instellingenpagina

| Onderdeel | Wat je kunt wijzigen |
| --- | --- |
| Tweestapsverificatie bij aanmelden | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, plus 'cache legen' (alleen de prefix van deze site) |
| Site-API | hoofdschakelaar |
| Startpagina | modus, titel, ondertitel, knoppen, links |
| Aanmeldmethoden | schakelaars voor vijf methoden, standaard aanmeldmethode, tweestapsmethode |

Wijzigingen gelden direct (opgeslagen in `site_settings`; het volgende verzoek leest al uit de database).

## Herstelverzoeken

Op de beoordelingspagina zie je de door de gebruiker ingevulde gegevens, bewijsstukken, de vergelijking met de database en de factoren die op het account beschikbaar zijn. Na goedkeuring wordt een eenmalige link verstuurd.

Details in [Accountherstel](recovery.nomen).

## Blinde vlekken

- **Het beheerpaneel toont geen autoincrement-ids**: gebruik bij het opsporen UNID's, reken niet af op id in de database.
- **Opmaak van plug-inpagina's**: gebruik de `a-*`-klassen, bedenk geen eigen set (die botst met het thema van het beheerpaneel).
- **Het beheerpaneel is niet voor mobiel gemaakt**: op de telefoon is het net te gebruiken; serieus werk doe je op de desktop.
- **Meertaligheid van het beheerpaneel**: de interface is vast Chinees (`tIn('zh-hans', ...)`). Dat is bewust zo ontworpen, geen ontbrekende vertaling.
- **Cache van het beheerpaneel**: `/api/admin/*` wordt niet gecachet; het zijn altijd live gegevens.

## Checklist

- [ ] Minstens twee beheerdersaccounts (als er één op slot zit, is er nog een)
- [ ] Herstelverzoeken hebben een duidelijke beoordelingsprocedure (wie beoordeelt, hoe snel)
- [ ] Het activiteitenlog heeft een bewaarbeleid (laat het niet eindeloos groeien)
- [ ] Plug-inpagina's worden correct weergegeven in het beheerpaneel
