<h1>Comptes et connexion</h1>

De l'inscription à la suppression, un compte passe par toutes les entrées et structures de données décrites ici. Tout ce que l'exploitation doit savoir se trouve dans cette page.

## Processus d'inscription

```
填表 → 存 pending_registrations → 发激活邮件 → 点链接 → 建 users 行 → 自动登录
```

- Le formulaire passe d'abord par la politique d'e-mail (`config/email-policy.php`) ; les domaines et TLD réservés sont rejetés directement.
- Le consentement d'âge est évalué selon `config/consent-age.php` ; les comptes sous le seuil ont besoin d'un responsable.
- Un compte reste dans `pending_registrations` au maximum jusqu'à l'expiration définie pour `pending_registrations` ; passé ce délai, il est supprimé automatiquement.
- **Le lien d'activation contient un jeton à usage unique** ; le compte n'est créé qu'après vérification.

La page d'activation est `/activate` ; le renvoi se fait via `POST /activate/send`.

## Méthodes de connexion

Cinq méthodes principales ; la page « Méthodes de connexion » du back-office permet de les activer ou désactiver une par une. Elles sont stockées dans `site_settings` sous `login.method_*` :

| Méthode | Entrée | Dépendance |
| --- | --- | --- |
| Mot de passe | `POST /login` | Aucune |
| Code par e-mail | `POST /login/send-code` → `/login/code` | SMTP + e-mail vérifié |
| Clé temporaire | `GET /fast-pass`, `POST /login/temp-key` | L'utilisateur la génère d'abord sur sa page de réglages |
| Biométrie | `/biometric/auth/options` → `verify` | Navigateur compatible WebAuthn et identifiant enregistré par l'utilisateur |
| Tiers | `/auth/<slug>/redirect` | Un fournisseur a été créé dans le back-office |

Les plugins peuvent aussi enregistrer de nouvelles méthodes de connexion (hook `login.methods`, par exemple la connexion par code envoyé via l'API d'api-code). Les méthodes de plugins apparaissent sous « Plus d'options de connexion » sur la page de connexion et peuvent, comme les méthodes principales, être définies par défaut ; si l'entrée d'un plugin n'est pas configurée, elle n'est pas enregistrée — aucun bouton inerte ne reste affiché.

**Méthode de connexion par défaut** : elle peut être définie dans la page « Méthodes de connexion » du back-office (`login.default` dans `site_settings`) ; la page de connexion la recommande en priorité. Si la valeur devient invalide (méthode désactivée, fournisseur désactivé, plugin désactivé), le repli automatique suit l'ordre « méthodes principales actives → méthodes de plugins ».

**Garder au moins une méthode utilisable** : si plus aucune méthode utilisable ne reste, la sauvegarde renvoie une erreur 422. Une connexion par tiers ne compte comme « utilisable » que s'il existe au moins un fournisseur activé.

Les méthodes désactivées ne sont pas affichées sur la page ; l'interface les refuse directement, sans détour.

## Sessions

| Scénario | Durée de validité |
| --- | --- |
| Visiteur non connecté | 2 heures (`session_lifetime`) |
| Connexion normale | 30 jours glissants, renouvelée à chaque visite (`login_ttl`) |
| Depuis la connexion | 90 jours au maximum (`login_max_ttl`) |
| « Ceci est un appareil public » coché | Cookie de session du navigateur ; expire à la fermeture du navigateur |

**Il n'existe pas d'option « Se souvenir de moi »** (depuis 1.4.1). Par défaut, la session est de longue durée ; elle n'est réduite que sur les appareils publics — ainsi toutes les méthodes de connexion se comportent de la même façon.

`last_login_at` n'est écrit qu'aux points d'entrée où la connexion réussit (`AuthController::touchLogin()`) ; « Jamais connecté » affiché dans le back-office signifie qu'il n'a jamais été écrit.

## Pages de réglages

`/settings` redirige vers `/settings/profile` ; il y a en tout quatre sous-pages, accessibles après connexion :

