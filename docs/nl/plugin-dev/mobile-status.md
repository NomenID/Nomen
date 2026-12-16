<h1>Mobiele status en bevestiging op de telefoon</h1>

De status die mobiele clients pollen (zoals aanmeldverzoeken die op bevestiging wachten) komt uit één endpoint, `GET /api/mobile/status`. Plugins voegen hun eigen secties toe via de hook `mobile.status`. De core bepaalt alleen de omslag en is van geen enkele plugin afhankelijk.

## Endpoints

| Endpoint | Doel |
| --- | --- |
| `GET /api/mobile/status` | Mobiele status samenvoegen; plugins geven secties terug |
| `POST /api/mobile/device-token` | De server van een app wisselt zijn OAuth-access token in voor een langlevend apparaattoken |

`/api/mobile/status` accepteert twee soorten authenticatie:

- `Authorization: Bearer <access token>`: een OAuth-access token of apparaattoken met de scope `mobile.status`.
- Browsersessie van dezelfde origin: gebruikt door een bevestigingspagina; alleen gecontroleerd als er geen Bearer-token is.

De queryparameter `access_token` wordt niet geaccepteerd. Een ontbrekend token geeft 401; een token zonder `mobile.status` geeft 403 met `missing_scope: ["mobile.status"]` zodat de client opnieuw kan autoriseren. Antwoorden dragen `Cache-Control: no-store` en zijn rate-limited per token/sessie; boven de limiet krijg je 429 met `poll_after`.

## Antwoord

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` is in seconden. De waarde op het hoogste niveau is de suggestie bij inactiviteit (standaard 15); een sectie kan om een kleinere waarde vragen als er werk is (bijvoorbeeld 1–2 zolang er verzoeken wachten), en clients gebruiken de kleinste waarde die voorkomt. Plugins laten hun sectie weg als er niets te melden is; zonder `mobile.status`-listeners heeft het antwoord nog steeds `ok` en een lege `sections`. Als één callback een uitzondering gooit, ontbreekt alleen zijn eigen sectie. Als het hele antwoord groter is dan 64 KB, vallen secties vanaf het einde weg en wordt `truncated: true` toegevoegd.

## Scopes

De scopetabel van de core bevat `mobile.status` (gemiddeld risico). Plugins registreren hun eigen scopes via `oauth.scopes`; een sectie die gevoelige gegevens leest, moet `context.scopes` controleren op zijn eigen scope, niet alleen op de basis-scope `mobile.status` — anders zou een token dat is uitgegeven voordat de plugin werd geïnstalleerd automatisch de nieuwe gegevens zien.

## De mobile.status-hook

Bij de gewone `Hooks::filter` zou een uitzondering in één callback de hele keten afbreken; de statusaggregatie isoleert elke callback. Het komt overeen met `Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` bevat `user_id`, `scopes` (de scopes die aan het token zijn verleend; bij sessie-authenticatie alle scopes), `via` (`token` / `session`), `client_id`, `user_agent` en `ip`. Regels:

- Alleen lezen, geen neveneffecten, JSON-serialiseerbaar; de sleutel van de sectie is de slug van de plugin.
- Stop geen schrijfacties in het status-endpoint (bevestigen/annuleren gaan nog steeds via de eigen POST-endpoints van de plugin).
- Het statusantwoord wordt nooit tussen verzoeken gecachet.

## Apparaattokens

Een mobiele app kan de ID-site na het inloggen meestal niet rechtstreeks aanroepen. De server van de app kan zijn eigen access token inwisselen voor een langer levend apparaattoken met bepaalde scopes:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Geeft `token` terug (op dezelfde manier gebruikt in `Authorization: Bearer`), plus `token_type`, `expires_in` en `scope`. Als `scope` ontbreekt, worden alle scopes van het bovenliggende token gebruikt; aangevraagde scopes moeten al bij het bovenliggende token horen, en ontbrekende geven 403 + `missing_scope`. De levensduur wordt beheerd door `device_token_ttl` in `config/app.php` (standaard 30 dagen); apparaattokens staan in dezelfde tabel als gewone access tokens en kunnen op dezelfde manier worden ingetrokken.

## Pollingdiscipline

- Poll alleen op de voorgrond; stop als de pagina verborgen is of de app naar de achtergrond gaat, en controleer één keer bij terugkomst.
- Bij inactiviteit: gebruik de `poll_after` op het hoogste niveau (standaard 15 seconden). Zolang er verzoeken wachten, gebruik de waarde van de sectie (meestal 1–2 seconden).
- Bij 429: back off volgens `poll_after` / `Retry-After`; back off ook bij fouten.
- Er is geen push. Een telefoon waarop noch de pagina noch de app open is, ontvangt niets; houd QR-login of een andere fallback op de inlogpagina van de computer.

## Referentie-implementatie

De meegeleverde plugin `device-login` is een volledig voorbeeld: op de computer neemt `/device-login/start` het account aan en toont het een code van twee cijfers; op de telefoon pollt `/device-login/confirm` of een app met een token met de scopes `mobile.status` + `device-login` en bevestigt of annuleert via `POST /device-login/approve` / `deny`.
