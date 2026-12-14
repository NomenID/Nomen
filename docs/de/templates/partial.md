# Vorlagen: Gemeinsame Partials

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen einfach neu generieren. Manuelle Änderungen werden überschrieben.
>
> Quelle: die `Response::view()`-Aufrufstellen im Code und `docs-internal/docmeta/templates.json`

### _email_list

Partial für die E-Mail-Liste des Kontos. Wird in den Benutzerdetails im Admin-Bereich gerendert und zeigt den Verifizierungsstatus jeder E-Mail sowie die Markierung der primären E-Mail.

- Datei: `templates/_email_list.php`
- Variablen: `emails`, `maxEmails`, `recoveryMode`
- Hinweis: Wird mit `Response::viewPartial` zu einem String gerendert und in JSON eingebettet; keine eigene Seite.

### _lang_picker

Sprachauswahl. Ohne JS handelt es sich um eine Reihe normaler Links auf `/special/lang`; mit JS wird sie vom Skript zu einem Dropdown ausgebaut.

- Datei: `templates/_lang_picker.php`
- Variablen: keine (wird direkt mit `include` eingebunden oder vom Renderer komplett über `$props` o. Ä. übergeben)
- Hinweis: Wird vom Skin-Layout per `require` eingebunden; die Variablen stammen aus dem Layout-Scope.

### _mobile_menu

Drawer-Menü für Mobilgeräte. Der Spracheinstieg hat nur einen Weg über `/special/lang`; die Startseite trägt keinen `rt`-Parameter.

- Datei: `templates/_mobile_menu.php`
- Variablen: keine (wird direkt mit `include` eingebunden oder vom Renderer komplett über `$props` o. Ä. übergeben)
- Hinweis: Wird vom Skin-Layout mit `viewPartial` gerendert.

### _site_sky

Sternenhimmel-Hintergrund. Der Standard-Skin legt ihn als unterste Ebene der Seite an; Skins ohne Sternenhimmel binden diese Datei nicht ein.

- Datei: `templates/_site_sky.php`
- Variablen: keine (wird direkt mit `include` eingebunden oder vom Renderer komplett über `$props` o. Ä. übergeben)
- Hinweis: Wird vom Skin-Layout per `require` eingebunden und nimmt selbst keine Variablen entgegen.

