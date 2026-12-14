# Vorlage: Seitenhülle

> Diese Seite wird von `code-scripts/docgen.php` erzeugt; nach Codeänderungen einfach neu generieren — manuelle Änderungen werden überschrieben.
>
> Quelle: die `Response::view()`-Aufrufstellen im Code und `docs-internal/docmeta/templates.json`

### app-shell

Die Hülle der Frontend-Vue-Anwendung. Sie gibt nur den Mount-Punkt und die Anfangsdaten aus; den Seiteninhalt übernimmt das Frontend-Routing.

- Datei: `templates/app-shell.php`
- Variablen: `appProps`, `title`

### admin-shell

Die Hülle der Admin-Vue-Anwendung. Wie beim Frontend ist es ein Mount-Punkt + Anfangsdaten; das Layout liefert das `admin-app.php` des Skins.

- Datei: `templates/admin-shell.php`
- Variablen: `appProps`

### special

Die Hülle der Sonderseiten. Versionsseiten, Lizenzseiten, Plugin-Seiten — alle `/special/<slug>`-Seiten nutzen diese Ebene.

- Datei: `templates/special.php`
- Variablen: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: true übergeben, um den Seitentitel nicht zu rendern (das Pages-Plugin nutzt es)
  - `pageClass`: eine Klasse, die dem Container angehängt wird, z. B. `special-page--docs`
  - `extraCss`: ein Array mit zusätzlichen Stylesheet-Adressen
