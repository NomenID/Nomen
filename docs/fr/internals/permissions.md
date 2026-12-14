<h1>Modèle de permissions</h1>

Dans Nomen, « qui peut faire quoi » est un système de **groupes + capacités** : la vérification ne porte que sur les capacités, pas sur les rôles. Qui confond les deux croit facilement que « se connecter suffit pour voir » ou que « les pages d'administration sont à la portée de n'importe quel plugin ».

De chacun des trois systèmes de référence, un point : la vérification des capacités selon WordPress (`current_user_can`), l'empilement des groupes selon MediaWiki (`$wgGroupPermissions`) et la déclaration des plugins selon Flarum (l'extension enregistre elle-même son ability).

## Structure en trois couches

| Couche | Où elle existe | Qui la modifie |
| --- | --- | --- |
| Capacité ability | enregistrée dans le code, p. ex. `users.manage` | le cœur et les plugins |
| Groupe group | déclaré dans `config/permissions.php` ; les règles de l'interface d'administration écrasent la table `group_rules` | l'administrateur du site |
| Groupes de l'utilisateur | table `user_groups` | page de détails de l'utilisateur dans l'interface d'administration / CLI |

Un utilisateur peut être dans plusieurs groupes à la fois ; les capacités sont réunies. Les groupes par défaut se trouvent dans `config/permissions.php` :

- `*` : groupe implicite, tous les demandeurs (y compris non connectés). N'y mettez pas de capacités sensibles.
- `user` : groupe implicite ; tout compte connecté en état normal y est automatiquement.
- `administrator` : les administrateurs, par défaut `*` (toutes les capacités, y compris celles que les plugins enregistreront plus tard).

`users.role` existe encore, mais uniquement comme instantané de compatibilité : la vérification se base sur les groupes ; `role = 'admin'` sur une ancienne base sans migrations est traité comme une appartenance au groupe `administrator`. `user:promote` / `user:demote` et « Accorder le rôle d'administrateur » dans l'interface d'administration modifient les deux côtés ensemble.

## Vérification

```php
Gate::can('users.manage');                  // 当前会话
Gate::can('pages.edit', $page);             // 带上下文，走插件注册的 checker
Gate::allows('logs.view');                  // 模板友好别名
Gate::userCan($userId, 'logs.view');        // 指定用户（OAuth 令牌、CLI、后台）
```

Les règles, dans l'ordre :

1. Tous les groupes de l'utilisateur sont réunis ; **si un groupe refuse explicitement la capacité, c'est un refus** ; sinon, on passe si un groupe quelconque la permet.
1. Aucun groupe ne mentionne cette capacité → refus par défaut.
1. Les capacités avec checker enregistré, après avoir passé la vérification des groupes, passent aussi par le checker (« cet enregistrement est-il à moi ? »).
1. Le hook de filtrage `gate.check` donne aux plugins un dernier vote.

Le résultat de la vérification est mis en cache par requête, pas dans la session : **changer de groupe ou de règle prend effet immédiatement dans la session en cours**, sans nouvelle connexion.

## Middleware de routes

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);                 // 登录就行
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);       // 旧写法，等价 can:admin.access
```

Les routes sans middleware sont publiques, accessibles anonymement. Un nom de middleware mal écrit donne un 500, jamais un laisser-passer par défaut.

Les propres points d'entrée de l'interface d'administration sont séparés par capacité : la page utilisateurs demande `users.manage`, la page journaux `logs.view`, la page paramètres `settings.manage`… l'enveloppe `/admin` ne demande que `admin.access`. Le groupe `administrator` est `*`, les administrateurs voient donc la même chose qu'avant.

## API du site

Le troisième paramètre de `Api::action/list/meta/prop` :

| access | qui |
| --- | --- |
| `public` | lisible anonymement |
| `admin` | `admin.access` : session d'administrateur, ou jeton OAuth Bearer d'un **administrateur** |
| nom de capacité, p. ex. `users.manage` | l'utilisateur de la session ou du jeton possède cette capacité |

Un nom d'access mal écrit donne un 500, jamais un laisser-passer par défaut.

## Scopes OAuth / OIDC

| scope | ce qu'il accorde |
| --- | --- |
| `openid` | `sub` (identifiant au niveau de l'application) |
| `profile` | pseudonyme, avatar |
| `email` | e-mail vérifié |

**Les scopes sont destinés à l'application, pas à des permissions visibles par l'utilisateur** ; c'est une dimension orthogonale à ce système de capacités. Sur la page de consentement, l'utilisateur voit exactement ces éléments ; « l'utilisateur peut-il changer son mot de passe » n'est pas du ressort du scope.

Le `sub` est généré par application (`user_app_subjects`), donc le même utilisateur est une identité différente dans chaque application — impossible de relier des comptes entre applications avec lui.

## Plugins : déclarez des capacités, ne jugez pas vous-mêmes des administrateurs

Les plugins enregistrent leurs propres capacités (appelé dans `boot()`) :

```php
Permissions::register('pages.manage', [
    'label' => 'Manage pages',            // 词典键，后台网格里显示
    'description' => 'Create and edit documentation pages',
]);

