<h1>Konten und Anmeldung</h1>

Vom Registrieren bis zum Löschen durchläuft ein Konto alle Einstiegspunkte und Datenstrukturen, die hier beschrieben sind. Alles, was der Betrieb wissen muss, steht in dieser Seite.

## Registrierungsablauf

```
Formular ausfüllen → in pending_registrations speichern → Aktivierungs-E-Mail senden → Link anklicken → users-Zeile anlegen → automatisch anmelden
```

- Das Formular wird zuerst durch die E-Mail-Richtlinie (`config/email-policy.php`) geprüft; gesperrte Domains und gesperrte TLDs werden direkt abgelehnt.
- Die Altersfreigabe richtet sich nach `config/consent-age.php`; Konten unter der Altersschwelle benötigen eine erziehungsberechtigte Person.
- Konten bleiben höchstens so lange in `pending_registrations`, wie die Ablaufzeit von `pending_registrations` erlaubt; danach werden sie automatisch gelöscht.
- **Der Aktivierungslink enthält ein Einmal-Token**; erst nach erfolgreicher Verifizierung wird das Konto angelegt.

Die Aktivierungsseite ist `/activate`, das erneute Senden läuft über `POST /activate/send`.

## Anmeldemethoden

Es gibt fünf Kernmethoden; auf der Seite „Anmeldemethoden“ im Backend lässt sich jede einzeln ein- und ausschalten. Sie stehen in `site_settings` unter `login.method_*`:

| Methode | Einstieg | Abhängigkeit |
| --- | --- | --- |
| Passwort | `POST /login` | Keine |
| E-Mail-Code | `POST /login/send-code` → `/login/code` | SMTP + verifizierte E-Mail |
| Temporärer Schlüssel | `GET /fast-pass`, `POST /login/temp-key` | Der Nutzer erzeugt ihn zuerst auf seiner Einstellungsseite |
| Biometrie | `/biometric/auth/options` → `verify` | Browser mit WebAuthn-Unterstützung, der Nutzer hat ein Credential registriert |
| Drittanbieter | `/auth/<slug>/redirect` | Ein Anbieter wurde im Backend angelegt |

Plugins können ebenfalls eigene Anmeldemethoden registrieren (`login.methods`-Hook, etwa die Code-Anmeldung über die Schnittstelle von api-code). Plugin-Methoden erscheinen unter „Weitere Anmeldeoptionen“ auf der Anmeldeseite und können wie Kernmethoden als Standard festgelegt werden; ist der Einstieg eines Plugins nicht konfiguriert, wird es nicht registriert – es bleibt kein toter Klick übrig.

**Standard-Anmeldemethode**: Sie kann auf der Seite „Anmeldemethoden“ im Backend festgelegt werden (`login.default` in `site_settings`); die Anmeldeseite empfiehlt sie zuerst. Wird der Wert ungültig (Methode deaktiviert, Anbieter deaktiviert, Plugin deaktiviert), greift automatisch die Reihenfolge „aktive Kernmethoden → Plugin-Methoden“.

**Mindestens eine nutzbare Methode behalten**: Wenn keine nutzbare Methode mehr übrig ist, schlägt das Speichern mit 422 fehl. Eine Drittanbieter-Anmeldung zählt nur als „nutzbar“, wenn mindestens ein aktivierter Anbieter vorhanden ist.

Deaktivierte Methoden werden auf der Seite nicht angezeigt; die Schnittstelle lehnt sie direkt ab – ein Umweg ist nicht möglich.

## Sitzungen

| Szenario | Gültigkeit |
| --- | --- |
| Nicht angemeldete Besucher | 2 Stunden (`session_lifetime`) |
| Normale Anmeldung | 30 Tage, gleitend; bei jedem Besuch verlängert (`login_ttl`) |
| Ab der Anmeldung gerechnet | Höchstens 90 Tage (`login_max_ttl`) |
| „Dies ist ein öffentliches Gerät“ aktiviert | Browser-Session-Cookie; erlischt beim Schließen des Browsers |

**Es gibt keine Option „Angemeldet bleiben“** (seit 1.4.1). Standardmäßig ist die Sitzung langfristig; nur auf öffentlichen Geräten wird sie herabgestuft – so verhalten sich alle Anmeldemethoden einheitlich.

`last_login_at` wird nur an erfolgreichen Login-Einstiegspunkten geschrieben (`AuthController::touchLogin()`); „Nie angemeldet“ im Backend bedeutet, dass es nie geschrieben wurde.

## Einstellungsseiten

`/settings` leitet zu `/settings/profile` weiter; insgesamt gibt es vier Unterseiten, die nach der Anmeldung erreichbar sind:

| Unterseite | Inhalt |
| --- | --- |
| `/settings/profile` | Profil, Avatar, Kontoinformationen, Familie |
| `/settings/security` | E-Mail, Passwort, Code-Reset, Zwei-Faktor-Authentifizierung, TOTP, Wiederherstellungscodes, Biometrie |
| `/settings/access` | Drittanbieter-Login-Verknüpfungen, aktive Geräte, temporäre Schlüssel, alle Geräte |
| `/settings/prefs` | Sprache, Darstellung, Benachrichtigungen |

