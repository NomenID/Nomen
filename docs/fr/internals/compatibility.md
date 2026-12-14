<h1>Compatibilité et mise à niveau</h1>

## Où se trouve le numéro de version

À un seul endroit : la clé `version` dans `config/app.php`. `build-dist.php` en tire le nom du paquet, `/special/version` l'affiche et `/api/version` la renvoie.

`/api/version` **renvoie uniquement la version réellement exécutée sur ce site** (le suffixe `+qb` de quickbuild est aussi renvoyé tel quel) ; il n'y a plus de répartition en deux niveaux : « dernière version officielle / version du site ».

Pour savoir s'il existe une nouvelle version, regardez la source des versions : le site officiel fournit `/official-api/releases/latest` via le plugin `official` (qui lit `data/releases.json`) ; les sites ordinaires n'ont pas ce endpoint par défaut, seul `feed` dans `config/autoupdate.php` peut pointer vers l'adresse officielle. La source des versions contient l'adresse de téléchargement, le SHA-256, la priorité et la version minimale prise en charge.

## Procédure de mise à niveau

Le plus sûr est de laisser le programme installer lui-même — il connaît les fichiers privés du site, fait sa propre sauvegarde et exécute ses propres migrations :

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` et la mise à jour automatique utilisent le même `UpdatePackage` : les mêmes règles, le même essai à blanc, la même sauvegarde de fichiers. La liste « ignorés » qu'imprime `--dry-run` correspond exactement aux fichiers propres du site ; aucun octet n'est touché.

`upgrade` fait quatre choses : exécuter les migrations du noyau, compléter les UNID (par lots de 500 lignes), mettre à jour l'enregistrement de version et vider le cache temporaire. **Il ne modifie pas** ce qui se trouve dans `config/` et ne touche pas aux plugins.

Les plugins s'exécutent séparément :

```bash
php bin/nomen plugins migrate
```

### Lors d'un remplacement manuel de fichiers

Ne recopiez pas la liste d'exclusion à la main ; générez-la avec une commande :

```bash
php bin/nomen deploy:exclude
```

La sortie est une ligne d'arguments rsync prête à l'emploi ; les règles partagent la même source que la logique d'installation des paquets.

## Les fichiers en trois catégories

Lors de l'installation d'un paquet, chaque fichier est traité selon trois catégories ; les règles ne sont écrites qu'à un seul endroit, dans `src/PackageRules.php` :

| Catégorie | Exemples | À l'installation du paquet |
| --- | --- | --- |
| Privé du site | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, répertoire de téléversement, `public/.user.ini` | ni écrasé ni supprimé |
| Conservé s'il existe | `vendor/`, `composer.json`, `composer.lock`, autres fichiers sous `config/` sauf `app.php`, `public/assets/brand/` | les manquants sont ajoutés, les existants ne bougent pas |
| Fichiers du programme | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`… | écrasés ; ce que la nouvelle version ne veut plus est supprimé selon la liste |

`config/app.php` est la seule exception : il suit la nouvelle version ; c'est par lui que sont distribués le numéro de version et les nouvelles clés de configuration.

