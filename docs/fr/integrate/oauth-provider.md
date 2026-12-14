<h1>Connecter des fournisseurs d&#39;identité externes</h1>

Outre les GitHub / Google / Microsoft / CaelLabID intégrés, vous pouvez connecter n'importe quel fournisseur OAuth2 standard. La configuration se modifie dans l'administration, dans « Méthodes de connexion », sans toucher au code.

## Créer dans l'administration

Administration → « Méthodes de connexion » → Nouveau fournisseur. Champs :

| Champ | Description |
| --- | --- |
| slug | Utilisé dans l'adresse, `/auth/<slug>/redirect` |
| Nom | Texte du bouton ; écrire la phrase anglaise d'origine (elle passe par `t()`) |
| Type | Actuellement uniquement `oauth2` |
| URL d'autorisation | Là où le navigateur est redirigé |
| URL du jeton | Là où le jeton est échangé |
| URL des informations utilisateur | Là où le profil est récupéré |
| URL de la liste des e-mails | Facultatif ; pour récupérer plusieurs adresses |
| scopes | Séparés par des espaces, p. ex. `read:user user:email` |
| Mappage des champs | Quelle clé de leur JSON est l'ID unique / l'e-mail / le nom d'affichage / l'avatar |
| Méthode d'authentification du jeton | `post` (par défaut) ou `basic` |

**L'URL de rappel a un format fixe interne au site** ; elle s'affiche en direct sur la page d'administration, avec un bouton de copie :

```
https://votre-site/auth/<slug>/callback
```

Renseignez-la dans l'administration de l'autre application. Elle doit correspondre **octet pour octet**, y compris http/https et la barre oblique finale.

## Préréglages

Les adresses et mappages de champs des quatre fournisseurs sont préréglés dans `config/identity-providers.php` et sont repris lors de la création dans l'administration. Modifier ce fichier n'affecte que les valeurs initiales **au moment de la création** ; ce qui a déjà été créé dans l'administration fait foi selon la base de données.

| Préréglage | Points clés du mappage |
| --- | --- |
| GitHub | `subject_field: id` ; l'e-mail doit être recherché séparément via `emails_url` |
| Google | Fournit `email_verified` |
| Microsoft | Utilise `sub` comme ID, pas `id` |
| CaelLabID | `avatar` est un chemin relatif interne au site ; il faut ajouter un préfixe |

## Ce que signifie réellement le mappage des champs

Le JSON renvoyé ressemble à ceci (exemple) :

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

Le mappage se remplit ainsi :

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` est l'**ID unique** ; il doit rester stable. Utiliser l'e-mail comme ID est une erreur — les adresses changent.
- Laisser `email_verified_field` vide signifie **faire confiance à l'e-mail renvoyé**. S'ils fournissent un marqueur de vérification (p. ex. `email_verified: true`), renseignez-le — sinon, un e-mail non vérifié peut aussi être fusionné automatiquement dans un compte existant, ce qui ouvre une porte à l'usurpation d'identité.
- Si le champ est un **chemin en pointillés**, il est lu de manière imbriquée (comme `user.email`) ; voir les indications sur la page d'administration.

## Seuls les e-mails vérifiés sont fusionnés

Lorsque l'e-mail du fournisseur est **vérifié** et correspond à l'e-mail vérifié d'un compte du site, il est fusionné dans ce compte ; sinon, un nouveau compte est créé.

Cette règle décide si un e-mail peut servir d'identité entre les sites :

- Vérifié → même personne, fusionner.
- Non vérifié → peut appartenir à quelqu'un d'autre ; créer un compte séparé, ne pas fusionner.

## Déliaison et conflits

Dans « Paramètres », l'utilisateur peut délier une identité tierce. Après la déliaison, le compte existe toujours ; il ne permet juste plus de se connecter par cette entrée.

Un compte peut être lié à plusieurs fournisseurs. Si deux identités pointent vers le même e-mail mais que l'une n'a jamais été vérifiée, chacune reçoit son propre compte — c'est le comportement prévu.

## Pièges des fournisseurs personnalisés

- **PKCE** : si le fournisseur exige PKCE (`S256`), cochez-le lors de la création dans l'administration ; Nomen génère et vérifie lui-même le verifier.
- **Méthode d'authentification du jeton** : GitHub utilise `post` ; certains services n'acceptent que `Authorization: Basic`. En cas d'erreur, on obtient `invalid_client`.
- **Séparateur de scopes** : la grande majorité utilise des espaces. Quelques services exigent des virgules ; ceux-là nécessitent une implémentation personnalisée.
- **L'URL des informations utilisateur exige un jeton** : Nomen envoie automatiquement `Authorization: Bearer <token>`.
- **La réponse n'est pas du JSON** : certains services renvoient un format de formulaire ou exigent un en-tête `Accept` précis ; il faut écrire un adaptateur dédié.

## Dépannage

Si le flux de connexion se bloque, regardez d'abord sur quel domaine le navigateur s'arrête :

| S'arrête sur | Explication |
| --- | --- |
| leur domaine | Côté fournisseur : compte non connecté, application non autorisée, URL de rappel non enregistrée |
| `/auth/<slug>/callback` du site, mais 500 | Mappage des champs ou échange de jeton erroné ; consulter le journal d'erreurs |
| De retour sur `/login` du site, connexion échouée | `state` ne correspond pas dans le rappel, ou la logique de création de l'utilisateur a refusé (e-mail bloqué par une règle) |

Le journal contient le code de statut et le corps d'erreur renvoyés par l'autre partie ; il **ne contient jamais de jetons**.

## Liste de contrôle

- [ ] L'URL de rappel a été renseignée octet pour octet dans l'administration du fournisseur
- [ ] `subject_field` utilise un champ stable
- [ ] `email_verified_field` renseigné (si le fournisseur le fournit)
- [ ] Les scopes demandent l'e-mail (sinon vous ne l'obtenez pas)
- [ ] Le fournisseur est activé dans l'administration
- [ ] Connexion effectuée une fois avec un nouveau compte via ce fournisseur ; la création du compte et la connexion fonctionnent
