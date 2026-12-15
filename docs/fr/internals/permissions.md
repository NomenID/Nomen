<h1>Modèle de permissions</h1>

Dans Nomen, « qui peut faire quoi » est un système de **groupes + capacités** : la vérification ne porte que sur les capacités, pas sur les rôles. Qui confond les deux croit facilement que « se connecter suffit pour voir » ou que « les pages d'administration sont à la portée de n'importe quel plugin ».

De chacun des trois systèmes de référence, un point : la vérification des capacités selon WordPress (`current_user_can`), l'empilement des groupes selon MediaWiki (`$wgGroupPermissions`) et la déclaration des plugins selon Flarum (l'extension enregistre elle-même son ability).

## Structure en trois couches

| Couche | Où elle existe | Qui la modifie |
| --- | --- | --- |
| Capacité ability | enregistrée dans le code, p. ex. `users.manage` | le cœur et les plugins |
| Groupe group | Les groupes intégrés sont déclarés dans `config/permissions.php` et les groupes créés dans l'administration sont stockés dans `permission_groups` ; les dérogations de règles s'écrivent dans la table `group_rules` | Propriétaire du site |
| Groupes de l'utilisateur | table `user_groups` | page de détails de l'utilisateur dans l'interface d'administration / CLI |

Un utilisateur peut être dans plusieurs groupes à la fois ; les capacités sont réunies. Les groupes par défaut se trouvent dans `config/permissions.php` :

- `*` : groupe implicite, tous les demandeurs (y compris non connectés). N'y mettez pas de capacités sensibles.
- `user` : groupe implicite ; tout compte connecté en état normal y est automatiquement.
- `administrator` : les administrateurs, par défaut `*` (toutes les capacités, y compris celles que les plugins enregistreront plus tard).

`users.role` existe encore, mais uniquement comme instantané de compatibilité : la vérification se base sur les groupes ; `role = 'admin'` sur une ancienne base sans migrations est traité comme une appartenance au groupe `administrator`. `user:promote` / `user:demote` et « Accorder le rôle d'administrateur » dans l'interface d'administration modifient les deux côtés ensemble.

## Vérification

```php
Gate::can('users.manage');
Gate::can('pages.edit', $page);
Gate::allows('logs.view');
Gate::userCan($userId, 'logs.view');
Gate::userCanAny($userId, ['users.view', 'users.manage']); // une seule capacité suffit pour passer
```

Les règles, dans l'ordre :

1. Tous les groupes de l'utilisateur sont réunis ; **si un groupe refuse explicitement la capacité, c'est un refus** ; sinon, on passe si un groupe quelconque la permet.
1. Aucun groupe ne mentionne cette capacité → refus par défaut.
1. Les capacités avec checker enregistré, après avoir passé la vérification des groupes, passent aussi par le checker (« cet enregistrement est-il à moi ? »).
1. Le hook de filtrage `gate.check` donne aux plugins un dernier vote.

Le résultat de la vérification est mis en cache par requête, pas dans la session : **changer de groupe ou de règle prend effet immédiatement dans la session en cours**, sans nouvelle connexion.

## Consultation et confidentialité

La consultation est aussi une permission ; lecture et écriture sont séparées :

| Capacité | Ce qu'elle permet de voir / faire |
| --- | --- |
| `users.view` | Liste des utilisateurs et données de base |
| `users.view.private` | E-mail, date de naissance, pays/région, genre, IP de connexion / d'activité, ainsi que méthodes de connexion, applications autorisées, enregistrements de récupération, liens familiaux |
| `users.manage` | Création de comptes, activation/désactivation, réinitialisation de mot de passe, interrupteurs d'envoi, politique de vérification en deux étapes |
| `users.groups` | Modification des groupes de l'utilisateur et du statut administrator |
| `permissions.manage` | Voir et modifier la grille des permissions et les groupes personnalisés |

La liste et le détail des utilisateurs exigent l'une des capacités `users.view`, `users.manage` ou `users.groups` ; sans `users.view.private`, le serveur retire directement les champs privés et la recherche par e-mail n'est plus disponible. Les journaux exigent toujours `logs.view` séparément, et les cartes journaux, utilisateurs en ligne, santé du site, Redis et statistiques de la page d'aperçu s'affichent aussi selon leurs capacités respectives.

## Middleware de routes

```php
Plugins::route('GET', '/example', [$c, 'index'], ['auth']);
Plugins::route('GET', '/example/edit', [$c, 'edit'], ['auth', 'can:pages.manage']);
Plugins::route('GET', '/example/old', [$c, 'old'], ['auth', 'admin']);
```

Les routes sans middleware sont publiques et accessibles anonymement. Un nom de middleware mal écrit provoque une erreur 500 et n'est pas autorisé par défaut. `can:pages.view|pages.manage` signifie qu'une seule des capacités suffit.

