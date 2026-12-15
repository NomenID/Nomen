<h1>Ein Skin schreiben</h1>

Ein Skin bestimmt, wie eine Site aussieht – er fasst weder Routing noch Daten an. Ein Skin ist ein Verzeichnis `skins/<slug>/` mit einer `skin.json` darin.

Dieser Artikel beginnt mit dem Grundgerüst. Die folgenden Artikel behandeln Layouts, Template-Überschreibungen, statische Ressourcen und das Veröffentlichen.

## 1. Das Grundgerüst holen

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

Das Grundgerüst enthält alle drei Layouts, das Footer-Partial und zwei Einträge:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     normale Seiten (Startseite, Anmeldung, Dokumentation, Spezialseiten)
│   ├── app.php         Anwendungsbereich nach der Anmeldung (Vue-SPA-Shell)
│   └── admin-app.php   Admin-Bereich (Vue-SPA-Shell)
├── partials/footer.php
├── i18n/               25 Sprachdateien
└── LICENSE
```

Aktivieren:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Um es zur Standarddarstellung einer neuen Site zu machen, ändere auch `default` auf `example`. Die persönliche Wahl des Nutzers steht in `users.skin`; nicht eingeloggte Besucher bekommen `default`.

## 2. Alle drei Layouts sind Pflicht

| Layout | Wer nutzt es |
| --- | --- |
| `default` | Alle "direkt gerenderten" Seiten: Startseite, Login, Registrierung, Doku, Sonderseiten, Plugin-Seiten |
| `app` | Der Anwendungsbereich nach dem Login (Dashboard, Einstellungen, Nachrichten); der Inhalt ist der Mount-Punkt der Vue-Single-Page-App |
| `admin-app` | Der Admin-Bereich, ebenfalls eine Vue-Single-Page-App |

**Fehlt eines, fällt es nicht auf den Kern zurück** (der Kern hat keine Layouts), sondern nur auf das gleichnamige Layout des **Standardskins**. Ist dieser Skin selbst der Standardskin, gibt die Seite direkt 500. Schreibe also alle drei, selbst wenn `app` / `admin-app` nur das Grundgerüst kopieren.

## 3. Woran ein Skin herankommen darf

| Darf | Darf nicht |
| --- | --- |
| Layouts, Farben und Typografie ändern | Routing oder POST-Verarbeitungslogik ändern |
| Beliebige Kern-Templates überschreiben | CSRF umgehen |
| Plugin-Templates überschreiben, damit Plugins dem Look der Site folgen | Voraussetzen, dass ein Plugin sicher installiert ist |
| Eigenes CSS / JS hinzufügen | Geschäftsdaten in Templates hineinrechnen |

Skin-Templates sind PHP, das direkt per `require` eingebunden wird – **das entspricht Site-Code-Berechtigungen**. Drittanbieter-Skins sind genauso vorsichtig zu behandeln wie Drittanbieter-Plugins.

## 4. Die erste Änderung

Ändere den `<header>`-Block in `layouts/default.php` und du siehst den Effekt – Speichern und neu laden genügt, kein Cache-Leeren nötig.

Farben stellst du über CSS-Variablen um, nicht Stelle für Stelle:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Die Variablennamen richten sich nach denen in `public/css/style.css` des Kerns (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary` usw.; die vollständige Liste steht in [Statische Ressourcen](assets.nomen)). **Ändere keine Kern-CSS-Dateien** – die teilen sich alle Skins.

## 5. Verifizieren

- Startseite, `/login`, `/register`, `/w/*` (nur wenn Pages installiert ist) und `/special/version` je einmal öffnen.
- Nach dem Login `/dashboard` und `/settings` aufrufen – die nutzen das `app`-Layout.
- `/admin` aufrufen – das nutzt das `admin-app`-Layout.
- Einmal auf dem Handy öffnen; Navigation und Tabellen brechen am ehesten.
- Einmal auf Arabisch umschalten und prüfen, ob RTL falsch gespiegelt wird.

## 6. Erst diese drei Artikel lesen, dann loslegen

| Was du wissen willst | Wohin |
| --- | --- |
| Welche Hooks du in Layouts ansprechen solltest, welche Variablen es gibt | [Layouts](layouts.nomen) |
| Die Suchreihenfolge beim Überschreiben von Templates | [Template-Überschreibungen](templates.nomen) |
| Wohin CSS / JS gehören, wie Asset-URLs erzeugt werden | [Statische Ressourcen](assets.nomen) |
| Die Regeln für Veröffentlichung und Aktivierung | [Veröffentlichung](release.nomen) |
