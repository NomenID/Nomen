<h1>Offene Plattform</h1>

Ein Self-Service-Eingang für Drittanbieter-Apps: Entwickler registrieren sich, legen OAuth-Apps an, ändern Callback-Adresse und Scopes. **Apps lassen sich auch ohne Installation im Backend anlegen**;  der Core-`OAuthClients` hängt nicht von Plugins ab.

## Wo es aktiviert wird

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Auf der Seite „Zugangspunkt" im Backend änderbar. Standardadresse `/open`.

## Was Entwickler können

| Adresse | Funktion |
| --- | --- |
| `/open` | Portal-Startseite |
| `/open/dashboard` | Meine Apps |
| `/open/apps/create` | Neue App anlegen |
| `/open/apps/{clientId}` | Details, Konfiguration ändern, secret zurücksetzen, löschen |
| `/open/settings` | Entwicklerprofil |

Administratoren sehen alle Apps auf der „Apps"-Seite im Backend und können Entwicklerkonten auf der „Entwickler"-Seite aktivieren oder deaktivieren.

## Nach dem Deaktivieren

Die Apps bleiben bestehen und können weiter autorisieren; nur sehen Entwickler die Verwaltungsoberfläche nicht mehr. Die Autorisierungs- und Token-Abläufe im Core sind davon völlig unberührt.

## Details

Datentabellen, Routenliste, Stolperfallen: siehe [Offizielles Plugin / Open Platform](plugins/open-platform.nomen). Wie angebundene Dienste diese Apps zur Identitätsermittlung nutzen: siehe [OpenID Connect](oidc.nomen).
