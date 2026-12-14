<h1>Verwaltungsbereich</h1>

`/admin` ist der Einstiegspunkt in den Verwaltungsbereich. Die Oberfläche ist eine Vue-Single-Page-Anwendung und die Daten laufen über `/api/admin/*`, aber **Plug-in-Seiten sind weiterhin serverseitig gerendertes HTML**, das vom Shell in das Panel eingebettet wird.

## Seitenleiste

| Menü | Adresse | Zweck |
| --- | --- | --- |
| Übersicht | `/admin` | Statistiken, Version, letzte Aktivität, Plug-in-Status |
| Berechtigungen | `/admin/permissions` | Raster aus Gruppen × Fähigkeiten, drei Zustände: erlauben / verweigern / Standard |
| Startseite | `/admin/homepage` | Startseitenmodus, Titel, Buttons, Footer-Links |
| Benutzer | `/admin/users` | Liste, Suche, aktivieren/deaktivieren, Rollen ändern, Gruppen zuweisen, Details ansehen |
| Apps | `/admin/apps` | OAuth-Apps: erstellen, bearbeiten, Secret zurücksetzen, löschen |
| Anmeldemethoden | `/admin/identities` | Schalter für die fünf Anmeldemethoden, Standard-Anmeldemethode, Methoden der Zwei-Schritt-Verifizierung, Verwaltung von Drittanbieter-Providern |
| Mounts | `/admin/mounts` | öffentliche Adressen, die Plug-ins belegen; Pfade können geändert werden |
| Wiederherstellungsanträge | `/admin/recovery` | Prüfung von Wiederherstellungsanträgen |
| Aktivitätsprotokoll | `/admin/logs` | Anmelde- und Aktionsprotokolle, als CSV exportierbar |
| Einstellungen | `/admin/settings` | Richtlinie für die Zwei-Schritt-Verifizierung, Cache-Backend und -Leerung, Schalter für die Site-API |
| Plug-in-Seiten | `/admin/<slug>` | von Plug-ins registrierte Seiten, unter Abschnitten wie „Inhalte“ gruppiert |

Plug-in-Seiten werden über `adminPages` oder `Admin::page()` registriert; Menütext und Gruppierung kommen vom Plug-in.

Ein Menüpunkt erscheint nur, wenn die zugehörige Fähigkeit vorhanden ist (z. B. gibt es ohne `users.manage` keinen Eintrag „Benutzer“), aber die echte Absperrung liegt an den Endpunkten: Jeder `/api/admin/*`-Endpunkt trägt seine eigene `can:<Fähigkeit>`-Middleware. Siehe [Berechtigungsmodell](internals/permissions.nomen).

## Berechtigungsseite

Raster aus Gruppen und Fähigkeiten. Zeilen sind Gruppen, Spalten sind Fähigkeiten (die aus dem Kern plus die von Plug-ins registrierten, die automatisch erscheinen).

- Eine Zelle durchläuft drei Zustände: Standard → erlauben → verweigern → Standard. **Verweigern schlägt immer erlauben**, auch wenn mehrere Gruppen gleichzeitig gelten.
- „Standard“ kommt aus `config/permissions.php`; per Klick gesetzte Regeln werden in die Tabelle `group_rules` geschrieben — eine Zelle mit Punkt ist eine, die von einer Datenbankregel überschrieben wurde.
- Implizite Gruppen (`*` / `user`) werden nur angezeigt; man kann sie nicht zuweisen oder ihre Regeln ändern.
- Auch das Speichern mit der `administrator`-Gruppe auf „alles verweigern“ gelingt — das ist das Vorrecht des Seitenbesitzers, und danach lässt es sich nur noch mit `php bin/nomen group:assign <Konto> administrator` retten.

## Benutzerseite

