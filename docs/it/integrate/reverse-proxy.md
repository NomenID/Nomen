<h1>Proxy inverso e CDN</h1>

Mettere il sito dietro nginx + Cloudflare è la configurazione di deploy più comune. Questa pagina raccoglie "i punti che vanno abbinati per forza" e "dove guardare quando qualcosa si comporta in modo strano".

## root che punta a public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root deve essere `public/`**, non la radice del progetto. Nella radice del progetto ci sono `config/`, `docs/`, `data/`; se sbagli il puntamento, password e configurazione dell'intero sito possono essere scaricate.

## Pretty URL

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Senza `try_files`: si apre solo la home page, `/login` dà tutto 404.
- Senza `$uri/`: gli indirizzi di tipo directory (`/w/`) danno 404.
- 宝塔：Impostazioni sito → Pretty URL, incolla questa sezione.

I siti che non usano Pretty URL impostano `app.pretty_urls` in `config/installed.php` su `false` e usano `index.php?page=`.

## Due percorsi da lasciar passare per forza

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: il vhost di molti pannelli include già `location ~ .*\.(js|css)?$`, che cerca sul disco prima del PHP `/plugin-assets/xxx/portal.css`; se non lo trova, risponde 404. Il sintomo è "la pagina si apre, ma stili e script dei plugin sono tutti persi". Il prefisso `^~` ha precedenza sulle regex e garantisce che la richiesta arrivi sempre al PHP.

**`/.well-known/`**: è il documento di discovery di OIDC. Se non lo fai passare, il sintomo è "documento di discovery 404, gli altri endpoint OAuth funzionano" — la parte che si integra si blocca già al primo passo, e sembra che OIDC non sia implementato.

## IP reale

Sessioni, rate limit e protezione del login si calcolano tutti in base all'IP. Con un CDN davanti, il PHP vede solo l'IP del CDN, quindi tutto il sito condivide un unico bucket di rate limit.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

A configurazione fatta, controlla una voce nei log per confermare che registra l'IP del visitatore. **Non fidarti del primo segmento di `X-Forwarded-For`**: lo può scrivere chiunque dal lato client, Cloudflare mette l'IP reale in `CF-Connecting-IP`.

Trappola sul rate limit: `login_ip_hard_limit` è 20 richieste al minuto. Se il CDN non inoltra l'IP reale, basta che più persone dello stesso ufficio facciano login insieme per innescarlo.

## Cache

| Contenuto | Da mettere in cache? |
| --- | --- |
| Pagine HTML | No (dinamiche, con stato di sessione) |
| `/css/*` `/js/*` `/assets/*` | Sì, cambia versione con `?v=` |
| `/plugin-assets/*` | Sì, la versione è l'orario di modifica del file |
| `/.well-known/*` | Basta un cache breve (5 minuti) |
| `/oauth/*` `/api/*` | Mai |

Cloudflare, di default, mette in cache le risposte la cui estensione assomiglia a una risorsa statica. **Per capire se un indirizzo è in cache o va in origine**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` non è un errore: significa che questa volta non è passato dalla cache ed è andato in origine; `DYNAMIC` indica contenuto dinamico, non in cache.

**Anche i 404 finiscono in cache** (quando l'origine risponde 404 con `Cache-Control`). Se dopo la correzione il vecchio indirizzo dà ancora 404, controlla prima `cf-cache-status`. Il modo per aggirarlo è cambiare `?v=` e far cambiare URL.

Quando le risorse statiche portano `Set-Cookie` (alcuni WAF lo aggiungono), CF non le mette in cache: è un comportamento del WAF del pannello, non un problema di Nomen.

## HTTPS

- Tutto il sito su HTTPS, HTTP reindirizzato con 301. `base_url` va compilato con `https://`.
- `webauthn_origin` deve coincidere con la barra degli indirizzi del browser, altrimenti la registrazione biometrica fallisce (`SecurityError`).
- Anche `redirect_uri` di OAuth deve essere https (tranne `localhost`).

## Deploy su sottopercorso

**Sconsigliato**, ma funziona:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Devi anche modificare `base_url` in `config/brand.php` includendo `/nomen`, altrimenti i link generati, i canonical e le callback OAuth punteranno tutti alla root. In molti punti l'URL viene composto come percorso assoluto, quindi sotto un sottopercorso è facile dimenticarne uno; se puoi usare un sottodominio, usa un sottodominio.

## Permessi dei file

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Directory scrivibili: `data/`, `public/assets/{avatars,recovery,develops}/`, `public/assets/skins/`. I file estratti dal pacchetto di release sono spesso 666; prima del go-live allineali a 644.

## Blocchi comuni dei pannelli

- **`.user.ini` bloccato con `chattr +i`**: `rsync --delete` segnala l'errore 23; escludilo al deploy.
- **Le regole sui file sensibili bloccano in base all'estensione**: indirizzi come `/license`, `/w/changelog` possono finire nelle regole; la pagina ha contenuto ma risponde 404. Il permesso va scritto nell'extension conf del sito.
- **Il pannello riscrive il vhost**: dopo aver cambiato le impostazioni del sito nel pannello, fai un `grep` per verificare che i blocchi qui sopra siano ancora presenti.

## Lista di controllo

- [ ] root punta a `public/`
- [ ] `try_files` include `$uri/`
- [ ] `/plugin-assets/` e `/.well-known/` lasciati passare
- [ ] il CDN inoltra l'IP reale
- [ ] HTML non in cache, risorse statiche con `?v=`
- [ ] `base_url` / `webauthn_origin` coerenti con l'indirizzo reale
- [ ] proprietario dei file `www:www`, file 644, directory 755
