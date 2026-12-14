<h1>Inloggen via derden</h1>

Gebruikers kunnen inloggen met GitHub, Google, Microsoft, CaelLabID of elke provider die compatibel is met OAuth2 / OIDC. Providers worden opgeslagen in de database `identity_providers`; `config/identity-providers.php` is alleen de 'preset voor nieuwe aanmeldingen'.

## Een nieuwe aanmaken

Beheer → 'Inlogmethoden' → Nieuw:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

Betekenis van de velden: zie [een externe identiteitsprovider aansluiten](integrate/oauth-provider.nomen).

**De callback-URL is vast**: `https://你的站点/auth/<slug>/callback`; het beheerformulier toont hem in realtime, met een kopieerknop. Vul hem byte-voor-byte in in het beheer van de provider.

## Protocoldetails

- Autorisatiecode-stroom; `state` beschermt tegen CSRF en **PKCE S256** (ingeschakeld als de provider dit ondersteunt).
- IP-rate limiting van de aanvrager: `/auth/<slug>/redirect` 120 keer per minuut.
- `type` is `oauth2` of `oidc`; bij `oidc` worden de endpoints opgehaald uit het discovery-document (als de provider dat heeft).
- `token_auth` is `post` of `basic`; dit bepaalt waar de credentials worden geplaatst bij het inwisselen van de token.

## Regels voor accountkoppeling

| Situatie | Gedrag |
| --- | --- |
| De provider retourneert een **geverifieerd** e-mailadres en er is al een account met dat e-mailadres | Automatisch koppelen aan dat account |
| E-mailadres niet geverifieerd / geen e-mailadres opgegeven | Een nieuw account aanmaken (bij een gebruikersnaamconflict wordt automatisch een achtervoegsel toegevoegd) |
| Hetzelfde externe account logt opnieuw in | De bestaande koppeling gebruiken |

**Als `email_verified_field` leeg blijft, vertrouw je het door de provider geretourneerde e-mailadres**. Dit is een beveiligingsafweging: bij een lege waarde kan een ongeverifieerd e-mailadres alsnog aan een bestaand account worden gekoppeld, waardoor identiteitsfraude mogelijk is. Als de provider een verificatiemarkering geeft, moet je dit veld invullen.

## Presets

| Identificatie | Type | Standaard scope | Opmerkingen |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | Het e-mailadres in de gebruikersgegevens kan leeg zijn; er wordt dan ook `/user/emails` opgevraagd |
| `google` | oidc | `openid profile email` | Controleert `email_verified` |
| `microsoft` | oidc | `openid profile email` | Gebruikt `sub` als ID, niet `id` |
| `caellabid` | oidc | `openid profile` | `avatar` is een site-relatief pad; de e-mailscope is standaard niet ingeschakeld |

## Relatie met de hoofdschakelaar van de inlogmethoden

- 'Inloggen via derden' op de beheerpagina 'Inlogmethoden' is de **hoofdschakelaar**; als deze uit staat, retourneren alle `/auth/*` een 404.
- 'Inschakelen' van een individuele provider bepaalt alleen of de knop wordt getoond en of autorisatie kan worden gestart.
- Als de hoofdschakelaar uit staat, telt de beschikbaarheidscontrole derden niet mee als beschikbare methode.

## Problemen oplossen

| Symptoom | Oorzaak |
| --- | --- |
| 400 `invalid_client` | client\_id / secret onjuist, of `token_auth` verkeerd ingevuld |
| 500 op de callback-pagina | Veldmapping fout of tokenuitwisseling mislukt; bekijk de logs |
| Na het inloggen niet samengevoegd met een bestaand account | Het e-mailadres van de provider is niet geverifieerd |
| Knop wordt niet getoond | Provider niet ingeschakeld, of hoofdschakelaar uit |
| Blijft terugkeren naar de inlogpagina | `state` komt niet overeen (cookie gewist? cross-domein?) |

## Checklist

- [ ] Callback-URL byte-voor-byte in het beheer van de provider ingevuld
- [ ] `subject_field` is een stabiel veld
- [ ] `email_verified_field` ingevuld (als de provider dit biedt)
- [ ] E-mailadres aangevraagd in de scope
- [ ] Een volledige login uitgevoerd met een nieuw account
