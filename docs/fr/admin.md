<h1>Panneau d&#39;administration</h1>

`/admin` est le point d'entrée du panneau d'administration. L'interface est une application Vue monopage et les données passent par `/api/admin/*`, mais **les pages de plugins sont toujours du HTML rendu côté serveur**, intégrées dans le panneau par le shell.

## Barre latérale

| Menu | Adresse | À quoi ça sert |
| --- | --- | --- |
| Vue d'ensemble | `/admin` | statistiques, version, activité récente, état des plugins |
| Autorisations | `/admin/permissions` | grille groupes × capacités, trois états : autoriser / refuser / par défaut |
| Page d'accueil | `/admin/homepage` | mode de la page d'accueil, titre, boutons, liens de pied de page |
| Utilisateurs | `/admin/users` | liste, recherche, activer/désactiver, changer les rôles, attribuer des groupes, voir les détails |
| Applications | `/admin/apps` | applications OAuth : créer, modifier, réinitialiser le secret, supprimer |
| Méthodes de connexion | `/admin/identities` | interrupteurs pour les cinq méthodes de connexion, méthode de connexion par défaut, méthodes de vérification en deux étapes, gestion des fournisseurs tiers |
| Points de montage | `/admin/mounts` | adresses publiques occupées par les plugins ; les chemins peuvent être modifiés |
| Demandes de récupération | `/admin/recovery` | examen des demandes de récupération |
| Journal d'activité | `/admin/logs` | enregistrements de connexions et d'actions, exportables en CSV |
| Réglages | `/admin/settings` | politique de vérification en deux étapes, backend de cache et vidage, interrupteur de l'API du site |
| Pages de plugins | `/admin/<slug>` | pages enregistrées par les plugins, regroupées dans des sections comme « Contenu » |

Les pages de plugins sont enregistrées via `adminPages` ou `Admin::page()` ; le texte du menu et le regroupement viennent du plugin.

Un élément de menu n'apparaît que si la capacité correspondante est détenue (par exemple, sans `users.manage`, il n'y a pas d'entrée « Utilisateurs »), mais le vrai garde-fou se trouve sur les endpoints : chaque `/api/admin/*` porte son propre middleware `can:<capacité>`. Voir [modèle de permissions](internals/permissions.nomen).

## Page des autorisations

Grille de groupes et de capacités. Les lignes sont les groupes, les colonnes les capacités (celles du noyau plus celles enregistrées par les plugins, qui apparaissent automatiquement).

- Une cellule parcourt trois états : par défaut → autoriser → refuser → par défaut. **Refuser prime toujours sur autoriser**, même quand plusieurs groupes s'appliquent à la fois.
- « Par défaut » vient de `config/permissions.php` ; les règles définies par clic sont écrites dans la table `group_rules` — une cellule avec un point est une règle remplacée par une règle de la base.
- Les groupes implicites (`*` / `user`) sont uniquement affichés ; on ne peut ni les attribuer ni changer leurs règles.
- Enregistrer avec le groupe `administrator` réglé sur tout-refuser réussit aussi — c'est la prérogative du propriétaire du site, et ensuite on ne peut le sauver qu'avec `php bin/nomen group:assign <compte> administrator`.

## Page Utilisateurs

