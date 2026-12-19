<h1>OpenID Connect</h1>

Nomen bietet sowohl OAuth 2.0 als auch OpenID Connect. Der Integrator erhält „wer dieser Benutzer ist", ohne weitere Daten der Website:

- Du brauchst nur die Identität und bist bereit, `/api/userinfo` selbst aufzurufen: nutze den OAuth-2.0-Autorisierungscode-Flow.
- Standard-OIDC-Clients: Lies das Discovery-Dokument und hol die Identität direkt aus dem `id_token`, ohne erneuten API-Aufruf.

**Kein Schalter nötig**: Es ist immer verfügbar, wenn PHP die openssl-Erweiterung hat; ohne openssl wird nur normales OAuth angeboten und kein `id_token` ausgestellt.

## Zuerst eine App anlegen

Leg eine im Adminbereich unter „Apps" an, oder auf der offenen Plattform (mit installiertem `open-platform`) können Entwickler selbst Apps anlegen. Zwei Dinge sind auszufüllen:

| Feld | Beschreibung |
| --- | --- |
| Callback-Adresse | Wohin der Autorisierungscode geht. **Muss byteweise übereinstimmen**, nicht einmal ein Schrägstrich zu viel |
| scope | Häkchen für die erlaubten Scopes |

Nach dem Anlegen erhältst du `client_id` und `client_secret`. **Das Secret wird nur einmal gezeigt**; verliert man es, bleibt nur das Zurücksetzen. Apps, die PKCE brauchen, können auf der App „PKCE erzwingen" ankreuzen (`oauth_clients.pkce_required`).

