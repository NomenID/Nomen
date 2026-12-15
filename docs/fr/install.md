<h1>Installation</h1>

Deux façons d'installer : l'assistant web (recommandé) et la ligne de commande. Après l'installation, plusieurs choses sont obligatoires ; les sauter laisse des problèmes derrière.

## Prérequis

| Élément | Prérequis | Commande de vérification |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Extensions | `openssl`, `mbstring`, `pdo_mysql` ou `pdo_sqlite` | `php -m` |
| Extensions optionnelles | `gd`, `fileinfo`, `curl`, `redis` | idem |
| Base de données | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Serveur web | nginx (Apache convient aussi ; les exemples sont pour nginx) | — |

Les extensions optionnelles manquantes entraînent une **dégradation**, pas une erreur : sans `gd`, l'envoi d'image de profil devient un champ de lien ; sans `fileinfo`, c'est l'extension du fichier qui décide ; sans `redis`, les sessions et le cache retombent sur les fichiers. `php bin/nomen doctor` liste ce qui est actuellement disponible.

Argon2 est aussi optionnel : quand PHP n'a pas été compilé avec Argon2, les mots de passe passent automatiquement à bcrypt, avec une ligne `[SECURITY] configuration de hachage des mots de passe dégradée` dans le journal. Sur les hôtes à mémoire limitée, vous pouvez régler `memory_cost` à 19456 (19 MiB) dans `config/passwords.php` et continuer à utiliser Argon2id.

## 1. Placer les fichiers

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**Faites pointer la racine web vers `public/`, pas vers la racine du projet.** Mal pointée, `config/` et `data/` deviennent téléchargeables.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Sans `try_files`, seule la page d'accueil s'ouvre ; sans `/plugin-assets/`, tous les styles des plugins disparaissent ; sans `/.well-known/`, le document de découverte OIDC renvoie 404.

## 2. Permissions

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Les fichiers extraits du paquet de publication sont souvent en 666 ; **ils doivent être en 644**, sinon le panneau et les scripts ne peuvent pas les modifier et ils peuvent être traités comme exécutables.

## 3. Lancer l'assistant d'installation

Ouvrez la racine du site dans un navigateur ; elle redirige (302) vers `/nomen-install/`. Les étapes :

1. **Vérification de l'environnement** : extensions, droits d'écriture des répertoires, version de PHP. Corrigez d'abord ce qui est en rouge.
1. **Base de données** : indiquez l'hôte, le nom de la base, le compte, le mot de passe. **Utilisez un compte dédié à cette base, pas root**.
1. **Informations du site** : nom du site, adresse (commençant par `https://`, sans barre oblique finale), langue par défaut, autorisation de changer de langue. Ce pas comporte aussi l'interrupteur « adresses courtes » — désactivez-le si le serveur n'a pas de réécriture d'URL.
1. **Administrateur** : compte, e-mail, mot de passe.
1. **Extensions** : cochez les plugins à activer.
1. **E-mail** : SMTP. Peut rester vide, à compléter plus tard dans l'administration.
1. **Confirmation** : vérifiez, puis cliquez sur installer.

Après l'installation, supprimez ou renommez `public/nomen-install/` (facultatif, mais recommandé pour les sites publics).

## 4. Obligatoire après l'installation

### 1. Définir le pepper

```env
APP_PEPPER=<64 caractères aléatoires>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Une fois qu'il existe des utilisateurs, le pepper ne doit plus jamais changer** : il participe à tous les hachages de mots de passe — le changer bloque tout le monde, sans retour en arrière possible. L'installateur en génère un, mais **lors d'une migration d'un vieux site depuis un autre programme, vérifiez qu'il est défini**. S'il ne l'est pas, le journal d'erreurs affiche `[SECURITY] APP_PEPPER non configuré`.

### 2. Couper le débogage

```env
APP_DEBUG=0
```

### 3. Configurer SMTP

Ça fonctionne sans, ça n'envoie simplement rien (activation d'inscription, récupération de mot de passe et notifications sont toutes silencieusement ignorées).

### 4. Tout vérifier

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://votre-site.example/api/version
```

