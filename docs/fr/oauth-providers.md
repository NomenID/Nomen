<h1>Connexion via un tiers</h1>

Les utilisateurs peuvent se connecter avec GitHub, Google, Microsoft, CaelLabID ou tout fournisseur compatible avec OAuth2 / OIDC.

Les fournisseurs sont stockés dans la base de données `identity_providers` ; `config/identity-providers.php` n'est qu'un « préréglage à la création ».

## En créer un nouveau

Administration → « Méthodes de connexion » → Ajouter :

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

La signification des champs est expliquée dans [Intégration d'un fournisseur d'identité externe](integrate/oauth-provider.nomen).

**L'URL de rappel (callback) est fixe** : `https://你的站点/auth/<slug>/callback` — elle s'affiche en temps réel dans le formulaire d'administration avec un bouton de copie. Elle doit correspondre octet par octet lorsqu'elle est renseignée dans le panneau du fournisseur.

## Détails du protocole

- Flux du code d'autorisation, `state` contre les attaques CSRF, **PKCE S256** (activé si le fournisseur le supporte).
- Limite de débit par IP du demandeur : `/auth/<slug>/redirect` 120 fois par minute.
- `type` prend la valeur `oauth2` ou `oidc` ; `oidc` récupère les points de terminaison via le document de découverte (si le fournisseur en a un).
- `token_auth` prend la valeur `post` ou `basic` et détermine où placer les identifiants lors de l'échange du jeton.

## Règles de liaison des comptes

| Situation | Comportement |
| --- | --- |
| Le fournisseur renvoie un e-mail **vérifié** et un compte avec le même e-mail existe déjà sur le site | Lier automatiquement à ce compte |
| E-mail non vérifié / aucun e-mail fourni | Créer un nouveau compte (les conflits de nom d'utilisateur reçoivent automatiquement un suffixe) |
| Le même compte externe se connecte à nouveau | Utiliser la liaison existante |

**Laisser `email_verified_field` vide signifie faire confiance à l'e-mail renvoyé par le fournisseur**. C'est un compromis de sécurité : si le champ est vide, un e-mail non vérifié peut aussi être fusionné dans un compte existant, ce qui pourrait permettre l'usurpation d'identité. Si le fournisseur fournit un indicateur de vérification, il faut absolument le renseigner.

## Préréglages

| Identifiant | Type | scope par défaut | Remarques |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | L'e-mail dans les informations utilisateur peut être vide ; dans ce cas `/user/emails` est consulté en plus |
| `google` | oidc | `openid profile email` | Vérifie `email_verified` |
| `microsoft` | oidc | `openid profile email` | Utilise `sub` comme identifiant, pas `id` |
| `caellabid` | oidc | `openid profile` | `avatar` est un chemin relatif au site ; le scope e-mail n'est pas activé par défaut |

## Relation avec l'interrupteur général des méthodes de connexion

- « Connexion via un tiers » sur la page « Méthodes de connexion » de l'administration est l'**interrupteur général** ; lorsqu'il est désactivé, toutes les routes `/auth/*` renvoient 404.
- « Activer » pour un fournisseur individuel ne contrôle que l'affichage du bouton et la possibilité de lancer l'autorisation.
- Lorsque l'interrupteur général est désactivé, le contrôle de disponibilité ne considère pas la connexion via un tiers comme une méthode disponible.

## Résolution des problèmes

| Symptôme | Cause |
| --- | --- |
| 400 `invalid_client` | client\_id / secret incorrects, ou `token_auth` mal renseigné |
| La page de rappel renvoie 500 | Mappage des champs incorrect ou échange du jeton échoué ; consultez les journaux |
| Non fusionné dans le compte existant après connexion | L'e-mail du fournisseur n'est pas vérifié |
| Le bouton ne s'affiche pas | Le fournisseur n'est pas activé, ou l'interrupteur général est coupé |
| Redirection systématique vers la page de connexion | `state` ne correspond pas (cookies effacés ? domaine croisé ?) |

## Liste de contrôle

- [ ] URL de rappel renseignée octet par octet dans le panneau du fournisseur
- [ ] `subject_field` est un champ stable
- [ ] `email_verified_field` renseigné (si le fournisseur le fournit)
- [ ] E-mail demandé dans le scope
- [ ] Une connexion complète effectuée avec un nouveau compte
