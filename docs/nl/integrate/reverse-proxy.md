<h1>Reverse proxy en CDN</h1>

Het achter nginx + Cloudflare plaatsen is de meest voorkomende deployment. Deze pagina gaat over "de paar plekken die je zeker moet afstemmen" en "waar je moet kijken als er iets vreemds gebeurt".

## root wijst naar public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root moet `public/` zijn**, niet de projectroot. In de projectroot staan `config/`, `docs/`, `data/`; als je er verkeerd naartoe wijst, kunnen de wachtwoorden en configuratie van de hele site worden gedownload.

## Pretty URL

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Zonder `try_files`: alleen de homepage werkt, `/login` geeft overal 404.
- Zonder `$uri/`: directory-achtige adressen (`/w/`) geven 404.
- 宝塔：Site-instellingen → Pretty URL, plak dit gedeelte hier.

Sites die geen Pretty URL gebruiken, zetten `app.pretty_urls` in `config/installed.php` op `false` en gebruiken `index.php?page=`.

## Twee paden die je zeker moet doorlaten

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: het vhost van veel panels bevat standaard `location ~ .*\.(js|css)?$`, dat vóór PHP op de schijf `/plugin-assets/xxx/portal.css` zoekt; als het niet wordt gevonden, geeft het 404. Het symptoom is: "de pagina laadt, maar alle styles en scripts van plugins zijn weg". Prefix-matching met `^~` heeft voorrang op regex, dus het komt altijd bij PHP terecht.

**`/.well-known/`**: het discovery-document van OIDC. Als je dit niet doorlaat, is het symptoom "discovery-document 404, andere OAuth-endpoints werken gewoon" — de integrerende partij loopt al bij de eerste stap vast, en het lijkt of OIDC niet is geïmplementeerd.

## Echt IP-adres

Sessies, rate limiting en login-bescherming worden allemaal op basis van het IP berekend. Als er een CDN voor staat, ziet PHP alleen CDN-IP's, dus deelt de hele site één rate-limitbucket.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

Controleer na het configureren één regel in de logs om te bevestigen dat het IP van de bezoeker wordt gelogd. **Vertrouw het eerste segment van `X-Forwarded-For` niet**; dat kan de client zelf invullen, Cloudflare zet het echte IP in `CF-Connecting-IP`.

Valstrik rond rate limiting: `login_ip_hard_limit` is 20 keer per minuut. Als de CDN het echte IP niet doorgeeft, kan één kantoor vol mensen die tegelijk inloggen het al triggeren.

## Cache

| Inhoud | Wel of niet cachen? |
| --- | --- |
| HTML-pagina's | Niet cachen (dynamisch, met sessiestatus) |
| `/css/*` `/js/*` `/assets/*` | Cachen, versie wijzigen via `?v=` |
| `/plugin-assets/*` | Cachen, versie is de wijzigingstijd van het bestand |
| `/.well-known/*` | Korte cache (5 minuten) is genoeg |
| `/oauth/*` `/api/*` | Nooit cachen |

Cloudflare cached standaard responses waarvan de extensie op een statische asset lijkt. **Om te bepalen of een adres wordt gecached of naar de origin gaat**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` is geen fout; het betekent dat er deze keer niet via de cache is gegaan maar direct naar de origin; `DYNAMIC` betekent dynamische inhoud, niet gecached.

**404 wordt ook gecached** (als de origin 404 met `Cache-Control` teruggeeft). Als het oude adres na de fix nog steeds 404 geeft, kijk dan eerst naar `cf-cache-status`. De manier om het te omzeilen is `?v=` te wijzigen zodat de URL verandert.

Als statische assets `Set-Cookie` meegeven (sommige WAF's voegen dat toe), cached CF niet — dat is gedrag van de WAF van het panel, geen probleem van Nomen.

## HTTPS

- Hele site op HTTPS, HTTP 301 naar HTTPS. `base_url` invullen met `https://`.
- `webauthn_origin` moet overeenkomen met de adresbalk van de browser, anders mislukt biometrische registratie (`SecurityError`).
- Ook `redirect_uri` van OAuth moet https zijn (behalve `localhost`).

## Deployment op een subpad

**Af te raden**, maar het werkt wel:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Je moet ook `base_url` in `config/brand.php` aanpassen zodat `/nomen` erin zit; anders wijzen gegenereerde links, canonical en OAuth-callbacks allemaal naar de root. Op veel plekken wordt een absoluut pad opgebouwd, dus bij een subpad wordt er snel één gemist; als je een subdomein kunt gebruiken, gebruik dan een subdomein.

## Bestandsrechten

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Directory's die beschrijfbaar moeten zijn: `data/`, `public/assets/{avatars,recovery,develops}/`, `public/assets/skins/`. Bestanden die uit het releasepakket worden geëxtraheerd zijn vaak 666; zet ze voor de livegang allemaal op 644.

## Vaak voorkomende blokkades van het panel

- **`.user.ini` vergrendeld met `chattr +i`**: `rsync --delete` meldt fout 23; sluit het uit bij deployment.
- **Regels voor gevoelige bestanden blokkeren op de extensie**: adressen zoals `/license`, `/w/changelog` kunnen door de regels worden getroffen; de pagina heeft inhoud maar de statuscode is 404. De doorgang schrijf je in de extension conf van de site.
- **Het panel herschrijft het vhost**: nadat je de site-instellingen in het panel hebt gewijzigd, doe je een `grep` om te checken of de bovenstaande blokken er nog staan.

## Checklist

- [ ] root wijst naar `public/`
- [ ] `try_files` bevat `$uri/`
- [ ] `/plugin-assets/` en `/.well-known/` worden doorgelaten
- [ ] CDN geeft het echte IP door
- [ ] HTML niet cachen, statische assets met `?v=`
- [ ] `base_url` / `webauthn_origin` komen overeen met het echte adres
- [ ] bestandseigenaar `www:www`, bestanden 644, directory's 755
