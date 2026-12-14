<h1>Such-Backends</h1>

Das Such-Plugin (`search`) fragt standardmäßig direkt die Datenbank ab und funktioniert direkt nach der Installation. Sind viele Seiten vorhanden, kann man auf Meilisearch, OpenSearch oder Elasticsearch umsteigen.

**Prüfe vor dem Umstieg, ob du es wirklich brauchst**: Das Datenbank-Backend funktioniert auch bei einigen zehntausend Seiten noch (`LIKE`-Abfragen + Index); ein externes Backend bedeutet einen Dienst mehr, den man warten und sichern muss und der ausfallen kann.

## Konfiguration

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<Suchschlüssel>",
        "index": "nomen_pages"
    }
}
```

| Schlüssel | Beschreibung |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Ergebnisse pro Seite, 1–50, Standard 10 |
| `cache_ttl` | Ergebnis-Cache in Sekunden, Standard 300; `0` deaktiviert den Cache |
| `<engine>` | Verbindungsparameter des jeweiligen Backends |

Parameter der einzelnen Backends:

| Backend | Schlüssel |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` ohne abschließenden Schrägstrich ist in Ordnung, der Code kümmert sich darum. `index` ist standardmäßig `nomen_pages`.

**Bei einem falsch eingetragenen oder nicht erreichbaren Backend wird automatisch auf die Datenbank zurückgefallen**; die Suchseite meldet keinen Fehler, sie ist nur langsamer. Wenn also "Meili ist konfiguriert, wirkt aber nicht", schau zuerst ins Fehlerprotokoll.

## Index aufbauen

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Ohne `--fresh`: Es werden nur neue Dokumente ergänzt (überschreibend je Slug geschrieben).
- Mit `--fresh`: **zuerst werden alle Dokumente im gleichnamigen Index geleert**, dann wird der gesamte Bestand gepusht.

Ist `engine` auf `db` gesetzt, tut dieser Befehl nichts und sagt dir direkt, dass kein Index nötig ist.

## Zeitfenster für den vollständigen Neuaufbau

`--fresh` bedeutet "an Ort und Stelle leeren und neu füllen": Zwischen Leeren und Fertigstellen ist die Suche leer. Bei nur ein paar hundert Seiten dauert es Sekunden, bei einigen zehntausend können es etliche Sekunden werden.

**Ist die Site groß und soll nicht unterbrochen werden**, nimm nicht `--fresh`, sondern geh in zwei Schritten vor:

1. Lege in Meilisearch von Hand einen neuen Indexnamen an (z. B. `nomen_pages_new`), weise den `index` in `config/plugins/search.json` darauf und führe einmal `search:reindex` ohne `--fresh` aus (der neue Index ist ohnehin leer).
1. Danach stellst du `index` zurück auf den offiziellen Namen, tauschst atomar mit Meilisearchs `POST /swap-indexes` und löschst den alten Index.

**Sites, deren Platte nicht beide Kopien "alt + neu" fasst, müssen diesen Kompromiss selbst entscheiden**: `--fresh` lässt ein Leerlauf-Fenster, der Swap braucht zusätzlichen Platz.

## Wo Meilisearch installiert wird

Auf Maschinen mit mechanischer Platte **muss der Index auf einer schnellen Platte liegen**. Gemessen: Meilisearchs LMDB-Index auf einer langsamen Platte erhöhte die Suchlatenz von 60 ms auf 9,6 Sekunden. Logs und Backups mit sequenziellem Zugriff sind auf der langsamen Platte in Ordnung; Daten mit vielen zufälligen Lesezugriffen nicht.

```bash
# Datenverzeichnis bestätigen
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

In der Produktion gibst du Meilisearch mindestens einen eigenen Prozess und einen `master_key`; für `api_key` nimm einen schreibgeschützten Suchschlüssel und trag den admin key nicht in die Plugin-Konfiguration ein — das Plugin braucht nur Dokumente zu schreiben und zu suchen.

## Was kommt in den Index

Das Plugin pusht **veröffentlichte Pages-Seiten**: Titel, Zusammenfassung, Klartext des Inhalts, Slug und Zeitpunkt der Änderung. Wenn auf der Suchseite nach `--fresh` überhaupt nichts zu finden ist, prüfe in dieser Reihenfolge:

1. Ob die Seite `published` ist (Entwürfe kommen nie in den Index).
1. Ob die Zeilenzahl der `search:reindex`-Ausgabe zur Seitenzahl im Admin-Bereich passt.
1. Ob der `index`-Name im Backend zur Konfiguration passt (Groß-/Kleinschreibung und ob sich ein überflüssiges Leerzeichen eingeschlichen hat).

## Die Suchseite

Der Einstiegspunkt ist standardmäßig `/search` und kann im Admin-Bereich unter "Endpunkte" geändert werden. Die Abfragezeichenkette ist `?q=`, die Seitennummer `?page=`.

Man kann auch die Site-API verwenden:

```
GET /nomen-api?action=query&list=search&srsearch=<Suchbegriff>
```

Die Ergebnisse tragen ein `engine`-Feld, das zeigt, welches Backend diesmal geantwortet hat — nützlich bei der Fehlersuche.

## Caching

`cache_ttl` ist standardmäßig 300 Sekunden. Suchergebnisse werden nach "Backend + Suchbegriff + Seitennummer + Anzahl pro Seite" gecacht, also:

- Nach einer Änderung des Seiteninhalts bildet die Suche das erst nach höchstens 5 Minuten ab; den Cache leeren, um es sofort zu sehen.
- Das Cache-Backend ist das übergreifende der Site (Redis / Dateien / Datenbank); ohne Redis landet es in Dateien.

## Checkliste

- [ ] `engine` ist richtig geschrieben
- [ ] `host` ist von dieser Site aus erreichbar (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` ist ein Suchschlüssel, nicht der master key
- [ ] `search:reindex` wurde ausgeführt und die Zahlen passen
- [ ] Bei einer großen Site wurden vor dem Neuaufbau Plattenplatz und das Leerlauf-Fenster als vertretbar bestätigt
- [ ] Die Cache-Zeit wurde auf die Häufigkeit der Inhaltsupdates abgestimmt
