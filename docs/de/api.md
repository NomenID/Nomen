<h1>Site-API</h1>

`/nomen-api` ist eine schreibgeschützte Schnittstelle, über die Programme Daten lesen. Die Parameter folgen der MediaWiki-Konvention: `action=query` zusammen mit `meta` / `list` / `titles`. Die Antwort ist immer JSON mit fester Struktur `{...}`; es wird nicht mit dem Request-Header verhandelt. Alle Beschreibungen in der Hilfe, Modulbeschreibungen und Fehlermeldungen sind immer auf Englisch, unabhängig von der Site-Sprache.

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
| `meta=siteinfo` | query | Site-Name, Adresse, Sprache, Version, Logo |
| `meta=version` | query | Programmversion (`product` / `version` / `url`) |
| `list=allpages` | query | Veröffentlichte Pages-Seiten (benötigt das Pages-Plugin) |
| `list=search` | query | Veröffentlichte Seiten durchsuchen (benötigt das Search-Plugin) |
| `prop=info` | titles | Metainformationen der Seite |
| `prop=content` | titles | Seiteninhalt mit `contentmodel` (`markdown` oder `nomencode`) |
| `prop=revisions` | titles | Seitenhistorie (benötigt das Pages-Plugin) |

`allpages` / `info` / `content` / `revisions` werden vom Pages-Plugin registriert, `search` vom Search-Plugin; ohne das jeweilige Plugin gibt es seine Module nicht. `meta=siteinfo` akzeptiert in `siprop`: `general` / `extensions` / `skins` / `rights`; `rights` liefert auch `groups`.

Seiteneinträge aus `allpages` und `info` enthalten `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` und `updated_at`. `prop=revisions` liefert Versionen mit der neuesten zuerst; `content=1` hängt Inhalt und Format jeder Version an. Ob die Historie öffentlich ist, folgt der Pages-Einstellung `history`.

## Ratenbegrenzung und Berechtigungen

- **120 Anfragen pro Minute pro IP für die gesamte Site**; darüber hinaus 429 + `Retry-After`.
- Der Zugriff kann `public` sein (anonym), `admin` (Admin-Sitzung oder Admin-OAuth-Bearer-Token) oder ein Fähigkeitsname wie `users.manage` (das Konto der Sitzung bzw. des OAuth-Tokens muss diese Fähigkeit besitzen).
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
| `missingparam` | Pflichtparameter fehlt |
| `nosuchaction` | Diese Action gibt es nicht |
| `unknownmodule` | Dieses Meta-/List-/Prop-Modul gibt es nicht |
| `toomanyvalues` | Zu viele Titel in einer Anfrage |
| `ratelimited` | Ratenbegrenzung greift |
| `api-disabled` | Der Hauptschalter ist ausgeschaltet |
| `permissiondenied` | Nicht genügend Berechtigung |
| `internalerror` | Ein Plugin hat einen falschen Berechtigungsnamen oder Zugriffslevel geschrieben |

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
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` ist mit dem neuesten zuerst sortiert; `support` ist nach Nebenversionen gegliedert.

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
