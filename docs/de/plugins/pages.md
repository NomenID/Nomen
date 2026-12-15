<h1>Pages: Site-Dokumentation</h1>

Schreib Markdown-Seiten direkt in der Site, ohne eine separate Dokumentations-Site aufzusetzen. Standardmäßig ist sie unter `/w` eingehängt.

## Installation

Wird mit dem Paket mitgeliefert und ist standardmäßig aktiviert:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Konfiguration

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` ist der Einhängepunkt. Geändert werden kann er auch über die Seite „Endpunkte“ im Adminbereich (dabei wird dieselbe Datei bearbeitet). Das Plugin fällt `/` und leere Werte auf `/w` zurück, also erwarte nicht, damit die Dokumentation in den Root-Pfad zu legen – das würde mit der Startseite kollidieren.

## Freigeschaltete Adressen

| Adresse | Wer | Zweck |
| --- | --- | --- |
| `GET /w` | öffentlich | Übersichtsseite, listet die Seiten gruppiert nach Verzeichnissen |
| `GET /w/{slug}` | öffentlich | Einzelne Seite, slug unterstützt Ebenen (`local-docs/install`) |
| `GET /w/{slug}/edit` | Administrator | Markdown-Editor (das alte Direktformular; der Adminbereich ist jetzt eine SPA) |
| `POST /w/{slug}/edit` | Administrator | Speichern |
| `POST /w/{slug}/delete` | Administrator | Löschen |
| `POST /w/-/nav` | Administrator | Seitenleiste speichern |
| `GET /w/sitemap` | öffentlich | Sitemap der Dokumentation (automatisch erzeugt; `/w/sitemap.xml` gleichbedeutend) |
| `GET /w/assets/pages` | öffentlich | Stylesheet der Dokumentation |

Im Adminbereich unter „Inhalte“: die drei Tabs „Alle / Veröffentlicht / Entwürfe“, dazu eine Seite „Verzeichnisse“ für die Seitenleiste und die Verzeichnis-Einträge.

## Sitemap

`/w/sitemap` (Alias `/w/sitemap.xml`) wird aus den veröffentlichten Seiten in der Datenbank erzeugt; nach dem Anlegen, Ändern oder Löschen von Seiten ist kein manuelles Update nötig. Entwürfe tauchen nicht auf; die `index`-Seite eines Verzeichnisses wird unter der Verzeichnis-Adresse ausgegeben (`/w/local-docs`), und `/w/local-docs/index` bleibt nur dann bestehen, wenn das Verzeichnis selbst auch eine Seite mit demselben Namen hat. Seiten-Einträge tragen `lastmod`, die Antwort `ETag` und `Cache-Control: public, max-age=...` (höchstens 3600 Sekunden).

`sitemap` ist standardmäßig aktiviert; `sitemap_interval` ist das Intervall für die Neuerzeugung (Sekunden, 60–86400, Standard 3600). Nach dem Anlegen, Ändern, Löschen oder Importieren von Seiten wechselt der Cache-Schlüssel mit, sodass die Sitemap beim nächsten Request neu erzeugt wird und nicht die alte Fassung weitergereicht wird.

Wenn die Site [geplante Aufgaben](../ops/schedule.nomen) konfiguriert hat, erzeugt `pages.sitemap` sie vorab gemäß `sitemap_interval`; Sites ohne cron rechnen sie bei Bedarf beim Request aus und cachen sie gleich lang. Wird `sitemap` auf `false` gesetzt, liefert `/w/sitemap` ein 404, und auch das zentrale `/sitemap.xml` gibt dann ein leeres `urlset` aus.

Das `/sitemap.xml` an der Site-Wurzel kommt vom Kern und ist ein Index, der auf die Sitemap dieser Dokumentation zeigt; `/robots.txt` verweist ebenfalls darauf.

## Cache

Die Seitenliste wird 10 Minuten gecacht, das HTML des Texts und das Seiten-Inhaltsverzeichnis werden anhand des Text-Hash 7 Tage gecacht, die Sitemap `sitemap_interval` (Standard 1 Stunde, von der geplanten Aufgabe aktualisiert; fehlt sie bei einem Request, wird sie direkt berechnet und gleich lang gecacht). Anlegen, Bearbeiten, Löschen, Importieren oder Ändern des Verzeichnis-Menüs erhöht die Generationsnummer um 1, alte Schlüssel verlieren sofort ihre Gültigkeit; ein einziges geändertes Zeichen im Text ergibt einen neuen Hash. Im Adminbereich lässt sich über „Einstellungen → Cache → Cache leeren“ alles auf einmal leeren.

## Daten

Zwei Tabellen, die das Plugin selbst anlegt (`CREATE TABLE IF NOT EXISTS`, keine Migration nötig):

| Tabelle | Enthält |
| --- | --- |
| `pages` | Seiten: slug, Titel, Text (Markdown), Status, Sortierung, Zusammenfassung, Änderungszeitpunkt |
| `page_menus` | Verzeichnis-Einträge: Pfad, Titel, Zusammenfassung, Sortierung, `mode` (`auto` / `manual`) |

Die Spalten von `page_menus` werden **automatisch ergänzt**: Beim ersten Zugriff nach dem Upgrade einer alten Site auf 1.2.0 ergänzt das Plugin per `ALTER TABLE` `title` / `summary` / `sort_order` / `mode`, eine manuelle Migration ist nicht nötig.

## Zwei Modi der Seitenleiste

- `manual`: im Adminbereich wird eine Eintragsliste handschriftlich gepflegt; das ist der Standard für alte Sites, das Verhalten bleibt unverändert.
- `auto`: wird anhand des slug-Baums live erzeugt. Unterverzeichnisse bilden eine Gruppe, **nur die Kette, in der die aktuelle Seite liegt, ist ausgeklappt**, der Rest bleibt eingeklappt; Blätter werden nach `sort_order`, dann nach Titel sortiert. Der Gruppentitel ist ein Link zum ersten Dokument der Gruppe (bevorzugt `index`) – ohne JS springt er direkt dorthin, mit JS dient der Klick nur zum Auf-/Zuklappen, Ctrl / Mittelklick öffnet wie gewohnt einen neuen Tab.

Nach dem Umstellen auf auto erscheinen neu hinzugefügte Seiten automatisch in der Seitenleiste, ohne sie jedes Mal manuell einzutragen.

## Lesenavigation

- **Inhaltsverzeichnis der Seite**: die h2 / h3 des Texts erzeugen das Inhaltsverzeichnis; bei breiten Fenstern liegt es rechts, bei schmalen wird es zu einem einklappbaren Block „Inhaltsverzeichnis der Seite“ über dem Text; Seiten ohne h2 / h3 zeigen es nicht. Überschriften tragen alle Anker (`## Installation` → `#Installation`), man kann also direkt auf einen Abschnitt verlinken.
- **Brotkrumen**: eine Zeile `Dokumente / Verzeichnis / Unterverzeichnis / Aktuelle Seite` über dem Text. Der Verzeichnisname stammt aus dem Titel im Verzeichnis-Eintrag, sonst aus dem Titel der `index`-Seite des Verzeichnisses, sonst werden die Bindestriche des slugs durch Leerzeichen ersetzt.
- **Vorherige / Nächste Seite**: in der Reihenfolge der aktuellen Seitenleiste (auto wie beim manuellen Menü); Seiten ohne Seitenleiste werden nach `sort_order` im selben Verzeichnis sortiert.
- **Seitenleiste einklappen**: bei breiten Fenstern haben die linke Leiste und das rechte Inhaltsverzeichnis jeweils einen „Verbergen“-Knopf; danach bleibt über dem Text ein kleiner Knopf zum Wieder-Ausklappen; der Einklapp-Zustand steht in einem Cookie (`nomen_docs_panes`) und bleibt beim Umblättern und Neuladen erhalten. Unter 1080px werden diese beiden Knöpfe nicht angezeigt.

