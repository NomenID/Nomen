<h1>Reverse-Proxy und CDN</h1>

Hinter nginx + Cloudflare zu stehen ist die häufigste Bereitstellung. Diese Seite behandelt die Stellen, die unbedingt zusammenpassen müssen, und wo man nachschaut, wenn etwas Merkwürdiges passiert.

## root auf public zeigen

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root muss auf `public/` zeigen**, nicht auf das Projektverzeichnis. Im Projektverzeichnis liegen `config/`, `docs/` und `data/`; zeigt man falsch, können die Passwörter und die Konfiguration der gesamten Seite heruntergeladen werden.

## Pseudo-Statik

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Fehlt `try_files`: nur die Startseite funktioniert, alle `/login` sind 404.
- Fehlt `$uri/`: verzeichnisartige Adressen (`/w/`) liefern 404.
- BT-Panel: Website-Einstellungen → Pseudo-Statik, diesen Block einfügen.

Websites, die keine Pseudo-Statik verwenden, setzen `app.pretty_urls` in `config/installed.php` auf `false` und verwenden stattdessen `index.php?page=`.

## Zwei Pfade, die durchgelassen werden müssen

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: Viele Panels bringen in ihren vhosts ein `location ~ .*\.(js|css)?$` mit, das vor PHP auf der Platte nach `/plugin-assets/xxx/portal.css` sucht und bei Nichtfinden 404 liefert. Die Erscheinung: „Die Seite öffnet sich, aber alle Plugin-Stile und -Skripte fehlen“.

Das `^~`-Präfix gewinnt gegen die Regex und garantiert, dass es PHP erreicht.

**`/.well-known/`**: das OIDC-Discovery-Dokument. Wenn es nicht durchgelassen wird, zeigt sich: „Discovery-Dokument 404, alle anderen OAuth-Endpunkte funktionieren“ — der Integrator bleibt gleich am ersten Schritt hängen, und es sieht aus, als wäre OIDC nicht implementiert.

## Echte IP

Sessions, Limits und Login-Schutz rechnen alle nach IP. Steht ein CDN davor, sieht PHP nur die IP des CDN — die ganze Seite teilt sich dann einen einzigen Rate-Limit-Eimer.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare-Bereiche; gemäß der offiziellen Liste vervollständigen
real_ip_header CF-Connecting-IP;
```

Prüfe nach dem Konfigurieren stichprobenartig einen Eintrag im Log, ob die Besucher-IP vermerkt ist. **Vertrau nicht dem ersten Segment von `X-Forwarded-For`** — der Client kann dort hinschreiben, was er will; Cloudflare legt die echte IP in `CF-Connecting-IP`.

Eine Falle bei den Limits: `login_ip_hard_limit` sind 20 pro Minute. Gibt das CDN die echte IP nicht durch, kann schon ein ganzes Büro auslösen, wenn alle gleichzeitig einloggen.

## Caching

| Inhalt | Cachen oder nicht |
| --- | --- |
| HTML-Seiten | Nicht cachen (dynamisch, trägt Sitzungszustand) |
| `/css/*` `/js/*` `/assets/*` | Cachen, Versionierung über `?v=` |
| `/plugin-assets/*` | Cachen, die Version ist die Änderungszeit der Datei |
| `/.well-known/*` | Ein kurzer Cache (5 Minuten) reicht |
| `/oauth/*` `/api/*` | Nie cachen |

Cloudflare cached standardmäßig Antworten, deren Endung wie eine statische Ressource aussieht. **Um festzustellen, ob eine Adresse aus dem Cache kommt oder zur Quelle geht**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# schau auf cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` ist kein Fehler, sondern bedeutet: diese Anfrage ging am Cache vorbei zur Quelle; `DYNAMIC` heißt dynamischer Inhalt, der nicht gecacht wird.

**404er werden auch gecacht** (wenn die 404 der Quelle `Cache-Control` mitbringt). Wenn eine alte Adresse nach der Behebung noch 404 liefert, schau zuerst auf `cf-cache-status`. Der Ausweg ist, das `?v=` zu ändern, damit die URL sich verändert.

Trägt eine statische Ressource ein `Set-Cookie` (manche WAFs fügen es hinzu), cached CF sie nicht — das ist das Verhalten der Panel-WAF, kein Nomen-Problem.

## HTTPS

- Überall HTTPS, HTTP 301-weitergeleitet. `base_url` mit `https://` füllen.
- `webauthn_origin` muss mit der Adressleiste des Browsers übereinstimmen, sonst schlägt die biometrische Registrierung fehl (`SecurityError`).
- Die OAuth-`redirect_uri` muss ebenfalls https sein (außer `localhost`).

## Deployment unter einem Unterpfad

**Nicht empfohlen**, aber es läuft:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Zugleich muss `base_url` in `config/brand.php` geändert werden und `/nomen` enthalten, sonst zeigen die erzeugten Links, Canonics und OAuth-Callbacks alle auf den Wurzelpfad. Viele Stellen setzen absolute Pfade zusammen; unter einem Unterpfad übersieht man leicht eine; nimm, wann immer möglich, eine Subdomain.

## Dateiberechtigungen

```bash
chown -R www:www /www/wwwroot/<Website>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Verzeichnisse, die beschreibbar sein müssen: `data/`, `public/assets/{avatars,recovery,develops}/` und `public/assets/skins/`.

Aus dem Release-Paket entpackte Dateien sind oft 666; setze sie vor dem Livegang alle auf 644.

## Häufige Eingriffe des Panels

- **`.user.ini` ist mit `chattr +i` gesperrt**: `rsync --delete` meldet dann Fehler 23; schließe es beim Deployment aus.
- **Sensitive-Datei-Regeln sperren nach Endung**: Adressen wie `/license` oder `/w/changelog` können von solchen Regeln erfasst werden — die Seite hat Inhalt, aber der Statuscode ist 404. Die Freigabe kommt in die extension conf der Website.
- **Das Panel schreibt den vhost um**: Nach Änderungen der Website-Einstellungen im Panel per `grep` prüfen, ob die Abschnitte oben noch da sind.

## Checkliste

- [ ] root zeigt auf `public/`
- [ ] `try_files` enthält `$uri/`
- [ ] `/plugin-assets/` und `/.well-known/` sind durchgelassen
- [ ] CDN gibt die echte IP durch
- [ ] HTML nicht gecacht; statische Ressourcen tragen `?v=`
- [ ] `base_url` / `webauthn_origin` stimmen mit der tatsächlichen Adresse überein
- [ ] Dateien gehören `www:www`; Dateien 644, Verzeichnisse 755