- La liste s'affiche par UNID — **les ids auto-incrémentés n'apparaissent jamais dans l'interface**.
- La recherche couvre le nom d'utilisateur / l'e-mail / l'UNID.
- « Nouvel utilisateur » crée le compte directement : nom d'utilisateur, e-mail, nom affiché, mot de passe (généré automatiquement si laissé vide) ; pays / région, date de naissance et sexe sont facultatifs. Les comptes créés par un administrateur sont considérés comme déjà activés et n'ont pas besoin d'un e-mail de vérification.
- Quand l'e-mail est laissé vide, `nom-d'utilisateur@0user.nomenid.org` est utilisé comme adresse de remplacement (le champ email d'OAuth ne peut pas être vide), et cette adresse est automatiquement traitée comme « ne jamais envoyer de courrier ».
- À la création, vous pouvez cocher « Considérer cet e-mail comme vérifié, mais ne jamais lui envoyer de courrier ». Cela définit `users.email_send_disabled = 1`, **et aucun courrier du site n'est jamais délivré à cette adresse** (`Email::sendDetailed()` l'intercepte partout) — pratique pour les adresses de test inexistantes. Le drapeau s'efface automatiquement quand l'utilisateur le remplace par un e-mail réel et le vérifie ; un administrateur peut aussi l'activer ou la désactiver manuellement sur la page de détails.
- Actions de ligne : désactiver / activer, faire administrateur / retirer administrateur. Ces deux actions déclenchent les hooks `admin.user.status_changed` et `admin.user.role_changed`.
- Page de détails : profil, liste d'e-mails, appareils, statut de la vérification en deux étapes, liaisons tierces, **groupes de permissions** (la sauvegarde par cases à cocher déclenche `admin.user.groups_changed`), activité récente.
- La page de détails peut **réinitialiser le mot de passe** : saisissez-en un nouveau ou laissez vide pour le générer automatiquement, et cochez éventuellement « envoyer le nouveau mot de passe à son e-mail ». Si l'e-mail est marqué jamais-envoyer, ou si le compte n'a pas d'adresse utilisable, il n'est pas envoyé et l'interface explique la raison. La réinitialisation révoque tous les jetons OAuth du compte et les autres sessions.
- Le menu déroulant de **vérification en deux étapes** de la page de détails peut choisir « Ne jamais activer » (`users.two_factor_disabled = 1`). Cela prime sur la politique du site — adapté aux comptes dont l'e-mail est un placeholder et qui ne peuvent pas recevoir de codes ; la prise en charge est levée quand l'utilisateur change la politique dans ses propres réglages.
- **Supprimer le compte** n'apparaît que sur la page de détails et seulement pour les comptes normaux créés dans les 7 derniers jours (impossible de se supprimer soi-même, impossible de supprimer d'autres administrateurs). Avant la suppression, le nom d'utilisateur, l'e-mail, le pays, la date de naissance et le sexe sont écrits dans le journal d'activité (`admin.user_delete`) ; puis les tables d'exécution sans clés étrangères sont vidées via le flux de suppression de compte, et le hook `user.deleted` se déclenche comme d'habitude.
- Les noms de colonnes de l'export CSV sont « ID / ID de l'opérateur / ID cible » et les valeurs sont toutes des UNID.

## Page Applications

Créer une application nécessite : le nom, les URLs de rappel (une par ligne), les scopes, et si le PKCE est imposé.

- `client_secret` n'est **affiché qu'une seule fois** ; ensuite il ne peut qu'être réinitialisé.
- Réinitialiser le secret invalide l'ancien immédiatement.
- Supprimer une application **ne révoque pas les jetons déjà émis** (ils expirent naturellement).

## Journal d'activité

Il enregistre les connexions, les changements de mot de passe, les actions d'administration et les changements de vérification en deux étapes. Il peut être filtré par action, catégorie et période.

**N'y écrivez pas de valeurs sensibles** : mots de passe, jetons et secrets sont tous interdits — le journal est exporté et sauvegardé. `ActivityLog` contient une liste noire de champs, et les plugins qui écrivent des entrées de journal doivent aussi les éviter.

## Page Réglages

| Section | Ce qui peut être modifié |
| --- | --- |
| Vérification en deux étapes à la connexion | `off` / `new_device` / `every_login` |
| Cache | `auto` / `redis` / `file` / `db`, plus « vider le cache » (seulement le préfixe de ce site) |
| API du site | interrupteur principal |
| Page d'accueil | mode, titre, sous-titre, boutons, liens |
| Méthodes de connexion | interrupteurs des cinq méthodes, méthode de connexion par défaut, méthodes de vérification en deux étapes |

Les changements prennent effet immédiatement (stockés dans `site_settings` ; la requête suivante lit la base).

## Demandes de récupération

La page d'examen affiche les informations soumises par l'utilisateur, les pièces justificatives, le résultat de la comparaison avec la base, et les facteurs actuellement disponibles du compte. À l'approbation, un lien à usage unique est émis.

Détails dans [récupération de compte](recovery.nomen).

## Angles morts

- **Pas d'ids auto-incrémentés dans le panneau** : utilisez les UNID pour le dépannage, ne faites pas correspondre les ids dans la base.
- **Style des pages de plugins** : utilisez les classes `a-*`, n'inventez pas les vôtres (elles se battraient avec le thème du panneau).
- **Pas d'adaptation mobile dans le panneau** : à peine utilisable sur téléphone ; les opérations sérieuses se font sur ordinateur.
- **Langues du panneau** : l'interface est en chinois fixe (`tIn('zh-hans', ...)`). C'est un choix délibéré, pas une traduction manquante.
- **Cache du panneau** : `/api/admin/*` n'est pas mis en cache ; chaque requête renvoie des données en direct.

## Liste de contrôle

- [ ] Au moins deux comptes administrateur (si l'un est verrouillé, il en reste un autre)
- [ ] Les demandes de récupération ont un flux d'examen clair (qui examine, à quelle vitesse)
- [ ] Le journal d'activité a une politique de conservation (ne pas croître indéfiniment)
- [ ] Les pages de plugins s'affichent correctement dans le panneau
