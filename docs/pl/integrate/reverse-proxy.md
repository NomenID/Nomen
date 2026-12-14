<h1>Odwrotne proxy i CDN</h1>

Umieszczenie za nginx + Cloudflare to najczęstszy sposób wdrożenia. Ta strona dotyczy „kilku miejsc, które trzeba koniecznie dopasować" oraz „gdzie szukać, gdy dzieje się coś dziwnego".

## root wskazuje na public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root musi wskazywać na `public/`**, a nie na katalog główny projektu. W katalogu głównym projektu znajdują się `config/`, `docs/`, `data/`; jeśli wskażesz błędnie, hasła i konfiguracja całej witryny mogą zostać pobrane.

## Pretty URL

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Bez `try_files`: działa tylko strona główna, `/login` zwraca wszędzie 404.
- Bez `$uri/`: adresy katalogowe (`/w/`) zwracają 404.
- 宝塔：Ustawienia witryny → Pretty URL, wklej ten fragment.

Witryny, które nie używają Pretty URL, ustawiają `app.pretty_urls` w `config/installed.php` na `false` i używają `index.php?page=`.

## Dwie ścieżki, które trzeba koniecznie przepuścić

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: vhost wielu paneli ma wbudowane `location ~ .*\.(js|css)?$`, które przeszukuje dysk przed PHP `/plugin-assets/xxx/portal.css`; jeśli nie znajdzie, zwraca 404. Objaw: „strona się otwiera, ale style i skrypty wtyczek znikają". Dopasowanie prefiksowe `^~` ma pierwszeństwo przed regexami, więc żądanie zawsze trafia do PHP.

**`/.well-known/`**: dokument discovery OIDC. Jeśli go nie przepuścisz, objaw to „dokument discovery zwraca 404, pozostałe endpointy OAuth działają" — strona integrująca utyka już na pierwszym kroku, a do tego wygląda, jakby OIDC nie był zaimplementowany.

## Prawdziwy adres IP

Sesje, limitowanie i ochrona logowania są liczone per IP. Gdy z przodu jest CDN, PHP widzi tylko IP CDN, czyli cała witryna korzysta z jednego koszyka limitowania.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

Po skonfigurowaniu sprawdź w logach jedną pozycję, aby potwierdzić, że zapisywane jest IP odwiedzającego. **Nie ufaj pierwszemu segmentowi `X-Forwarded-For`** — klient może go wpisać dowolnie, Cloudflare umieszcza prawdziwe IP w `CF-Connecting-IP`.

Pułapka związana z limitowaniem: `login_ip_hard_limit` to 20 razy na minutę. Gdy CDN nie przekazuje prawdziwego IP, wystarczy, że kilka osób z jednego biura zaloguje się jednocześnie, aby go uruchomić.

## Cache

| Zawartość | Czy cache'ować? |
| --- | --- |
| Strony HTML | Nie (dynamiczne, ze stanem sesji) |
| `/css/*` `/js/*` `/assets/*` | Tak, wersja zmieniana przez `?v=` |
| `/plugin-assets/*` | Tak, wersją jest czas modyfikacji pliku |
| `/.well-known/*` | Wystarczy krótki cache (5 minut) |
| `/oauth/*` `/api/*` | Nigdy |

Cloudflare domyślnie cache'uje odpowiedzi, których rozszerzenie wygląda jak zasób statyczny. **Aby ustalić, czy adres jest cache'owany, czy idzie do origin**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` to nie błąd — oznacza, że tym razem nie użyto cache i poszło do origin; `DYNAMIC` oznacza treść dynamiczną, nie cache'owaną.

**404 też jest cache'owane** (gdy origin zwraca 404 z nagłówkiem `Cache-Control`). Jeśli po naprawie stary adres nadal zwraca 404, najpierw sprawdź `cf-cache-status`. Sposobem na obejście jest zmiana `?v=`, aby URL się zmienił.

Gdy zasoby statyczne niosą `Set-Cookie` (niektóre WAF-y je dodają), CF nie cache'uje — to zachowanie WAF-a panelu, a nie problem Nomen.

## HTTPS

- Cała witryna po HTTPS, HTTP przekierowane kodem 301. `base_url` wypełnij `https://`.
- `webauthn_origin` musi być zgodne z paskiem adresu przeglądarki, w przeciwnym razie rejestracja biometryczna się nie uda (`SecurityError`).
- `redirect_uri` OAuth również musi być https (poza `localhost`).

## Wdrożenie na ścieżce podrzędnej

**Nie zalecamy**, ale działa:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Trzeba też zmienić `base_url` w `config/brand.php`, aby zawierał `/nomen`; inaczej generowane linki, canonical i callbacki OAuth będą wskazywać katalog główny. W wielu miejscach adresy są składane jako ścieżki bezwzględne, więc przy subpath łatwo o pomyłkę; jeśli możesz użyć subdomeny, użyj subdomeny.

## Uprawnienia plików

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Katalogi do zapisu: `data/`, `public/assets/{avatars,recovery,develops}/`, `public/assets/skins/`. Pliki rozpakowane z pakietu wydania często mają 666; przed uruchomieniem zmień je wszystkie na 644.

## Częste blokady ze strony panelu

- **`.user.ini` zablokowany przez `chattr +i`**: `rsync --delete` zgłasza błąd 23; wyklucz go podczas wdrażania.
- **Reguły wrażliwych plików blokują po rozszerzeniu**: adresy takie jak `/license`, `/w/changelog` mogą trafić na reguły; strona ma treść, ale kod odpowiedzi to 404. Przepuszczenie zapisuje się w extension conf witryny.
- **Panel nadpisuje vhost**: po zmianie ustawień witryny w panelu zrób `grep`, czy powyższe fragmenty nadal są.

## Lista kontrolna

- [ ] root wskazuje na `public/`
- [ ] `try_files` zawiera `$uri/`
- [ ] `/plugin-assets/` i `/.well-known/` przepuszczone
- [ ] CDN przekazuje prawdziwy adres IP
- [ ] HTML nie cache'owany, zasoby statyczne z `?v=`
- [ ] `base_url` / `webauthn_origin` zgodne z rzeczywistym adresem
- [ ] właściciel plików `www:www`, pliki 644, katalogi 755