CaelLabID ist eine solche Instanz, die offene Plattform unter [https://id.caellab.com/open](https://id.caellab.com/open); andere Nomen-Instanzen ersetzen die Domain in den Beispielen durch ihre eigene.

## Scopes und Risiken

Die Autorisierungsseite ist nach Risikostufen geordnet: niedrige Risiken sind standardmäßig angekreuzt, mittlere und hohe nicht — der Benutzer muss sie selbst ankreuzen; wird ein mittleres oder hohes Risiko angekreuzt, erscheint vor dem Absenden noch einmal eine Bestätigung.

| scope | Risiko | Was es gewährt |
| --- | --- | --- |
| `openid` | niedrig | Wird immer gewährt, nur `sub` |
| `profile` | niedrig | Benutzername, Anzeigename, Avatar |
| `email` | mittel | Die verifizierte E-Mail-Adresse |
| `gender` | mittel | Geschlecht |
| `birthdate` | mittel | Geburtsdatum, `YYYY-MM-DD` |
| `country` | mittel | Land / Region (`ISO 3166-1 alpha-2`) |
| `bot.keys` | hoch | Stellt Bot-Schlüssel im Namen des Benutzers aus; die Schlüssel können im Namen des Benutzers schreiben |

Die Stufen werden in `scope_risks` in `config/app.php` geändert; nur `low` / `medium` / `high` werden akzeptiert; Scopes, die Plugins ergänzen, gelten als `high`, wenn sie kein Risiko angeben. Wenn die Scope-Liste im Discovery-Dokument nach einer Änderung nicht mitgeht, wurde hier etwas übersehen.

Auf Websites mit installiertem `quick-central-login` überspringen Erstanbieter-Apps die Bestätigung komplett — das ist nach dem Prinzip „diese App gehört zu dieser Website" entworfen; als Hinweis für den Benutzer bleibt nur `spicallogin` im Callback.

## Endpunkte

| Adresse | Zweck |
| --- | --- |
| `/.well-known/openid-configuration` | Discovery-Dokument: Endpunkte, Scopes, Signaturalgorithmen; Standard-Clients lesen meist nur dieses |
| `/oidc/jwks.json` | Öffentliche Signaturschlüssel für `id_token` (RS256), mit `kid` |
| `/oauth/authorize` | Die Autorisierungsseite (von OAuth und OIDC gemeinsam genutzt) |
| `/oauth/token` | Autorisierungscode gegen Token eintauschen, Token erneuern |
| `/api/userinfo` | Benutzerinformationen lesen (Bearer) |
| `/api/token-info` | Prüfen, ob ein Token gültig ist |
| `/oauth/revoke` | Token widerrufen |

Der `issuer` des Discovery-Dokuments stammt aus `base_url`; Integratoren prüfen `iss` dagegen.

**nginx muss `/.well-known/` durchlassen**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Fehlt das, lautet das Symptom „Discovery-Dokument liefert 404, alle anderen Endpunkte funktionieren" — das wird leicht fälschlich als nicht implementiertes OIDC gewertet.

## Autorisierungscode-Flow

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<Zufallsstring, wird bei der Rückkehr geprüft>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<Zufallsstring, nur für OIDC>
```

Nach der Bestätigung durch den Benutzer wird zurückgeleitet:

```
https://app.example.com/callback?code=<Code>&state=<unverändert zurückgegeben>&spicallogin=<optional>
```

- **`state` muss geprüft werden**, sonst ist es CSRF.
- **`spicallogin` ist nur ein „Schnell-Login"-Marker**; vergleich den Wert nicht (er ist zwischen Websites unterschiedlich), behandle ihn als Hinweis, wenn du ihn siehst.
- `code` ist **10 Minuten** gültig und wird nach einer Nutzung sofort ungültig.

Token eintauschen:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<Code>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<ursprünglicher verifier>"
```

Man kann `client_id` / `client_secret` auch in das Formular legen; beides wird unterstützt. Antwort:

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

## Token

| Typ | Gültigkeit |
| --- | --- |
| Autorisierungscode | 10 Minuten |
| access\_token | 1 Stunde |
| refresh\_token | 180 Tage; **einmal erneuert, ist das alte sofort ungültig** |

Token werden nur als Hash gespeichert; nach der Ausstellung kann selbst die Website den Klartext nicht mehr bekommen. Widerruf über `POST /oauth/revoke` (`token` + optional `token_type_hint=access_token|refresh_token`), gibt immer 200 zurück. Client-Authentifizierung: `client_id` + `client_secret` (vertrauliche Clients) oder nur `client_id` (öffentliche Clients), auch per Basic.

Beim Erneuern wird die Gültigkeit des neuen `refresh_token` wieder ab 180 Tagen berechnet.

## id\_token

`id_token` ist ein RS256-signiertes JWT, dessen `kid` zu JWKS passt.

| claim | Wann vorhanden | Beschreibung |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | immer | `aud` ist die client\_id; `exp` folgt `access_token_ttl` |
| `nonce` | wenn die Autorisierungsanfrage ein `nonce` trug | Wird unverändert zurückgeschrieben; der Client vergleicht selbst |
| `preferred_username` / `name` / `picture` | wenn der scope `profile` enthält | `picture` ist eine absolute Adresse |
| `email` / `email_verified` | wenn der scope `email` enthält |  |
| `gender` | wenn der scope `gender` enthält | Werte legt `config/genders.php` fest |
| `birthdate` | wenn der scope `birthdate` enthält | `YYYY-MM-DD`; ohne Eingabe fehlt dieser claim |
| `country` | wenn der scope `country` enthält | `ISO 3166-1 alpha-2` |

**`sub` ist app-spezifisch**: Dieselbe Person erhält in verschiedenen Apps verschiedene `sub`-Werte, und er stimmt mit dem Wert von `/api/userinfo` überein. Für eine Verknüpfung über Apps hinweg braucht es andere Mittel.

Beim Erneuern des Tokens wird auch `id_token` neu ausgestellt, aber `nonce` wird nicht mehr zurückgeschrieben (die Spezifikation verlangt es nur beim Autorisierungscode-Schritt).

## Signaturschlüssel

Bei der ersten Nutzung wird ein RSA-2048-Schlüssel erzeugt und in `data/oidc-key.json` gespeichert (0600, nicht im Repository, nicht im Release-Paket).

- **Diese Datei zu löschen bedeutet, den Schlüssel zu wechseln**: Integratoren, die JWKS gecacht haben, müssen neu laden, und jedes bereits ausgestellte id\_token scheitert an der Prüfung.
- Das Teilen des Schlüssels über mehrere Maschinen erfordert das Teilen von `data/`.
- Ohne openssl liefert `jwks.json` eine leere Liste und `/oauth/token` stellt kein `id_token` aus; der Rest läuft normal.

## id\_token prüfen

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
// Anhand der kid den passenden öffentlichen Schlüssel finden und die RS256-Signatur prüfen
// Danach iss / aud / exp / nonce prüfen
```

**Nicht nur den Payload lesen, ohne die Signatur zu prüfen**: `id_token` ist ein JWT, dessen Payload base64 ist — jeder kann ihn ändern.

## Benutzerinformationen

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "Yunyun",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Die Felder werden nach scope vergeben: `openid` gibt `sub`; `profile` gibt `username` / `display_name` / `avatar`; `email` gibt `email` / `email_verified`; `gender` gibt `gender`; `birthdate` gibt `birthdate` (`YYYY-MM-DD`). Sind die letzten beiden nicht ausgefüllt, wird `null` zurückgegeben; Integratoren können daran alte Werte aufräumen. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` kann ein relativer Pfad der Website sein**; setz die Website-Adresse davor, bevor du ihn verwendest.
- **`sub` ist app-spezifisch**; verwend ihn nicht, um dieselbe Person über Apps hinweg zu erkennen.

|  | id\_token | userinfo |
| --- | --- | --- |
| Form | Einmaliges signiertes Token | Muss jedes Mal per Bearer abgerufen werden |
| `picture` | Absolute Adresse | `avatar` ist ein relativer Pfad der Website |
| claim-Anpassung | `oidc.claims`-Hook | `userinfo.claims`-Hook |

Die beiden Hooks greifen nicht ineinander: `oidc.claims` wirkt nur auf id\_token.

## Ratenbegrenzung

| Endpunkt | Limit (pro anfragender IP) |
| --- | --- |
| `/oauth/token` | 30 pro Minute |
| `/api/userinfo` | 60 pro Minute |
| `/api/token-info` | 30 pro Minute |

Bei Überschreitung kommt 429 zurück, der Antwortheader trägt `Retry-After`. **Bei Aufrufen zwischen Servern nicht pro Benutzer ein Token eintauschen**; access\_token bis zum Ablauf cachen.

## Fehler

Einheitliches Format:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Häufige Ursachen |
| --- | --- |
| `invalid_client` | client\_id / secret falsch, oder falsche Authentifizierungsmethode |
| `invalid_grant` | Code abgelaufen, bereits verwendet, oder redirect\_uri passt nicht |
| `invalid_request` | Parameter fehlen oder `response_type` falsch |
| `invalid_scope` | Ein nicht angekreuzter scope wurde angefragt |
| `rate_limited` | Ratenbegrenzung greift |

Nicht übereinstimmende `redirect_uri` ist die häufigste Art. Beim Debuggen beide Adressen je einmal ausdrucken und Zeichen für Zeichen vergleichen; auf den abschließenden Schrägstrich, http/https und die Portnummer achten.

## Testen

Ohne echtes Konto lässt sich ein Großteil prüfen:

```bash
curl -s https://deine-site/.well-known/openid-configuration | python -m json.tool
curl -s https://deine-site/oidc/jwks.json | python -m json.tool
```

Stimmen die Struktur und `kid` mit dem öffentlichen Schlüssel überein, ist die Signaturkette durchgängig. Ein echter Login erfordert weiterhin, dass der Benutzer der Autorisierung zustimmt (möglicherweise plus Zwei-Faktor-Verifizierung).

## Stolperfallen

- **Der Reverse-Proxy lässt nur `/oauth/*` durch**: Discovery-Dokument liefert 404.
- **Cloudflare hat `/.well-known/*` gecacht**: Nach dem Schlüsselwechsel bekommen Integratoren noch das alte. Gib diesem Pfad einen kurzen Cache.
- **`iss` und `base_url` stimmen nicht überein**: Die Domain wurde geändert, `base_url` aber nicht, daher scheitert die `iss`-Prüfung aller Integratoren.
- **Berechtigungen der privaten Schlüsseldatei**: `data/oidc-key.json` muss 0600 sein und dem Benutzer `www` gehören.
- **Ein Schrägstrich zu viel in `redirect_uri`**: Der Tausch des Autorisierungscodes gegen ein Token scheitert sofort mit `invalid_grant`.

## Checkliste

- [ ] Discovery-Dokument liefert 200, `issuer` ist die richtige Adresse
- [ ] `jwks.json` hat ein `kid`
- [ ] nginx lässt `/.well-known/` durch
- [ ] `data/oidc-key.json` ist im Backup
- [ ] `state` wurde geprüft
- [ ] Signatur geprüft und `iss` / `aud` / `exp` / `nonce` validiert
- [ ] `sub` wird als Primärschlüssel des Benutzers verwendet, nicht die E-Mail
- [ ] `refresh_token` wird gespeichert und „altes ungültig" behandelt
- [ ] Token werden bis zum Ablauf gecacht, nicht bei jeder Anfrage neu eingetauscht
