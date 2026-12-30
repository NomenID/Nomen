<h1>Site-API</h1>

`/nomen-api` is een interface voor alleen-lezen waarmee programma's gegevens lezen; de parameters volgen de MediaWiki-conventie: `action=query` met `meta` / `list` / `titles`. De terugkeerwaarde is altijd JSON, de vorm is vast `{...}` en wordt niet onderhandeld met de requestheaders. Alle beschrijvingen in de hulp, modulebeschrijvingen en foutmeldingen zijn altijd in het Engels, ongeacht de sitetaal.

## Basisgebruik

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | sitenaam, adres, taal, versie, logo |
| `meta=version` | query | programmaversie (`product` / `version` / `url`) |
| `list=allpages` | query | gepubliceerde Pages-pagina's (vereist de Pages-plug-in) |
| `list=search` | query | gepubliceerde pagina's doorzoeken (vereist de Search-plugin) |
| `prop=info` | titles | paginametadata |
| `prop=content` | titles | paginabody met `contentmodel` (`markdown` of `nomencode`) |
| `prop=revisions` | titles | paginageschiedenis (vereist de Pages-plugin) |

`allpages` / `info` / `content` / `revisions` worden geregistreerd door de Pages-plugin, `search` door de Search-plugin; zonder de plugin bestaan de modules niet. `meta=siteinfo` accepteert in `siprop`: `general` / `extensions` / `skins` / `rights`; `rights` geeft ook `groups`.

Pagina-items uit `allpages` en `info` bevatten `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` en `updated_at`. `prop=revisions` geeft versies met de nieuwste eerst; `content=1` voegt de inhoud en het formaat van elke versie toe. Of de geschiedenis openbaar is, volgt de Pages-instelling `history`.

## Limieten en machtigingen

- **120 keer per minuut per IP voor de hele site**; daarboven 429 + `Retry-After`.
- Toegang kan `public` zijn (iedereen), `admin` (beheerderssessie of OAuth-Bearer-token van een beheerder), of een vermogensnaam zoals `users.manage` (het account van de sessie of het OAuth-token moet dat vermogen hebben).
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
| `missingparam` | een verplichte parameter ontbreekt |
| `nosuchaction` | deze action bestaat niet |
| `unknownmodule` | dit meta-/list-/prop-module bestaat niet |
| `toomanyvalues` | te veel titels in één aanvraag |
| `ratelimited` | limiet bereikt |
| `api-disabled` | hoofdschakelaar uit |
| `permissiondenied` | onvoldoende rechten |
| `internalerror` | een plugin schreef een verkeerde rechtennaam of toegangsniveau |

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

`releases` staat met de nieuwste vooraan; `support` is gesorteerd per minorversie.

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
