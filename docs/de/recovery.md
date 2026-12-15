<h1>Kontowiederherstellung</h1>

Der letzte Ausweg, wenn Passwort, E-Mail und Zwei-Faktor-Verifizierung alle verloren sind. **Es ist ein manueller Prüfprozess, keine automatische Zurücksetzung** – das ist bewusste Gestaltung: Eine automatische Zurücksetzung würde Social Engineering Tür und Tor öffnen.

## Ablauf

```
Benutzer stellt Antrag  →  Ticket pending  →  Administrator prüft
                                 ├─ Ablehnung → rejected (Benutzer sieht eine einheitliche Antwort, ohne den Grund zu erfahren)
                                 └─ Genehmigung → approved, einmaligen Wiederherstellungslink senden (7 Tage)
                                            ↓
                                     Benutzer klickt den Link → erzwungene Sicherheitswiederherstellung
                                            ↓
                                     completed (neues Passwort + neue Zwei-Faktor-Authentifizierung)
```

## Nutzerseite

Einstieg: `/recovery`.

1. Kontoinformationen ausfüllen (Benutzername, mögliche E-Mail, bei der Registrierung angegebenes Geburtsdatum/Geschlecht usw.).
1. Kontaktdaten hinterlassen.
1. Belegmaterial hochladen (optional, höchstens 5 Bilder, je 1 MB).
1. Absenden.

Nach dem Absenden gelangt man zu `/recovery/sent`; **es wird dieselbe Meldung gezeigt, egal ob das Ticket tatsächlich existiert** – um das Ausspähen von Konten zu verhindern.

Zugehörige Schnittstellen:

| Pfad | Zweck |
| --- | --- |
| `POST /recovery` | Beschwerde einreichen |
| `POST /recovery/upload` | Belegmaterial hochladen (zwischengespeichert) |
| `GET /recovery/ticket` | Eigenen Ticketstatus abfragen |
| `GET /recovery/secure` | Die über den Einmal-Link erreichbare Seite zur Sicherheitswiederherstellung |
| `POST /recovery/secure/finish` | Neues Passwort / neue Zwei-Faktor-Verifizierung absenden und den Wiederherstellungsmodus beenden |

## Adminseite

Die „Wiederherstellung“-Seite im Backend listet Tickets auf und zeigt:

- Die vom Nutzer ausgefüllten Angaben sowie **den Abgleich mit der Datenbank** (ob Geburtsdatum/Geschlecht übereinstimmen: `birth_date_match` / `gender_match`).
- Das hochgeladene Belegmaterial.
- Welche nutzbaren Faktoren das Konto noch hat (Passwort vorhanden? verifizierte E-Mail? TOTP?) – die Grundlage für die Glaubwürdigkeitsprüfung.

Prüfaktionen laufen über etwas wie `POST /admin/recovery/{unid}/{approve,reject}`; Tickets werden über die UNID adressiert, die automatisch hochzählende id wird nie offengelegt.

Nach der Freigabe sendet das System eine E-Mail mit einem Einmal-Link; der Link enthält den Hash des Tokens und **verfällt nach einmaliger Verwendung**.

## Wiederherstellungsmodus

Nachdem der Nutzer den Link geöffnet hat, wechselt das Konto in den „Wiederherstellungsmodus“:

- Alle **GET-Seiten** außer denen, die für die Wiederherstellung nötig sind, werden per 302 zu `/recovery/secure` umgeleitet.
- POST / AJAX wird nicht blockiert (die Wiederherstellungsaktionen selbst sind POSTs).
- Freigabeliste: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Diesen Zustand in einem Plugin erkennen:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // Dieses Konto durchläuft eine erzwungene Wiederherstellung – sollen die eigenen Endpunkte des Plugins ablehnen?
}
```

Nach Abschluss der Wiederherstellung wird `completed` gesetzt und der Wiederherstellungsmodus aufgehoben.

## Daten

`account_recovery_requests`:

| Feld | Beschreibung |
| --- | --- |
| `unid` | Externe Kennung, von den Backend-URLs verwendet |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Ergebnis des Abgleichs zwischen Nutzereingabe und Datenbank |
| `recovery_token_hash` | Token-Hash des Einmal-Links |
| `recovery_token_expires_at` | 7 Tage |
| `recovery_token_used_at` | Zeitpunkt der Verwendung |
| `admin_note` / `reviewed_by` / `reviewed_at` | Prüfprotokoll |

Die Belegdateien liegen unter `public/assets/recovery/`; **nur Administratoren haben Zugriff** – nicht in ein öffentliches Verzeichnis legen.

## Ratenbegrenzung

| Posten | Standard |
| --- | --- |
| Beschwerden pro IP | 5 pro Stunde |
| Uploads pro IP | 40 pro Stunde |
| Bereinigung zwischengespeicherter Bilder | Löschen, wenn nicht innerhalb von 2 Stunden abgesendet |
| Einmal-Link | 7 Tage |

Alles in `recovery_*` in `config/app.php`.

## Stolperfallen

- **Das Belegverzeichnis muss beschreibbar, aber nicht ausführbar sein**: `public/assets/recovery/` akzeptiert kein `.php`.
- **Keine Ticketdetails in die E-Mail**: E-Mails werden weitergeleitet. Nur den Link senden.
- **E-Mail-Clients laden den Einmal-Link vorab**: Manche Firmen-Mail-Clients laden Links vorab und verbrauchen dadurch das Token. Abhilfe: Der Link führt zuerst auf eine Bestätigungsseite, und das Token wird erst beim Klick auf den Button verbraucht.
- **Zwei Personen sollten prüfen**: Bei Einzelprüfung ist das Social-Engineering-Risiko hoch; kleine Seiten mögen es so hinnehmen, aber dieser Kompromiss sollte bewusst sein.
- **Alte Sitzungen werden nach der Wiederherstellung nicht gelöscht**: Der Nutzer könnte in anderen Browsern noch angemeldet sein; andere Sitzungen am Ende der Wiederherstellung beenden.

## Checkliste

- [ ] Die Beschwerdeseite lässt sich absenden und Belegmaterial hochladen
- [ ] Das Ticket ist im Backend sichtbar und die Abgleichsergebnisse stimmen
- [ ] Nach Freigabe kommt die E-Mail an und der Link funktioniert genau einmal
- [ ] Im Wiederherstellungsmodus werden normale Seiten tatsächlich blockiert
- [ ] Nach Abschluss der Wiederherstellung wird der Modus aufgehoben
- [ ] Das Belegverzeichnis ist nicht öffentlich
