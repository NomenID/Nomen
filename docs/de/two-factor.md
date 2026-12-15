<h1>Zwei-Faktor-Verifizierung</h1>

Zwei Ebenen: die Website-Richtlinie (Admin-Bereich) und die Benutzerrichtlinie (Einstellungen-Seite). **Beide gelten gleichzeitig, die strengere gewinnt**.

## Website-Richtlinie

Admin-Bereich → „Einstellungen" → „Zwei-Faktor-Verifizierung beim Anmelden", gespeichert in `security.login_2fa` in `site_settings`:

| Wert | Verhalten |
| --- | --- |
| `off` (Standard) | Kein zweiter Verifizierungsschritt |
| `new_device` | Der zweite Faktor ist nur erforderlich, wenn das aktuelle Gerät kein vertrauenswürdiges Gerät ist |
| `every_login` | Bei jeder Anmeldung erforderlich |

**Vor dem Aktivieren prüfen**: die Website hat SMTP konfiguriert, Benutzer haben bereits TOTP eingerichtet oder Drittanbieter-Konten gebunden. Sonst haben Benutzer unter Umständen gar keinen brauchbaren zweiten Faktor — in dem Fall lässt das System sie durch (siehe „Degradierung" unten), das Aktivieren wäre also zwecklos.

## Benutzerrichtlinie

Auf der Einstellungen-Seite kann man „Nur auf neuen Geräten verifizieren" oder „Bei jeder Anmeldung verifizieren" wählen (`POST /settings/two-factor/policy`).

Bei „Bei jeder Anmeldung verifizieren" muss das Konto mindestens einen brauchbaren zweiten Faktor haben, sonst**verweigert das Backend das Speichern** — damit man sich nicht selbst aussperrt.

Ist die Website-Richtlinie `off`, greift die Benutzerrichtlinie nicht.

## Zweiter Faktor

Im Admin-Bereich kann man unter „Anmeldemethoden" → „Zwei-Faktor-Methoden" eine Kategorie websiteweit abschalten; standardmäßig ist alles aktiviert. Ein Faktor erscheint nur, wenn das Konto ihn tatsächlich besitzt. Wiederherstellungscodes sind von den Schaltern nicht betroffen und bleiben immer die Rückfallebene.

Eine bereits als erster Faktor verwendete Art erscheint nicht erneut (wer sich mit Passwort anmeldet, wird im zweiten Schritt nicht wieder nach dem Passwort gefragt; wer sich mit GitHub anmeldet, dem wird im zweiten Schritt GitHub nicht erneut angeboten).

| Faktor | Bedingung | Wo er lebt |
| --- | --- | --- |
| E-Mail-Code | SMTP verfügbar + Konto hat eine verifizierte E-Mail | Keiner (temporäre Codes laufen über die Sitzung) |
| Authenticator-App (TOTP) | Vom Benutzer auf der Einstellungen-Seite aktiviert | `user_totp_secrets` |
| Wiederherstellungscodes | Erzeugt und es sind noch ungenutzte übrig | `user_recovery_codes` |
| Passwort | Nur verfügbar, wenn der erste Faktor kein Passwort ist | `users.password_hash` |
| Drittanbieter-Konto | Anbieter aktiviert + Konto gebunden + im Admin-Bereich nicht abgeschaltet | `user_identities` |

### Drittanbieter-Konto als zweiter Faktor

Wählt der Benutzer diese Option, springt er zur Autorisierung beim Anbieter; bei der Rückkehr werden nur Identitäten akzeptiert, die**bereits an das aktuelle Konto gebunden** sind; es wird kein Konto angelegt und nichts automatisch gebunden. Die eigene Sicherheitsstärke des Anbieters bestimmt die Stärke dieses Schritts.

### Degradierung: durchlassen, wenn kein brauchbarer Faktor vorhanden ist

Das ist**bewusste Absicht**, kein Fehler: ist auf der Website `every_login` aktiv, hat der Benutzer aber kein TOTP, keine E-Mail, keine Wiederherstellungscodes und kein gebundenes Drittanbieter-Konto, würde eine harte Sperre den Menschen aussperren. In diesem Fall wird also einfach durchgelassen.

Der Preis: **websiteweite Zwei-Faktor-Verifizierung heißt nicht, dass alle geschützt sind**. Für echten Schutz TOTP verwenden oder E-Mail-Verifizierung erzwingen.

## TOTP einrichten

Einstellungen-Seite → „Zwei-Faktor-Verifizierung" → „Authenticator-App":

1. Der Server erzeugt ein Secret und einen `otpauth://`-Link (`/2fa/totp/setup`).
1. Die Seite zeigt einen QR-Code (im Browser gezeichnet, wenn das `totp-qr`-Plugin installiert ist) und das Secret zur manuellen Eingabe.
1. Der Benutzer gibt einen 6-stelligen dynamischen Code ein; nachdem `/2fa/totp/verify` ihn geprüft und `verified = 1` gesetzt hat, ist TOTP offiziell aktiviert.
1. Auch das Deaktivieren (`/2fa/totp/disable`) erfordert eine Identitätsbestätigung.

Pro Konto wird nur ein Datensatz geführt. Das Secret liegt in `user_totp_secrets`;**wer diese Zeile löscht, schaltet die Zwei-Faktor-Verifizierung ab**.

## Wiederherstellungscodes

```bash
# Erzeugen (Passwortbestätigung erforderlich)
curl -X POST https://deine-site/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 auf einmal, je 12 Zeichen,**werden nur einmal angezeigt**.
- Eine neue Charge zu erzeugen löscht die alte.
- Jeder Code ist nur einmal verwendbar; nach Gebrauch wird `used_at` geschrieben.
- Erzeugen wie Löschen erfordern die Passworteingabe; im Kontowiederherstellungsmodus wird das übersprungen (das alte Passwort ist ja genau das Problem).

Wiederherstellungscodes sind**nur ein zweiter Faktor für die Anmeldung**, keine Kontowiederherstellung. Ist ein Konto komplett unzugänglich, nutze [Kontowiederherstellung](recovery.nomen).

## Sitzungen mit ausstehender Verifizierung

Wenn der erste Faktor durch ist, aber ein zweiter Faktor verlangt wird, wird eine `2fa_pending`-Sitzung geschrieben, gültig für `two_factor_pending_ttl` (Standard 600 Sekunden). Bei Zeitüberschreitung oder Browserwechsel muss man sich neu anmelden.

Die Sitzung trägt auch ein Konto-Snapshot: wer auf der Zwei-Faktor-Seite „Nicht verifizierbar" anklickt, nimmt es mit in den Beschwerdeprozess, der Benutzer muss Benutzername und E-Mail nicht erneut ausfüllen.

## Die vollständige Anmeldekette

```
POST /login
  ├─ Passwort korrekt, Site-Richtlinie off        → Sitzung anlegen, fertig
  ├─ Zweiter Faktor erforderlich
  │    ├─ TOTP vorhanden        → /2fa/verify (Code eingeben)
  │    ├─ E-Mail vorhanden         → /2fa/verify (Code senden)
  │    ├─ Drittanbieter-Konto vorhanden   → zum Anbieter springen, nach Bestätigung zurückkehren und abschließen
  │    ├─ Wiederherstellungscode vorhanden       → /2fa/verify (Wiederherstellungscode eingeben)
  │    └─ Nichts davon vorhanden     → durchlassen
  └─ Passwort falsch            → Fehlversuch zählen, ab Schwelle CAPTCHA verlangen
```

## Stolperfallen

- **Website hat `every_login` aktiv, aber niemand hat TOTP eingerichtet**: als wäre es aus.
- **Im Admin-Bereich wurde eine Kategorie abgeschaltet und das Konto hat keinen anderen brauchbaren Faktor**: es greift die Degradierung oben, Durchlass.
- **SMTP ist down und der E-Mail-Code-Pfad ist gekappt**: dem Benutzer bleiben nur TOTP, Wiederherstellungscodes oder ein gebundenes Drittanbieter-Konto.
- **Wiederherstellungscodes werden einmal angezeigt**: hat der Benutzer sie nicht gespeichert, bleibt nur die Neuerzeugung, und die erfordert eine Anmeldung — harte Sperre.
- **`two_factor_pending_ttl` zu kurz**: wer den Code etwas langsam eintippt, läuft in die Zeitüberschreitung; es wirkt wie „Code war richtig, trotzdem zurück zur Anmeldeseite".

## Prüfliste

- [ ] Vor dem Aktivieren der Website-Richtlinie prüfen, dass SMTP verfügbar ist oder ein Benutzer TOTP eingerichtet hat
- [ ] Mindestens ein Administratorkonto hat TOTP eingerichtet und die Wiederherstellungscodes gespeichert
- [ ] Die Seite `/2fa/verify` zeigt den QR-Code korrekt an
- [ ] Wiederherstellungscodes direkt nach der Erzeugung speichern (werden nur einmal angezeigt)
- [ ] Das Abschalten der Zwei-Faktor-Verifizierung erfordert eine Identitätsbestätigung
