<h1>E-mail en meldingen</h1>

E-mail heeft twee doelen: **accountgerelateerd** (activering, herstel, verificatiecode voor tweestapsverificatie) en **e-mailkopieën van meldingen binnen de site**. Als SMTP niet is geconfigureerd, worden beide stilzwijgend overgeslagen——de functie is niet kapot, de gebruiker krijgt het alleen niet binnen.

Hoe SMTP wordt ingesteld en SPF/DKIM wordt geconfigureerd, zie [E-mail (SMTP)](integrate/smtp.nomen). Deze pagina behandelt het interne e-mail- en meldingenmechanisme van de site.

## E-mailsjablonen

| E-mail | Trigger | Sjabloon |
| --- | --- | --- |
| Activering | Na registratie | Ingebouwd, knop verwijst naar `/activate` |
| Bevestiging e-mailwijziging | Gebruiker voegt e-mail toe of wijzigt deze | Ingebouwd |
| Wachtwoord resetten | Verzoek van gebruiker | Ingebouwd |
| Verificatiecode voor tweestapsverificatie | Login vereist tweede factor en e-mail is gekozen | Ingebouwd (korte tekst) |
| Herstelticket goedgekeurd | Goedgekeurd door beheerder | Ingebouwd, knop verwijst naar eenmalige link |
| Melding nieuw ticket voor beheerder | Er is een nieuw beroep | Ingebouwd, samengevat per venster |
| Meldingse-mail | Nadat een melding in de site is opgeslagen | Afhankelijk van de meldingsinhoud |

Alle e-mails gaan door `EmailTemplate`: uniforme koptekst (sitenaam, logo), knopstijl, voettekst (merk + ondersteunings-e-mail). **Sitenaam, logo en adres komen allemaal uit de merkconfiguratie**, niet hardcoded in het sjabloon.

Het onderwerpsvoorvoegsel is `EmailTemplate::subjectPrefix()`, met de vorm `[Sitenaam] onderwerp`.

## Wat de gebruiker kan beheren

| Instelling | Waar het staat |
| --- | --- |
| Schakelaar meldingcategorieën | `user_notification_settings` |
| E-mailadres | `user_emails` (het primaire e-mailadres bepaalt het afleveradres) |

Geen record betekent: standaard (verzenden). De gebruiker wijzigt dit in `/settings/notifications`.

## Meldingcategorieën

Meldingen binnen de site zijn er in drie categorieën (`NotificationHelper::CATEGORY_LABELS`):

| Type | Toelichting |
| --- | --- |
| Belangrijke systeemmeldingen | Beveiligingsgerelateerd, **niet beïnvloed door de schakelaar van de gebruiker** |
| Algemene systeemmeldingen | Type site-aankondiging |
| Systeeminteracties | Iemand noemt je, iets van jou wordt afgehandeld, enz. |

Belangrijke meldingen kunnen niet worden uitgeschakeld——uitzetten betekent dat gebruikers berichten zoals「je wachtwoord is gewijzigd」missen.

## Verzendbeperking

| Scenario | Beperking |
| --- | --- |
| Opnieuw verzenden activerings-e-mail | `email_verify_last_sent_at`, hetzelfde adres wordt in korte tijd slechts één keer verzonden |
| Melding nieuw ticket voor beheerder | `admin_notify_window` (standaard 86400 seconden = maximaal één per dag) |

Regel voor ticketmeldingen: wanneer **het eerste** ticket in het venster binnenkomt, wordt er meteen één samenvatting verzonden; tickets daarna in het venster worden alleen opgeslagen en niet verzonden, en worden samen verzonden zodra het volgende venster opent.

## Afgewezen adressen

`config/email-policy.php` blokkeert reservoirdomeinen en reservoirdomeinnamen op het hoogste niveau (TLD's) (`example.com`, `.test`, `.invalid` enz.). Geblokkeerde adressen krijgen **dezelfde tekst**, zonder per domein verschillende redenen.

Extra domeinen die je niet wilt ontvangen:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Problemen met niet-verzonden e-mail oplossen

1. Controleer of `smtp.host` in `.env` / `installed.php` niet leeg is.
1. Zoek in het foutenlogboek naar `SMTP` of `mail` en bekijk het verbindingsresultaat en de foutcode.
1. Probeer het één keer los van de opdrachtregel met `swaks` (de opdracht staat in [SMTP](integrate/smtp.nomen)).
1. Komt de ontvanger in de spammap terecht? Controleer SPF / DKIM / DMARC.

**De pagina toont altijd「Verzonden」**, ongeacht of het werkelijk is verzonden——dit voorkomt dat het bestaan van een e-mailadres wordt gepolst via「wel of niet verzonden」. Je kunt het dus alleen aan de hand van logboeken beoordelen.

## E-mailsjablonen wijzigen

De kernsjablonen staan in `src/EmailTemplate.php` (structuur) en in de e-mailtekst van de controllers. Wijzig teksten via `t()`-sleutels, verander de strings niet direct: e-mails moeten de taal volgen.

```php
$subject = t('Your password was changed');
```

## Valkuilen

- **`from_email` komt niet overeen met het SMTP-account**: door de ontvanger geweigerd.
- **Relatieve links in e-mails**: gebruikers openen dan `http://localhost/...`. Bouw links altijd met `base_url` tot absolute adressen.
- **Grote bijlagen**: stop bewijsstukken niet in e-mails, stuur alleen links.
- **Gevoelige informatie in meldingse-mails**: e-mails kunnen worden doorgestuurd; schrijf in de meldingstekst alleen「wat er is gebeurd」, niet de details.

## Checklist

- [ ] SMTP is geconfigureerd en er is een e-mail ontvangen op een echt adres
- [ ] Het onderwerpsvoorvoegsel toont de sitenaam, niet de standaardwaarde
- [ ] Links in e-mails zijn absolute adressen en openen correct
- [ ] Belangrijke meldingen zijn niet uitgeschakeld door de schakelaar van de gebruiker
- [ ] Geweigerde domeinen zijn naar behoefte toegevoegd
- [ ] Er is geen SMTP-authenticatiefout in het foutenlogboek
