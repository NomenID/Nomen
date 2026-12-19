<h1>OpenID Connect</h1>

Nomen biedt zowel OAuth 2.0 als OpenID Connect. Wat de integrator krijgt is "wie deze gebruiker is", zonder enige andere gegevens van de site:

- Je hebt alleen de identiteit nodig en bent bereid `/api/userinfo` zelf aan te roepen: gebruik de autorisatiecode-stroom van OAuth 2.0.
- Standaard OIDC-clients: lees het discovery-document en neem de identiteit rechtstreeks uit `id_token`, zonder nog een interface aan te roepen.

**Geen schakelaar nodig**: het is altijd beschikbaar wanneer PHP de openssl-extensie heeft; zonder openssl wordt alleen gewone OAuth aangeboden en wordt er geen `id_token` afgegeven.

## Maak eerst een app aan

Maak er een aan in het gedeelte "Apps" van het beheerspaneel, of laat ontwikkelaars er zelf een maken op het open platform (met `open-platform` geïnstalleerd). Twee dingen in te vullen:

| Veld | Beschrijving |
| --- | --- |
| Callback-adres | Waar de autorisatiecode naartoe gaat. **Moet byte voor byte overeenkomen**, niet eens één schuine streep extra |
| scope | Vink de toegestane scopes aan |

Na het aanmaken krijg je `client_id` en `client_secret`. **Het secret wordt maar één keer getoond**; ben je het kwijt, dan kan het alleen worden gereset. Apps die PKCE nodig hebben, kunnen op de app "PKCE afdwingen" aanvinken (`oauth_clients.pkce_required`).

CaelLabID is zo'n instantie, met het open platform op [https://id.caellab.com/open](https://id.caellab.com/open); andere Nomen-instanties vervangen het domein in de voorbeelden door het hunne.

## Scopes en risico's

De autorisatiepagina is ingedeeld op risiconiveau: scopes met laag risico zijn standaard aangevinkt, die met gemiddeld en hoog risico niet en moet de gebruiker zelf aanvinken; wordt een gemiddeld of hoog risico aangevinkt, dan verschijnt er vóór het verzenden nog een bevestiging.

| scope | Risico | Wat het geeft |
| --- | --- | --- |
| `openid` | laag | Wordt altijd gegeven, alleen `sub` |
| `profile` | laag | Gebruikersnaam, weergavenaam, avatar |
| `email` | gemiddeld | Het geverifieerde e-mailadres |
| `gender` | gemiddeld | Geslacht |
| `birthdate` | gemiddeld | Geboortedatum, `YYYY-MM-DD` |
| `country` | gemiddeld | Land / regio (`ISO 3166-1 alpha-2`) |
| `bot.keys` | hoog | Geeft Bot-sleutels af namens de gebruiker; de sleutels kunnen namens de gebruiker schrijven |

De niveaus worden gewijzigd in `scope_risks` van `config/app.php` en accepteren alleen `low` / `medium` / `high`; scopes die plugins toevoegen tellen als `high` als ze geen risico opgeven. Blijft de scope-lijst in het discovery-document na een wijziging achter, dan ontbreekt er iets op deze plek.

Op sites met `quick-central-login` geïnstalleerd slaan first-party-apps de bevestiging volledig over — dat is ontworpen op basis van "deze app is van de site zelf"; als enige hint voor de gebruiker rest `spicallogin` in de callback.

## Eindpunten

| Adres | Doel |
| --- | --- |
| `/.well-known/openid-configuration` | Discovery-document: eindpunten, scopes, handtekening-algoritmen; standaardclients lezen meestal alleen dit |
| `/oidc/jwks.json` | Publieke handtekening-sleutels voor `id_token` (RS256), met `kid` |
| `/oauth/authorize` | De autorisatiepagina (gedeeld door OAuth en OIDC) |
| `/oauth/token` | Autorisatiecode inruilen voor tokens, tokens verversen |
| `/api/userinfo` | Gebruikersgegevens lezen (Bearer) |
| `/api/token-info` | Controleren of een token geldig is |
| `/oauth/revoke` | Token intrekken |

