<h1>Site Notice: Hinweisbalken der Anmeldeseite</h1>

Hängt eine Hinweiszeile unter den Kopf von Anmelde- und Registrierungsseite. Die offizielle Demo-Site nutzt sie, um zu erklären: „Die Konten dieser Site gehören nur dieser Site, nicht CaelLabID“.

**Wird nicht mit dem Veröffentlichungspaket verteilt**. Der Text steht im Code und ist für die Demo-Site gedacht; andere Sites ändern den Text oder schreiben einen eigenen.

## Installieren

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Erfordert Kern **≥ 1.5.0**.

## Was es tut

Hängt an `auth.notice`: gibt unter dem Kopf von Anmelde-/Registrierungsseite ein HTML-Fragment aus. Wenn bereits Inhalt geschrieben wurde, wird nicht überschrieben (der ursprüngliche Wert wird zurückgegeben).

Registriert auch den Hook `homepage.notice`, aber der **Kern sendet dieses Ereignis derzeit nicht** — er schläft praktisch. Der Hinweis auf der Startseite läuft über einen anderen Weg (Einstellung unter „Startseite“ im Adminbereich); erwarte nicht, dass dieses Plugin auf der Startseite etwas anzeigt.

## Text ändern

Der Text steht in `src/Plugin.php` als `t()`-Schlüssel:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Zum Ändern müssen auch die 25 Einträge unter `i18n/` angepasst werden (der Schlüssel ist genau dieser englische Satz). Danach ausführen:

```bash
php docs-internal/i18n/extract.php --check
```

## Stil

`assets/notice.css`: verwendet Site-Variablen für die Farben und folgt hellen wie dunklen Themes. Zum Ändern des Aussehens diese Datei bearbeiten; für unterschiedliche Darstellung pro Seite werden die Klassen `site-notice` und `site-notice--plain` übergeben.

## Stolperfallen

- **Nicht als echtes Ankündigungssystem verwenden**. Es erscheint nur auf Anmelde-/Registrierungsseiten, hat keinen „Schließen“-Knopf und verfolgt kein „gelesen“. Für Ankündigungen selbst einen `auth.notice`-Hook schreiben oder die Startseiten-Einstellung im Adminbereich verwenden.
- **Nach Deaktivierung des Plugins verschwindet der Hinweis sofort**, kein Cache-Löschen nötig.
- **Die Domain im Text** (`id.caellab.com`) ist fest verdrahtet; bei einem Domainwechsel der Site anpassen.

## Als Vorlage verwenden

Wer ein eigenes Hinweis-Plugin schreiben will: dieses Plugin ist das kleinste vollständige Beispiel — ein Hook + ein CSS + 25 Einträge, keine Routen, keine Tabellen. Es zu kopieren und den Text zu ändern ist schneller als mit einem Gerüst zu beginnen.
