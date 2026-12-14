<h1>Externe Identitätsanbieter anbinden</h1>

Außer den integrierten GitHub / Google / Microsoft / CaelLabID lässt sich jeder standardkonforme OAuth2-Anbieter anbinden. Geändert wird die Konfiguration im Adminbereich unter „Anmeldemethoden“, nicht im Code.

## Anlegen im Adminbereich

Adminbereich → „Anmeldemethoden“ → Neuen Anbieter anlegen. Felder:

| Feld | Beschreibung |
| --- | --- |
| slug | Wird in der Adresse verwendet: `/auth/<slug>/redirect` |
| Name | Text auf dem Button; den Originalwortlaut auf Englisch angeben (läuft durch `t()`) |
| Typ | Derzeit nur `oauth2` |
| Autorisierungs-URL | Wohin der Browser weitergeleitet wird |
| Token-URL | Wo der Token eingetauscht wird |
| Benutzerdaten-URL | Wo die Profildaten abgerufen werden |
| E-Mail-Listen-URL | Optional; beim Abruf mehrerer E-Mail-Adressen |
| scopes | Durch Leerzeichen getrennt, z. B. `read:user user:email` |
| Feldzuordnung | Welcher Schlüssel ihres JSON die eindeutige ID / E-Mail / den Anzeigenamen / das Profilbild liefert |
| Token-Authentifizierung | `post` (Standard) oder `basic` |

**Die Rückruf-URL hat ein festes Format innerhalb der Site** und wird auf der Verwaltungsseite live mit Kopier-Button angezeigt:

```
https://deine-site/auth/<slug>/callback
```

Trage sie in die Verwaltung der anderen Anwendung ein. Sie muss **byte für byte** übereinstimmen, einschließlich http/https und des abschließenden Schrägstrichs.

## Voreinstellungen

Die Adressen und Feldzuordnungen der vier Anbieter sind in `config/identity-providers.php` voreingestellt und werden beim Anlegen im Adminbereich mitgebracht. Diese Datei zu ändern wirkt sich nur auf die Anfangswerte **beim Anlegen** aus; was bereits im Adminbereich angelegt wurde, richtet sich nach der Datenbank.

| Voreinstellung | Besonderheiten der Feldzuordnung |
| --- | --- |
| GitHub | `subject_field: id`; die E-Mail muss separat über `emails_url` abgerufen werden |
| Google | Liefert `email_verified` |
| Microsoft | Verwendet `sub` als ID, nicht `id` |
| CaelLabID | `avatar` ist ein relativer Pfad innerhalb der Site; ein Präfix muss ergänzt werden |

## Was die Feldzuordnung eigentlich bedeutet

Das zurückgegebene JSON sieht so aus (Beispiel):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

Die Zuordnung füllt man so aus:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` ist die **eindeutige ID** und muss stabil bleiben. Die E-Mail als ID zu verwenden ist falsch — E-Mail-Adressen ändern sich.
- `email_verified_field` leer zu lassen bedeutet, der **zurückgegebenen E-Mail zu vertrauen**. Wenn sie ein Verifizierungsmerkmal haben (z. B. `email_verified: true`), fülle es aus — sonst kann eine unverifizierte E-Mail automatisch in ein bestehendes Konto übernommen werden, was eine Einfallstür für Identitätsdiebstahl wäre.
- Bei **Punktpfaden** wird verschachtelt gelesen (wie `user.email`); die Hinweise auf der Verwaltungsseite zeigen Details.

## Nur verifizierte E-Mails werden zusammengeführt

Wenn die E-Mail des Anbieters **verifiziert** ist und mit der verifizierten E-Mail eines Kontos auf der Site übereinstimmt, wird in dieses Konto zusammengeführt; sonst wird ein neues angelegt.

Diese Regel entscheidet, ob eine E-Mail als Identität über Sites hinweg verwendet werden kann:

- Verifiziert → dieselbe Person, zusammenführen.
- Nicht verifiziert → könnte jemand anderem gehören; eigenes Konto anlegen, nicht zusammenführen.

## Entkoppeln und Konflikte

Unter „Einstellungen“ können Benutzer eine Drittanbieter-Identität entkoppeln. Danach besteht das Konto weiter; man kann sich nur nicht mehr über diesen Einstieg anmelden.

Ein Konto kann mehrere Anbieter binden. Wenn zwei Identitäten auf dieselbe E-Mail zeigen, eine davon aber nie verifiziert wurde, bekommt jede ihr eigenes Konto — das ist beabsichtigt.

## Fallstricke bei eigenen Anbietern

- **PKCE**: Wenn der Anbieter PKCE verlangt (`S256`), muss es beim Anlegen im Adminbereich angekreuzt werden; Nomen erzeugt und prüft den Verifier selbst.
- **Token-Authentifizierung**: GitHub verwendet `post`; manche Dienste akzeptieren nur `Authorization: Basic`. Bei falscher Angabe erscheint `invalid_client`.
- **Trennzeichen der scopes**: Die meisten verwenden Leerzeichen. Einige Dienste verlangen Kommas; dafür braucht es eine eigene Implementierung.
- **Die Benutzerdaten-URL benötigt ein Token**: Nomen sendet automatisch `Authorization: Bearer <token>`.
- **Die Antwort ist kein JSON**: Manche Dienste liefern ein Formularformat oder verlangen einen bestimmten `Accept`-Header; dafür muss ein eigener Adapter geschrieben werden.

## Fehlersuche

Wenn der Anmeldevorgang hängen bleibt, prüfe zuerst, auf welcher Domain der Browser stehen bleibt:

| Steht auf | Bedeutung |
| --- | --- |
| deren Domain | Angelegenheit der Gegenseite: Konto nicht angemeldet, App nicht autorisiert, Rückruf-URL nicht registriert |
| `/auth/<slug>/callback` der eigenen Site, aber 500 | Feldzuordnung oder Token-Austausch fehlerhaft; Fehlerprotokoll prüfen |
| Wieder auf `/login` der eigenen Site, keine Anmeldung | `state` im Rückruf passt nicht, oder die Logik zum Anlegen des Benutzers hat abgelehnt (E-Mail durch eine Richtlinie blockiert) |

Im Protokoll stehen der von der Gegenseite zurückgegebene Statuscode und Fehlertext; es **enthält keine Token**.

## Checkliste

- [ ] Die Rückruf-URL wurde byte für byte in die Verwaltung der Gegenseite übernommen
- [ ] `subject_field` verwendet ein stabiles Feld
- [ ] `email_verified_field` ausgefüllt (sofern die Gegenseite es liefert)
- [ ] Die scopes fragen die E-Mail an (sonst bekommt man sie nicht)
- [ ] Der Anbieter ist im Adminbereich aktiviert
- [ ] Mit einem neuen Konto einmal über den Anbieter angemeldet; Kontoanlage und Anmeldung funktionieren