De `issuer` van het discovery-document komt uit `base_url`; de integrator valideert `iss` daartegen.

**nginx moet `/.well-known/` doorlaten**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Het symptoom van het ontbreken: "het discovery-document geeft 404, alle andere eindpunten werken" — makkelijk aangezien voor OIDC dat niet is geïmplementeerd.

## Autorisatiecode-stroom

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Na bevestiging door de gebruiker wordt er terugverwezen:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` moet worden gevalideerd**, anders is het CSRF.
- **`spicallogin` is alleen een "snel inloggen"-markering**; vergelijk de waarde niet (deze verschilt per site), behandel hem als een hint wanneer je hem ziet.
- `code` is **10 minuten** geldig en wordt direct ongeldig na één keer gebruik.

Inruilen voor een token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

Je kunt `client_id` / `client_secret` ook in het formulier zetten; beide worden ondersteund. Antwoord:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Tokens

| Type | Geldigheid |
| --- | --- |
| Autorisatiecode | 10 minuten |
| access\_token | 1 uur |
| refresh\_token | 180 dagen; **één verversing maakt de oude direct ongeldig** |

Tokens worden alleen als hash opgeslagen; eenmaal afgegeven kan zelfs de site zelf de leesbare tekst niet meer ophalen. Intrekken gebeurt met `POST /oauth/revoke` (`token` + optioneel `token_type_hint=access_token|refresh_token`); het antwoord is altijd 200. Clientauthenticatie: `client_id` + `client_secret` (vertrouwelijke clients) of alleen `client_id` (openbare clients), ook via Basic.

Bij verversen wordt de geldigheid van het nieuwe `refresh_token` opnieuw vanaf 180 dagen geteld.

## id\_token

Het `id_token` is een met RS256 ondertekend JWT waarvan de `kid` bij de JWKS hoort.

| claim | Wanneer aanwezig | Beschrijving |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | altijd | `aud` is de client\_id; `exp` volgt `access_token_ttl` |
| `nonce` | wanneer het autorisatieverzoek een `nonce` droeg | Ongewijzigd teruggeschreven; de client vergelijkt zelf |
| `preferred_username` / `name` / `picture` | wanneer de scope `profile` bevat | `picture` is een absoluut adres |
| `email` / `email_verified` | wanneer de scope `email` bevat |  |
| `gender` | wanneer de scope `gender` bevat | De waarden worden bepaald door `config/genders.php` |
| `birthdate` | wanneer de scope `birthdate` bevat | `YYYY-MM-DD`; niet ingevuld, dan verschijnt deze claim niet |
| `country` | wanneer de scope `country` bevat | `ISO 3166-1 alpha-2` |

**`sub` is per app**: dezelfde persoon krijgt in verschillende apps een andere `sub`, en hij is gelijk aan de waarde die `/api/userinfo` retourneert. Om over apps heen te koppelen zijn andere middelen nodig.

Bij het verversen van het token wordt ook `id_token` opnieuw afgegeven, maar `nonce` wordt niet meer teruggeschreven (de specificatie vereist het alleen bij de autorisatiecode-stap).

## Handtekening-sleutels

Bij het eerste gebruik wordt een RSA 2048 gegenereerd en opgeslagen in `data/oidc-key.json` (0600, niet in de repository, niet in het releasepakket).

- **Dit bestand verwijderen staat gelijk aan het wisselen van de sleutel**: integrators die de JWKS hebben gecached moeten hem opnieuw ophalen, en elk reeds afgegeven id\_token faalt bij de validatie.
- De sleutel delen over meerdere machines vereist het delen van `data/`.
- Zonder openssl retourneert `jwks.json` een lege lijst en geeft `/oauth/token` geen `id_token` af; de rest verloopt normaal.

## id\_token valideren

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Kijk niet alleen naar de payload zonder de handtekening te verifiëren**: `id_token` is een JWT, de payload is base64 — iedereen kan hem wijzigen.

## Gebruikersgegevens

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

De velden worden per scope gegeven: `openid` geeft `sub`; `profile` geeft `username` / `display_name` / `avatar`; `email` geeft `email` / `email_verified`; `gender` geeft `gender`; `birthdate` geeft `birthdate` (`YYYY-MM-DD`). Wanneer de laatste twee niet zijn ingevuld, wordt `null` geretourneerd en kan de integrator daarmee oude waarden opruimen. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` kan een relatief pad binnen de site zijn**; zet er het site-adres voor voordat je hem gebruikt.
- **`sub` is per app**; gebruik hem niet om dezelfde persoon over apps heen te herkennen.

