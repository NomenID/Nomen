<h1>Externe identiteitsproviders koppelen</h1>

Naast de ingebouwde GitHub / Google / Microsoft / CaelLabID kun je elke standaard OAuth2-provider koppelen. De configuratie wijzig je in het admin-gedeelte "Aanmeldmethoden", niet in code.

## Aanmaken in het admin-gedeelte

Admin-gedeelte → "Aanmeldmethoden" → Nieuwe provider. Velden:

| Veld | Beschrijving |
| --- | --- |
| slug | Gebruikt in de URL. `/auth/<slug>/redirect` |
| Naam | Tekst op de knop; schrijf de originele Engelse frase (die gaat door `t()`) |
| Type | Momenteel alleen `oauth2` |
| Autorisatie-URL | Waar de browser naartoe wordt gestuurd |
| Token-URL | Waar tokens worden uitgewisseld |
| URL gebruikersgegevens | Waar het profiel wordt opgehaald |
| URL e-maillijst | Optioneel; gebruikt bij het ophalen van meerdere e-mails |
| scopes | Door spaties gescheiden, bijv. `read:user user:email` |
| Veldmapping | Welke sleutel van hun JSON de unieke ID / e-mail / weergavenaam / avatar is |
| Token-authenticatiemethode | `post` (standaard) of `basic` |

**De callback-URL heeft een vaste vorm binnen de site**; hij wordt live op de beheerpagina getoond met een kopieerknop:

```
https://jouw-site/auth/<slug>/callback
```

Vul hem in bij het admin-gedeelte van de andere app. Hij moet **byte voor byte** overeenkomen, inclusief http/https en de schuine streep aan het eind.

## Voorinstellingen

De URL's en veldmapping van de vier providers staan vooraf ingesteld in `config/identity-providers.php` en worden ingevuld wanneer je in het admin-gedeelte een nieuwe aanmaakt. Dit bestand bewerken heeft alleen invloed op de beginwaarden **bij het aanmaken**; wat al in het admin-gedeelte is aangemaakt, volgt de database.

| Voorinstelling | Opmerkingen over veldmapping |
| --- | --- |
| GitHub | `subject_field: id`; de e-mail moet apart worden opgehaald via `emails_url` |
| Google | Biedt `email_verified` |
| Microsoft | Gebruikt `sub` als ID, niet `id` |
| CaelLabID | `avatar` is een relatief pad binnen de site; er moet een voorvoegsel worden toegevoegd |

## Wat veldmapping in de praktijk betekent

De JSON die zij teruggeven, ziet er zo uit (voorbeeld):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

De mapping vul je zo in:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` is de **unieke ID** en moet stabiel blijven. De e-mail als ID gebruiken is verkeerd — e-mails veranderen.
- `email_verified_field` leeg laten betekent dat je de e-mail die zij teruggeven **vertrouwt**. Als zij een verificatiemarkering hebben (bijv. `email_verified: true`), vul die dan in — anders kan een niet-geverifieerde e-mail automatisch worden samengevoegd met een bestaand account, wat een opening voor identiteitsdiefstal oplevert.
- Wanneer een veld een **pad met punten** is, wordt het genest uitgelezen (zoals `user.email`); zie de hints op de beheerpagina.

## Alleen geverifieerde e-mails worden samengevoegd

Wanneer de e-mail van de koppeling **geverifieerd** is en overeenkomt met de geverifieerde e-mail van een account op de site, wordt hij samengevoegd met dat account; anders wordt er een nieuw account aangemaakt.

Deze regel bepaalt of je een e-mail als identiteit over sites heen kunt gebruiken:

- Geverifieerd → zelfde persoon, samenvoegen.
- Niet geverifieerd → mogelijk door iemand anders aangemeld; maak een apart account, niet samenvoegen.

## Ontkoppelen en conflicten

Gebruikers kunnen een externe identiteit ontkoppelen in "Instellingen". Na het ontkoppelen blijft het account bestaan; je kunt er alleen niet meer via die ingang inloggen.

Eén account kan aan meerdere providers zijn gekoppeld. Als twee identiteiten naar dezelfde e-mail verwijzen maar een daarvan nooit is geverifieerd, krijgt elk een eigen account — dat is verwacht gedrag.

## Valkuilen bij aangepaste providers

- **PKCE**: als de provider PKCE vereist (`S256`), vink dat aan bij het aanmaken in het admin-gedeelte; Nomen genereert en controleert de verifier zelf.
- **Token-authenticatiemethode**: GitHub gebruikt `post`; sommige services accepteren alleen `Authorization: Basic`. Bij een verkeerde instelling krijg je `invalid_client`.
- **Scheidingsteken voor scopes**: de overgrote meerderheid gebruikt spaties. Een paar services willen komma's; die moeten naar een aangepaste implementatie.
- **De URL voor gebruikersgegevens heeft een token nodig**: Nomen stuurt automatisch `Authorization: Bearer <token>` mee.
- **De terugkeer is geen JSON**: sommige services geven een formulierindeling terug of vereisen een specifieke `Accept`-header; daarvoor moet je een aparte adapter schrijven.

## Problemen oplossen

Als de aanmeldstroom vastloopt, kijk eerst op welk domein de browser blijft hangen:

| Waar het stopt | Betekenis |
| --- | --- |
| Hun domein | Hun kant: het account is niet aangemeld, de app is niet geautoriseerd, of de callback-URL is niet geregistreerd |
| De `/auth/<slug>/callback` van jouw site maar 500 | Veldmapping of token-uitwisseling klopt niet; controleer het foutenlogboek |
| Terug bij de `/login` van jouw site, aanmelding niet geslaagd | De `state` in de callback komt niet overeen, of de logica voor het aanmaken van gebruikers heeft geweigerd (de e-mail is geblokkeerd door een beleid) |

Het logboek bevat de statuscode en foutinhoud die zij teruggeven; het **bevat nooit tokens**.

## Checklist

- [ ] De callback-URL is byte voor byte ingevuld in hun admin-gedeelte
- [ ] `subject_field` gebruikt een stabiel veld
- [ ] `email_verified_field` is ingevuld (als zij het leveren)
- [ ] De scopes vragen de e-mail aan (anders krijg je de email niet)
- [ ] Deze provider is ingeschakeld in het admin-gedeelte
- [ ] Eenmalig ingelogd met een nieuw account via hen; bevestigd dat zowel accountaanmaak als aanmelden werkt
