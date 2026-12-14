<h1>Open Platform: Entwicklerportal</h1>

Ein Selbstbedienungszugang für Anwendungen von Drittanbietern: als Entwickler registrieren, OAuth-Apps erstellen, eigene Apps ansehen, Callback-Adresse und Scopes ändern. Auch ohne dieses Plugin kann der Administrator weiterhin Apps im Bereich „Apps“ im Admin-Panel anlegen — der Kern `OAuthClients` hängt nicht vom Plugin ab.

## Installation

Wird mit dem Paket ausgeliefert und ist standardmäßig aktiviert. Wenn du es nicht willst, entferne es aus `enabled` — `/open` verschwindet sofort, bestehende Apps können weiterhin normal autorisieren.

## Konfiguration

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Änderbar über die Seite „Endpunkte“ im Admin-Panel.

## Welche Adressen werden geöffnet

| Adresse | Für wen | Zweck |
| --- | --- | --- |
| `GET /open` | Öffentlich | Startseite des Portals, zeigt, was möglich ist |
| `GET /open/dashboard` | Angemeldet | Liste meiner Apps |
| `GET /open/settings` | Angemeldet | Entwicklerprofil |
| `POST /open/register` | Angemeldet | Als Entwickler registrieren |
| `POST /open/profile` | Angemeldet | Entwicklerprofil ändern |
| `GET/POST /open/apps/create` | Angemeldet | Neue App anlegen |
| `GET /open/apps/{clientId}` | Angemeldet | App-Details |
| `POST /open/apps/{clientId}/update` | Angemeldet | Callback-Adresse, Scopes und Name ändern |
| `POST /open/apps/{clientId}/reset-secret` | Angemeldet | Secret zurücksetzen (das alte verliert sofort seine Gültigkeit) |
| `POST /open/apps/{clientId}/delete` | Angemeldet | App löschen |

Im Admin-Panel gibt es außerdem die Seite „Entwickler“ (`/admin/developers`), auf der der Administrator alle Entwickler einsehen und einzelne Konten aktivieren oder deaktivieren kann.

## Daten

| Tabelle | Inhalt |
| --- | --- |
| `developers` | Entwicklerprofile: zugehöriges Konto, Name, Symbol, API-Token-Hash, Status |
| `oauth_clients` | Die App selbst (Kern-Tabelle); `developer_id` verweist auf den Entwickler |

Entwickler sehen nur Apps, deren `developer_id` auf sie selbst zeigt. **Diese Zuordnung passiert im Plugin**, der Kern kümmert sich nicht darum.

## Arbeitsteilung mit dem Kern

| Aufgabe | Wer macht es |
| --- | --- |
| Apps anlegen / ändern / löschen | Plugin (auch aus dem Admin-Panel möglich) |
| Autorisierungsseite, Codes ausgeben, Token tauschen | Kern `OAuthController` |
| Autorisierungsaufzeichnungen der Benutzer | Kern `user_authorizations` |
| Spalte „Entwickler“ in der App-Liste | Plugin ergänzt sie über den Hook `admin.apps.list` |

Nach dem Deaktivieren des Plugins bleiben die Apps also erhalten und können weiter autorisieren — nur die Entwickler sehen ihre Verwaltungsoberfläche nicht mehr.

## Stolperfallen

- **Das Secret wird nur einmal angezeigt**. Nach dem Zurücksetzen verliert das alte Secret sofort seine Gültigkeit und die Verbindung bricht ab — erinnere den Benutzer vor dem Zurücksetzen daran.
- **Die Callback-Adresse muss bytegenau übereinstimmen**. Nach Änderungen im Portal muss die Gegenseite informiert und synchron geändert werden, sonst gibt es `invalid_grant`.
- **Entwickler ≠ Administrator**. Entwickler können Apps anlegen, aber nicht ins Admin-Panel; der Administrator kann die Konfiguration jeder App ändern.
- **Das Löschen einer App widerruft bereits ausgestellte Tokens nicht**. Auch nach dem Löschen der App bleiben bereits ausgestellte access\_tokens bis zum Ablauf ihrer Gültigkeit verwendbar.

## Checkliste

- [ ] `base_path` kollidiert mit keiner anderen Route
- [ ] Die Portal-Startseite lässt sich öffnen
- [ ] Mit einem normalen Konto den Ablauf „Als Entwickler registrieren → App anlegen → Secret erhalten“ durchspielen
- [ ] Die Autorisierungsseite der neuen App bestätigt normal