`doctor` signale la connexion à la base de données, les permissions des répertoires, le pepper et les extensions optionnelles.

Les plugins comme GeoIP et la recherche nécessitent des dépendances supplémentaires (geoip2 / mmdb, un moteur de recherche externe) ; sans elles, ils tournent quand même, les fonctions tournant simplement à vide ; la méthode d'installation est dans [les plugins officiels](plugins/index.nomen).

## 5. Installation en ligne de commande

Pas envie de l'assistant web :

```bash
php bin/nomen install
```

Il pose les mêmes questions de façon interactive. Adapté aux déploiements scriptés ; ensuite, les mêmes quatre choses ci-dessus s'appliquent.

## 6. Mise à niveau

Depuis 1.9.1, `bin/nomen deploy` est recommandé : il partage les règles de l'auto-update — d'abord une simulation, puis, après confirmation, sauvegarde automatique, saut des fichiers privés du site et exécution des migrations.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

En écrasant manuellement :

```bash
# 1. Sauvegarde
mysqldump --single-transaction -u<utilisateur> -p <base> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. Remplacez les fichiers, en excluant ceci
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (verrouillé par chattr +i)
#    config/autoupdate.php (si vous avez modifié la source d'update / les sauvegardes / le planning)
#
#    Les listes enabled de plugins.php et skins.php sont de la configuration du site, pas des modèles du paquet —
#    être écrasées par le paquet réinitialise vos plugins / skins activés aux valeurs par défaut.

# 3. Migrer
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. Vérifier
curl -s https://votre-site.example/api/version
```

Le site peut aussi suivre lui-même [auto-update](ops/auto-update.nomen) : il sauvegarde d'abord la base de données et les fichiers, puis remplace, migre et revisite le site.

Les détails de la mise à niveau et « ce qui compte comme une modification incompatible » sont dans [compatibilité et mises à niveau](internals/compatibility.nomen).

## 7. En exécuter un en local

Ça tourne sans nginx ; le serveur intégré de PHP suffit :

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` simule le `try_files` de nginx :

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// Le serveur intégré de PHP met SCRIPT_NAME sur le chemin demandé lui-même pour les adresses avec extension ;
// sous un vrai nginx, c'est /index.php. Sans cette correction, /plugin-assets/*.css et /sitemap.xml renvoient 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Résolution des problèmes

| Symptôme | Cause |
| --- | --- |
| Toutes les pages renvoient 404, seule la page d'accueil s'ouvre | `try_files` manquant |
| Les adresses de répertoires (`/w/`) renvoient 404 | `try_files` sans `$uri/` |
| Tous les styles des plugins disparaissent, les pages s'ouvrent | le vhost a un `location ~ .*\.(js\|css)?$` qui passe devant PHP ; ajoutez `^~ /plugin-assets/` |
| 500 avec `[nomen] [xxxxxxxx]` dans le journal | faites un grep du journal d'erreurs avec ce numéro |
| Redirige sans cesse vers `/nomen-install/` | `config/installed.php` n'a pas été généré ; l'installation n'est pas terminée |
| Personne ne peut se connecter | le pepper a changé, ou la base et `installed.php` ne correspondent pas |
| Le chinois devient des points d'interrogation | la connexion à la base n'est pas en utf8mb4 |

## Liste de contrôle

- [ ] la racine pointe vers `public/`
- [ ] `try_files` comprend `$uri/` ; `/plugin-assets/` et `/.well-known/` passent
- [ ] Propriétaire des fichiers `www:www`, 644 ; répertoires inscriptibles 775
- [ ] `APP_PEPPER` est une valeur aléatoire stockée dans un endroit sûr
- [ ] `APP_DEBUG` est coupé
- [ ] SMTP configuré (ou décision explicite de n'envoyer aucun e-mail)
- [ ] `/api/version` répond
- [ ] Un script de sauvegarde est planifié
