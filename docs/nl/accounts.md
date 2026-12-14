<h1>Accounts en aanmelden</h1>

Alles wat een account van registratie tot verwijdering aanraakt: alle betrokken toegangspunten en datastructuren. Wat beheerders moeten weten, staat allemaal hier.

## Registratieproces

```
Formulier invullen → opslaan in pending_registrations → activeringsmail versturen → op de link klikken → users-rij aanmaken → automatisch aanmelden
```

- Het formulier gaat eerst door het e-mailbeleid (`config/email-policy.php`); gereserveerde domeinen en gereserveerde TLD's worden direct afgewezen.
- De leeftijd van toestemming wordt bepaald door `config/consent-age.php`; accounts onder de drempel hebben een voogd nodig.
- Een account blijft maximaal de vervaltijd van de tabel `pending_registrations` in `pending_registrations`; verlopen rijen worden automatisch opgeruimd.
- **De activeringslink bevat een eenmalig token**; het account wordt pas aangemaakt na verificatie.

De activeringspagina is `/activate`; opnieuw verzenden is `POST /activate/send`.

## Aanmeldmethoden

Vijf kernmethoden; de pagina 'Aanmeldmethoden' in het beheer kan elke methode afzonderlijk in- en uitschakelen. Ze staan in `site_settings` als `login.method_*`:

| Methode | Toegangspunt | Afhankelijkheid |
| --- | --- | --- |
| Wachtwoord | `POST /login` | geen |
| E-mailcode | `POST /login/send-code` → `/login/code` | SMTP + een geverifieerd e-mailadres |
| Tijdelijke sleutel | `GET /fast-pass`, `POST /login/temp-key` | de gebruiker genereert die eerst op zijn eigen instellingenpagina |
| Biometrie | `/biometric/auth/options` → `verify` | de browser ondersteunt WebAuthn en de gebruiker heeft een referentie geregistreerd |
| Derden | `/auth/<slug>/redirect` | een provider ingesteld in het beheer |

Plugins kunnen ook nieuwe aanmeldmethoden registreren (de `login.methods`-hook — bijvoorbeeld de codeaanmelding via de endpoint van api-code). Plugin-methoden verschijnen onder 'Meer aanmeldopties' op de aanmeldpagina en kunnen, net als de kernmethoden, als standaard worden ingesteld; een plugin die zijn toegangspunt niet heeft geconfigureerd wordt niet geregistreerd, dus er blijft geen dode optie achter.

**Standaard aanmeldmethode**: de pagina 'Aanmeldmethoden' in het beheer kan er één aanwijzen (`login.default` in `site_settings`), en de aanmeldpagina beveelt die als eerste aan. Wordt de waarde ongeldig (methode uitgeschakeld, provider gestopt, plugin uitgeschakeld), dan valt het automatisch terug op 'ingeschakelde kernmethoden → plugin-methoden'.

**Houd ten minste één bruikbare methode over**: als alles wordt uitgeschakeld, geeft opslaan 422 terug. Aanmelding via derden telt als 'bruikbaar' alleen als, er ten minste één ingeschakelde provider bestaat.

Uitgeschakelde methoden: niet getoond op de pagina, rechtstreeks afgewezen door de eindpunten, geen omwegen.

## Sessies

| Scenario | Geldigheid |
| --- | --- |
| Niet-aangemelde bezoeker | 2 uur (`session_lifetime`) |
| Normale aanmelding | 30 dagen, schuivend; verlengd bij elk bezoek (`login_ttl`) |
| Vanaf de aanmelding | maximaal 90 dagen (`login_max_ttl`) |
| 'Dit is een openbaar apparaat' aangevinkt | browsersessie-cookie, vervalt bij het sluiten van de browser |

**Er is geen optie 'Onthoud me'** (sinds 1.4.1). Langlevende sessies zijn de standaard; alleen openbare apparaten worden gedegradeerd — zo gedragen alle aanmeldmethoden zich hetzelfde.

`last_login_at` wordt alleen geschreven door het succesvolle aanmeldpunt (`AuthController::touchLogin()`); 'Nooit aangemeld' in het beheer betekent simpelweg dat het nooit is geschreven.

## Instellingenpagina's

`/settings` verwijst door naar `/settings/profile`. In totaal vier subpagina's, bereikbaar na aanmelding:

| Subpagina | Wat erin staat |
| --- | --- |
| `/settings/profile` | profiel, avatar, accountgegevens, familie |
| `/settings/security` | e-mail, wachtwoord, verificatiecode-reset, verificatie in twee stappen, TOTP, herstelcodes, biometrie |
| `/settings/access` | koppelingen van aanmeldingen via derden, actieve apparaten, tijdelijke sleutels, alle apparaten |
| `/settings/prefs` | taal, uiterlijk, meldingen |