Si le site contient des fichiers que le programme ne connaît pas (modèle de page d'accueil personnalisé, dépendances installées à la main), écrivez-les dans `protect` de `config/autoupdate.php` ; ils ne seront pas non plus touchés lors de l'installation du paquet.

**Pourquoi cela est-il écrit dans le code plutôt que dans la documentation ?** : auparavant, le script d'empaquetage, la commande de déploiement et la documentation d'exploitation avaient chacun leur propre liste d'exclusion ; ajouter un fichier privé de site obligeait à modifier trois endroits. Si l'on en oubliait un, le fichier était supprimé au déploiement suivant — ce n'est pas qu'il n'était pas documenté, c'est qu'il était documenté en trois exemplaires, qui ont ensuite dérivé.

## Ce qui compte comme changement cassant

| Changement | Cassant ? | Pourquoi |
| --- | --- | --- |
| Ajouter une table / une colonne (nullable) | Non | les anciennes données n'ont pas besoin de changement |
| Ajouter un hook / un paramètre (à la fin) | Non | les anciens callbacks ignorent les paramètres supplémentaires |
| Changer l'ordre des paramètres d'un hook / supprimer un hook | Oui | les callbacks de plugins recevront des données décalées |
| Changer la structure d'une table du noyau (supprimer une colonne, changer le type) | Oui | les plugins peuvent lire cette colonne |
| Changer les champs obligatoires de `plugin.json` | Oui | les anciens plugins ne se chargent pas |
| Changer les noms de variables de modèle | Oui | les modèles écrasés par un skin reçoivent undefined |
| Ajouter une variable de modèle | Non (mais le skin ne l'utilise pas) | les anciens modèles ignorent la nouvelle variable |
| Changer les noms de clés dans `config/` | Oui | la configuration des anciens sites devient invalide et retombe silencieusement sur les valeurs par défaut |

Les changements cassants doivent se placer dans la position `major`, et la documentation de mise à niveau doit expliquer clairement comment migrer.

## Différences silencieuses lors de la mise à niveau d'anciens sites

Plus ennuyeux qu'un plantage : « pas d'erreur, mais le comportement a changé » :

- Les nouvelles clés manquantes dans `config/installed.php` seront utilisées avec leur valeur par défaut. Dans la plupart des cas, pas de problème, mais les clés comme `pretty_urls`, où **ne rien écrire équivaut à true**, méritent attention.
- Quand `requires.Nomen` d'un plugin n'est pas satisfait, il est **ignoré silencieusement** et seule une ligne est écrite dans `error_log`. Après la mise à niveau, exécutez toujours `php bin/nomen plugins list` et vérifiez s'il y en a un `non activé`.
- Quand il manque une mise en page (layout) à un skin, il retombe sur le skin par défaut : on voit « un style bizarre » au lieu d'une erreur.
- `data/build.json` est la marque d'une version quickbuild ; le paquet officiel ne la contient pas. En passant de quickbuild au paquet officiel, il faut la supprimer, sinon la page de version affichera toujours les informations de compilation.

## Mode sans pretty URLs

`app.pretty_urls` dans `config/installed.php` :

| Valeur | Comportement |
| --- | --- |
| `true` / non écrit | chemins normaux (`/login`) |
| `false` | mode query-string (`index.php?page=login`) |

Sur les sites sans pretty URLs, `Router` prend le chemin depuis `$_GET['page']`, et `Response::redirect()` ainsi que les liens internes des modèles sont réécrits par `Url::filterHtml()`. **Les plugins et les skins n'ont pas à modifier leur code pour cela**, mais les adresses absolues écrites à la main doivent passer par `Url::to()` :

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

Un `<a href="/example">` écrit à la main sera modifié par `filterHtml()` en mode query-string (il ne modifie que les adresses pour lesquelles aucun fichier réel n'existe sous `public/`), donc pas besoin de s'en soucier en général ; mais les adresses construites en JS ne peuvent pas être modifiées — il faut appeler soi-même `window.Nomen.url()`.

## Environnement d'exécution

| Point | Exigence |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (le CI les fait tourner tous les trois) |
| Extensions | `openssl`, `pdo_mysql` ou `pdo_sqlite` ; optionnellement `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Sans `openssl`, OIDC n'envoie que de l'OAuth ordinaire (pas de id\_token) ; sans `gd`, le téléversement d'avatar se dégrade en saisie d'un lien ; sans `fileinfo`, le téléversement se base sur l'extension du fichier ; sans `redis`, les sessions et le cache retombent sur fichier / base de données.

**Toutes ces dégradations sont silencieuses** ; `php bin/nomen doctor` liste les capacités de l'environnement actuel.

## Écriture compatible des migrations

En écrivant des migrations, supposez que « la version de ce site pourrait être très ancienne » :

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Les modifications irréversibles (suppression de colonne, changement de type) nécessitent une version dédiée, et il faut d'abord faire cesser à tout le code qui la lit de la lire, avant de la supprimer.

## Liste de contrôle

- [ ] Avant la mise à niveau, la base de données et les fichiers ont été sauvegardés, et la sauvegarde n'est pas dans le web root
- [ ] `upgrade` et `plugins migrate` ont tous deux été exécutés
- [ ] Dans `plugins list`, aucun plugin n'a été ignoré silencieusement
- [ ] `/api/version` affiche le nouveau numéro
- [ ] Il ne reste pas de `data/build.json` sur la page de version
- [ ] Sur un site sans pretty URLs, les liens internes ont été vérifiés par échantillonnage
