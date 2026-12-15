<h1>Aperçu de la configuration</h1>

La configuration comporte trois niveaux, de la priorité la plus haute à la plus basse :

```
.env  →  config/installed.php  →  valeurs littérales dans config/*.php
```

Les fichiers comme `config/app.php` lisent d'abord `.env`, puis `installed.php`, et n'utilisent les valeurs par défaut écrites dans le fichier que si aucun des deux n'existe. Ce que la page « Réglages » du panneau d'administration change est enregistré dans la table `site_settings` de la base de données, avec une priorité **plus élevée** que les trois niveaux ci-dessus (c'est une surcharge au moment de l'exécution).

## Ce que gère chacun des trois emplacements

| Emplacement | Qui le modifie | Va dans git |
| --- | --- | --- |
| `.env` | exploitation (ops), à la main | non (bloqué par `.gitignore`) |
| `config/installed.php` | généré par l'installeur, puis modifié à la main | non (exclu lors du déploiement) |
| `config/*.php` | les développeurs / l'administrateur du site modifient les valeurs par défaut | oui |
| `config/autoupdate.php` | l'administrateur configure la source de mises à jour / les sauvegardes / le planning | le modèle oui ; la version modifiée par le site est conservée lors de la mise à niveau |
| `config/passwords.php` | algorithme de hachage des mots de passe / paramètres / politique de mise à niveau | le modèle oui ; la version modifiée par le site est conservée lors de la mise à niveau |
| « Réglages » du panneau d'administration | administrateur du site | dans la base de données |

