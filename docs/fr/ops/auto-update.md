<h1>Mise à jour automatique</h1>

La mise à jour automatique est activée par défaut : la source de mise à jour pointe vers la source de publication officielle, le commutateur général de l'administration est activé par défaut, et une fois le planificateur de l'administration lancé, une vérification a lieu toutes les 12 heures. Par défaut, seule la dernière partie (patch) de la version est installée automatiquement ; les changements de la deuxième / première partie n'affichent qu'une notification. `config/autoupdate.php` appartient au site lui-même : ni la mise à jour automatique ni le paquet de mise à niveau ne remplacent une version déjà existante.

> ⚠️ **En cas de besoins particuliers, désactivez d'abord la mise à jour automatique.** Par exemple si le site possède des répertoires personnalisés, une base de données non standard, des répertoires de téléversement supplémentaires ou des exigences de sauvegarde particulières : désactivez d'abord le commutateur général dans l'administration, modifiez `config/autoupdate.php`, lancez `php bin/nomen update check` pour confirmer que la source de publication est lisible, puis décidez de le réactiver ou de modifier le processus de mise à jour. Ne modifiez pas la configuration pendant qu'une mise à jour automatique s'exécute.

## Source de mise à jour

Si `feed` est laissé vide, la source de publication officielle est utilisée ; ce n'est que lorsqu'il est réglé sur `'off'` que la vérification des mises à jour est entièrement désactivée :

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Si un ancien site contient encore `'feed' => ''` dans son fichier avant la mise à niveau, il vérifiera aussi la source officielle après la mise à niveau ; aucune modification manuelle n'est nécessaire.

Il est également possible de la surcharger avec des variables d'environnement :

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` ne signale que la version réellement exécutée sur ce site. Les informations de publication officielles sont fournies par le plugin `official` sur le site officiel via `/official-api/releases/latest`, qui lit `data/releases.json` du site officiel ; les sites ordinaires n'ont pas cette interface par défaut, il suffit de pointer `feed` vers l'adresse officielle (il peut aussi pointer vers n'importe quel JSON statique au même format). Le site officiel doit installer et activer le plugin `official`, ce dont les sites ordinaires n'ont pas besoin. Ce plugin n'est **pas distribué avec le paquet de publication du noyau** ; l'interface et le fichier renvoyé sont écrits à la main dans le `config/plugins/official.json` propre au site officiel :

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Lors d'une publication, il suffit de modifier `data/releases.json` ; le plugin lui-même n'a pas besoin d'être touché.

## Portée des mises à jour automatiques autorisées

`scope` est `patch` par défaut : **seule la dernière partie peut changer** (`1.7.0 → 1.7.1`).

| Valeur | Installation automatique autorisée |
| --- | --- |
| `patch` (par défaut) | Seulement `x.y.z → x.y.z+1` |
| `minor` | La deuxième partie aussi (`1.7 → 1.8`) |
| `major` | La première partie aussi (`1.x → 2.0`) |

Les changements de la deuxième / première partie n'affichent par défaut qu'une notification, sans installation automatique ; pour les autoriser, modifiez explicitement `scope` dans la configuration, ou définissez la variable d'environnement `NOMEN_UPDATE_SCOPE`. C'est la même logique que WordPress — « sécurité / versions mineures automatiques par défaut, versions majeures en opt-in » — mais avec un défaut plus prudent.

## Priorité

La source de publication associe un `priority` à chaque publication :

| Priorité | Signification | Comportement |
| --- | --- | --- |
| `security` | Correctif de sécurité | Contourne la fenêtre de maintenance, installation immédiate |
| `critical` | Problème grave | Contourne la fenêtre de maintenance, installation immédiate |
| `normal` (par défaut) | Correctif ordinaire | Installé dans la fenêtre de maintenance |
| `feature` | Mise à jour de fonctionnalité | Notification seule par défaut ; installée automatiquement seulement si `min_priority` vaut `feature` |

`min_priority` vaut `normal` par défaut, donc `feature` n'est pas installé automatiquement.

## Le planning propre à chaque site

Tout se configure dans `config/autoupdate.php` :

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

Quand `window` est vide, aucun des deux modes ne limite le moment de l'installation (par défaut, l'installation est possible à tout moment). `window_mode` vaut `allow` par défaut ; pour inverser, écrivez `deny` ; par exemple `window => '09:00-18:00', window_mode => 'deny'` signifie qu'aucune installation n'a lieu pendant les heures de travail.

Les heures sont calculées selon le fuseau horaire PHP (`date_default_timezone_get()`). `security` / `critical` ne sont pas soumis à la fenêtre.

Le planificateur lui-même appelle `update.check` une fois par heure, et c'est lui qui décide si une vérification réelle doit avoir lieu cette fois ; sans cron configuré, rien ne s'exécute automatiquement, et l'administration l'indique.

## Sauvegarde : pas de mise à jour si la sauvegarde échoue

Deux sauvegardes sont effectuées avant la mise à jour ; si l'une d'elles échoue, la procédure s'arrête immédiatement sans toucher aux fichiers du site :

- **Base de données** : la logique de `php bin/nomen backup` est appelée (SQLite utilise `VACUUM INTO`, MySQL utilise `mysqldump`), le fichier est déposé dans `data/backups/` avec les permissions `0600`. Un dépassement du délai (300 secondes par défaut) interrompt aussi la procédure.
- **Fichiers** : `data/updates/backup-<ancienne version>-<horodatage>.zip`, qui contient au moins :
  - les fichiers du programme qui seront écrasés / supprimés ;
  - tout le `config/` (y compris `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`) ;
  - `.env`, `public/.user.ini`, `public/assets/brand/` ;
  - `plugins/`, `skins/`, `templates/` ;
  - les avatars / justificatifs / icônes de développeur (désactivables via `backup.uploads`) ;
  - `data/oidc-key.json`, `data/build.json`, etc.
- Le paquet de sauvegarde est rouvert pour une vérification d'intégrité : le nombre d'entrées et la liste des fichiers doivent correspondre ; si la taille dépasse `backup.max_mb` (512 Mo par défaut), la procédure s'arrête pour éviter de remplir le disque.
- Les fichiers supplémentaires propres au site s'ajoutent via `backup.extra` et s'excluent via `backup.exclude`.

### Protéger les fichiers propres au site : `protect`

La mise à jour ne connaît que deux types de fichiers : les **fichiers du programme** suivent la version, et les **fichiers privés du site** ne sont jamais touchés. Ces derniers sont définis dans `src/PackageRules.php` : `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, les répertoires de téléversement, `public/.user.ini`. La mise à jour automatique et `bin/nomen deploy` utilisent les mêmes règles.

