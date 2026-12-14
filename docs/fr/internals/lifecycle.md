<h1>Le parcours d&#39;une requête</h1>

Du moment où un visiteur clique sur un lien jusqu'à ce que le navigateur reçoive le HTML, il y a environ une douzaine d'étapes fixes entre les deux. Pour déboguer « pourquoi ça ne prend pas effet ici » ou « pourquoi on m'a renvoyé vers une autre page », les parcourir dans l'ordre est plus rapide que de parsemer `var_dump` partout.

## Les étapes

| # | Où | Ce qui se passe |
| --- | --- | --- |
| 1 | nginx | Les fichiers statiques sont servis directement ; `try_files` confie le reste des requêtes à `public/index.php` |
| 2 | `public/index.php` | Vérifie si le site est installé ; sinon, 302 vers `/nomen-install/` |
| 3 | Idem | Charge `src/I18n.php` ; le `t()` global est défini ici |
| 4 | Idem | Émet les en-têtes de sécurité de la réponse (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Lit les cookies, restaure la session et décide de la prolonger ou non selon `login_ttl` / `login_max_ttl` |
| 6 | `I18n::init()` | Détermine la langue : `?lang` \> préférence du compte \> cookie \> navigateur \> langue par défaut du site |
| 7 | `Plugins::boot()` | Lit `config/plugins.php`, valide `requires`, enregistre autoload / hooks / pages spéciales / pages d'administration / points de montage, puis appelle le `boot` de chaque plugin |
| 8 | `Nav::add()` du noyau, etc. | Enregistre la navigation du noyau et les menus d'administration |
| 9 | Les deux barrières | E-mail non vérifié → `/activate` ; mode de récupération → `/recovery/secure` |
| 10 | `new Router()` | Les routes des plugins sont chargées d'abord, celles du noyau ensuite (les routes du noyau de même nom l'emportent) ; les routes des pages d'administration des plugins viennent avant celles du noyau |
| 11 | `Router::dispatch()` | Correspondance exacte → correspondance paramétrée → 404 si aucune ne colle |
| 12 | Contrôleur | Consulte la base de données, vérifie le CSRF et prépare les données |
| 13 | `Response::view()` | `Skins::template()` trouve un gabarit → le rend dans `$content` → `Skins::layoutFile()` trouve un layout → affiche |
| 14 | `Url::filterHtml()` | Réécrit les liens internes en mode sans URL propre, puis les confie au navigateur |

## Les deux barrières (étape 9)

Les deux s'exécutent **avant** le routage, donc les pages des plugins sont aussi sous leur juridiction.

**La barrière de vérification de l'e-mail** : un compte connecté mais qui n'a vérifié aucune adresse de réception reçoit un 302 vers `/activate`, sauf pour les pages qui appartiennent au flux d'activation lui-même. La liste blanche est `/activate*`, `/logout`, `/settings/emails/verify*`.

Deux exceptions ne sont pas bloquées :

- `/nomen-api*` : l'API du site décide elle-même des permissions par jeton ; renvoyée vers la page d'activation, elle ne serait plus accessible par programme.
- `/.well-known/openid-configuration` et `/oidc/*` : le document de découverte et les clés publiques d'OIDC doivent être accessibles anonymement.

**La barrière du mode de récupération** : une fois qu'un compte entre dans le flux de récupération sécurisée, tous les **GET de type page** sont ramenés vers `/recovery/secure` ; seuls `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout` et `/captcha` passent.

POST / AJAX ne sont pas bloqués — les actions de récupération sont elles-mêmes des POST ; les bloquer rendrait les endpoints inutilisables.

Pour vérifier ces deux états vous-même dans un plugin :

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Ordre des routes

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Les routes des plugins s'enregistrent d'abord, mais l'enregistrement ultérieur du noyau les écrase avec des **chemins exacts de même nom**. Donc :

- Les plugins ne peuvent pas couvrir les entrées du noyau comme `/login` et `/oauth/*` — c'est voulu ;
- À l'inverse, un plugin pourrait utiliser une seule route générique très large pour avaler beaucoup d'adresses — ne faites pas ça.

## Rendu

`Response::view('login', $data, 'default')` :

1. `Skins::template('login')` : skin actuel → skin par défaut → `templates/` du noyau.
1. Après `extract($data)`, le gabarit est `require`d et mis en tampon dans `$content`.
1. `Skins::layoutFile('default')` : skin actuel → **skin par défaut** (il n'y a pas de repli côté noyau, donc un skin doit embarquer les trois layouts).
1. La sortie du layout mise en tampon passe entièrement par `Url::filterHtml()` — elle ne réécrit les liens internes qu'en mode sans URL propre.

`Response::viewPartial()` passe par les étapes un et deux, n'enveloppe aucun layout et renvoie directement une chaîne. Les plugins l'utilisent pour assembler leurs propres fragments.

## À quelle étape les hooks s'exécutent

| Hook | Quand |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | Dans le contrôleur, autour des changements de session |
| `nav.items` | Quand le layout appelle `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | Lors du rendu du layout (appelé par le skin) |
| `footer.links` / `footer.html` | Dans `Footer::render()` |
| `homepage.sections` / `homepage.links` | Au rendu de la page d'accueil |
| `admin.*` | Avant que `/api/admin/*` ne renvoie des données |
| `meta.tags` | Une fois le meta du head assemblé |

La liste complète se trouve dans [Référence des hooks](../hooks/index.nomen).

## L'ordre pour déboguer

Quand quelque chose ne va pas, localisez d'abord l'étape :

| Symptôme | À peu près quelle étape |
| --- | --- |
| 302 répété vers `/activate` | Étape 9, la barrière de l'e-mail |
| 302 répété vers `/recovery/secure` | Étape 9, mode de récupération |
| 404 mais l'adresse est correcte | L'étape 11 n'a rien fait correspondre (route de plugin non enregistrée ? URL propres non configurées ?) |
| 500 et la page n'a que du texte brut | Repli de `ErrorPage` ; regardez le journal des erreurs |
| Les styles ne se chargent pas | Étape 1 (nginx a intercepté `/plugin-assets/`) ou étape 13 (ressources non enregistrées) |
| Tous les liens internes sont devenus `?page=` | Le mode sans URL propre est actif ; c'est normal |
