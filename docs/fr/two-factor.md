<h1>Vérification en deux étapes</h1>

Deux niveaux : la politique du site (panneau d'administration) et la politique de l'utilisateur (page des paramètres). **Les deux s'appliquent en même temps, et la plus stricte l'emporte**.

## Politique du site

Panneau d'administration → « Paramètres » → « Vérification en deux étapes à la connexion », stockée dans `security.login_2fa` dans `site_settings` :

| Valeur | Comportement |
| --- | --- |
| `off` (par défaut) | Aucune deuxième étape de vérification |
| `new_device` | Le deuxième facteur n'est demandé que lorsque l'appareil actuel n'est pas un appareil de confiance |
| `every_login` | Exigé à chaque connexion |

**À vérifier avant d'activer** : le site a un SMTP configuré, les utilisateurs ont déjà configuré TOTP ou ont lié des comptes tiers. Sinon, les utilisateurs peuvent ne disposer d'aucun deuxième facteur utilisable — dans ce cas le système les laisse passer (voir « Dégradation » ci-dessous), et l'activation ne sert à rien.

## Politique de l'utilisateur

La page des paramètres permet de choisir « Vérifier uniquement sur les nouveaux appareils » ou « Vérifier à chaque connexion » (`POST /settings/two-factor/policy`).

En choisissant « Vérifier à chaque connexion », le compte doit avoir au moins un deuxième facteur utilisable ; sinon**le backend refuse d'enregistrer** — pour ne pas vous enfermer dehors.

Lorsque la politique du site est `off`, la politique de l'utilisateur ne s'applique pas.

## Deuxième facteur

Dans le panneau d'administration, « Méthodes de connexion » → « Méthodes de vérification en deux étapes » permet de désactiver une catégorie sur tout le site ; tout est activé par défaut. Un facteur n'apparaît que si le compte le possède réellement. Les codes de récupération ne sont pas affectés par les interrupteurs et restent toujours le filet de sécurité.

Un type déjà utilisé comme premier facteur ne réapparaît pas (qui se connecte avec un mot de passe ne se verra pas redemander de mot de passe à la deuxième étape ; qui se connecte avec GitHub ne verra plus GitHub proposé à la deuxième étape).

| Facteur | Condition | Où il vit |
| --- | --- | --- |
| Code par e-mail | SMTP disponible + le compte a un e-mail vérifié | Aucun (les codes temporaires passent par la session) |
| Application d'authentification (TOTP) | Activée par l'utilisateur dans la page des paramètres | `user_totp_secrets` |
| Codes de récupération | Générés et il en reste des inutilisés | `user_recovery_codes` |
| Mot de passe | Disponible uniquement si le premier facteur n'est pas un mot de passe | `users.password_hash` |
| Compte tiers | Fournisseur activé + compte lié + pas désactivé dans le panneau d'administration | `user_identities` |

### Compte tiers comme deuxième facteur

Après avoir choisi cette option, l'utilisateur saute vers l'autorisation du fournisseur ; au retour, seules les identités**déjà liées au compte actuel** sont acceptées ; aucun compte n'est créé et rien n'est lié automatiquement. La solidité de sécurité propre au fournisseur décide de la solidité de cette étape.

### Dégradation : laisser passer quand aucun facteur utilisable n'existe

C'est**une conception délibérée**, pas un bug : si le site a `every_login` activé mais que l'utilisateur n'a ni TOTP, ni e-mail, ni codes de récupération, ni compte tiers lié, le bloquer de force reviendrait à l'enfermer dehors. Donc dans ce cas, on le laisse simplement passer.

Le coût : **activer la vérification en deux étapes au niveau du site ne signifie pas que tout le monde est protégé**. Pour une vraie protection, utilisez TOTP ou imposez la vérification par e-mail.

## Configuration de TOTP

Page des paramètres → « Vérification en deux étapes » → « Application d'authentification » :

1. Le serveur génère un secret et un lien `otpauth://` (`/2fa/totp/setup`).
1. La page affiche un code QR (dessiné dans le navigateur si le plugin `totp-qr` est installé) et le secret pour la saisie manuelle.
1. L'utilisateur saisit un code dynamique à 6 chiffres ; une fois que `/2fa/totp/verify` l'a validé et a mis `verified = 1`, TOTP est officiellement activé.
1. La désactivation (`/2fa/totp/disable`) exige aussi de confirmer votre identité.

Un seul enregistrement est conservé par compte. Le secret vit dans `user_totp_secrets` ;**supprimer cette ligne revient à désactiver la vérification en deux étapes**.

## Codes de récupération

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 à la fois, 12 chiffres chacun,**affichés une seule fois**.
- Générer un nouveau lot supprime l'ancien.
- Chaque code ne sert qu'une fois ; `used_at` est écrit après usage.
- La génération comme la suppression exigent la saisie du mot de passe ; en mode de récupération du compte, c'est ignoré (l'ancien mot de passe est précisément le problème).

Les codes de récupération ne sont**qu'un deuxième facteur pour la connexion**, pas une récupération du compte. Lorsqu'un compte est totalement inaccessible, utilisez [Récupération du compte](recovery.nomen).

## Sessions en attente de vérification

Quand le premier facteur passe mais qu'un deuxième facteur est requis, une session `2fa_pending` est écrite, valable `two_factor_pending_ttl` (600 secondes par défaut). Un délai dépassé ou un changement de navigateur impose de se reconnecter.

Cette session porte aussi un instantané du compte : cliquer sur « Impossible de vérifier » dans la page de vérification en deux étapes l'emporte dans la procédure d'appel, pour que l'utilisateur n'ait pas à ressaisir le nom d'utilisateur et l'e-mail.

## La chaîne complète à la connexion

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Pièges

- **Le site a `every_login` activé mais personne n'a configuré TOTP** : comme s'il était désactivé.
- **Une catégorie a été désactivée dans le panneau d'administration et le compte n'a aucun autre facteur utilisable** : la dégradation ci-dessus s'applique et il passe.
- **SMTP est en panne et la voie du code par e-mail est coupée** : il ne reste à l'utilisateur que TOTP, les codes de récupération ou un compte tiers lié.
- **Les codes de récupération sont affichés une seule fois** : s'il ne les a pas enregistrés, il ne peut que les régénérer, et régénérer exige une connexion — enfermé dehors.
- **`two_factor_pending_ttl` trop court** : un utilisateur un peu lent à saisir le code dépasse le délai, ce qui se manifeste par « le code était bon mais on vous renvoie à la page de connexion ».

## Liste de contrôle

- [ ] Avant d'activer la politique du site, confirmez que SMTP est disponible ou qu'un utilisateur a configuré TOTP
- [ ] Au moins un compte administrateur a configuré TOTP et enregistré ses codes de récupération
- [ ] La page `/2fa/verify` affiche correctement le code QR
- [ ] Enregistrez les codes de récupération juste après leur génération (affichés une seule fois)
- [ ] Désactiver la vérification en deux étapes exige de confirmer votre identité
