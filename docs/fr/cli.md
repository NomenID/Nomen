<h1>Ligne de commande</h1>

`php bin/nomen` est le seul point d'entrée. Toutes les commandes s'exécutent depuis la racine du site et doivent pouvoir lire `config/installed.php`.

```bash
php bin/nomen help
```

## Toutes les commandes

| Commande | Rôle |
| --- | --- |
| `install` | installation en ligne de commande (interactive) |
| `upgrade` | exécuter les migrations du noyau, compléter les UNID, mettre à jour l'enregistrement de version |
| `migrate` | exécuter uniquement les migrations du noyau (sans incrémenter la version) |
| `deploy <包.zip> [--dry-run]` | déploiement manuel : installer un paquet local avec les mêmes règles que la mise à jour automatique |
| `deploy:exclude` | afficher les paramètres d'exclusion de rsync (règles issues de `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | mise à jour automatique : vérifier, installer, voir l'état, effacer les échecs enregistrés |
| `doctor` | bilan de santé : base de données, permissions des répertoires, pepper, extensions, répertoires skin/plugin |
| `plugins list` | lister les trois états des plugins et les commandes qu'ils enregistrent |
| `plugins migrate [slug]` | exécuter les migrations des plugins |
| `plugins <命令>` | exécuter des commandes enregistrées par des plugins (par exemple `pages:import`) |
| `schedule run` | exécuter les tâches planifiées dues cette minute (crontab l'appelle chaque minute) |
| `schedule list` | lister les tâches, les heures précédente / suivante et la ligne crontab à ajouter |
| `user:passwd <用户>` | changer un mot de passe |
| `user:promote <用户>` | nommer administrateur |
| `user:demote <用户>` | retirer le statut d'administrateur |
| `group:assign <用户> <组>` | ajouter un utilisateur à des groupes de permissions (plusieurs groupes possibles ; les capacités s'unissent) |
| `group:remove <用户> <组>` | retirer d'un groupe |
| `group:list` | lister les groupes, le nombre de membres et les capacités développées |
| `perms:list` | lister toutes les capacités enregistrées (y compris celles des plugins) |
| `auth:reset` | réactiver les cinq méthodes de connexion (le filet de sécurité quand tout est désactivé) |
| `backup [目录]` | sauvegarder la base de données |
| `restore <文件> [--yes]` | restaurer la base de données |

## Scénarios courants

### Le bilan de santé d'abord, après l'installation

```bash
php bin/nomen doctor
```

Il indique : si la base de données se connecte, les permissions des répertoires, si pepper est à sa valeur par défaut, l'algorithme de hachage des mots de passe (y compris les dégradations automatiques), les extensions optionnelles, et si les répertoires des skins et des plugins sont lisibles. **Exécutez-le après un changement de machine, après une mise à niveau, et avant que des choses étranges n'arrivent.**

### Un administrateur s'est enfermé dehors

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` demande le nouveau mot de passe sans l'afficher.

### Mise à niveau

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` est idempotent : les migrations déjà exécutées ne se relancent pas, et UNID ne complète que les vides.

### Déploiement manuel (installation d'un paquet local)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

Il passe par le même `UpdatePackage` que la mise à jour automatique : les mêmes règles « quels fichiers ne doivent pas être touchés » (`src/PackageRules.php`), la même simulation, la même sauvegarde des fichiers. La liste « ignorés » qu'affiche `--dry-run` est exactement ce qui appartient au site (`config/`, `vendor/`, répertoires d'upload…).

Options : `--yes` saute la confirmation (pour les scripts), `--sha256=<值>` vérifie la source, `--no-backup` / `--no-migrate` sautent l'étape correspondante (non recommandé).

S'il faut absolument utiliser rsync, ne recopiez pas les paramètres d'exclusion à la main :

```bash
php bin/nomen deploy:exclude
```

Il affiche une ligne de paramètres rsync prête à l'emploi ; les règles partagent la même source que la logique d'installation des paquets. La règle centrale est unique : exclure `config/` entièrement, ne laisser passer que `config/app.php`.

### Commandes de plugins

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Tâches planifiées

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Sur le serveur, un crontab appelle `schedule run` chaque minute. Après la configuration, utilisez `schedule list` pour vérifier l'heure du battement ; s'il ne s'exécute pas, vérifiez la ligne qu'il affiche. Détails dans [Tâches planifiées](ops/schedule.nomen).

### Sauvegarde

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Seule la base de données est traitée. Les fichiers (`config/installed.php`, `.env`, `data/`, le répertoire d'upload) sont sauvegardés à part, voir [Sauvegarde et restauration](integrate/backup-restore.nomen).

## Codes de sortie

| Code | Signification |
| --- | --- |
| 0 | succès |
| 1 | échec (voir stderr) |

Avant d'enchaîner des commandes avec `&&` dans des scripts, vérifiez que la précédente renvoie bien 0 — `doctor` sort aussi avec 1 quand il trouve des problèmes.

## Dans CI / conteneurs

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` est interactif ; dans les conteneurs, il est plus simple d'utiliser les variables d'environnement plus le `installed.php` écrit par l'installateur.

## Pièges

- **S'exécuter dans le mauvais répertoire** : `bin/nomen` trouve la configuration via `dirname(__DIR__)` ; `php /path/bin/nomen` depuis ailleurs fonctionne aussi, tant que `config/` se trouve à côté.
- **Pas de sauvegarde avant `upgrade`** : il modifie la structure des tables ; si un problème survient, seule la sauvegarde peut vous sauver.
- **`restore` écrase sans confirmation** : par défaut il demande, `--yes` saute ; utiliser `--yes` dans des scripts demande une prudence particulière.
- **La CLI et FPM n'utilisent pas le même PHP** : extensions et versions peuvent différer. Comparez `which php` avec la version FPM du panneau.

## Liste de contrôle

- [ ] Exécuté `doctor` après l'installation
- [ ] Sauvegarde faite avant la mise à niveau
- [ ] Les scripts vérifient les codes de sortie
- [ ] La connexion fonctionne après `user:passwd`
