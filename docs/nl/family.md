<h1>Familie en voogdij</h1>

Ontworpen voor minderjarige accounts: één familiegroep, meerdere voogden en de accounts die onder toezicht staan. **Standaard uitgeschakeld**; om het te gebruiken zet u `guardians` aan onder `app.features` in `config/installed.php` (of `FEATURE_GUARDIANS=1`).

## Wat verschijnt er als het aan staat

| Mogelijkheid | Beschrijving |
| --- | --- |
| Toestemmingsleeftijd bepalen | bij registratie wordt per land bepaald of het account minderjarig is (`config/consent-age.php`) |
| Toestemming van de ouder | een minderjarig account heeft ofwel een geverifieerd e-mailadres, ofwel bevestiging van een ouder (`consent_at`) |
| E-mail van de ouder | het adres van een ouder kan bevestigingsmails voor het kind ontvangen |
| Familiepagina | `/family`: leden beheren, uitnodigingen en relaties beëindigen |

De leeftijdstabel is per land; landen die niet zijn opgenomen gebruiken `default` (16). De waarden zijn een productbeslissing; de wettelijke grondslag staat in `config/consent-age-sources.php`.

## Gegevens

```
family_groups    familiegroepen (hebben een unid)
family_members   leden: wie is wiens voogd, uitnodigingsstatus, of de relatie is beëindigd
```

Een minderjarig account hoort bij één familiegroep; een voogd kan in meerdere groepen zitten. **Een relatie beëindigen is geen rij verwijderen** — er wordt een tijdstip gemarkeerd, zodat er een auditspoor overblijft.

## Pagina's en eindpunten

| Pad | Doel |
| --- | --- |
| `/family` | familiepagina: ledenlijst, openstaande uitnodigingen |
| `POST /family/invite-parent` | een ouder uitnodigen |
| `POST /family/accept` | een uitnodiging accepteren |
| `POST /family/guardian/add` | een voogd toevoegen |
| `POST /family/child/create` | een kinderaccount aanmaken |
| `POST /family/child/profile` | de ouder wijzigt het geslacht / de geboortedatum van het kind |
| `POST /family/claim`, `/claim/send` | claimen (het kinderaccount aan de huidige familie koppelen) |
| `POST /family/leave` | de familiegroep verlaten |
| `POST /family/release` | de voogdijrelatie beëindigen |
| `POST /family/child/reset`, `/reset/send` | het wachtwoord van het kind resetten |
| `GET /family/child/status` | status van het kinderaccount |

## Relatie met de verificatiepoort

Na het aanmelden laat de “e-mailverificatiepoort” twee gevallen door:

1. `users.email_verified = 1` (de eigen e-mail van het account is geverifieerd);
1. `FamilyHelper::guardianConfirmed($userId)` is waar (een ouder heeft bevestigd).

Een kinderaccount kan dus helemaal geen e-mailadres hebben en komt via de ouderroute toch in normaal gebruik terecht. **Dit betekent ook dat accounts die door een ouder zijn bevestigd de e-mailverificatie overslaan** — dat is bewust zo, anders zouden minderjarige kinderen de dienst niet kunnen gebruiken.

## Voogdijrelaties controleren in plugins

Schrijf geen eigen SQL:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` bevat ook `childMembership()`, `guardianConfirmed()` en `createUnclaimedGroup()`.

## Valkuilen

- **De functieschakelaar bepaalt alleen of iets aan of uit staat, niet de uitkomst van de beoordeling**: zodra het aan staat wordt de toestemmingsleeftijd nog steeds berekend volgens `consent-age.php`; het aanzetten van de functie versoepelt niets.
- **Een kinderaccount zonder e-mailadres is een normale toestand**: neem in plugins niet aan dat elk account een e-mailadres heeft.
- **E-mail van de ouder en account van de ouder zijn niet hetzelfde**: een ouder heeft misschien geen account, alleen een adres waar berichten binnenkomen.
- **Het beëindigen van de voogdij gaat onmiddellijk in**: daarna is het kinderaccount weer “moet zelf de e-mail verifiëren” en kan het naar de activatiepagina worden gestuurd.
- **De tabel met toestemmingsleeftijden moet worden onderhouden**: volg wetswijzigingen, en herstart na een wijziging (PHP leest configuratiebestanden opnieuw).

## Controlelijst

- [ ] `features.guardians` is ingeschakeld
- [ ] `consent-age.php` bevat de leeftijden voor de doellanden
- [ ] Ouders kunnen uitnodigingsmails ontvangen (SMTP werkt)
- [ ] Een kinderaccount kan door een ouder worden bevestigd en daarna normaal worden gebruikt
- [ ] Het gedrag na het beëindigen van de voogdij is zoals verwacht