Oude `/settings#sec-xxx`-links worden afgebeeld op het anker van de bijbehorende subpagina; een OAuth-koppeling komt terug op `/settings/access#sec-identities`.

De eindpunten zijn nog steeds dezelfde, gegroepeerd per functie:

| Functie | Adres |
| --- | --- |
| Profiel (weergavenaam, bio) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Wachtwoord | `POST /settings/password` (er kan een verificatiecode worden verstuurd in plaats van het oude wachtwoord) |
| E-mailbeheer | `/settings/emails/{add,primary,remove,resend,verify}` |
| Apparaten | `POST /settings/devices/revoke`, `revoke-all` |
| Biometrie | `/settings/biometrics`, `/delete` |
| Tijdelijke sleutels | `/settings/temp-keys`, `/generate`, `/delete` |
| Verificatie in twee stappen | `/settings/two-factor/policy`, `/2fa/*` |
| Meldingsschakelaars | `POST /settings/notifications` |
| Taal | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Koppelingen van derden | `POST /settings/identities/unlink` |

## Meerdere e-mailadressen

Een account kan meerdere e-mailadressen bevatten, waarvan één primair:

- De primaire e-mail bepaalt het standaardadres voor aanmelding en meldingen.
- `users.email` is het **legacy-veld**; de echte gegevens leven in `user_emails`.
- Het wijzigen van de primaire e-mail vereist verificatie van het nieuwe adres; de omschakeling gebeurt pas na verificatie.
- Een e-mail wijzigen gebeurt in twee stappen: `pending_email` houdt het nieuwe adres vast, en na verificatie wordt het in `user_emails` geschreven.

**Bij het beoordelen van 'heeft een geverifieerd e-mailadres' moet je naar beide kijken**: `users.email_verified` dekt alleen de primaire e-mail — een kindaccount kan er helemaal geen hebben.

## Apparaten

Apparaten waarmee is aangemeld worden vastgelegd in `user_devices`: `device_id`, naam, IP, UA, eerste/laatste keer gezien, en of het wordt vertrouwd.

- Gebruikers kunnen vanaf de instellingenpagina een enkel apparaat of alle apparaten intrekken.
- Een niet-leeg `trusted_at` betekent dat het apparaat is vertrouwd — wanneer het beleid voor verificatie in twee stappen `new_device` is, wordt aan vertrouwde apparaten geen tweede factor gevraagd.

## Account verwijderen

`POST /activate/delete-account`: verwijdert het account en wist sessies. **Gerelateerde gegevens worden per tabel behandeld**:

- E-mailadressen, apparaten, verificatie in twee stappen, herstelcodes, tijdelijke sleutels: samen verwijderd.
- Activiteitenlogboek, meldingen: bewaard (nodig voor audits), maar niet meer aan een specifiek persoon gekoppeld.
- Koppelingen van derden: verwijderd.
- De eigen tabellen van plugins: door de plugin zelf behandeld (de kern kent ze niet).

Sites die een volledige opschoning willen, moeten na het verwijderen ook de `user_id`-referenties in plugintabellen opschonen.

## Probleemoplossing

| Symptoom | Oorzaak |
| --- | --- |
| Meteen teruggekaatst naar `/activate` na aanmelding | helemaal geen geverifieerd e-mailadres |
| Wachtwoord klopt maar aanmelden mislukt | de pepper is veranderd (de database en `installed.php` matchen niet) |
| Geen verificatiecode ontvangen | SMTP niet geconfigureerd, of de e-mail is door het beleid geblokkeerd |
| Dezelfde browser verschijnt meerdere keren in de apparaatlijst | `device_id` leeft in een cookie; cookies wissen maakt er een nieuw apparaat van |
| Het beheer toont 'nooit aangemeld' | het account heeft nooit `touchLogin()` doorlopen (de paden die direct na registratie aanmelden en dat via de activeringslink schrijven het wel) |

## Checklist

- [ ] Ten minste één aanmeldmethode ingeschakeld
- [ ] SMTP werkt (e-mailcodes en activering zijn er beide van afhankelijk)
- [ ] Accounts zonder geverifieerd e-mailadres worden tegengehouden bij de activeringspagina (niet direct bruikbaar)
- [ ] Sessies van openbare apparaten blijven niet lang bestaan
- [ ] De verwijderingsstroom wist verificatie in twee stappen en herstelcodes
