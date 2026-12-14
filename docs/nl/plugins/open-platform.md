<h1>Open Platform: ontwikkelaarsportaal</h1>

Een selfservice-ingang voor applicaties van derden: registreer je als ontwikkelaar, maak OAuth-apps, bekijk je eigen apps en wijzig de callback-URL en scopes. Zonder dit plugin te activeren kunnen beheerders nog steeds apps aanmaken op de pagina «Apps» in het beheerspaneel — de kern `OAuthClients` is niet afhankelijk van de plugin.

## Installatie

Wordt met het pakket meegeleverd en is standaard ingeschakeld. Wil je het niet, verwijder het dan uit `enabled`: `/open` verdwijnt meteen en bestaande apps kunnen gewoon blijven autoriseren.

## Configuratie

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Wijzigbaar via de pagina «Toegangspunten» in het beheerspaneel.

## Welke adressen het opent

| Adres | Voor wie | Functie |
| --- | --- | --- |
| `GET /open` | Publiek | Startpagina van het portaal, laat zien wat er kan |
| `GET /open/dashboard` | Ingelogd | Lijst van mijn apps |
| `GET /open/settings` | Ingelogd | Ontwikkelaarsprofiel |
| `POST /open/register` | Ingelogd | Registreren als ontwikkelaar |
| `POST /open/profile` | Ingelogd | Ontwikkelaarsprofiel wijzigen |
| `GET/POST /open/apps/create` | Ingelogd | Nieuwe app aanmaken |
| `GET /open/apps/{clientId}` | Ingelogd | App-details |
| `POST /open/apps/{clientId}/update` | Ingelogd | Callback-URL, scopes en naam wijzigen |
| `POST /open/apps/{clientId}/reset-secret` | Ingelogd | Secret opnieuw instellen (de oude verliest direct zijn geldigheid) |
| `POST /open/apps/{clientId}/delete` | Ingelogd | App verwijderen |

Er is ook een pagina «Ontwikkelaars» (`/admin/developers`) in het beheerspaneel, waar de beheerder alle ontwikkelaars kan zien en elk account kan activeren of deactiveren.

## Gegevens

| Tabel | Wat wordt er opgeslagen |
| --- | --- |
| `developers` | Ontwikkelaarsprofielen: eigenaar-account, naam, pictogram, hash van API-token, status |
| `oauth_clients` | De app zelf (kern-tabel); `developer_id` verwijst naar de ontwikkelaar |

Ontwikkelaars zien alleen apps waarvan de `developer_id` van henzelf is. **Die eigendomscontrole zit in de plugin**, de kern bemoeit zich er niet mee.

## Taakverdeling met de kern

| Taak | Wie doet het |
| --- | --- |
| Apps aanmaken / wijzigen / verwijderen | De plugin (ook mogelijk vanuit het beheerspaneel) |
| Autorisatiepagina, codes uitgeven, token ruilen | Kern `OAuthController` |
| Autorisatieregistratie van de gebruiker | Kern `user_authorizations` |
| Kolom «Ontwikkelaar» in de app-lijst | De plugin vult die aan via de hook `admin.apps.list` |

Dus na het uitschakelen van de plugin blijven de apps bestaan en kunnen ze autoriseren; alleen zien de ontwikkelaars zelf de beheerinterface niet meer.

## Valkuilen

- **Het secret wordt maar één keer getoond**. Na het opnieuw instellen verliest het oude secret direct zijn geldigheid en valt de aansluiting weg — waarschuw de gebruiker vóór het opnieuw instellen.
- **De callback-URL moet byte-voor-byte overeenkomen**. Na een wijziging in het portaal moet je de aangesloten partij laten weten die ook aan te passen; anders krijg je `invalid_grant`.
- **Ontwikkelaar ≠ beheerder**. Ontwikkelaars kunnen apps aanmaken, maar komen niet in het beheerspaneel; de beheerder kan de configuratie van elke app wijzigen.
- **Een app verwijderen herroept reeds uitgegeven tokens niet**. Zelfs na het verwijderen van de app blijven de access\_tokens die gebruikers al hebben ontvangen geldig tot hun vervaldatum.

## Controlelijst

- [ ] `base_path` botst niet met andere routes
- [ ] De startpagina van het portaal is te openen
- [ ] Met een normaal account de reeks «Registreren als ontwikkelaar → App aanmaken → Secret verkrijgen» doorlopen
- [ ] De autorisatiepagina van de nieuwe app bevestigt normaal
