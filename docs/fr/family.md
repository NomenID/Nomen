<h1>Familles et tutelle</h1>

Conçu pour les comptes de mineurs : un groupe familial, plusieurs tuteurs et les comptes sous tutelle. **Désactivé par défaut** ; pour l'utiliser, activez d'abord `guardians` dans `app.features` de `config/installed.php` (ou `FEATURE_GUARDIANS=1`).

## Ce qui s'ajoute une fois activé

| Capacité | Description |
| --- | --- |
| Détermination de l'âge de consentement | Détermine à l'inscription si l'on est mineur selon le pays (`config/consent-age.php`) |
| Consentement parental | Un compte de mineur a soit un e-mail vérifié, soit la confirmation d'un parent (`consent_at`) |
| E-mail du parent | L'adresse d'un parent peut recevoir les e-mails de confirmation à la place de l'enfant |
| Page famille | `/family`, pour gérer les membres, les invitations et la dissolution des relations |

Le tableau des âges est par pays ; les pays non listés utilisent `default` (16). Les valeurs relèvent de la politique produit ; la base juridique est documentée dans `config/consent-age-sources.php`.

## Données

```
family_groups    家庭组（有 unid）
family_members   成员：谁是谁的监护人、邀请状态、关系是否已解除
```

Un compte de mineur appartient à un groupe familial ; un tuteur peut être dans plusieurs groupes. **Dissoudre une relation n'est pas supprimer une ligne** : c'est marquer le moment, en laissant une trace d'audit.

## Pages et interfaces

| Chemin | Rôle |
| --- | --- |
| `/family` | Page famille : liste des membres, invitations en attente |
| `POST /family/invite-parent` | Inviter un parent |
| `POST /family/accept` | Accepter une invitation |
| `POST /family/guardian/add` | Ajouter un tuteur |
| `POST /family/child/create` | Créer un compte enfant |
| `POST /family/child/profile` | Le parent modifie le sexe / la date de naissance de l'enfant |
| `POST /family/claim`、`/claim/send` | Réclamer (lier le compte de l'enfant à la famille actuelle) |
| `POST /family/leave` | Quitter le groupe familial |
| `POST /family/release` | Dissoudre la relation de tutelle |
| `POST /family/child/reset`、`/reset/send` | Réinitialiser le mot de passe de l'enfant |
| `GET /family/child/status` | Statut du compte enfant |

## Lien avec le barrage de vérification

Le « barrage de vérification de l'e-mail » après connexion laisse passer deux cas :

1. `users.email_verified = 1` (son propre e-mail est vérifié) ;
1. `FamilyHelper::guardianConfirmed($userId)` est vrai (un parent a confirmé).

Un compte enfant peut donc n'avoir aucun e-mail et atteindre une utilisation normale par la voie parentale. **Cela signifie aussi que les comptes confirmés par un parent peuvent sauter la vérification de l'e-mail** — c'est volontaire ; sinon, les mineurs ne pourraient pas utiliser le service.

## Vérifier la tutelle dans les plugins

N'écrivez pas votre propre SQL :

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` contient aussi `childMembership()`, `guardianConfirmed()` et `createUnclaimedGroup()`.

## Pièges

- **L'interrupteur de fonction ne décide que de l'activation, pas du résultat** : une fois activé, l'âge de consentement est toujours calculé selon `consent-age.php` et n'est pas assoupli du seul fait d'avoir activé la fonction.
- **Le fait qu'un compte enfant n'ait pas d'e-mail est un état normal** : ne supposez pas dans les plugins que chaque compte a un e-mail.
- **L'e-mail du parent et le compte du parent ne sont pas la même chose** : un parent peut n'avoir aucun compte, seulement une adresse de réception.
- **La dissolution de la tutelle prend effet immédiatement** : après la dissolution, le compte enfant revient à l'état « doit vérifier son e-mail lui-même » et peut être redirigé vers la page d'activation.
- **Le tableau des âges de consentement demande de la maintenance** : mettez-le à jour quand la loi change et redémarrez après la modification (PHP relit les fichiers de configuration).

## Liste de contrôle

- [ ] `features.guardians` est activé
- [ ] `consent-age.php` contient les âges des pays cibles
- [ ] Les parents peuvent recevoir les e-mails d'invitation (SMTP fonctionne)
- [ ] Un parent peut confirmer le compte de l'enfant, qui fonctionne ensuite normalement
- [ ] Le comportement après dissolution de la tutelle est conforme aux attentes