Alte Links der Form `/settings#sec-xxx` werden auf den Anker der jeweiligen Unterseite gemappt; nach einer OAuth-Verknüpfung landet man auf `/settings/access#sec-identities`.

Die Schnittstellen sind unverändert, nach Funktion gruppiert:

| Funktion | Adresse |
| --- | --- |
| Profil (Anzeigename, Kurzbeschreibung) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Passwort | `POST /settings/password` (ein Code kann anstelle des alten Passworts gesendet werden) |
| E-Mail-Verwaltung | `/settings/emails/{add,primary,remove,resend,verify}` |
| Geräte | `POST /settings/devices/revoke`, `revoke-all` |
| Biometrie | `/settings/biometrics`, `/delete` |
| Temporäre Schlüssel | `/settings/temp-keys`, `/generate`, `/delete` |
| Zwei-Faktor-Authentifizierung | `/settings/two-factor/policy`, `/2fa/*` |
| Benachrichtigungs-Schalter | `POST /settings/notifications` |
| Sprache | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Drittanbieter-Verknüpfung | `POST /settings/identities/unlink` |

## Mehrere E-Mail-Adressen

Ein Konto kann mehrere E-Mail-Adressen haben; eine davon ist die Hauptadresse:

- Die Hauptadresse bestimmt die Standardadresse für Anmeldung und Benachrichtigungen.
- `users.email` ist ein **altes Feld**; die echten Daten liegen in `user_emails`.
- Beim Wechsel der Hauptadresse muss die neue Adresse verifiziert werden; umgestellt wird erst nach erfolgreicher Verifizierung.
- Das Ändern der E-Mail-Adresse läuft in zwei Schritten: `pending_email` hält die neue Adresse vor; nach erfolgreicher Verifizierung wird sie in `user_emails` geschrieben.

**Ob eine verifizierte E-Mail existiert, muss auf beiden Seiten geprüft werden**: `users.email_verified` betrifft nur die Hauptadresse; Kinderkonten haben unter Umständen gar keine.

## Geräte

Geräte, mit denen man sich angemeldet hat, werden in `user_devices` erfasst: `device_id`, Name, IP, UA, Zeitpunkt des ersten/letzten Auftretens und ob das Gerät vertraut ist.

- Nutzer können auf der Einstellungsseite einzelne oder alle Geräte widerrufen.
- Ein nicht leeres `trusted_at` bedeutet, dass das Gerät als vertraut markiert wurde – bei der Zwei-Faktor-Strategie `new_device` verlangen vertraute Geräte keinen zweiten Faktor.

## Konto löschen

`POST /activate/delete-account`: löscht das Konto und die Sitzungen. **Die zugehörigen Daten werden je Tabelle separat behandelt**:

- E-Mail-Adressen, Geräte, Zwei-Faktor, Wiederherstellungscodes, temporäre Schlüssel: werden mitgelöscht.
- Aktivitätsprotokoll und Benachrichtigungen: bleiben erhalten (für die Prüfung), sind aber keiner konkreten Person mehr zugeordnet.
- Drittanbieter-Verknüpfungen: werden gelöscht.
- Die eigenen Tabellen von Plugins: behandelt das Plugin selbst (das Kernsystem weiß nichts davon).

Wer das Konto „vollständig löschen“ will, muss danach auch die `user_id`-Verweise in den Plugin-Tabellen entfernen.

## Fehlersuche

| Symptom | Ursache |
| --- | --- |
| Direkt nach dem Login zu `/activate` umgeleitet | Es gibt keine verifizierte E-Mail-Adresse |
| Passwort korrekt, aber Login schlägt fehl | Das pepper wurde geändert (Datenbank und `installed.php` passen nicht zusammen) |
| Kein Code empfangen | SMTP nicht konfiguriert oder die E-Mail wird von der Richtlinie blockiert |
| Derselbe Browser erscheint mehrfach in der Geräteliste | `device_id` liegt im Cookie; nach dem Löschen der Cookies gilt es als neues Gerät |
| Im Backend steht „Nie angemeldet“ | Das Konto ist nie durch `touchLogin()` gelaufen (auch der direkte Login nach der Registrierung und der Weg über den Aktivierungslink schreiben das Feld) |

## Checkliste

- [ ] Mindestens eine Anmeldemethode ist aktiviert
- [ ] SMTP funktioniert (E-Mail-Codes und Aktivierung hängen davon ab)
- [ ] Konten ohne verifizierte E-Mail werden zur Aktivierungsseite umgeleitet (nicht direkt nutzbar)
- [ ] Sitzungen auf öffentlichen Geräten bleiben nicht dauerhaft bestehen
- [ ] Der Löschvorgang entfernt Zwei-Faktor und Wiederherstellungscodes