## Markdown importieren

```bash
php bin/nomen plugins pages:sync                                # mitgeliefertes content/ des Plugins importieren
php bin/nomen plugins pages:import docs --prefix=local-docs     # ein Verzeichnis importieren
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` ist das Pfad-Präfix für den Import in die Site und bestimmt den slug (`local-docs/install`).
- Der Titel kommt zuerst aus `title` im frontmatter, sonst aus dem ersten H1 des Texts (diese Zeile wird dann aus dem Text entfernt); fehlt beides, wird der Dateiname verwendet.
- `--update` überschreibt vorhandene Seiten; ohne das Flag werden nur fehlende ergänzt, in der Site geänderte Seiten werden nicht überschrieben. Fehlt `sort:` in der Datei, bleibt die in der Site gepflegte Reihenfolge erhalten.
- Verzeichnisse werden **rekursiv** verarbeitet: lege keine Verzeichnisse, die du nicht importieren willst, in das zu importierende Verzeichnis (z. B. interne Notizen nicht unter `docs/` ablegen).
- Relative `.md`-Links werden automatisch zu `/w/<prefix>/xxx` umgeschrieben; Verweise, die aus dem Verzeichnis hinausführen, brauchen absolute Adressen, sonst sind es tote Links.

## Templates und Skins

Die Text-Templates (`templates/page.php`, `templates/index.php`) liegen im eigenen Verzeichnis des Plugins und werden **direkt per `require` eingebunden, ein Skin kann sie nicht überschreiben**. Die äußere Hülle nutzt das zentrale `templates/special.php`, das ein Skin überschreiben kann, sodass Kopf und Fuß der Seite mit der Site übereinstimmen.

Um das Layout der Dokumentationsseiten anzupassen:

- Stylesheet ändern: das CSS hinter `GET /w/assets/pages` (im Plugin enthalten) oder eigene Überschreibungsregeln im eigenen Skin ergänzen.
- Hülle ändern: das zentrale `special`-Template überschreiben; beachte, dass es die drei Variablen `hideTitle` / `pageClass` / `extraCss` mitbringt.

## Fallstricke

- **`README` im slug**: `/w/*` von Pages hat eine nginx-Whitelist (`pages-mount.conf`), heikle Wörter als slug ergeben kein 404; versuche aber keine Pfad-Traversierung wie `..`.
- **Nach Änderung von `base_path` springen alte Adressen nicht um**: alte Links geben direkt 404, interne Links werden umgeschrieben, externe musst du selbst behandeln.
- **Der Text existiert nur in der Datenbank**: Seiten wie `/w/readme` oder `/w/download` werden im Adminbereich bearbeitet, nicht im Repository; das `docs/` im Repository ist nur die Importquelle.
- **Markdown unterstützt kein rohes HTML**: erst `htmlspecialchars`, dann Rendering – ein `<div>` wird wörtlich als Text angezeigt.

## Checkliste

- [ ] `base_path` kollidiert nicht mit anderen Routen
- [ ] Der Import hat das richtige `--prefix` verwendet
- [ ] Der Seitenleisten-Modus ist richtig gewählt (für neue Sites empfohlen: auto)
- [ ] Interne Links einmal durchgeklickt, keine `/w/../` dabei
