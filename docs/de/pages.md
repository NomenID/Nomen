<h1>Site-Seiten (Pages)</h1>

Schreibe Markdown-Seiten direkt in der Website, ohne eine separate Dokumentationsseite aufzusetzen. Standardmäßig unter `/w` erreichbar.

## Aktivieren

Im Paket enthalten und standardmäßig aktiviert. Einhängepunkt:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Der Einhängepunkt kann im Adminbereich geändert werden. `history` ist `public`, `editors` oder `admin`; bei `admin` können nur Administratoren die Seitenhistorie sehen, normale Besucher (einschließlich Personen mit Bearbeitungsrechten) erhalten beim Öffnen der Historien-URL eine 404. `html` ist standardmäßig aktiviert, HTML im Seiteninhalt wird über eine Whitelist gefiltert; bei `false` wird alles als Text maskiert. `sitemap` ist standardmäßig aktiviert, `sitemap_interval` ist das Intervall für die Neugenerierung (Sekunden, 60–86400, Standard 3600); sobald eine Seite geändert wird, wechselt der Cache-Schlüssel und die nächste Anfrage generiert sofort neu.

## Seiten erstellen

Adminbereich → „Inhalte" → Neu anlegen, oder einen Ordner importieren:

```bash
php bin/nomen plugins pages:sync                                        # mitgeliefertes content/ des Plugins
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # Verzeichnis importieren
```

- Seiten lassen sich in Markdown oder NomenCode schreiben; Pages erkennt das Format am Text: Steht `@nomencode` allein auf einer Zeile, ist das eine Deklaration und die ganze Seite wird mit NomenCode gerendert. Ohne Deklaration entscheidet das erste Merkmal — Markdown wie `#`-Überschrift, Liste oder Link, oder NomenCode wie `::`-Überschrift oder Inline-Tag; fehlen beide, wird Markdown verwendet. Überschriften und das Inhaltsverzeichnis rechts werden weiterhin erzeugt.
- Im Inhalt kann direkt HTML geschrieben werden: Blockelemente (`<div>`, `<table>`, `<details>` usw.) enden an einer Leerzeile, Inline-Tags (`<b>`, `<span>`, `<a>` usw.) bleiben normal im Text gemischt. Tags und Attribute laufen durch eine Whitelist; Skripte, Ereignisattribute und `javascript:`-Adressen werden verworfen.
- `@nomencode`-Seiten und `templates/`-Vorlagen können ebenfalls HTML verwenden; nach der Expansion der Vorlagenparameter läuft der Inhalt erneut durch die Filter.
- `--prefix` bestimmt den Pfad in der Website (`local-docs/install`).
- `--update` überschreibt vorhandene Seiten; ohne die Option werden nur fehlende ergänzt.
- Der Ordner wird **rekursiv** eingelesen; lege keine internen Notizen in den importierten Ordner.
- Relative `.md`-Links werden zu internen Adressen umgeschrieben; Verweise über Ordner hinweg brauchen absolute Adressen.

Hängt man an die Seiten-URL `?view=nomenpagesraw` an, sieht man den ungerenderten Inhalt; die Ausgabe ist `text/plain`. Entwürfe sind nur für Personen mit Bearbeitungsrechten abrufbar.

## Verlauf

Jeder Speichervorgang hinterlässt eine Version; mit „Verlauf" oben rechts auf der Seite kann man vergleichen und wiederherstellen. Administratoren können auf der Verlaufsseite einzelne Versionen löschen und auch die gesamte Seitenhistorie leeren; der Seiteninhalt bleibt davon unberührt. Das Löschen von Versionen wird im Aktivitätsprotokoll festgehalten.

## Seitenleiste

`page_menus` hat zwei Modi:

- `manual`: Einträge von Hand im Adminbereich (Standard bei älteren Websites).
- `auto`: Wird aus dem Slug-Baum erzeugt; Unterordner bilden eine Gruppe, die Gruppe der aktuellen Seite wird aufgeklappt. Neue Seiten erscheinen automatisch.

## Daten

Zwei Tabellen, die das Plugin selbst anlegt (`CREATE TABLE IF NOT EXISTS`, keine Migration nötig): `pages`, `page_menus`. Nach einem Upgrade ergänzt eine ältere Website die neuen Spalten von `page_menus` beim ersten Besuch automatisch.

## Ausführliche Hinweise

URL-Liste, Importdetails, die Grenze zwischen Vorlagen und Skins sowie die Grenzen der Markdown-Fähigkeiten: siehe [Offizielles Plugin / Pages](plugins/pages.nomen).