Les API de l'administration sont elles-mêmes réparties par capacité : la liste et le détail des utilisateurs exigent `users.view`, `users.manage` ou `users.groups`, la page des journaux `logs.view`, la page des paramètres `settings.manage`, la page des permissions `permissions.manage`…… Le shell `/admin` n'exige que `admin.access`. Le groupe `administrator` vaut `*`, l'administrateur voit donc la même chose qu'avant.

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
    'label' => 'Manage pages',
    'description' => 'Create and edit documentation pages',
]);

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
Gate::can('pages.edit', $page)
```

Cette colonne apparaît automatiquement dans la page « Permissions » de l'interface d'administration ; l'administrateur du site l'accorde au groupe de son choix, et ce groupe peut l'utiliser — **le plugin n'a pas besoin de modifier le cœur ni d'ajouter un interrupteur dans l'interface d'administration**.

Les plugins doivent toujours vérifier eux-mêmes la propriété de leurs propres ressources. `Gate` répond « peut-on toucher ce genre de chose », pas « cet enregistrement est-il à toi » — le second cas, soit par un checker, soit dans la requête par `WHERE user_id = :me` :

```php
public static function destroy(string $slug): void
{
    Csrf::verify();

    $userId = (int)Session::get('user_id');
    $row = Store::find($slug);

    if ($row === null || (int)$row['user_id'] !== $userId) {
        Response::error(404);
        return;
    }

    Store::delete($slug);
    Response::json(['success' => true]);
}
```

**Le modèle le plus courant d'outrepassement des autorisations** consiste à prendre l'id puis supprimer sans vérifier la propriété. L'essentiel du code ci-dessus est la ligne `$row['user_id'] !== $userId`.

Points d'entrée des extensions dans le système de permissions :

- Les pages d'administration indiquent une `ability` (dans le manifeste `adminPages.<slug>.ability` ou `Admin::page()['ability']`) ; menus, routes d'API et contrôleurs sont filtrés selon elle.
- Sur les pages spéciales, `access` peut valoir `can:bookmarks.manage` (ou `can:a|b`), sans écrire soi-même les contrôles de connexion et d'administrateur.
- Dans le code, utilisez `Gate::canAny()` / `Gate::userCanAny()` pour « n'importe quelle capacité » et `Permissions::canManageTarget()` / `canGrantGroup()` pour les limites d'opération.
- Le hook de filtre `gate.groups` ajoute ou retire des groupes à l'utilisateur avant l'évaluation (mappage SSO, annuaire externe) ; `permissions.changed` se déclenche après modification des règles, rôles, groupes personnalisés et appartenances des utilisateurs, pour vider le cache ou synchroniser avec des systèmes externes.
- Les groupes personnalisés et les règles peuvent être gérés via les API d'administration ou en appelant `Permissions::createGroup()` / `renameGroup()` / `deleteGroup()` / `setRule()` (passez l'id de l'opérateur actuel ; la validation est identique à celle de l'administration).

## Rôles prédéfinis

L'administrateur du site n'a pas besoin de cocher les capacités une par une. La section `roles` de `config/permissions.php` nomme les combinaisons courantes (p. ex. `moderator` = gérer les utilisateurs + examiner les récupérations + voir les journaux) ; dans la page « Permissions » de l'interface d'administration, on choisit groupe + rôle et on applique d'un clic.

Appliquer écrit les capacités du rôle une à une comme règles allow du groupe, **uniquement en ajout, jamais en retrait** — on peut ensuite encore modifier un élément précis. Cela passe par la même vérification que le tableau : les groupes implicites et le groupe superadmin ne s'appliquent pas, les capacités protégées exigent toujours sudo pour être accordées. Modifier la définition d'un rôle n'affecte que les applications suivantes, pas les groupes déjà appliqués.

## Groupes personnalisés

Dans la page « Permissions » de l'administration, on peut créer, renommer et supprimer des groupes personnalisés (stockés dans `permission_groups`) ; les groupes intégrés restent écrits dans la configuration. Seuls les groupes vides peuvent être supprimés ; les groupes intégrés et `superadmin` ne le peuvent pas ; les règles s'écrivent comme d'habitude dans `group_rules`.

## Limites de délégation

Un administrateur n'est pas administrateur de permissions par nature ; chaque action exige à la fois la capacité et la portée :

- Modifier la grille des permissions exige `permissions.manage`. On ne peut accorder que des capacités que l'on possède déjà (les jokers sont déployés vers les capacités actuellement enregistrées et vérifiés une par une), et on ne peut modifier les règles de capacités qui dépassent son propre groupe ; les capacités protégées ne reconnaissent toujours que `sudo.access`.
- Modifier les groupes exige `users.groups`. On ne peut ajouter que des groupes que l'on couvre, modifier des comptes aux capacités supérieures aux siennes (sauf le superadministrateur) ni son propre groupe, et le dernier root ne peut être retiré.
- Le compte cible d'une modification (réinitialisation de mot de passe, politique 2FA, désactivation, etc.) ne peut avoir plus de permissions que l'opérateur ; supprimer un administrateur exige toujours `users.delete.any`.

## Ce que voit l'utilisateur

Dans « Paramètres → Ce que je peux faire », l'utilisateur voit la liste des capacités obtenues selon ses groupes et sait ce que son compte peut faire sur ce site. Les capacités avec vérification de propriété sont marquées « uniquement votre propre contenu », sans déplier les détails ; les capacités protégées ne sont pas affichées.

## Ligne de commande

```bash
php bin/nomen group:list
php bin/nomen group:list alice
php bin/nomen group:assign alice support
php bin/nomen group:remove alice support
php bin/nomen perms:list
php bin/nomen group:assign alice administrator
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
- [ ] Les API qui affichent des champs privés exigent `users.view.private` séparément, et non « quiconque entre dans l'administration voit tout »
- [ ] Les opérations de délégation vérifient si l'opérateur possède cette capacité et si le compte cible a plus de permissions, pas seulement le menu ou le nom du rôle
- [ ] Les nouvelles fonctions des plugins enregistrent des capacités, au lieu de laisser l'administrateur du site les configurer
- [ ] Un accès non autorisé à une ressource privée renvoie 404, pas 403
