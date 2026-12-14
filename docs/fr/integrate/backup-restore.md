<h1>Sauvegarde et restauration</h1>

La sauvegarde couvre deux volets : **la base de données** et **les fichiers**. S'il en manque un, la restauration reste possible, mais on perd des choses — sans la base, tous les comptes sont perdus ; sans les fichiers, les avatars, les justificatifs et la configuration du site sont perdus.

## Ce qu'il y a dans la base de données

Tables à sauvegarder impérativement : `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Reconstructibles : `cache_items` (cache), `plugin_migrations` (journal des migrations ; s'il est perdu, les migrations seront relancées).

## Ce qu'il y a dans les fichiers

| Chemin | Que se passe-t-il s'il est perdu |
| --- | --- |
| `config/installed.php` | Les informations d'installation, les identifiants de la DB et le pepper sont tous perdus, le site est directement inutilisable |
| `.env` | Les surcharges d'environnement disparaissent, retour aux valeurs par défaut (peut ressembler à une « configuration réinitialisée ») |
| `data/` | Clé privée OIDC, sauvegardes, fichiers de cache ; **perdre la clé privée OIDC équivaut à changer de clé**, tous les id\_token déjà émis ne seront plus vérifiables |
| `public/assets/avatars/` | Les avatars des utilisateurs |
| `public/assets/recovery/` | Les justificatifs des tickets de restauration |
| `public/assets/develops/` | L'icône du site et les icônes des fournisseurs |
| `config/plugins/*.json` | Configuration des plugins (chemins des points de montage, etc.) |
| `config/skins.php` | Le choix du skin |

`vendor/` et `public/assets/dist/` ne sont pas à sauvegarder — ils sont déjà dans le paquet de version.

## Utiliser la CLI

```bash
php bin/nomen backup                  # 默认写到 data/backups/
php bin/nomen backup /tmp/nomen-bak    # 指定目录
```

Seule la base de données est exportée ; avec MySQL on obtient un fichier `.sql`, avec SQLite un fichier `.sqlite`. Les fichiers vous préviennent : « ils contiennent tous les comptes du site et les hachages de mots de passe, ne les placez pas dans un répertoire web ».

Restauration :

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <文件> --yes      # 不再问确认
```

La restauration **écrase les données existantes**, donc arrêtez d'abord le site, ou au moins arrêtez les écritures.

## Sauvegarde manuelle (plus sûr)

La CLI ne gère que la base ; sur le serveur, c'est plutôt ce jeu de commandes qui est utilisé :

```bash
# 1. 库
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<用户> -p<pw> <库名> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. 文件（排除不用备的）
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` permet à InnoDB d'exporter un instantané cohérent sans verrouiller les tables, **ne le retirez pas**.
- Les fichiers de sauvegarde **ne doivent jamais être placés dans le web root**, un fichier `.sql` peut être téléchargé directement.
- Dès la fin de l'export, regardez la taille : un `.sql` de quelques Ko est quasiment vide (identifiants faux, mauvais nom de base).

## Sites SQLite

`database/nomen.sqlite` est **un fichier unique** ; il suffit de le copier, mais assurez-vous qu'aucune écriture n'est en cours :

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Utilisez `.backup` plutôt que `cp` — copier avec `cp` une base en cours d'écriture peut donner un résultat incohérent.

## Exercice de restauration

Une sauvegarde sans exercice de restauration, c'est comme pas de sauvegarde. **Une fois par trimestre, faites l'exercice dans un environnement de test** :

1. Créez une nouvelle base vide et importez le fichier `.sql`.
1. Pointez la section `db` de `config/installed.php` vers elle (ou copiez tout le site).
1. Ouvrez la page d'accueil et confirmez qu'elle s'ouvre.
1. Connectez-vous une fois avec un compte connu — **ce pas révèle si le pepper correspond**. Si le pepper est incorrect, toutes les vérifications de mot de passe échouent.
1. Ouvrez `/special/version` et vérifiez que le numéro de version correspond au jour de la sauvegarde.

Le pas 4 est le plus souvent négligé : la base est sauvegardée mais pas les fichiers, ou le pepper dans `installed.php` n'est pas le même que celui des hachages de mots de passe en base, le site s'ouvre mais personne ne peut se connecter.

## L'ordre de la restauration

```
1. 停站点（或维护模式）
2. 恢复文件（先不动 config/installed.php，除非它也是从备份里恢复）
3. 恢复数据库
4. 清缓存（data/cache/ 或后台清）
5. php bin/nomen upgrade        # 备份可能比代码旧，跑一遍迁移
6. 起站点，验首页 / 登录 / 版本页
```

Le pas 5 ne peut pas être sauté : la sauvegarde date de la semaine dernière, le code date d'aujourd'hui, il peut y avoir de nouvelles migrations entre les deux. `upgrade` les comblera.

## Copies hors site et conservation

- Conservez au moins trois copies : en local, sur une autre machine et en stockage d'objets.
- La politique de conservation se définit selon « combien de temps on mettrait à découvrir le pire cas » ; l'habitude est 7 jours de sauvegardes quotidiennes + 4 semaines de hebdomadaires + 12 mois de mensuelles.
- **Les sauvegardes doivent être chiffrées**. Elles contiennent tous les comptes du site et les hachages de mots de passe ; un hachage reste un hachage, mais s'il fuit avec le pepper, c'est une catastrophe.
- Le nom du fichier de sauvegarde porte une date, ne réécrivez pas le même fichier.

## Liste de contrôle

- [ ] Base de données et fichiers sauvegardés
- [ ] `config/installed.php` et `.env` dans la sauvegarde
- [ ] `data/` (y compris la clé privée OIDC) dans la sauvegarde
- [ ] Le répertoire d'upload dans la sauvegarde
- [ ] La sauvegarde hors du web root
- [ ] Exercice de restauration fait, connexion possible
- [ ] Une copie hors site de la sauvegarde existe