- Die Liste wird per UNID angezeigt — **Auto-Increment-IDs erscheinen nie in der Oberfläche**.
- Die Suche umfasst Benutzername / E-Mail / UNID.
- „Neuer Benutzer“ erstellt das Konto direkt: Benutzername, E-Mail, Anzeigename, Passwort (bei leerem Feld automatisch generiert); Land / Region, Geburtsdatum und Geschlecht sind optional. Vom Admin erstellte Konten gelten als bereits aktiviert und brauchen keine Bestätigungs-E-Mail.
- Wenn die E-Mail leer bleibt, wird `Benutzername@0user.nomenid.org` als Platzhalteradresse verwendet (das E-Mail-Feld von OAuth darf nicht leer sein), und diese Adresse wird automatisch als „niemals E-Mail senden“ behandelt.
- Bei der Erstellung kann man „Diese E-Mail als verifiziert behandeln, aber niemals E-Mail dorthin senden“ ankreuzen. Dadurch wird `users.email_send_disabled = 1` gesetzt, **und keine E-Mail der gesamten Site wird jemals an diese Adresse zugestellt** (`Email::sendDetailed()` fängt es überall ab) — praktisch für Testadressen, die es nicht gibt. Das Flag wird automatisch entfernt, wenn der Benutzer es durch eine echte E-Mail ersetzt und verifiziert; ein Admin kann es auf der Detailseite auch manuell umschalten.
- Zeilenaktionen: deaktivieren / aktivieren, zum Administrator machen / Administrator entfernen. Diese beiden Aktionen lösen die Hooks `admin.user.status_changed` und `admin.user.role_changed` aus.
- Detailseite: Profil, E-Mail-Liste, Geräte, Status der Zwei-Schritt-Verifizierung, Drittanbieter-Bindungen, **Berechtigungsgruppen** (Speichern per Checkbox löst `admin.user.groups_changed` aus), letzte Aktivität.
- Die Detailseite kann das Passwort **zurücksetzen**: neues eingeben oder leer lassen zum automatischen Generieren; optional „das neue Passwort an die E-Mail senden“ ankreuzen. Wenn die E-Mail als niemals-senden markiert ist oder das Konto keine nutzbare Adresse hat, wird nicht gesendet und die Oberfläche erklärt den Grund. Das Zurücksetzen entzieht allen OAuth-Tokens des Kontos und den anderen Sitzungen die Gültigkeit.
- Das Dropdown für die **Zwei-Schritt-Verifizierung** auf der Detailseite kann „Nie aktivieren“ wählen (`users.two_factor_disabled = 1`). Das überschreibt die Site-Richtlinie — geeignet für Konten, deren E-Mail eine Platzhalteradresse ist und die keine Codes empfangen können; die Überschreibung wird aufgehoben, wenn der Benutzer die Richtlinie in seinen eigenen Einstellungen ändert.
- **Konto löschen** erscheint nur auf der Detailseite und nur für normale Konten, die innerhalb der letzten 7 Tage erstellt wurden (man kann sich nicht selbst löschen und keine anderen Administratoren löschen). Vor dem Löschen werden Benutzername, E-Mail, Land, Geburtsdatum und Geschlecht in das Aktivitätsprotokoll geschrieben (`admin.user_delete`); dann werden die Laufzeittabellen ohne Fremdschlüssel über den Konto-Löschablauf geleert, und der `user.deleted`-Hook feuert wie gewohnt.
- Die Spaltennamen des CSV-Exports sind „ID / Operator-ID / Ziel-ID“, und die Werte sind alle UNIDs.

## App-Seite

Zum Erstellen einer App braucht es: Namen, Callback-URLs (eine pro Zeile), Scopes und ob PKCE erzwungen wird.

- `client_secret` wird **nur einmal angezeigt**; danach kann es nur noch zurückgesetzt werden.
- Das Zurücksetzen des Secrets entwertet das alte sofort.
- Eine App zu löschen **entzieht bereits ausgestellte Tokens nicht** (sie verfallen von selbst).

## Aktivitätsprotokoll

Protokolliert Anmeldungen, Passwortänderungen, Admin-Aktionen und Änderungen der Zwei-Schritt-Verifizierung. Es kann nach Aktion, Kategorie und Zeit gefiltert werden.

**Schreib keine sensiblen Werte hinein**: Passwörter, Tokens und Secrets sind tabu — das Protokoll wird exportiert und gesichert. `ActivityLog` enthält eine Feld-Blacklist, und Plug-ins, die Protokolleinträge schreiben, sollten diese ebenfalls vermeiden.

## Einstellungsseite

| Bereich | Was geändert werden kann |
| --- | --- |
| Zwei-Schritt-Verifizierung bei der Anmeldung | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, sowie „Cache leeren“ (nur das Präfix dieser Site) |
| Site-API | Hauptschalter |
| Startseite | Modus, Titel, Untertitel, Buttons, Links |
| Anmeldemethoden | Schalter für die fünf Methoden, Standard-Anmeldemethode, Methoden der Zwei-Schritt-Verifizierung |

Änderungen gelten sofort (gespeichert in `site_settings`; die nächste Anfrage liest die Datenbank).

## Wiederherstellungsanträge

Die Prüfseite zeigt die vom Benutzer eingereichten Angaben, Belege, das Vergleichsergebnis mit der Datenbank und die aktuell verfügbaren Faktoren des Kontos. Bei Genehmigung wird ein Einmal-Link ausgestellt.

Details in [Kontowiederherstellung](recovery.nomen).

## Blinde Flecken

- **Keine Auto-Increment-IDs im Verwaltungsbereich**: bei der Fehlersuche UNIDs verwenden, nicht IDs in der Datenbank abgleichen.
- **Styling der Plug-in-Seiten**: die `a-*`-Klassen verwenden, nicht eigene bauen (die kollidieren mit dem Admin-Theme).
- **Keine Mobile-Anpassung im Verwaltungsbereich**: auf dem Handy kaum brauchbar; ernsthafte Bedienung am Desktop.
- **Sprachen des Verwaltungsbereichs**: die Oberfläche ist fest chinesisch (`tIn('zh-hans', ...)`). Das ist beabsichtigt, keine fehlende Übersetzung.
- **Cache des Verwaltungsbereichs**: `/api/admin/*` wird nicht gecacht; jede Anfrage liefert Live-Daten.

## Checkliste

- [ ] Mindestens zwei Admin-Konten (wenn eines gesperrt ist, gibt es noch ein anderes)
- [ ] Wiederherstellungsanträge haben einen klaren Prüfablauf (wer prüft, wie schnell)
- [ ] Das Aktivitätsprotokoll hat eine Aufbewahrungsrichtlinie (nicht endlos wachsen)
- [ ] Plug-in-Seiten werden im Verwaltungsbereich korrekt angezeigt
