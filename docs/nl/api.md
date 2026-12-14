<h1>Site-API</h1>

`/nomen-api` is een interface voor alleen-lezen waarmee programma's gegevens lezen; de parameters volgen de MediaWiki-conventie: `action=query` met `meta` / `list` / `titles`. De terugkeerwaarde is altijd JSON, de vorm is vast `{...}` en wordt niet onderhandeld met de requestheaders.

## Basisgebruik

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
```

| Parameter | Beschrijving |
| --- | --- |
| `action` | `query` / `help` / door plug-ins geregistreerde acties; niet doorgeven is gelijk aan `help` |
| `format` | ondersteunt alleen `json` (andere waarden geven 400) |
| `meta` | module met site-informatie |
| `list` | lijstmodule, ondersteunt `limit` / `offset` |
| `titles` / `prop` | velden op titel ophalen; meerdere scheiden met `\|` |

**Arrayparameters worden weggegooid** (zoals `?x[]=1`); alle waarden worden als strings behandeld.

## Kernmodules

| Module | Vorm | Inhoud |
| --- | --- | --- |
| `meta=siteinfo` | query | sitenaam, adres, taal, versie, skin, plug-inlijst |
| `meta=version` | query | programmaversie, PHP-versie, databasetype |
| `list=allpages` | query | gepubliceerde Pages-pagina's (vereist de Pages-plug-in) |
| `prop=info` | titles | paginametadata |
| `prop=content` | titles | paginainhoud (Markdown) |

`allpages` / `info` / `content` worden door de Pages-plug-in geregistreerd; zonder Pages zijn deze drie er niet.

## Limieten en machtigingen

- **120 keer per minuut per IP voor de hele site**; daarboven 429 + `Retry-After`.
- Modules hebben twee niveaus van machtiging: `public` (anoniem) en `admin` (beheerderssessie of een OAuth Bearer-token van een beheerder).
- Plug-inmodules met een fout geschreven machtigingsnaam geven**meteen 500**; ze worden niet standaard doorgelaten.

## Hoofdschakelaar

`api.nomen_api` in "Instellingen" van de backend; standaard ingeschakeld. Staat het uit, dan retourneert de hele `/nomen-api` een 404 — inclusief modules die door plug-ins zijn geregistreerd.

Als de site met externe programma's op deze interface aansluit, overleg dan eerst voordat je hem uitzet.

## Fouten

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Betekenis |
| --- | --- |
| `badvalue` | ongeldige parameter (bijvoorbeeld `format=xml`) |
| `nosuchaction` | deze actie bestaat niet |
| `ratelimited` | limiet overschreden |
| `api-disabled` | hoofdschakelaar staat uit |
| `permissiondenied` | vereist een beheerder |

## Zelf modules toevoegen

Zie [Plug-inontwikkeling / Site-API](plugin-dev/api.nomen).

## Op sites zonder URL-herschrijving

Het adres wordt:

```
/index.php?page=nomen-api&action=query&list=allpages
```

Het deel `page=nomen-api` is de route; de parameters daarna zijn hetzelfde als in de normale modus.

## Versie en releasebron

Deze twee zijn kleine interfaces die losstaan van `/nomen-api`:

| Eindpunt | Beschrijving |
| --- | --- |
| `GET /api/version` | de versie die deze site daadwerkelijk draait (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | officiële releasebron, geleverd door de `official`-plug-in van de officiële site; gewone sites hebben die standaard niet |

De releasebron retourneert:

```json
{
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

`priority` is `security` / `critical` / `normal` / `feature`. De regels voor automatische updates vind je in [Automatische updates](ops/auto-update.nomen).

## Valkuilen

- **`formatversion`**: de geretourneerde vorm is altijd in de stijl van `formatversion=2` (array van objecten) en de parameter `formatversion` wordt niet herkend.
- **`continue`**: als de lijst niet volledig past, wordt `continue` meegestuurd; de client gebruikt dat om te pagineren — bereken offset niet zelf.
- **te veel `titles` in één keer**: tientallen is geen probleem, duizenden zorgen voor een time-out — doe het in batches.
- **`admin`-modules met OAuth-tokens**: het token moet zijn afgegeven door een beheerdersaccount; tokens van gewone gebruikers krijgen ook 403.

## Checklist

- [ ] `action=help` kan modules oplijsten
- [ ] externe programma's gebruiken `/nomen-api` in plaats van direct de database te lezen
- [ ] de limiet volstaat (120 per minuut per IP)
- [ ] er is gecommuniceerd voordat de hoofdschakelaar wordt uitgezet
- [ ] modules met privégegevens zijn allemaal als `admin` gemarkeerd