**Excluez `config/installed.php` et `.env` lors de la mise à niveau**, sinon c'est une réinstallation ; les sites qui ont modifié `config/autoupdate.php` devraient aussi l'exclure (la mise à jour automatique ne l'écrase pas elle-même).

Fichiers de configuration facultatifs (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **utilisent les valeurs par défaut intégrées s'ils sont absents** sans erreur ; `config/app.php` (y compris la connexion à la base) et `installed.php` restent obligatoires.

## Modifications locales du site : `config/NomenModification.php`

Quand vous ne voulez pas écrire de plugin pour une petite modification, mettez le code dans ce fichier. Il s'exécute après le chargement des plugins et peut utiliser `Nomen\Src\Hooks::add()` et `Nomen\Src\Nav::add()` directement — les hooks et la navigation fonctionnent exactement comme dans les plugins. Les mises à niveau ne l'écrasent pas (comme pour les autres `config/*.php`, la version du site est conservée).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Les éléments de navigation sont enregistrés avant la navigation du noyau ; ceux qui portent le même nom que des éléments du noyau sont repris par le noyau. Pour changer le libellé / la visibilité d'un élément de navigation du noyau, utilisez le hook `nav.items`. Ce fichier s'exécute tôt dans la requête ; n'y mettez pas de sortie, de travail lourd ou de logique dépendant de l'état de connexion.

## Domaine externe pour les ressources téléversées

Les avatars, les icônes d'application et de connexion ainsi que les pièces jointes de récupération de compte utilisent par défaut `/assets/...` de ce site. Pour que les navigateurs chargent ces fichiers depuis un autre domaine, configurez-le dans `config/assets.php` :

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` remplace seulement le domaine et conserve le chemin `/assets/<type>/...` ; `types` remplace tout le préfixe pour un type (sinon `base_url` s'applique). Nomen ne modifie que les liens produits ; **les fichiers restent sur ce site** : il faut vous-même copier, mettre en miroir ou faire un reverse-proxy des dossiers correspondants sous `public/assets/` vers ce domaine, y compris pour les nouveaux téléversements, sinon ils renverront 404. HTTPS est recommandé pour le domaine externe : la CSP par défaut `img-src` n'autorise que `https:` ; un domaine http sera bloqué par le navigateur en mode enforce. Les avatars déjà au format `http(s)://` sont conservés tels quels et n'utilisent pas le domaine externe. Les plugins peuvent réécrire les URL avec les hooks `asset.*` ; voir la référence des hooks.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 caractères aléatoires>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<mot de passe>
# Pour SQLite, utilisez cette ligne, avec driver réglé sur sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<mot de passe>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**Un `.env` en CRLF ne pose pas de problème** (il est rogné à l'analyse), mais ne mettez pas d'espaces dans les valeurs en dehors des guillemets.

## installed.php

Ce que l'installeur écrit, à peu près :

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 caractères aléatoires>',
    'secret' => '<aléatoire>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Quelques clés faciles à négliger :

| Clé | Description |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` d'OAuth et liens de courrier l'utilisent tous — **changer de domaine exige de le modifier ici** |
| `app.pretty_urls` | `false` utilise `index.php?page=` ; activez-le quand les URL propres ne sont pas configurées |
| `app.features` | les fonctionnalités facultatives `guardians` / `country`, désactivées par défaut |
| `pepper` | participe au hachage des mots de passe ; **ne le changez jamais une fois des utilisateurs présents** |
| `redis.db` | quand plusieurs programmes partagent un même Redis, donnez à chaque site sa propre base |

## config/\*.php

Les explications détaillées de chaque clé de chaque fichier ont leurs propres pages dans [référence de configuration](config/index.nomen). Ici seulement comment les modifier :

```php
// config/brand.php : modifier les valeurs par défaut
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Modifier les littéraux ici n'affecte que le cas « aucun des deux premiers niveaux n'existe ». Les valeurs déjà définies dans le panneau d'administration ne sont pas écrasées a posteriori.

## Réglages d'administration

Administration → page « Réglages », écrit dans `site_settings` :

| Clé | Description |
| --- | --- |
| `security.login_2fa` | politique de vérification en deux étapes à l'échelle du site |
| `cache.backend` | backend de cache |
| `api.nomen_api` | interrupteur principal de l'API du site |
| `homepage.*` | mode de la page d'accueil, titre, boutons, liens |
| `login.method_*` | interrupteurs des cinq méthodes de connexion |
| `security.2fa_method_*` | interrupteurs des méthodes de vérification en deux étapes (`oauth_<slug>` correspond aux fournisseurs tiers) |

Les changements d'administration prennent effet **immédiatement** (la requête suivante lit la base) ; pas besoin de recharger PHP.

## Quand les changements prennent effet

| Quoi de modifié | Comment ça prend effet |
| --- | --- |
| `.env` / `config/*.php` | requête suivante. Avec opcache activé et vérification d'horodatage désactivée, rechargez PHP-FPM |
| Réglages d'administration | requête suivante |
| Frontend `frontend/` | reconstruire (`npm run build`) ; rien à faire si déployé depuis un paquet de version |
| Skin / plugin | requête suivante |
| nginx | d'abord `nginx -t`, puis `reload` |

## Vérifier que la configuration a pris effet

```bash
# La version réellement en cours sur ce site
curl -s https://your-site.example/api/version

# La source officielle des versions (plugin official ; seul le site officiel l'a)
curl -s https://nomenid.org/official-api/releases/latest

# La page de version affiche le nom du site, le skin et la langue
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Quand une mauvaise configuration empêche le site de démarrer, activez `APP_DEBUG=1` temporairement (**éteignez-le dès la vérification terminée**) pour voir exactement quel fichier et quelle ligne.

## Pièges

- **J'ai modifié `config/app.php` mais rien ne change** : une clé du même nom existe dans `.env` ou `installed.php` (priorité plus haute).
- **J'ai changé de domaine seulement dans nginx** : `base_url` intact, donc les callbacks de connexion et les liens de courrier pointent tous vers l'ancien domaine.
- **`config('app.pepper')` ne renvoie rien** : les fichiers de configuration sont inclus en entier via `require` ; lisez les clés avec `$config['pepper']`.
- **`installed.php` écrasé par un paquet de mise à niveau** : c'est une réinstallation — la base ne se connecte pas et le `pepper` a changé.

## Liste de contrôle

- [ ] `.env` et `installed.php` sont tous deux dans les sauvegardes
- [ ] `base_url` correspond à l'adresse réelle (https inclus)
- [ ] `APP_PEPPER` stocké dans un endroit sûr
- [ ] `APP_DEBUG` désactivé en production
- [ ] Après modification de la configuration, vérifié avec `/api/version`
