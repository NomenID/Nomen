<h1>E-mail et notifications</h1>

L'e-mail a deux usages : **les questions de compte** (activation, récupération, code de vérification en deux étapes) et **les copies par e-mail des notifications du site**. Si SMTP n'est pas configuré, les deux sont ignorés silencieusement — la fonction n'est pas cassée, l'utilisateur ne reçoit simplement rien.

La configuration de SMTP et de SPF/DKIM est expliquée dans [E-mail (SMTP)](integrate/smtp.nomen). Cette page traite du mécanisme interne des e-mails et des notifications du site.

## Modèles d'e-mail

| E-mail | Déclencheur | Modèle |
| --- | --- | --- |
| Activation | Après l'inscription | Intégré, le bouton pointe vers `/activate` |
| Confirmation du changement d'e-mail | L'utilisateur ajoute ou modifie un e-mail | Intégré |
| Réinitialisation du mot de passe | À la demande de l'utilisateur | Intégré |
| Code de vérification en deux étapes | La connexion exige un deuxième facteur et l'e-mail est choisi | Intégré (texte court) |
| Demande de récupération approuvée | Approbation d'un administrateur | Intégré, le bouton pointe vers un lien à usage unique |
| Alerte d'une nouvelle demande à l'administrateur | Une nouvelle demande arrive | Intégré, résumé par fenêtre |
| E-mail de notification | Après l'enregistrement de la notification du site | Selon le contenu de la notification |

Tous les e-mails passent par `EmailTemplate` : en-tête unifié (nom du site, logo), style des boutons et pied de page (marque + e-mail d'assistance). **Le nom du site, le logo et l'adresse proviennent tous de la configuration de la marque** ; ne les codez pas en dur dans le modèle.

Le préfixe de l'objet est `EmailTemplate::subjectPrefix()` et le contenu a la forme `[nom du site] objet`.

## Ce que l'utilisateur peut contrôler

| Réglage | Où il est stocké |
| --- | --- |
| Interrupteurs des catégories de notifications | `user_notification_settings` |
| Adresse e-mail | `user_emails` (l'e-mail principal détermine l'adresse de réception) |

Aucun enregistrement signifie comportement par défaut (envoi). L'utilisateur modifie cela dans `/settings/notifications`.

## Catégories de notifications

Les notifications du site sont de trois catégories (`NotificationHelper::CATEGORY_LABELS`) :

| Type | Description |
| --- | --- |
| Notifications système importantes | Liées à la sécurité, **non affectées par les interrupteurs de l'utilisateur** |
| Notifications système générales | Annonces du site |
| Interactions système | Quelqu'un vous mentionne, quelque chose à vous a été traité, ce genre de choses |

Les notifications importantes ne peuvent pas être désactivées : les désactiver ferait manquer à l'utilisateur des messages comme « votre mot de passe a été modifié ».

## Limitation de l'envoi

| Scénario | Limitation |
| --- | --- |
| Renvoyer l'e-mail d'activation | `email_verify_last_sent_at`, une seule fois pour la même adresse sur une courte période |
| Alerte d'une nouvelle demande à l'administrateur | `admin_notify_window` (86400 secondes par défaut = au plus un par jour) |

Règle des alertes de demandes : à l'arrivée de la **première** demande dans la fenêtre, un résumé est envoyé immédiatement ; les demandes suivantes de la fenêtre sont seulement enregistrées sans envoi, et à l'ouverture de la fenêtre suivante, elles sont toutes envoyées ensemble.

## Adresses rejetées

`config/email-policy.php` bloque les domaines réservés et les TLD réservés (comme `example.com`, `.test`, `.invalid`). Tous les messages bloqués reçoivent **le même texte**, sans distinguer de raisons selon le domaine.

Pour ajouter des domaines dont vous ne voulez pas recevoir d'e-mails :

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Dépannage des e-mails non envoyés

1. `smtp.host` dans `.env` / `installed.php` est-il vide ?
1. Cherchez `SMTP` ou `mail` dans le journal des erreurs et consultez le résultat de la connexion et les codes d'erreur.
1. Testez une fois séparément en ligne de commande avec `swaks` (la commande figure dans [SMTP](integrate/smtp.nomen)).
1. Le message tombe-t-il dans les indésirables ? Vérifiez SPF / DKIM / DMARC.

**La page affiche toujours « Envoyé »**, que l'envoi ait réellement eu lieu ou non — cela empêche de détecter l'existence d'une adresse e-mail via la réussite ou l'échec de l'envoi. On ne peut donc juger que par les journaux.

## Modifier les modèles d'e-mail

Les modèles principaux se trouvent dans `src/EmailTemplate.php` (structure) et dans les corps d'e-mail des contrôleurs. Modifiez les textes via les clés `t()`, ne changez pas les chaînes directement : les e-mails doivent aussi suivre la langue.

```php
$subject = t('Your password was changed');
```

## Pièges

- **`from_email` ne correspond pas au compte SMTP** : le destinataire le refuse.
- **Liens relatifs dans les e-mails** : l'utilisateur ouvrira `http://localhost/...`. Construisez toujours les adresses absolues avec `base_url`.
- **Pièces jointes volumineuses** : ne mettez pas les justificatifs dans l'e-mail, envoyez seulement un lien.
- **Informations sensibles dans les e-mails de notification** : l'e-mail peut être transféré ; écrivez dans le corps seulement « ce qui s'est passé », pas les détails.

## Liste de vérification

- [ ] SMTP configuré et un e-mail reçu sur une adresse réelle
- [ ] Le préfixe de l'objet affiche le nom du site, pas une valeur par défaut
- [ ] Les liens des e-mails sont des adresses absolues et s'ouvrent
- [ ] Les notifications importantes n'ont pas été désactivées par les interrupteurs de l'utilisateur
- [ ] Les domaines rejetés ont été ajoutés selon les besoins
- [ ] Aucun échec d'authentification SMTP dans le journal des erreurs
