# Vorlagen: Kontowiederherstellungs-Seiten

> Diese Seite wird von `code-scripts/docgen.php` generiert; generiere sie nach Codeänderungen neu — manuelle Bearbeitungen werden überschrieben.
>
> Quelle: `Response::view()`-Aufrufstellen im Code und `docs-internal/docmeta/templates.json`

### recovery

Der Einstieg für Wiederherstellungsanträge. Kontoinformationen, Kontaktdaten und Belege ausfüllen; mit dem Absenden wird ein Ticket erzeugt.

- Datei: `templates/recovery.php`
- Variablen: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Die wiederherstellungsbezogene Seite für Familiengruppen. Sie wird beim Weg über den Erziehungsberechtigten verwendet und ist vom normalen Antrag getrennt.

- Datei: `templates/recovery-family.php`
- Variablen: `username`, `maskedGuardian`, `error`

### recovery-secure

Die Seite zum Einrichten und Anzeigen von Wiederherstellungs-Anmeldedaten. Wiederherstellungscodes und neue Zwei-Faktor-Bindungen werden hier abgeschlossen; der QR-Code von `TotpSection` wird lokal vom totp-qr-Plugin gezeichnet.

- Datei: `templates/recovery-secure.php`
- Variablen: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Die Hinweisseite nach erfolgreich eingereichtem Antrag. Sie verrät nicht, ob ein Ticket existiert, damit sie nicht zum Ausspähen von Konten verwendet werden kann.

- Datei: `templates/recovery-sent.php`
- Variablen: `title`, `contact`

