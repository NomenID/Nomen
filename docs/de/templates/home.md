# Vorlagen: Startseite

> Diese Seite wird von `code-scripts/docgen.php` generiert; nach Codeänderungen neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: `Response::view()`-Aufrufstellen im Code und `docs-internal/docmeta/templates.json`

### home

Die Standard-Startseite. Reine PHP-Ausgabe; Titel, Untertitel und Schaltflächen werden aus den Site-Einstellungen gelesen, und die Inhaltsblöcke werden vom Hook `homepage.sections` bestimmt.

- Datei: `templates/home.php`
- Variablen: `home`, `brand`, `urls`, `links`

### home-page

Der Wrapper, wenn die Startseite auf eine Pages-Seite verweist. Setzt den Seiteninhalt in die Site-Schale, ohne zusätzliches Layout.

- Datei: `templates/home-page.php`
- Variablen: `page`, `html`

### home-custom

Der Wrapper für benutzerdefinierte Startseiten-Vorlagen. Das von `config/home-*.php` zurückgegebene HTML wird direkt eingebettet; die offizielle Site verwendet es, um `home-nomenid.php` zu mounten.

- Datei: `templates/home-custom.php`
- Variablen: `body`