// 带归属判定的能力：组授权通过后，还要过这个闭包
Permissions::register('pages.edit', [...], static function (int $userId, array $page): bool {
    return (int)$page['author_id'] === $userId;
});
```

Pour « n'opérer que sur votre propre contenu », utilisez le `Permissions::owns()` tout fait, sans écrire vous-même un closure. Il compare l'auteur de la ressource par champ et peut aussi laisser passer les détenteurs d'un droit de gestion :

```php
Permissions::register('pages.manage', [...]);
Permissions::register('pages.edit', [...], Permissions::owns('author_id', 'pages.manage'));
```

Si le second paramètre contient un nom de capacité de gestion, son détenteur peut aussi modifier le contenu des autres ; sinon, seul l'auteur lui-même est accepté. `owns()` accepte aussi bien les tableaux que les objets.

Ensuite :

```php
Gate::can('pages.edit', $page)   // false：不是作者
```

Cette colonne apparaît automatiquement dans la page « Permissions » de l'interface d'administration ; l'administrateur du site l'accorde au groupe de son choix, et ce groupe peut l'utiliser — **le plugin n'a pas besoin de modifier le cœur ni d'ajouter un interrupteur dans l'interface d'administration**.

Les plugins doivent toujours vérifier eux-mêmes la propriété de leurs propres ressources. `Gate` répond « peut-on toucher ce genre de chose », pas « cet enregistrement est-il à toi » — le second cas, soit par un checker, soit dans la requête par `WHERE user_id = :me` :

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    // 不是自己的：给 404 而不是 403，别让人试探出「这条存在」
    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Le modèle le plus courant d'outrepassement des autorisations** consiste à prendre l'id puis supprimer sans vérifier la propriété. L'essentiel du code ci-dessus est la ligne `$row['user_id'] !== $userId`.

## Rôles prédéfinis

L'administrateur du site n'a pas besoin de cocher les capacités une par une. La section `roles` de `config/permissions.php` nomme les combinaisons courantes (p. ex. `moderator` = gérer les utilisateurs + examiner les récupérations + voir les journaux) ; dans la page « Permissions » de l'interface d'administration, on choisit groupe + rôle et on applique d'un clic.

Appliquer écrit les capacités du rôle une à une comme règles allow du groupe, **uniquement en ajout, jamais en retrait** — on peut ensuite encore modifier un élément précis. Cela passe par la même vérification que le tableau : les groupes implicites et le groupe superadmin ne s'appliquent pas, les capacités protégées exigent toujours sudo pour être accordées. Modifier la définition d'un rôle n'affecte que les applications suivantes, pas les groupes déjà appliqués.

## Ce que voit l'utilisateur

Dans « Paramètres → Ce que je peux faire », l'utilisateur voit la liste des capacités obtenues selon ses groupes et sait ce que son compte peut faire sur ce site. Les capacités avec vérification de propriété sont marquées « uniquement votre propre contenu », sans déplier les détails ; les capacités protégées ne sont pas affichées.

## Ligne de commande

```bash
php bin/nomen group:list                       # 组、成员数、各组生效能力
php bin/nomen group:list alice                 # 某人在哪些组
php bin/nomen group:assign alice support       # 加进组
php bin/nomen group:remove alice support       # 移出组
php bin/nomen perms:list                       # 全部已注册能力
php bin/nomen group:assign alice administrator # 把自己锁在门外时的救命命令
```

Le tableau de l'interface d'administration permet de laisser le groupe `administrator` sans aucun droit — c'est la liberté de l'administrateur du site. Si vous êtes vraiment enfermé dehors, sauvez-vous avec la dernière commande.

## Familles et mineurs

L'activation de la fonction `guardians` ajoute une couche de **relations**, qui n'est pas une capacité :

- Les comptes de mineurs appartiennent à un groupe familial ; les tuteurs peuvent voir une partie des informations de l'enfant et consentir en son nom.
- Quand le compte de l'enfant n'a pas d'e-mail de vérification propre, la confirmation du parent (`consent_at`) compte aussi comme passage de la passerelle de vérification.
- Ces relations vivent dans `family_members` ; `FamilyHelper` contient des fonctions de vérification toutes prêtes.

Pour ce qui, dans un plugin, doit être « visible uniquement par les tuteurs », utilisez `FamilyHelper` et n'écrivez pas votre propre SQL pour déterminer les relations.

## Ce que ce n'est pas

- **Les hooks ne sont pas des permissions**. Un hook `run` qui renvoie `false` peut interrompre les callbacks suivants, mais pas servir à trancher « cette personne peut-elle se connecter ».
- **Les skins ne sont pas des permissions**. Le skin ne décide que de l'apparence ; les données du template viennent du contrôleur ; un skin peut cacher un bouton, mais pas le point d'entrée.
- **Cacher un menu n'est pas une permission**. `menu => false` l'exclut seulement de la barre latérale ; l'adresse reste accessible ; pour bloquer, il faut un middleware ou `access`.
- **`users.role` n'est pas une source de permissions**. C'est un instantané de compatibilité ; la vérification regarde les groupes ; en cas de divergence, l'union des groupes et de `role` prévaut.

## Liste de contrôle

- [ ] Toute route qui modifie des données a `auth` (ou plus strict)
- [ ] Chaque POST appelle `Csrf::verify()`
- [ ] Chaque récupération de données par id vérifie la propriété
- [ ] Les points d'entrée d'administration utilisent un middleware (`can:xxx` / `admin`), pas un `if (!isAdmin()) return 404;` écrit à la main dans les fonctions
- [ ] Les nouvelles fonctions des plugins enregistrent des capacités, au lieu de laisser l'administrateur du site les configurer
- [ ] Un accès non autorisé à une ressource privée renvoie 404, pas 403
