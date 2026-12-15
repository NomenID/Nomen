<h1>Search：Website-Suche</h1>

Durchsucht veröffentlichte Dokumentationsseiten nach Schlüsselwörtern. Standardmäßig wird die Datenbank abgefragt und es funktioniert direkt nach der Installation; bei vielen Seiten kannst du Meilisearch / OpenSearch / Elasticsearch anbinden.

**Wird mitgeliefert, ist aber standardmäßig deaktiviert** — nicht jede Website braucht ein Suchfeld auf der Startseite.

## Installation

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Ohne das Pages-Plugin findet es nichts (durchsucht wird die `pages`-Tabelle).

## Konfiguration

`config/plugins/search.json` (wird diese Datei nicht angelegt, wird die Datenbank-Engine verwendet):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

Die vollständige Konfiguration für den Umstieg auf einen externen Suchdienst findest du unter [Such-Backends](../integrate/search-backends.nomen).

## Freigeschaltete Routen

| Adresse | Zweck |
| --- | --- |
| `GET /search?q=<Suchbegriff>&page=<Seite>` | Suchseite |
| `GET /nomen-api?action=query&list=search&srsearch=<Suchbegriff>` | API-Form |

Der Mount-Punkt ist standardmäßig `/search`; im Backend lässt er sich unter „Zugangspunkte“ ändern.

## Befehle

```bash
php bin/nomen plugins search:reindex            # neu hinzugekommene Seiten ergänzen
php bin/nomen plugins search:reindex --fresh    # leeren und komplett neu aufbauen
```

Bei der `db`-Engine macht dieser Befehl nichts (die Datenbank benötigt keinen Index).

## So sucht es

| Engine | Verhalten |
| --- | --- |
| `db` | Durchsucht Titel und Inhalt von `pages` mit `LIKE '%Suchbegriff%'`, mit Indizes und Paginierung |
| `meilisearch` | Pusht Dokumente hinein und sortiert nach Relevanz von Meilisearch |
| `opensearch` / `elasticsearch` | Wie oben, über die jeweilige HTTP-API |

**Ist ein externer Suchdienst nicht erreichbar, fällt die Suche automatisch auf die Datenbank zurück**; die Suchseite meldet keinen Fehler, nur Ergebnisse und Geschwindigkeit entsprechen dann der Datenbank. Wenn du also „Meili konfiguriert, aber es scheint keine Wirkung zu haben“, prüf zuerst das Fehlerprotokoll.

## Cache

Ergebnisse werden nach „Engine + Schlüsselwort + Seitenzahl + Treffer pro Seite“ für `cache_ttl` Sekunden gecacht (Standard 300). Nach Änderungen am Seiteninhalt dauert es höchstens 5 Minuten, bis die Suche die Änderung widerspiegelt. Mit `0` wird der Cache deaktiviert.

## Fallstricke

- **Entwürfe kommen nicht in den Index**. Es werden nur `published`-Seiten aufgenommen, daher ist es normal, dass frisch geschriebene Inhalte nicht gefunden werden.
- **Chinesische Wortsegmentierung**: Die Datenbank-Engine ist `LIKE` und matcht Chinesisch wörtlich, Segmentierung ist nicht nötig; bei Meilisearch muss für Chinesisch der richtige Tokenizer gewählt werden, sonst wird das Ergebnis schlechter.
- **`--fresh` hat eine Lücke**: Zuerst wird geleert, dann befüllt; in dieser Zeit ist die Suche leer. Große Websites, die null Ausfallzeit brauchen, sollten `--fresh` nicht verwenden; siehe den Index-Tausch-Ansatz unter [Such-Backends](../integrate/search-backends.nomen).
- **Die Suchseite muss selbst in die Navigation aufgenommen werden**. Das Plugin fügt keinen Eintrag in die Hauptnavigation ein; füge einen über den `nav.items`-Hook hinzu, oder lasse ihn im Backend-Menü einfach weg.

## Checkliste

- [ ] Zu `enabled` hinzugefügt
- [ ] Das Pages-Plugin ist ebenfalls aktiviert
- [ ] `/search?q=Test` liefert Ergebnisse
- [ ] Der externe Suchdienst hat `search:reindex` ausgeführt und die Anzahl passt
- [ ] Die Navigation enthält einen Eintrag (falls gewünscht)