En dehors de cela, si vous avez placé sur le site des éléments que le programme ne connaît pas — un modèle de page d'accueil personnalisé `config/home-<slug>.php`, des dépendances PHP installées à la main, des pages statiques écrites par vos soins — **inscrivez-les dans `protect` de `config/autoupdate.php`** :

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Inscrire un répertoire protège tout son sous-arbre. Les chemins de `protect` ne sont ni écrasés ni supprimés lors de la mise à jour.

`vendor/`, `composer.json`, `composer.lock`, les autres fichiers sous `config/` et `public/assets/brand/` relèvent de « conservé s'il existe » — on ne comble que ce qui manque ; les dépendances installées à la main ne disparaissent donc pas à cause d'une mise à jour. Le seul élément qui suit la nouvelle version est `config/app.php` (c'est par lui que le numéro de version et les nouvelles clés de configuration sont distribués).

**Ces règles servent à la logique d'installation des paquets.** Si vous contournez `bin/nomen deploy` et utilisez `rsync --delete` à la place, il ne connaît pas `protect` et les fichiers privés du site seront quand même supprimés. Utilisez soit `bin/nomen deploy`, soit `php bin/nomen deploy:exclude` pour générer les paramètres rsync.

**La restauration ne récupère que les fichiers du programme.** Les migrations de base de données sont incrémentales et ne reviennent pas automatiquement en arrière ; en cas d'échec de migration, restaurez la sauvegarde de base de données antérieure à la mise à jour depuis `data/backups/`. Les sauvegardes peuvent contenir des hachages de mots de passe et des clés : ne les placez pas dans la racine web et ne les communiquez pas à l'extérieur. Les sauvegardes de base de données ne sont pas nettoyées automatiquement ; videz `data/backups/` manuellement et régulièrement.

## Ce que fait une mise à jour

1. Lire `config/autoupdate.php` et la source de publication, puis comparer version, portée et priorité.
1. Récupérer une fois la stratégie de mise à jour (`policy_url`, le site officiel par défaut), pour confirmer si cette version doit être signée et à quelles clés publiques faire confiance.
1. Télécharger le paquet de publication dans `data/updates/` et vérifier le SHA-256 ; refuser s'il n'y a pas de hash disponible. Si une signature est requise, récupérer ensuite le `.sig` du même répertoire pour vérifier la signature ; s'arrêter à cette étape si la vérification échoue.
1. Décompresser en toute sécurité (refuser `..`, les chemins absolus, les barres obliques inverses, les liens symboliques et les paquets démesurés), puis contrôler la version contenue dans le paquet.
1. Créer la sauvegarde des fichiers et exporter la base de données ; si l'une de ces étapes échoue, s'arrêter ici.
1. Passer en mode maintenance : les visiteurs voient un 503 ; écraser les fichiers, exécuter les migrations du noyau et des plugins, vider le cache.
1. Quitter le mode maintenance et revérifier `/api/version` pour confirmer que la nouvelle version est bien effective.
1. En cas de succès : écrire le manifeste de mise à jour, consigner dans le journal d'activité, envoyer l'e-mail de succès ; en cas d'échec : restaurer automatiquement les fichiers, envoyer l'e-mail d'échec.

L'écrasement ignore les éléments propres au site. La liste complète se trouve dans `src/PackageRules.php` ; ici, un simple aperçu suffit — recopier la liste dans la documentation créerait une source de dérive supplémentaire :

- **Jamais écrasés ni supprimés** : `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, les répertoires des avatars / justificatifs / icônes de développeur
- **Conservés s'ils existent** : `vendor/`, `composer.json`, `composer.lock`, les autres fichiers sous `config/` hormis `app.php`, `public/assets/brand/`
- **Suivent la nouvelle version** : `config/app.php`, ainsi que le reste des fichiers du programme hors de ce qui précède

## Signature des paquets de publication

À côté du paquet de publication peut se trouver un `<nom du paquet>.sig` contenant une signature Ed25519 :

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

La signature couvre le hash SHA-256 du paquet, pas l'intégralité du zip. Les clés publiques ont deux sources : la clé publique officielle intégrée au noyau, et `trusted_keys` de `config/autoupdate.php` (clés publiques de 32 octets au format `key_id => base64`).

Le noyau embarque deux clés : `nomen-2026` (principale, empreinte `9e806c401ddbb82a`) et `nomen-2027` (de secours, empreinte `a03b4a1b6818728c`) ; l'empreinte correspond aux 16 premiers caractères du SHA-256 de la clé publique. La clé de secours ne sert pas en temps normal ; si la clé principale fuit, la section suivante « Changer de clé / révoquer » prend le relais.

- Si aucune clé publique n'est configurée, la vérification de signature est ignorée, avec une simple entrée de journal — une source maison n'est ainsi pas bloquée.
- Avec des clés publiques configurées mais sans `.sig` fourni par la source de mise à jour, ou si la vérification échoue, cette mise à jour est annulée et les fichiers du site restent intacts.
- Pour désactiver complètement : régler `verify_signature` sur `false` (ou la variable d'environnement `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Une fois désactivée, seul le SHA-256 compte, ce qui revient à confier toute la confiance à la source de mise à jour.
- Les versions qui doivent être signées et les clés publiques qui font foi peuvent aussi être ajustées par la « stratégie de mise à jour » de la section suivante (la stratégie est elle aussi signée ; impossible de la modifier sans que cela se voie).

Côté publication, deux façons de signer :

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Si `build-dist.php` ne reçoit pas `NOMEN_SIGNING_KEY`, il indique « non signé » et poursuit la construction ; si un tel paquet est publié, les sites ayant configuré des clés publiques refuseront la mise à jour.

La clé privée provient du fichier désigné par `NOMEN_SIGNING_KEY` (clé privée de 64 octets en base64) ; ne la placez ni dans le dépôt ni dans la CI. Pour générer une nouvelle paire de clés :

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

La clé publique se renseigne dans `trusted_keys` (ou s'intègre au noyau), et la clé privée se conserve dans le fichier désigné par `NOMEN_SIGNING_KEY`.

## Stratégie de mise à jour : faut-il signer, et à quelles clés se fier

Certaines choses ne devraient pas attendre la mise à niveau de l'utilisateur : par exemple, on peut vouloir qu'une version soit « sans signature exigée », ou désactiver immédiatement une clé privée qui a fuité. C'est pourquoi une stratégie très petite et **elle aussi signée** est récupérée avant la mise à jour :

```
GET https://nomenid.org/api/update-policy
```

Ce qui est renvoyé est précisément ce fichier signé, avec `Cache-Control: public, max-age=1800` et un ETag ; si le site n'a jamais signé de stratégie, la réponse est un 404 et le client applique ses valeurs locales par défaut. Pour changer d'adresse, modifiez `policy_url` dans `config/autoupdate.php` (vide ou `off` = ne pas récupérer).

### Ce que contient la stratégie

`php bin/nomen policy:sign` lit `data/update-policy.source.json` et écrit `data/update-policy.json` :

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Champ | Rôle |
| --- | --- |
| `signed_from` | Cette version et toutes les suivantes doivent porter un `.sig` ; les versions antérieures inférieures ne sont pas poursuivies |
| `unsigned` | Exception : versions explicitement autorisées sans signature (par exemple une version de snapshot non signée à temps) |
| `revoked_keys` | `key_id` révoqués ; les paquets et stratégies qu'ils ont signés ne sont plus acceptés |
| `add_keys` | Ajout de clés publiques `key_id => base64`, possible sans publier de nouvelle version |
| `expires_at` | Date d'expiration ; un an par défaut si non renseignée ; passé ce délai, le jugement local par défaut s'applique |

La signature couvre le `payload` (un JSON canonique en base64), enveloppé dans `{"payload": "...", "sig": {...}}`. La vérification de signature n'utilise que la **clé publique intégrée et `trusted_keys`**, pas les clés ajoutées par la stratégie elle-même — la confiance ne peut pas se l'attribuer elle-même.

### Comment le site l'utilise

- Récupérée, vérifiée et non expirée : on détermine si cette version doit être signée d'après `signed_from` / `unsigned`, et les clés publiques s'ajoutent / se retirent selon `add_keys` / `revoked_keys`.
- Introuvable, invérifiable ou expirée : retour aux valeurs locales par défaut (avec des clés publiques configurées, la signature est exigée), avec une entrée dans le journal. **La vérification ne se désactive jamais parce que l'interface est tombée.**
- Cache local de 6 heures (`data/updates/policy.json`) : le site officiel n'est pas contacté à chaque vérification.

### Changer de clé / révoquer

1. Générer une nouvelle clé (voir la section précédente), inscrire la nouvelle clé publique dans `add_keys`, puis signer une nouvelle stratégie avec la **clé ancienne pas encore révoquée**.
1. Une fois la stratégie récupérée par les sites, la nouvelle clé entre dans la liste de confiance ; le paquet suivant peut être signé avec elle.
1. En cas de fuite de l'ancienne clé, signer une nouvelle stratégie avec la nouvelle clé et inscrire l'ancien `key_id` dans `revoked_keys`. Les paquets et stratégies signés par l'ancienne clé ne sont plus reconnus dès lors.

L'ordre ne peut pas être inversé : d'abord ajouter la nouvelle clé, puis publier le paquet signé avec elle, enfin révoquer l'ancienne. L'inverse ferait échouer la vérification du nouveau paquet sur les sites encore à l'ancienne stratégie.

### Source maison

Un miroir maison qui utilise les paquets officiels peut vérifier avec la clé publique intégrée, sans rien modifier. Pour une construction et une publication entièrement maison, deux approches :

- Signer sa propre stratégie : `policy_url` pointe vers votre propre site, `trusted_keys` contient vos clés publiques, et la signature se fait avec `php bin/nomen policy:sign` ;
- Ou ne rien récupérer du tout : `policy_url` réglé sur `off`, retour au jugement local « avec une clé publique, la signature est exigée ».

## Journaux et état

Tout se trouve dans `data/updates/` :

| Fichier | Contenu |
| --- | --- |
| `state.json` | Dernière vérification, version en attente d'installation, relevés d'échec, rappel de fin de support, 10 derniers résultats |
| `update.log` | Journal JSON ligne par ligne de chaque étape ; au-delà de 2 Mo, il passe en `.1` |
| `manifest.json` | Fichiers installés par la dernière mise à jour automatique (servant ensuite au nettoyage des anciens fichiers) |
| `backup-*.zip` | Sauvegardes de fichiers ; les 5 plus récentes sont conservées par défaut |
| `update.lock` | Un seul processus de mise à jour à la fois |

Dans l'administration, « Paramètres → Journal de mise à jour » est une carte dédiée : filtrage par ERROR / WARNING / INFO (le nombre d'entrées figure sur les étiquettes), recherche par mot-clé (dans le nom de l'étape et le contenu), 100 entrées par page, les plus récentes en premier ; « Download » fournit le `update.log` brut (y compris le `.1` après rotation), à passer directement à grep quand le filtrage à l'écran ne suffit pas. Pendant qu'une mise à jour s'exécute, le panneau s'actualise automatiquement et s'arrête dès que le journal reste muet deux minutes — pas de boucle à vide.

En CLI, `php bin/nomen update status` affiche les 10 dernières entrées.

## Rappel de fin de support

La source de publication peut porter `min_supported` (seuil global), `support` (par branche) et `active_until` / `security_until` (dates limites du support des fonctionnalités et du support de sécurité). Si la version courante est inférieure à `min_supported`, ou si sa branche a atteint `eol`, la carte des paramètres de l'administration et la « santé du site » le signalent. Les branches en période de support de sécurité apparaissent en jaune dans l'entrée « Support Nomen » de la « santé du site », avec la date limite ; la période de support des fonctionnalités est en vert ; si la source de mise à jour est injoignable, si la version est construite maison, ou si l'administrateur a désactivé la source de mise à jour, l'affichage est « indéterminé », jamais en rouge.

Une branche en fin de support n'est pas jetée directement sur la dernière version :

- Si la branche a encore une version plus récente (généralement le dernier correctif) → installez d'abord cette version ; le passage entre branches n'est proposé qu'à la vérification suivante.
- Une mise à niveau entre branches n'est **jamais installée automatiquement** ; l'administration propose un chemin recommandé, par exemple `1.7.3 → 1.8.5`, et l'administrateur clique sur « Mettre à jour maintenant » ou lance `php bin/nomen update run`.

## Échecs et nouvelles tentatives

- **Téléchargement manqué, hash incorrect, décompression manquée, disque plein** : échec transitoire, aucun e-mail au premier échec, nouvelle tentative automatique une heure plus tard ; l'e-mail d'échec n'est envoyé qu'après deux échecs consécutifs.
- **Échec de sauvegarde / sauvegarde trop volumineuse / échec de l'export de la base de données** : arrêt immédiat, aucun fichier touché.
- **Écrasement manqué, migration manquée, ou re-vérification constatant que le site n'est pas reparti** : restauration automatique depuis la sauvegarde décompressée, envoi de l'e-mail d'échec.
- **La restauration échoue aussi** : envoi d'un e-mail urgent ; l'administration conserve le relevé d'échec et suspend les nouvelles tentatives automatiques de cette même version.
- Une fois traité, on peut cliquer sur « Effacer les relevés d'échec » dans l'administration, ou exécuter `php bin/nomen update reset`.

## Opérations manuelles

Dans l'administration, « Paramètres → Mise à jour automatique » affiche « Mettre à jour vers x.y.z » après détection d'une nouvelle version. Cliquer ne fait que la **mettre en file d'attente** : le planificateur l'exécute à la minute suivante (tâche du noyau `update.manual`) et la page interroge la progression. L'installation manuelle par l'administrateur contourne le commutateur automatique, `scope`, `min_priority` et la fenêtre de maintenance, mais passe quand même par le preflight, la sauvegarde des fichiers / de la base de données et la mémoire des échecs ; pour une version déjà en échec, il faut d'abord « Effacer les relevés d'échec ». Une demande en file d'attente non prise en charge par le planificateur dans les 10 minutes est annulée.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP sans CA / le serveur ne joint pas la source de mise à jour

Certains environnements PHP n'ont pas de certificats CA installés, et le serveur échoue quand il interroge lui-même la source de publication (`update.log` contient `更新源不可达`). « Vérifier avec le navigateur » dans « Paramètres → Mise à jour automatique » de l'administration fait lire la source de publication directement par le navigateur : un seul GET, et le numéro de version s'affiche dans la page. **Le résultat ne reste que dans la mémoire de la page, rien n'est réécrit sur le site, et « Mettre à jour maintenant » n'est pas activé** — l'installation exige toujours que le serveur puisse atteindre la source de mise à jour. Pour traiter la cause, réparez le CA de PHP : mettez à jour les `ca-certificates` du système, ou configurez `openssl.cafile` / `curl.cainfo` dans `php.ini`.

La source de publication (le plugin `official` du site officiel) renvoie `Access-Control-Allow-Origin: *` pour ce GET ; une source de publication tierce doit aussi autoriser le partage de ressources entre origines, sinon le navigateur ne pourra pas la lire.

## Format de la source de publication

Les deux formes sont reconnues ; le client regarde si `support` est présent pour décider de l'ensemble de règles à appliquer.

**Entrée unique** (format ancien, avec une seule « dernière version ») :

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Par branches** (pour gérer plusieurs branches en parallèle) :

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` n'a que trois valeurs : `active` (publication normale), `maintenance` (seuls les correctifs de sécurité sont acceptés) et `eol` (fin de support, pouvant porter `last` pointant vers la dernière version). À partir de la 1.20, une branche peut n'écrire que `active_until` / `security_until` (`YYYY-MM-DD`) ; le client calcule la phase d'après la date : passé la période de sécurité, c'est `eol` ; passé la période des fonctionnalités, c'est `maintenance` ; le jour même de l'échéance, c'est encore considéré comme supporté. Écrire explicitement `status: eol` permet de terminer plus tôt ; ce n'est que sans date que `status` est utilisé. `until` équivaut à `security_until`, conservé pour les clients anciens. Les branches non listées sont traitées comme `eol`.

Comment le client choisit :

| Situation courante | Quoi installer | Installation automatique ? |
| --- | --- | --- |
| La branche a une version plus récente | La plus élevée de la branche | Selon `scope` (par défaut, seule la dernière partie) |
| Branche `active` / `maintenance`, sans version plus récente | Rien | — |
| Branche `eol` ou absente de `support` | La branche supportée la plus proche du niveau supérieur, avec chemin de mise à niveau | **Non**, notification seule |
| Pas de table `support` (format ancien) | La version globale la plus élevée | Selon `scope` |

Lors d'une publication, utilisez `build-dist.php --feed=<releases.json existant>` : il fusionne cette entrée dans `releases`, conserve `support` et attache `min_supported` à chaque publication. Une fois la date passée, aucun fichier à modifier : le client descend de phase d'après la date ; pour terminer une branche plus tôt, écrivez à la main `status: eol`.

Les clients anciens (1.9.0 et antérieurs) ne prennent, à la lecture de la liste, que l'entrée à la version la plus élevée ; le comportement est identique au format à entrée unique, et le nouveau format ne les casse pas.

## Deux remarques d'environnement

- **cron peut aussi tourner en root** : les fichiers écrasés sont automatiquement rendus au propriétaire de `public/index.php`, ils ne passent pas en propriété root.
- **Quand opcache ne vérifie pas les horodatages** (`opcache.validate_timestamps=0`), après la mise à jour des fichiers, FPM exécute encore le code ancien, et la re-vérification voit la version ancienne, ce qui déclenche la restauration. Soit activer la vérification des horodatages (recommandé), soit recharger PHP-FPM manuellement après la mise à jour.

## Résolution des problèmes

- **L'administration indique que la vérification des mises à jour est désactivée** : `feed` de `config/autoupdate.php` a été réglé sur `'off'`, ou l'adresse renseignée n'est pas une adresse http(s). Remettez l'adresse officielle (ou supprimez l'entrée `feed`).
- **« Déjà à jour » en permanence alors que l'officiel a publié** : vérifiez si le feed est joignable, ou exécutez `update check` pour voir l'erreur précise.
- **Le serveur signale « 更新源不可达 » alors que le navigateur ouvre** : PHP manque de CA ; réparez d'abord le CA ; en attendant, la « vérification avec le navigateur » de l'administration permet de voir la version, mais elle ne peut que notifier, pas installer.
- **Aucun e-mail reçu** : l'état de la messagerie dans « Paramètres » de l'administration indique si elle est configurée ; `update.log` contient aussi une étape `email`.
- **Le site renvoie un 503 après la mise à jour** : regardez d'abord si `data/maintenance.json` est encore présent (une mise à jour normale le supprime ; expiration automatique au plus tard à 15 minutes) ; puis consultez le journal d'erreurs PHP et `data/updates/update.log`.
- **Pour désactiver complètement** : coupez le commutateur général dans l'administration, ou réglez `feed` sur `'off'` ; une version déjà installée ne revient pas en arrière.