| Sous-page | Contenu |
| --- | --- |
| `/settings/profile` | Profil, avatar, informations du compte, famille |
| `/settings/security` | E-mail, mot de passe, réinitialisation par code, double authentification, TOTP, codes de récupération, biométrie |
| `/settings/access` | Liaisons de connexion tierces, appareils actifs, clés temporaires, tous les appareils |
| `/settings/prefs` | Langue, apparence, notifications |

Les anciens liens `/settings#sec-xxx` sont mappés vers l'ancre de la sous-page correspondante ; après une liaison OAuth, on atterrit sur `/settings/access#sec-identities`.

Les interfaces sont les mêmes qu'avant, regroupées par fonction :

| Fonction | Adresse |
| --- | --- |
| Profil (nom affiché, bio) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Mot de passe | `POST /settings/password` (un code peut être envoyé à la place de l'ancien mot de passe) |
| Gestion des e-mails | `/settings/emails/{add,primary,remove,resend,verify}` |
| Appareils | `POST /settings/devices/revoke`, `revoke-all` |
| Biométrie | `/settings/biometrics`, `/delete` |
| Clés temporaires | `/settings/temp-keys`, `/generate`, `/delete` |
| Double authentification | `/settings/two-factor/policy`, `/2fa/*` |
| Interrupteur de notifications | `POST /settings/notifications` |
| Langue | `POST /settings/locale` |
| Skin | `POST /settings/skin` |
| Liaison tierce | `POST /settings/identities/unlink` |

## Plusieurs e-mails

Un compte peut avoir plusieurs adresses e-mail, dont une principale :

- L'adresse principale détermine l'adresse par défaut pour la connexion et les notifications.
- `users.email` est un **ancien champ** ; les vraies données se trouvent dans `user_emails`.
- Changer l'adresse principale nécessite de vérifier la nouvelle adresse ; la bascule n'a lieu qu'après vérification.
- Changer d'e-mail se fait en deux étapes : `pending_email` stocke la nouvelle adresse ; après vérification, elle est écrite dans `user_emails`.

**Pour savoir s'il existe un e-mail vérifié, il faut regarder des deux côtés** : `users.email_verified` ne concerne que l'adresse principale ; un compte d'enfant peut n'en avoir aucun.

## Appareils

Les appareils utilisés pour se connecter sont enregistrés dans `user_devices` : `device_id`, nom, IP, UA, première/dernière apparition et confiance accordée.

- L'utilisateur peut révoquer un appareil ou tous les appareils depuis la page de réglages.
- Un `trusted_at` non vide signifie que l'appareil a été marqué comme fiable — lorsque la stratégie de double authentification est `new_device`, un appareil de confiance ne demande pas de second facteur.

## Suppression du compte

`POST /activate/delete-account` : supprime le compte et les sessions. **Les données associées sont traitées table par table** :

- E-mails, appareils, double authentification, codes de récupération, clés temporaires : supprimés ensemble.
- Journal d'activité et notifications : conservés (besoin d'audit), mais plus rattachés à une personne précise.
- Liaisons tierces : supprimées.
- Tables propres aux plugins : le plugin s'en charge (le noyau ne le sait pas).

Pour une suppression « complète », il faut aussi nettoyer les références `user_id` dans les tables des plugins.

## Diagnostic

| Symptôme | Cause |
| --- | --- |
| Redirection immédiate vers `/activate` après connexion | Aucune adresse e-mail vérifiée |
| Mot de passe correct mais connexion refusée | Le pepper a changé (base de données et `installed.php` ne correspondent pas) |
| Code non reçu | SMTP non configuré, ou e-mail bloqué par la politique |
| Même navigateur présent plusieurs fois dans la liste des appareils | `device_id` est stocké dans un cookie ; cookies effacés, c'est un nouvel appareil |
| « Jamais connecté » dans le back-office | Le compte n'a jamais passé `touchLogin()` (la connexion directe après l'inscription et le chemin du lien d'activation écrivent aussi le champ) |

## Liste de contrôle

- [ ] Au moins une méthode de connexion est activée
- [ ] SMTP fonctionnel (codes par e-mail et activation en dépendent)
- [ ] Les comptes sans e-mail vérifié sont renvoyés vers la page d'activation (pas directement utilisables)
- [ ] Les sessions sur appareils publics ne restent pas longtemps
- [ ] La suppression efface la double authentification et les codes de récupération
