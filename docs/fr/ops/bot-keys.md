<h1>Clés de bot</h1>

Des clés restreintes pour les scripts, les tâches CI ou les outils d'IA. Les clés ne sont émises que sur ce site ; lorsqu'un site de ressources reçoit une clé, il la vérifie ici. Ce site n'exécute pas les opérations réelles à la place du site de ressources.

Il s'agit d'une fonctionnalité optionnelle, désactivée par défaut. Pour l'activer : ajoutez `'botkeys' => true` dans `features` de `config/installed.php`, ou définissez `FEATURE_BOTKEYS=1`. Les nouvelles installations peuvent la cocher à l'étape « Extensions » de l'assistant d'installation.

## Clés

- Format : `clbk_` suivi d'une chaîne aléatoire de 43 caractères ; affichée une seule fois à la création, et seule la somme de contrôle SHA-256 est stockée en base de données.
- Chaque clé appartient à un utilisateur et peut couvrir plusieurs plateformes à la fois (ce site / les sites de l'écosystème) ; chaque plateforme porte son propre ensemble de scopes et une liste de ressources autorisées facultative.
- La validité est fixée à l'émission et ne peut ensuite qu'être consultée : en jours (par défaut 30, options 1 / 7 / 30 / 90), avec une date de fin précise, ou sans expiration (cette option disparaît lorsque la configuration du site `ttl.allow_never` est désactivée). La limite maximale par défaut est de 90 jours ; `ttl.max_days` peut monter jusqu'à 365.
- Les clés expirées sont révoquées automatiquement : le planificateur (scheduler) marque chaque heure les clés ayant dépassé leur expiration comme `expired` ; le point de terminaison de vérification rejette déjà les clés expirées, cette étape ne sert donc qu'à garder l'état de la liste correct.
- Après l'émission, vous pouvez modifier le nom, les plateformes, les permissions, la liste de ressources autorisées et l'interrupteur « Accès complet » ; les clés déjà révoquées ou expirées ne peuvent voir que leur nom modifié.
- L'accès complet est un interrupteur propre à chaque clé : une fois activé, les opérations d'écriture dans le périmètre de la clé s'exécutent directement, sans approbation par opération (y compris les actions destructives). À l'émission comme à l'édition, il faut lire un avertissement de risque de 5 secondes ; le compte à rebours ne vit que dans le frontend.
- La révocation prend effet immédiatement. Après révocation ou expiration, vous pouvez « supprimer » la clé sur la page — seule la ligne de la clé est supprimée ; le journal d'activité et les enregistrements d'approbation restent.
- Point d'entrée : **Réglages → Bot keys** (`/settings/bot`). `/bot` redirige vers la nouvelle adresse ; la page d'approbation reste sur `/bot/approvals/{uid}`.

Les pages web d'émission et de gestion des clés nécessitent `features.botkeys` activé ; pour qu'une application OAuth émette des clés aux utilisateurs, `bot.keys` doit être enregistré dans les scopes du client de l'application et mappé à l'audience correspondante dans `clients` de `config/botkeys.php` (les plugins peuvent aussi s'enregistrer via le hook `bot.clients` — voir « Points d'extension » ci-dessous). Les clés émises par une application ne peuvent rester que sur la plateforme de cette application, et les utilisateurs ne peuvent pas non plus les déplacer vers une autre plateforme depuis la page.

`bot.keys` est répertorié comme **à haut risque** sur la page d'autorisation : non coché par défaut, et le cocher exige une confirmation supplémentaire avant l'envoi. Les niveaux de risque se trouvent dans [OpenID Connect](oidc.nomen), sous « Scopes et risque ». Sur les sites disposant du plugin de connexion rapide, les applications propriétaires sautent toute la page de confirmation, donc l'utilisateur ne voit jamais cet avis.

## Comment les utilisateurs l'utilisent

Ouvrez **Réglages → Bot keys**, saisissez un nom, cochez les plateformes, choisissez dans chaque plateforme les permissions par « ressource → niveau » (aucune / lecture / écriture, l'écriture inclut la lecture), cochez la liste de sites autorisés si nécessaire, puis choisissez la validité. Pour que les opérations d'écriture de cette clé soient dispensées d'approbation, activez « Autoriser l'accès complet » et confirmez après avoir lu l'avertissement de 5 secondes. La clé n'est affichée qu'une seule fois.

Sous le tableau des permissions de chaque plateforme se trouve une ligne fixe, « Contenu créé par ce BotKey », toujours cochée et non décochable. Elle n'élargit que les ressources que cette clé peut atteindre, sans accorder de permissions supplémentaires : si seule la lecture est sélectionnée, même vos propres créations sont en lecture seule ; avec une permission d'écriture, vos propres créations ne sont pas restreintes par la liste de sites autorisés.

La liste affiche pour chaque clé l'état (active / expirée / révoquée), les plateformes, un résumé des permissions, la date de création, la date d'expiration et la dernière date d'utilisation. Les clés actives peuvent être modifiées ou révoquées ; les expirées et révoquées peuvent être supprimées.

Par défaut, les appels d'écriture d'un bot ne sont pas exécutés directement : il reçoit `202` et une adresse d'approbation, l'utilisateur examine le résumé sur `/bot/approvals/{uid}` et approuve, puis le serveur exécute l'entrée stockée et le bot interroge le résultat. Avec l'accès complet sur la clé, cette étape est sautée.

Les approbations exigent que la personne confirme son identité : avec le 2FA activé, elle doit avoir été vérifiée au cours des 10 dernières minutes ; sans lui, elle doit s'être reconnectée au cours des 10 dernières minutes.

## Scopes d'exemple de ce site

Le cœur ne fournit qu'un ensemble d'« opérations de ce site » — aucun métier de site tiers :

| Scope | Groupe de ressources | Niveau | Ce qu'il peut faire |
| --- | --- | --- | --- |
| `site.authorizations.read` | Applications autorisées | Lecture | Lister les applications que l'utilisateur actuel a autorisées |
| `site.authorizations.revoke` | Applications autorisées | Écriture | Révoquer l'autorisation et les jetons d'une application |
| `site.apps.read` | Applications de développeur | Lecture | Lister les applications de plateforme ouverte que vous possédez |
| `site.apps.write` | Applications de développeur | Écriture | Créer / modifier / supprimer les applications de plateforme ouverte que vous possédez |

Chaque écriture passe par une approbation : le bot appelle `POST /bot-api/v1/actions`, reçoit `202` et une adresse d'approbation ; après l'approbation de l'utilisateur, le serveur exécute l'entrée stockée et le bot interroge `GET /bot-api/v1/operations/{uid}`.

Les applications de plateforme ouverte créées via une clé enregistrent l'uid de la clé dans `oauth_clients.created_by_bot_key` ; dans la réponse de `apps.list`, `owned_by_key` signale lesquelles ont été créées par cette clé elle-même.

## Points d'extension

Le cœur laisse des hooks pour les quatre sujets — plateformes, permissions, ressources, approbations —, les plugins n'ont donc pas à toucher au code du cœur :

| Hook | Type | Objectif |
| --- | --- | --- |
| `bot.scopes` | filter | Ajouter des audiences / scopes pour les plateformes de l'écosystème, ou modifier label / risk / group |
| `bot.clients` | filter | Ajouter des correspondances « client OAuth → plateforme émissible » sans toucher à la configuration du site |
| `bot.resources` | filter | Prendre en charge la liste de ressources d'une plateforme ; seul un retour `null` retombe sur le provider de la configuration |
| `bot.resource.allowed` | filter | Valider les types de ressources autres que `sites` (projets / dépôts / canaux) |
| `bot.key.create` | filter | Examiner / modifier le `plan` avant la création (nom, plateformes, validité, `full_access`), ou lever une exception pour refuser |
| `bot.action` | filter | Enregistrer, remplacer ou supprimer les opérations de ce site |
| `bot.action.approval` | filter | Décider si une opération nécessite une approbation cette fois |
| `bot.approval.ttl` | filter | Ajuster la validité de l'approbation (60–3600 secondes) |
| `bot.verify` | filter | Changer le verdict avant que la réponse de vérification ne revienne au site de ressources |

Quelques conventions :

- **Listes de ressources** : la valeur initiale de `bot.resources` est `null`. Un plugin qui retourne un tableau prend la main (un tableau vide signifie que la plateforme n'a pas de ressources sélectionnables et le provider ne sera pas sollicité) ; seul un retour `null` retombe sur `provider` dans `config/botkeys.php`. Une nouvelle plateforme de plugin n'a besoin que de `resources.label` dans `bot.scopes` pour que la page d'émission affiche ce bloc.
- **Ressources hors sites** : `bot.resource.allowed` reçoit le booléen calculé par le cœur et peut autoriser ou refuser. Le site de ressources transmet toujours une seule chaîne `resource` lorsqu'il appelle `/bot-api/verify` ; son interprétation est convenue entre le plugin et le site de ressources.
- **Vérifications avant création** : le `plan` retourné par `bot.key.create` est revalidé par le cœur — un plugin ne peut pas s'en servir pour ajouter des scopes inexistants, rattacher d'autres plateformes à un client ou étendre la validité au-delà du plafond du site.
- **Politique d'approbation** : le 6e argument de `BotActions::register()` peut être `'always'` / `'never'` / un callback. Par défaut, elle suit le risque (les lectures s'exécutent directement ; les écritures et les actions destructives nécessitent une approbation). `bot.action.approval` est la dernière barrière — un retour `false` laisse même les actions destructives s'exécuter directement, alors réfléchissez avant de le brancher.
- **Accès complet** : avec `full_access` sur la clé, l'approbation par défaut est entièrement sautée (destructives comprises) ; un plugin peut toujours retourner `true` depuis `bot.action.approval` pour renvoyer une opération en approbation. Cet interrupteur n'élargit pas les scopes de la clé — il cesse simplement de demander à un humain à chaque fois.
- **Rétention des événements** : le planificateur purge `bot_events` chaque heure selon `events.retention_days` (90 jours par défaut ; `0` signifie aucune purge).

## Configuration pour les sites de ressources

Un fichier privé du site, `config/botkeys.php` (non écrasé par les mises à niveau) :

```php
<?php
return [
    'audiences' => [
        'space' => [
            'label' => 'CaelLab Space',
            'site' => 'https://space.caellab.com',
            'client_id' => 'app_xxx', // Space 在本站的 OAuth 客户端
            'scopes' => [
                'space.sites.read' => [
                    'label' => 'Read sites',
                    'description' => 'List and inspect sites.',
                    'risk' => 'read',
                    'group' => 'Sites',
                    'level' => 'read',
                ],
                'space.sites.deploy' => [
                    'label' => 'Deploy edits',
                    'description' => 'Publish file changes to a site.',
                    'risk' => 'write',
                    'group' => 'Sites',
                    'level' => 'write',
                ],
            ],
            'resources' => [
                'label' => 'Sites',
                'provider' => 'https://space.caellab.com/api/internal/bot-sites',
                'provider_key_env' => 'SPACE_INTERNAL_KEY',
            ],
        ],
    ],
    'clients' => [
        'app_xxx' => ['audience' => 'space', 'allow_key_creation' => true],
    ],
    'ttl' => [
        'default_days' => 30,
        'max_days' => 90,
        'options' => [1, 7, 30, 90],
        'allow_never' => true,
    ],
    'approval' => [
        // 审批有效期（秒），限制在 60–3600
        'ttl' => 600,
    ],
    'events' => [
        // bot_events 保留天数；0 = 不清理
        'retention_days' => 90,
    ],
];
```

- Les clés de `scopes` sont les scopes que connaît le site de ressources ; le site de ressources tient un catalogue équivalent, et les deux parties s'en remettent à la réponse de `/bot-api/scopes?audience=...` de ce site.
- `group` / `level` sont facultatifs : s'ils sont écrits, ils fusionnent en une ligne du tableau des permissions, `level` étant `read` ou `write` ; sinon, chaque scope a sa propre ligne, l'ancienne disposition. `own` est ajouté automatiquement par le cœur — pas besoin de le déclarer ici.
- `resources` n'est écrit que pour les audiences qui ont besoin d'une « sélection par site ». `provider` est le point de terminaison de liste en lecture seule du site de ressources ; les requêtes portent `X-Bot-Key` (la valeur provient de la variable d'environnement vers laquelle pointe `provider_key_env`).
- `clients` décide quelle application OAuth peut émettre des clés pour quel audience ; les clients non enregistrés n'obtiennent jamais `bot.keys`.

## Point de terminaison de vérification

Le site de ressources s'authentifie avec son propre `client_id` / `client_secret` OAuth via une authentification Basic :

```http
POST /bot-api/verify
Authorization: Basic base64(client_id:client_secret)
Content-Type: application/json

{"key":"clbk_...","scope":"space.sites.deploy","resource":"my-site"}
```

Réponse :

```json
{
  "active": true,
  "user": {"sub": "...", "id": "...", "username": "...", "display_name": "..."},
  "key": {
    "uid": "...",
    "name": "...",
    "audiences": ["local", "space"],
    "scopes": ["space.sites.deploy", "own"],
    "resources": {"sites": ["my-site"]},
    "can_manage_own": true,
    "expires_at": "2027-01-03 08:00:00"
  },
  "scope_ok": true,
  "resource_ok": true
}
```

`key.scopes` et `key.resources` ne contiennent que la plateforme de l'appelant ; `key.uid` est la base sur laquelle le site de ressources enregistre « quelle clé a construit ceci », et `can_manage_own` est simplement la présence de `own` dans la liste. Une clé invalide / expirée / révoquée retourne `200` + `{"active": false}` ; des identifiants de client erronés retournent `401`. `sub` et `id` sont tous deux des sujets limités à l'application, générés par client appelant, cohérents avec `/api/userinfo`.

## Liste de contrôle d'intégration pour les sites de ressources

1. Dans l'administration Nomen / ID, ajoutez `bot.keys` au client OAuth du site de ressources.
1. Définissez le catalogue de scopes sous `audiences` dans `config/botkeys.php` et mappez le client vers un audience dans `clients`.
1. Le site de ressources stocke `client_id` / `client_secret` uniquement dans sa configuration côté serveur.
1. Appelez d'abord `/bot-api/verify` sur chaque requête, avec scope et resource.
1. Mappez `user.sub` vers le compte local du site de ressources ; s'il n'y a pas de compte local, demandez à l'utilisateur de se connecter une fois.
1. Stockez `key.uid` comme créateur lors de la création des ressources ; pour décider si quelque chose peut être modifié / supprimé, regardez « a-t-il été construit par cette clé » en plus de `scope_ok`.
1. Mettez les opérations d'écriture en file d'attente et retournez `202` + l'adresse d'approbation ; revalidez la clé et le hachage de la charge utile avant d'exécuter.
1. La page d'approbation affiche le résumé de l'opération, l'IP source et le préfixe de la clé ; exigez une connexion récente avant d'approuver.
1. Consignez les événements, mais ne consignez jamais la clé brute.

## Dépannage

| Symptôme | Vérifiez |
| --- | --- |
| `active:false` | La clé est expirée ou révoquée, ou cette plateforme n'est pas sur la clé |
| `scope_ok:false` | Le scope demandé n'est pas dans les permissions de la clé pour cette plateforme |
| `resource_ok:false` | La ressource n'est pas dans la liste autorisée cochée à l'émission, ni créée par cette clé |
| 401 | Le `client_id` / `client_secret` du site de ressources est erroné |
| 503 | Le site de ressources ne joint pas le point de terminaison de vérification, ou sa propre configuration est incomplète |
| Utilisateur ne correspond pas | L'utilisateur ne s'est jamais connecté sur le site de ressources, ou le mappage `sub` manque |
| Mauvais état dans la liste | Le planificateur ne tourne pas : crontab devrait appeler `php bin/nomen schedule run` chaque minute |

## Hooks de plugins

- `bot.scopes` : ajouter ou modifier des audiences / scopes.
- `bot.clients` : ajouter des correspondances client OAuth → plateforme.
- `bot.resources` : prendre en charge la liste de ressources de la page d'émission ; un retour `null` retombe sur le provider.
- `bot.resource.allowed` : valider les types de ressources autres que `sites`.
- `bot.key.create` : valider / restreindre avant la création ; peut refuser en levant une exception.
- `bot.key.created` / `bot.key.updated` / `bot.key.revoked` / `bot.key.deleted` : après émission, modification, révocation ou suppression.
- `bot.verify` : peut changer le verdict avant que la réponse de vérification ne soit retournée.
- `bot.action` : enregistrer ou remplacer les opérations de ce site.
- `bot.action.approval` : décider si cette opération nécessite une approbation.
- `bot.approval.ttl` : ajuster la validité de l'approbation.
- `bot.approval.decide` : après que l'utilisateur approuve ou refuse.
- `bot.event` : après l'écriture d'un événement.

## Limites de sécurité

- La clé brute n'apparaît qu'une seule fois ; elle n'est jamais consignée dans les journaux ni les registres d'activité.
- Un BotKey n'est pas un jeton OAuth ; `/api/userinfo`, les changements de mot de passe, le 2FA et les points de terminaison d'administration ne l'acceptent pas.
- Les plateformes, les permissions et la liste de ressources autorisées peuvent être resserrées après l'émission ; la validité ne peut pas être prolongée — émettez une nouvelle clé.
- Toutes les opérations d'écriture exigent une approbation, et une approbation est liée au hachage SHA-256 de l'entrée ; remplacer le contenu après l'approbation ne fait rien.
- Donnez à chaque outil d'IA sa propre clé, émise avec le plus petit scope et la plus courte validité, et révoquez-la une fois le travail terminé.
