<h1>Open platform</h1>

Een selfservice-ingang voor apps van derden: ontwikkelaars registreren zich, maken OAuth-apps aan en wijzigen callback-adres en scopes. **Apps kunnen ook zonder installatie in het beheerpaneel worden aangemaakt**;  de `OAuthClients` van de kern hangt niet af van plugins.

## Waar hij wordt ingeschakeld

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Wijzigbaar vanaf de pagina «Toegangspunt» in het beheerpaneel. Standaardadres `/open`.

## Wat ontwikkelaars kunnen doen

| Adres | Functie |
| --- | --- |
| `/open` | Startpagina van het portaal |
| `/open/dashboard` | Mijn apps |
| `/open/apps/create` | App maken |
| `/open/apps/{clientId}` | Details, configuratie wijzigen, secret resetten, verwijderen |
| `/open/settings` | Ontwikkelaarsprofiel |

Beheerders zien alle apps op de pagina «Apps» in het beheerpaneel en kunnen ontwikkelaarsaccounts op de pagina «Ontwikkelaars» activeren of deactiveren.

## Na het uitschakelen

De apps blijven bestaan en kunnen nog steeds autoriseren; ontwikkelaars zien alleen de beheerinterface niet meer. De autorisatie- en tokenstromen van de kern worden helemaal niet beïnvloed.

## Details

Datatabellen, routenlijst, valkuilen: zie [Officieel plugin / Open Platform](plugins/open-platform.nomen). Hoe aangesloten partijen deze apps gebruiken om identiteit te verkrijgen: zie [OpenID Connect](oidc.nomen).
