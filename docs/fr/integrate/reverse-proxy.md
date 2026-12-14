<h1>Reverse proxy et CDN</h1>

Être derrière nginx + Cloudflare est le déploiement le plus courant. Cette page couvre « les points qui doivent être appariés » et « où regarder quand quelque chose d'étrange arrive ».

## root pointe vers public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root doit pointer vers `public/`**, pas vers la racine du projet. À la racine du projet se trouvent `config/`, `docs/` et `data/` ; si l'on se trompe, les mots de passe et la configuration de tout le site peuvent être téléchargés.

## URLs propres

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Sans `try_files` : seule la page d'accueil fonctionne, tous les `/login` sont en 404.
- Sans `$uri/` : les adresses de type répertoire (`/w/`) renvoient un 404.
- Panel BT : Paramètres du site → URLs propres, collez ce bloc.

Les sites qui n'utilisent pas d'URLs propres mettent `app.pretty_urls` de `config/installed.php` à `false` et utilisent `index.php?page=` à la place.

## Deux chemins à laisser passer

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`** : beaucoup de panneaux fournissent dans leur vhost un `location ~ .*\.(js|css)?$` qui passe avant PHP et cherche `/plugin-assets/xxx/portal.css` sur le disque ; s'il ne le trouve pas, il renvoie un 404. Le symptôme est « la page s'ouvre, mais tous les styles et scripts des plugins manquent ».

Le préfixe `^~` l'emporte sur les expressions régulières et garantit que la requête atteigne PHP.

**`/.well-known/`** : le document de découverte d'OIDC. S'il n'est pas autorisé, le symptôme est « le document de découverte est en 404 alors que tous les autres points de terminaison OAuth fonctionnent » — l'intégrateur est bloqué dès la première étape, et on dirait qu'OIDC n'est pas implémenté.

## IP réelle

Les sessions, les limites de débit et la protection de connexion se calculent par IP. Avec un CDN devant, PHP ne voit que l'IP du CDN : tout le site partage donc un même seau de limite de débit.

```nginx
set_real_ip_from 173.245.48.0/20;   # Plages Cloudflare ; complétez selon la liste officielle
real_ip_header CF-Connecting-IP;
```

Après la configuration, vérifiez une entrée au hasard dans les journaux pour confirmer que l'IP du visiteur est enregistrée. **Ne faites pas confiance au premier segment de `X-Forwarded-For`** — le client peut y écrire ce qu'il veut ; Cloudflare place l'IP réelle dans `CF-Connecting-IP`.

Un piège de limitation : `login_ip_hard_limit` est de 20 par minute. Quand le CDN ne transmet pas l'IP réelle, tout un bureau qui se connecte en même temps peut le déclencher.

## Mise en cache

| Contenu | À mettre en cache ou non |
| --- | --- |
| Pages HTML | Ne pas mettre en cache (dynamiques, portent l'état de session) |
| `/css/*` `/js/*` `/assets/*` | À mettre en cache, versionnées via `?v=` |
| `/plugin-assets/*` | À mettre en cache ; la version est la date de modification du fichier |
| `/.well-known/*` | Un cache court (5 minutes) suffit |
| `/oauth/*` `/api/*` | Ne jamais mettre en cache |

Par défaut, Cloudflare met en cache les réponses dont l'extension ressemble à une ressource statique. **Pour savoir si une adresse est servie depuis le cache ou va à l'origine** :

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# regardez cf-cache-status : HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` n'est pas une erreur : cela signifie que cette requête a contourné le cache et est allée à l'origine ; `DYNAMIC` désigne un contenu dynamique qui n'est pas mis en cache.

**Les 404 sont aussi mis en cache** (quand le 404 de l'origine porte `Cache-Control`). Si une ancienne adresse renvoie encore un 404 après correction, regardez d'abord `cf-cache-status`. Pour contourner, changez le `?v=` afin que l'URL change.

Quand une ressource statique porte `Set-Cookie` (certaines WAF l'ajoutent), CF ne la met pas en cache. C'est le comportement de la WAF du panneau, pas un problème de Nomen.

## HTTPS

- HTTPS partout, HTTP redirigé en 301. Mettez `base_url` à `https://`.
- `webauthn_origin` doit correspondre à la barre d'adresse du navigateur, sinon l'enregistrement biométrique échoue (`SecurityError`).
- Le `redirect_uri` d'OAuth doit aussi être en https (sauf `localhost`).

## Déploiement en sous-chemin

**Non recommandé**, mais ça fonctionne :

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

Il faut aussi modifier `base_url` dans `config/brand.php` pour qu'il inclue `/nomen` ; sinon les liens générés, les canoniques et les rappels OAuth pointeront tous vers la racine. Beaucoup d'endroits construisent des chemins absolus, et sous un sous-chemin il est facile d'en rater un ; utilisez un sous-domaine dès que possible.

## Permissions des fichiers

```bash
chown -R www:www /www/wwwroot/<site>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Répertoires devant être inscriptibles : `data/`, `public/assets/{avatars,recovery,develops}/` et `public/assets/skins/`.

Les fichiers extraits du paquet de la version sont souvent en 666 ; passez-les tous à 644 avant la mise en ligne.

## Interceptions courantes du panneau

- **`.user.ini` est verrouillé avec `chattr +i`** : `rsync --delete` signale alors l'erreur 23 ; excluez-le lors du déploiement.
- **Les règles sur les fichiers sensibles bloquent par suffixe** : des adresses comme `/license` ou `/w/changelog` peuvent être attrapées par ces règles — la page a du contenu mais le code d'état est 404. L'autorisation se met dans la conf d'extension du site.
- **Le panneau réécrit le vhost** : après avoir modifié les paramètres du site dans le panneau, refaites un `grep` pour vérifier que les blocs ci-dessus sont toujours là.

## Liste de contrôle

- [ ] root pointe vers `public/`
- [ ] `try_files` inclut `$uri/`
- [ ] `/plugin-assets/` et `/.well-known/` sont autorisés
- [ ] le CDN transmet l'IP réelle
- [ ] HTML non mis en cache ; les ressources statiques portent `?v=`
- [ ] `base_url` / `webauthn_origin` correspondent à l'adresse réelle
- [ ] les fichiers appartiennent à `www:www` ; fichiers 644, répertoires 755
