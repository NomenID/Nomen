<h1>Site-API</h1>

`/nomen-api` ist eine schreibgeschützte Schnittstelle, über die Programme Daten lesen. Die Parameter folgen der MediaWiki-Konvention: `action=query` zusammen mit `meta` / `list` / `titles`. Die Antwort ist immer JSON mit fester Struktur `{...}`; es wird nicht mit dem Request-Header verhandelt.

## Grundlegende Verwendung

```bash
# Alle Module auflisten
curl -s 'https://deine-site/nomen-api?action=help'

# Site-Informationen
curl -s 'https://deine-site/nomen-api?action=query&meta=siteinfo'

# Seiten auflisten
curl -s 'https://deine-site/nomen-api?action=query&list=allpages&limit=20'

# Seiteninhalt abrufen
curl -s 'https://deine-site/nomen-api?action=query&titles=start&prop=content'
```

| Parameter | Beschreibung |
| --- | --- |
| `action` | `query` / `help` / von Plugins registrierte Actions; ohne Angabe gleich `help` |
| `format` | Es wird nur `json` unterstützt (andere Werte ergeben 400) |
| `meta` | Modul für Informationen auf Site-Ebene |
| `list` | Listenmodul; unterstützt `limit` / `offset` |
| `titles` / `prop` | Felder nach Titel abrufen; mehrere Werte mit `\|` trennen |

**Array-Parameter werden verworfen** (etwa `?x[]=1`); alle Werte werden als Strings behandelt.

## Kernmodule

| Modul | Form | Inhalt |
| --- | --- | --- |
| `meta=siteinfo` | query | Site-Name, Adresse, Sprache, Version, Skin, Plugin-Liste |
| `meta=version` | query | Programmversion, PHP-Version, Datenbanktyp |
| `list=allpages` | query | Veröffentlichte Pages-Seiten (benötigt das Pages-Plugin) |
| `prop=info` | titles | Metainformationen der Seite |
| `prop=content` | titles | Seiteninhalt (Markdown) |

`allpages` / `info` / `content` werden vom Pages-Plugin registriert; ohne Pages gibt es diese drei nicht.

## Ratenbegrenzung und Berechtigungen

- **120 Anfragen pro Minute pro IP für die gesamte Site**; darüber hinaus 429 + `Retry-After`.
- Zwei Berechtigungsstufen für Module: `public` (anonym) und `admin` (Admin-Sitzung oder OAuth-Bearer-Token eines Admins).
- Plugin-Module mit falsch geschriebenem Berechtigungsnamen liefern **sofort 500** und werden nicht standardmäßig durchgelassen.

## Hauptschalter

In den Einstellungen im Adminbereich steht `api.nomen_api`, standardmäßig aktiviert. Ist es ausgeschaltet, antwortet das gesamte `/nomen-api` mit 404 — einschließlich der von Plugins registrierten Module.

Falls die Site über externe Programme auf dieses Interface zugreift, erst abklären, bevor man es ausschaltet.

## Fehler

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Bedeutung |
| --- | --- |
| `badvalue` | Parameter ungültig (z. B. `format=xml`) |
| `nosuchaction` | Diese Action gibt es nicht |
| `ratelimited` | Ratenbegrenzung greift |
| `api-disabled` | Der Hauptschalter ist ausgeschaltet |
| `permissiondenied` | Admin erforderlich |

## Eigene Module hinzufügen

Siehe [Plugin-Entwicklung / Site-API](plugin-dev/api.nomen).

## Auf Websites ohne URL-Umschreibung

Die Adresse wird zu:

```
/index.php?page=nomen-api&action=query&list=allpages
```

`page=nomen-api` ist der Routenteil; die Parameter dahinter funktionieren wie im normalen Modus.

## Version und Release-Feed

Diese beiden sind kleine Interfaces, unabhängig von `/nomen-api`:

| Endpunkt | Beschreibung |
| --- | --- |
| `GET /api/version` | Die Version, die diese Site tatsächlich ausführt (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | Offizieller Release-Feed, bereitgestellt vom `official`-Plugin der offiziellen Website; normale Sites haben ihn standardmäßig nicht |

Der Release-Feed liefert:

```json
{
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 Zeichen>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

`priority` ist `security` / `critical` / `normal` / `feature`. Die Regeln für die automatische Aktualisierung finden Sie in [Automatische Aktualisierung](ops/auto-update.nomen).

## Stolperfallen

- **`formatversion`**: Die Antwortform ist fest im Stil von `formatversion=2` (Array von Objekten); der Parameter `formatversion` wird nicht erkannt.
- **`continue`**: Passt die Liste nicht vollständig, wird `continue` mitgeliefert; Clients blättern damit und berechnen kein eigenes offset.
- **Zu viele Titel auf einmal in `titles`**: einige Dutzend sind kein Problem, über tausend führt zu Timeout — in Stapeln abrufen.
- **`admin`-Module mit OAuth-Token**: Das Token muss von einem Admin-Konto ausgestellt sein; das Token eines normalen Benutzers ergibt ebenfalls 403.

## Checkliste

- [ ] `action=help` listet die Module auf
- [ ] Externe Programme nutzen `/nomen-api` statt direkt die Datenbank zu lesen
- [ ] Die Ratenbegrenzung reicht aus (120 Anfragen/Minute/IP)
- [ ] Vor dem Ausschalten des Hauptschalters wurde Rücksprache gehalten
- [ ] Module mit privaten Daten sind alle als `admin` markiert
