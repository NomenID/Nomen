<h1>Modèle de données</h1>

30 tables, centrées sur `users`. Il n'y a **aucune contrainte de clé étrangère** entre les tables ; les relations de référence sont maintenues au niveau de l'application — ainsi, la suppression d'utilisateurs, le déplacement de la base et l'injection de données de test ne sont jamais bloqués par des contraintes. En contrepartie, il faut nettoyer soi-même les lignes orphelines.

## Comptes

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

Il existe aussi une table `group_rules` : les autorisations de remplacement écrites sur la page « Autorisations » de l'administration (groupe × capacité = autoriser / refuser) sont liées à `user_groups` par le nom de groupe, et ne sont pas rattachées à un utilisateur précis.

Quelques pièges courants :

- `users.email` est le **ancien champ** ; les données réelles des adresses multiples vivent dans `user_emails`. Pour savoir « s'il existe une adresse vérifiée », il faut regarder les deux côtés.
- `users.unid` est un ULID de 26 caractères et **c'est le seul identifiant exposé à l'extérieur** ; `users.id` reste la clé primaire auto-incrémentée, et les plugins comme les hooks voient toujours un int.
- `email_verified` ne couvre que l'adresse principale. Quand un compte enfant n'a pas sa propre adresse, la confirmation passe par les parents (`FamilyHelper::guardianConfirmed()`).
- Les appareils sont « mémorisés dès qu'on les voit », ce n'est pas une liste blanche : `trusted_at` n'influence que la décision de la politique de vérification en deux étapes.

## Identités tierces et sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` est la clé d'OIDC : **`sub` est généré par application** — le même utilisateur reçoit un sub différent selon l'application, donc les applications ne peuvent pas corréler les comptes entre elles via sub. Ne communique pas `users.id` aux intégrations.

Une identité tierce avec une adresse vérifiée est automatiquement fusionnée dans le compte ayant la même adresse ; une identité non vérifiée ou sans adresse crée un nouveau compte.

## Plateforme ouverte

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

**Aucun texte en clair** n'est stocké dans les tables de jetons. Le texte en clair n'est renvoyé à l'application qu'une seule fois, à la délivrance ; s'il est perdu ensuite, la seule option est de réautoriser.

## Famille et récupération

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` contient un jeton de récupération à usage unique (haché) et les chemins des pièces justificatives. Après l'approbation d'une demande, un lien à usage unique valable 7 jours est envoyé ; une fois utilisé, il est invalidé.

## Fonctionnement du site

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` et `plugin_migrations` sont **jetables sans risque** : purger le cache n'affecte pas l'activité, et si les traces de migration sont perdues, le prochain `plugins migrate` les relance (les scripts de migration doivent donc être ré-exécutables, ou vérifier qu'ils ne sont pas déjà passés).

## Ce qu'il faut absolument sauvegarder

| Table | Que se passe-t-il si elle est perdue |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Tous les comptes disparaissent |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | La vérification en deux étapes et la biométrie de tous les utilisateurs tombent en panne ; il ne reste que le flux de récupération |
| `oauth_clients` | Toutes les intégrations échouent immédiatement |
| `site_settings` | Les réglages d'administration reviennent aux valeurs par défaut de `config/` |
| `activity_logs` / `notifications` | L'historique est perdu ; l'activité n'est pas affectée |

La perte de `cache_items` / `plugin_migrations` passe quasiment inaperçue.

## Le compromis de l'UNID

La clé primaire reste un int auto-incrémenté : la changer toucherait toutes les tables liées, le contrat des plugins et les paramètres des hooks — trop destructeur. C'est pourquoi une colonne `unid` a été ajoutée :

- Sur les nouvelles installations, `schema.sql` la définit `NOT NULL`, générée explicitement par le code d'insertion (`Unid::generate()`).
- Les anciens sites l'ajoutent par migration en tant que colonne **nullable** ; `Unid::backfill()` dans `php bin/nomen upgrade` la remplit par lots (500 lignes par lot).
- Les URL, journaux et CSV de l'administration utilisent l'UNID ; les plugins reçoivent toujours un int.

Quelles tables ont `unid` : `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Les autres tables n'exposent pas de numéro vers l'extérieur et n'en reçoivent pas.

## Les deux bases de données

`database/schema.sql` (MySQL/MariaDB) et `database/schema.sqlite.sql` (SQLite) sont **maintenues en parallèle** ; les scripts de migration vont aussi par paires (`*.mysql.sql` / `*.sqlite.sql`).

Quand on écrit du SQL, attention aux différences entre les deux :

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | aucune |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + validation au niveau de l'application |

Quand on modifie la structure des tables, **il faut modifier les deux** ; passer les deux en local avant de livrer. La CI n'exécute que SQLite (`tests/run.php`) ; les erreurs de syntaxe MySQL doivent être vérifiées localement soi-même.

## Requêtes

Pour interroger ses propres tables, un plugin obtient un PDO via `Database::getInstance()`, en suivant le driver du site :

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Trois règles :

- **Utiliser toujours des requêtes préparées** ; ne jamais concaténer l'entrée utilisateur dans du SQL.
- Pas de requêtes en boucle (le genre « une requête pas finie, on en relance une autre ») ; soit tout récupérer en un seul `IN (...)`, soit mettre en cache.
- Pour paginer les grandes tables, utiliser `WHERE id < :last ORDER BY id DESC LIMIT n`, pas `LIMIT offset, n` — ça ralentit de plus en plus vers la fin.
