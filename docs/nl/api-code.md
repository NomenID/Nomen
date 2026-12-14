<h1>Inloggen met API-code</h1>

Inloggen met API-code is een meegeleverde plugin (`plugins/api-code/`), **standaard niet ingeschakeld**. Het registreert een nieuwe inlogmethode: de gebruiker koppelt een identificatie (telefoonnummer, e-mailadres of alles wat jouw API kan bereiken); bij het inloggen stuurt de site de verificatiecode via de HTTP-endpoint die je configureert. Code invoeren en je bent binnen. SMS-gateways, API-maildiensten en zelf gehoste webhooks werken allemaal.

## Inschakelen

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Als de plugin is geïnstalleerd maar er is geen verzendende endpoint geconfigureerd, **verschijnt deze methode niet** op de inlogpagina; hij beslaat alleen een `/api-code`-pagina. De configuratie staat in `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Sleutel | Beschrijving |
| --- | --- |
| `url` | **Verplicht**. Alleen als dit niet leeg is verschijnt de methode op de inlogpagina; leegmaken schakelt hem uit |
| `method` | `POST` (standaard) of `GET`. In GET-modus zet je `{{identifier}}` / `{{code}}` zelf in de URL; waarden worden URL-gecodeerd |
| `headers` | worden ongewijzigd verzonden; schrijf hier je geheime sleutel, commit hem niet in de repository |
| `body` | sjabloon voor de POST-body; `{{identifier}}` en `{{code}}` worden letterlijk vervangen; het Content-Type declareer je zelf in headers |
| `timeout` | seconden, 1–15, standaard 5 |
| `label` | naam op de inlogpagina; standaard uit het woordenboek "API-verificatiecode" |
| `base_path` | adres van de pluginpagina, standaard `/api-code`; ook aanpasbaar in "Mounts" in het beheerpaneel |

Een 2xx-antwoord van de interface telt als succesvol verzonden; de plugin parseert de responsbody van de gateway niet. **Cloudprovider-API's met request-ondertekening** (HMAC-ondertekende SMS van Alibaba Cloud of Tencent Cloud, dat soort) passen niet in dit generieke sjabloon — plaats er gewoon je eigen doorstuurdienst voor.

## Koppelen

Na het inloggen bezoekt de gebruiker `/api-code`: identificatie toevoegen → code ontvangen en bevestigen → koppeling geslaagd. Ook het koppelen zelf vereist een verificatiecode, dus alleen identificaties die echt bereikbaar zijn worden gekoppeld. Elk account kan er maximaal 5 koppelen; de eerste wordt automatisch de primaire identificatie; de primaire identificatie kan worden gewijzigd en na verwijdering neemt de oudste overgebleven automatisch over.

Een identificatie is wereldwijd uniek en wijst naar precies één account: bij het inloggen is er geen dubbelzinnigheid van "account kiezen".

## Inloggen

De inlogpagina toont de optie "API-verificatiecode" (of de naam die je configureert). Daarna: identificatie invoeren → code ontvangen → code invoeren → ingelogd. De flow komt overeen met inloggen per e-mailcode: tweestapsverificatie geldt wanneer dat hoort en niet-geactiveerde accounts komen nog steeds op de activatiepagina terecht.

## Beveiligingsgedrag

- Codes worden alleen als hash opgeslagen, 10 minuten geldig en ongeldig na 5 foutieve pogingen; opnieuw verzenden vervangt de oude code.
- Verzendlimiet: één per identificatie per 60 seconden, 10 per IP per uur (afhankelijk van Redis; als Redis niet beschikbaar is, wordt doorgelaten, in lijn met het kernbeleid).
- De inlogpagina maakt geen onderscheid tussen wel of geen bestaande identificatie; een niet-gekoppelde identificatie krijgt dezelfde "verzonden"-melding, wat account-enumeratie voorkomt.
- Een mislukte verzending schrijft alleen naar het log; de gatewaystatus wordt nooit in de interface getoond.

## License

Apache-2.0; zie [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) in de plugin-repository.