|  | id\_token | userinfo |
| --- | --- | --- |
| Vorm | Eenmalig ondertekend token | Moet elke keer met Bearer worden aangeroepen |
| `picture` | Absoluut adres | `avatar` is een relatief pad binnen de site |
| claim-aanpassing | `oidc.claims`-hook | `userinfo.claims`-hook |

De twee hooks werken niet samen: `oidc.claims` beïnvloedt alleen het id\_token.

## Rate limiting

| Eindpunt | Limiet (per aanvragend IP) |
| --- | --- |
| `/oauth/token` | 30 per minuut |
| `/api/userinfo` | 60 per minuut |
| `/api/token-info` | 30 per minuut |

Boven de limiet wordt 429 geretourneerd, met `Retry-After` in de antwoordheader. **Bij calls tussen servers niet per gebruiker een token inruilen**; cache de access\_token tot hij verloopt.

## Fouten

Uniforme opmaak:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Veelvoorkomende oorzaken |
| --- | --- |
| `invalid_client` | client\_id / secret fout, of verkeerde authenticatiemethode |
| `invalid_grant` | Code verlopen, al gebruikt, of redirect\_uri komt niet overeen |
| `invalid_request` | Parameters ontbreken of `response_type` fout |
| `invalid_scope` | Een niet aangevinkte scope aangevraagd |
| `rate_limited` | Rate limit geactiveerd |

Een niet-overeenkomende `redirect_uri` is de meest voorkomende categorie. Print bij het debuggen beide adressen en vergelijk ze teken voor teken; let op de schuine streep aan het einde, http/https en het poortnummer.

## Testen

Zonder echt account kun je een groot deel verifiëren:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Klopt de structuur en komt `kid` overeen met de publieke sleutel, dan werkt de handtekening-keten. Een echte login vereist nog steeds dat de gebruiker de autorisatie goedkeurt (mogelijk plus verificatie in twee stappen).

## Valkuilen

- **De reverse proxy laat alleen `/oauth/*` door**: het discovery-document geeft 404.
- **Cloudflare heeft `/.well-known/*` gecached**: na sleutelrotatie krijgt de integrator nog steeds de oude. Geef dit pad een korte cache.
- **`iss` en `base_url` komen niet overeen**: het domein is gewijzigd maar `base_url` niet, waardoor de `iss`-validatie van alle integrators faalt.
- **Rechten van het privésleutelbestand**: `data/oidc-key.json` moet 0600 zijn en eigendom van `www`.
- **Een schuine streep extra in `redirect_uri`**: het inruilen van de autorisatiecode voor een token faalt direct met `invalid_grant`.

## Controlelijst

- [ ] Het discovery-document geeft 200 en `issuer` is het juiste adres
- [ ] `jwks.json` bevat een `kid`
- [ ] nginx laat `/.well-known/` door
- [ ] `data/oidc-key.json` zit in de back-ups
- [ ] `state` is gevalideerd
- [ ] Handtekening geverifieerd en `iss` / `aud` / `exp` / `nonce` gevalideerd
- [ ] `sub` wordt als primaire sleutel van de gebruiker gebruikt, niet het e-mailadres
- [ ] `refresh_token` wordt opgeslagen en "oude ongeldig" wordt afgehandeld
- [ ] Tokens worden gecached tot ze verlopen, niet bij elke aanvraag ingeruild
