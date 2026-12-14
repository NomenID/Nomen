<h1>Récupération de compte</h1>

La dernière issue quand le mot de passe, l'e-mail et la vérification en deux étapes sont tous perdus. **C'est un processus de revue manuelle, pas une réinitialisation automatique** — c'est un choix délibéré : une réinitialisation automatique ouvrirait la porte à l'ingénierie sociale.

## Déroulement

```
用户填申诉  →  工单 pending  →  管理员审核
                                 ├─ 驳回 → rejected（用户看到统一回复，不透露原因）
                                 └─ 通过 → approved，发一次性恢复链接（7 天）
                                            ↓
                                     用户点链接 → 强制安全修复
                                            ↓
                                     completed（新密码 + 新二验）
```

## Côté utilisateur

Entrée : `/recovery`.

1. Renseigner les informations du compte (nom d'utilisateur, e-mail éventuel, date de naissance/sexe indiqués à l'inscription, etc.).
1. Laisser un moyen de contact.
1. Uploader des justificatifs (facultatif, 5 images au maximum, 1 Mo chacune).
1. Envoyer.

Après l'envoi, on arrive sur `/recovery/sent` ; **le même message s'affiche, que le ticket existe réellement ou non** — pour empêcher de sonder les comptes.

Interfaces concernées :

| Chemin | Rôle |
| --- | --- |
| `POST /recovery` | Envoyer une demande de recours |
| `POST /recovery/upload` | Uploader des justificatifs (stockage temporaire) |
| `GET /recovery/ticket` | Consulter l'état de son propre ticket |
| `GET /recovery/secure` | La page de remise en sécurité accessible via le lien à usage unique |
| `POST /recovery/secure/finish` | Envoyer le nouveau mot de passe / la nouvelle vérification en deux étapes et terminer le mode de récupération |

## Côté administrateur

La page « Récupération » du panneau d'administration liste les tickets et permet de voir :

- Les informations renseignées par l'utilisateur, ainsi que **le résultat de la comparaison avec la base de données** (correspondance date de naissance/sexe : `birth_date_match` / `gender_match`).
- Les justificatifs uploadés.
- Les facteurs encore utilisables de ce compte (mot de passe présent ? e-mail vérifié ? TOTP ?) — la base pour juger de la crédibilité.

Les actions de revue passent par quelque chose comme `POST /admin/recovery/{unid}/{approve,reject}` ; les tickets sont repérés par UNID et l'id auto-incrémenté n'est jamais exposé.

Après l'approbation, le système envoie un e-mail contenant un lien à usage unique ; le lien porte le hash du jeton et **est invalidé après un seul usage**.

## Mode de récupération

Une fois le lien ouvert, le compte passe en « mode de récupération » :

- Toutes les **pages GET** sauf celles nécessaires à la remise en sécurité sont redirigées en 302 vers `/recovery/secure`.
- POST / AJAX n'est pas bloqué (les actions de remise en sécurité sont elles-mêmes des POST).
- Liste autorisée : `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Détecter cet état dans un plugin :

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在强制修复，插件自己的接口要不要拒？
}
```

Une fois la remise en sécurité terminée, le statut passe à `completed` et le mode de récupération est levé.

## Données

`account_recovery_requests` :

| Champ | Description |
| --- | --- |
| `unid` | Identifiant externe utilisé par les URLs du panneau |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Le résultat de la comparaison entre ce que l'utilisateur a renseigné et la base de données |
| `recovery_token_hash` | Le hash du jeton du lien à usage unique |
| `recovery_token_expires_at` | 7 jours |
| `recovery_token_used_at` | Le moment où il a été utilisé |
| `admin_note` / `reviewed_by` / `reviewed_at` | Enregistrement de la revue |

Les fichiers de justificatifs atterrissent dans `public/assets/recovery/` ; **accessibles uniquement aux administrateurs**, ne les placez pas dans un répertoire public.

## Limitation de débit

| Élément | Défaut |
| --- | --- |
| Envois de recours par IP | 5 par heure |
| Uploads par IP | 40 par heure |
| Nettoyage des images temporaires | Supprimées si non envoyées sous 2 heures |
| Lien à usage unique | 7 jours |

Tout est dans `recovery_*` dans `config/app.php`.

## Pièges

- **Le répertoire des justificatifs doit être inscriptible mais pas exécutable** : `public/assets/recovery/` n'accepte pas `.php`.
- **Pas de détails du ticket dans l'e-mail** : les e-mails sont transférés. N'envoyez que le lien.
- **Les clients de messagerie préchargent le lien à usage unique** : certaines messageries d'entreprise préchargent les liens et consomment le jeton. Solution : faire aboutir le lien sur une page de confirmation d'abord, le jeton n'étant consommé qu'au clic sur le bouton.
- **La revue doit être faite à deux** : le risque d'ingénierie sociale avec un seul relecteur est élevé ; les petits sites peuvent s'en accommoder, mais il faut connaître cet arbitrage.
- **Les sessions anciennes ne sont pas nettoyées après la récupération** : l'utilisateur peut être encore connecté sur d'autres navigateurs ; nettoyez les autres sessions à la fin du processus de récupération.

## Liste de contrôle

- [ ] La page de recours s'envoie et les justificatifs se chargent
- [ ] Le ticket est visible dans le panneau et les résultats de comparaison sont corrects
- [ ] L'e-mail arrive après l'approbation et le lien ne fonctionne qu'une fois
- [ ] En mode de récupération, les pages ordinaires sont bien bloquées
- [ ] Le mode de récupération est levé une fois la remise en sécurité terminée
- [ ] Le répertoire des justificatifs n'est pas public
