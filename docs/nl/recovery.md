<h1>Accountherstel</h1>

De laatste uitweg nadat wachtwoord, e-mailadres en twee-stapsverificatie allemaal verloren zijn. **Dit is een handmatig beoordelingsproces, geen automatische reset**——dat is een bewuste keuze, want een automatische reset is een open deur voor social engineering.

## Werkwijze

```
Gebruiker dient beroep in  →  Ticket pending  →  Beheerder beoordeelt
                                 ├─ Afwijzen → rejected (gebruiker krijgt alleen een uniform antwoord, reden wordt niet vermeld)
                                 └─ Goedkeuren → approved, eenmalige herstellink verzonden (7 dagen)
                                             ↓
                                       Gebruiker klikt link → verplichte beveiligingsreparatie
                                             ↓
                                      completed (nieuw wachtwoord + nieuwe twee-stapsverificatie)
```

## Gebruikerszijde

Ingang: `/recovery`.

1. Vul accountgegevens in (gebruikersnaam, mogelijk e-mailadres, bij registratie opgegeven geboortedatum/geslacht enz.).
1. Laat contactgegevens achter.
1. Upload bewijsstukken (optioneel, maximaal 5 stuks, 1 MB per stuk).
1. Verzenden.

Na het verzenden kom je op `/recovery/sent`; **er wordt altijd dezelfde melding getoond, of het ticket nu echt bestaat of niet**——om te voorkomen dat dit gebruikt wordt om accounts te verifiëren.

Relevante interfaces:

| Pad | Functie |
| --- | --- |
| `POST /recovery` | Beroep indienen |
| `POST /recovery/upload` | Bewijsstukken uploaden (tijdelijk opgeslagen) |
| `GET /recovery/ticket` | Eigen ticketstatus opvragen |
| `GET /recovery/secure` | Beveiligingsreparatiepagina die je via eenmalige link betreedt |
| `POST /recovery/secure/finish` | Nieuw wachtwoord / nieuwe twee-stapsverificatie indienen en herstelmodus beëindigen |

## Beheerderszijde

De pagina "Herstel" in het beheerspaneel toont de tickets; je kunt zien:

- De gegevens die de gebruiker heeft ingevuld en **de vergelijkingsresultaten met de database** (of geboortedatum/geslacht overeenkomen, `birth_date_match` / `gender_match`).
- De geüploade bewijsstukken.
- Welke factoren er nog beschikbaar zijn voor dit account (is er een wachtwoord, een verifieerd e-mailadres, een TOTP) — de basis voor het beoordelen van de betrouwbaarheid.

Beoordelingsacties verlopen via `POST /admin/recovery/{unid}/{approve,reject}` enz.; tickets worden geïdentificeerd via UNID, het auto-increment-id wordt niet getoond.

Na goedkeuring stuurt het systeem een e-mail met een eenmalige link; de link bevat de hash van het token, en **vervalt na één keer gebruiken**.

## Herstelmodus

Zodra de gebruiker de link opent, komt het account in de "herstelmodus":

- Alle **GET-pagina's** behalve de pagina's die nodig zijn voor de reparatie worden per 302 omgeleid naar `/recovery/secure`.
- POST / AJAX wordt niet geblokkeerd (de reparatieactie zelf is immers POST).
- Toegestane lijst: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Om deze status in een plugin te bepalen:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // Dit account wordt verplicht gecorrigeerd. Moet de eigen API van de plugin geweigerd worden?
}
```

Als de reparatie is afgerond wordt het `completed` en wordt de herstelmodus opgeheven.

## Gegevens

`account_recovery_requests`:

| Veld | Omschrijving |
| --- | --- |
| `unid` | Extern nummer, gebruikt in de beheer-URL's |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Vergelijkingsresultaat tussen opgegeven waarden en database |
| `recovery_token_hash` | De token-hash van de eenmalige link |
| `recovery_token_expires_at` | 7 dagen |
| `recovery_token_used_at` | Tijdstip waarop het token gebruikt is |
| `admin_note` / `reviewed_by` / `reviewed_at` | Beoordelingsrecord |

Bewijsstukken worden opgeslagen in `public/assets/recovery/`; **alleen beheerders hebben toegang**, plaats ze niet in een openbare map.

## Snelheidslimiet

| Onderdeel | Standaard |
| --- | --- |
| Beroep indienen per IP | 5 keer / uur |
| Uploaden per IP | 40 keer / uur |
| Opruimen van tempafbeeldingen | Verwijderen als er binnen 2 uur niet is ingediend |
| Eenmalige link | 7 dagen |

Alles staat in de `recovery_*`-sleutels in `config/app.php`.

## Valkuilen

- **De map met bewijsstukken moet schrijfbaar maar niet uitvoerbaar zijn**: `public/assets/recovery/` accepteert geen `.php`.
- **Zet geen ticketdetails in de e-mail**: e-mails kunnen worden doorgestuurd. Stuur alleen de link.
- **Eenmalige link wordt door e-mailclients geprefetchd**: sommige zakelijke e-mails prefetchen de link waardoor het token wordt verbruikt. Oplossing: laat de link eerst naar een bevestigingspagina gaan, pas bij het klikken op de knop wordt het token daadwerkelijk verbruikt.
- **Beoordeling door beheerders vereist twee personen**: beoordeling door één persoon heeft een hoog social-engineeringrisico. Bij een kleine site is het niet anders, maar weet wel deze afweging.
- **Oude sessies worden niet opgeruimd na herstel**: de gebruiker kan nog ingelogd zijn in een andere browser; ruim andere sessies op wanneer het hersteltraject eindigt.

## Checklist

- [ ] De beroepspagina kan worden verzonden en bewijsstukken kunnen worden geüpload
- [ ] Het ticket is te zien in het beheerspaneel en de vergelijkingsresultaten kloppen
- [ ] Na goedkeuring komt de e-mail aan en kan de link één keer worden gebruikt
- [ ] Gewone pagina's worden in de herstelmodus daadwerkelijk geblokkeerd
- [ ] De herstelmodus wordt opgeheven na afronding van de reparatie
- [ ] De map met bewijsstukken is niet openbaar
