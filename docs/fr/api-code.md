<h1>Connexion par code d&#39;API</h1>

La connexion par code d'API est un plugin inclus (`plugins/api-code/`), **non activé par défaut**. Il enregistre une nouvelle méthode de connexion : l'utilisateur associe un identifiant (numéro de téléphone, adresse e-mail ou tout ce que votre API peut atteindre) ; à la connexion, le site envoie le code de vérification via le point de terminaison HTTP que vous configurez. Saisissez le code et vous êtes connecté. Les passerelles SMS, les services d'envoi d'e-mails par API et les webhooks auto-hébergés fonctionnent tous.

## Activation

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Si le plugin est installé mais qu'aucun point de terminaison d'envoi n'est configuré, cette méthode **n'apparaît pas** sur la page de connexion ; elle n'occupe qu'une page `/api-code`. La configuration se trouve dans `config/plugins/api-code.json` :

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Clé | Description |
| --- | --- |
| `url` | **Obligatoire**. La méthode n'apparaît sur la page de connexion que si ce champ n'est pas vide ; le vider la désactive |
| `method` | `POST` (par défaut) ou `GET`. En mode GET, placez vous-même `{{identifier}}` / `{{code}}` dans l'URL ; les valeurs sont encodées dans l'URL |
| `headers` | envoyés tels quels ; écrivez la clé secrète ici, ne la commitiez pas dans le dépôt |
| `body` | modèle du corps POST ; `{{identifier}}` et `{{code}}` sont remplacés tels quels ; le Content-Type est déclaré par vous dans headers |
| `timeout` | secondes, 1–15, défaut 5 |
| `label` | nom affiché sur la page de connexion ; par défaut « Code de vérification API » du dictionnaire |
| `base_path` | adresse de la page du plugin, par défaut `/api-code` ; modifiable aussi dans « Montages » de l'administration |

Une réponse 2xx de l'interface compte comme un envoi réussi ; le plugin n'analyse pas le corps de réponse de la passerelle. **Les API de fournisseurs cloud avec signature de requête** (SMS signés HMAC d'Alibaba Cloud ou Tencent Cloud, ce genre de chose) ne conviennent pas à ce modèle générique — placez devant elles votre propre service de relais.

## Association

Après connexion, l'utilisateur visite `/api-code` : ajouter un identifiant → recevoir le code et confirmer → association réussie. L'association elle-même nécessite aussi de passer un code de vérification, donc seuls les identifiants réellement joignables sont associés. Chaque compte peut en associer au maximum 5 ; le premier devient automatiquement l'identifiant principal ; l'identifiant principal peut être changé, et une fois supprimé, le plus ancien restant prend le relais automatiquement.

Un identifiant est unique globalement et pointe vers un seul compte : à la connexion, il n'y a aucune ambiguïté de « choix de compte ».

## Connexion

La page de connexion affiche l'option « Code de vérification API » (ou le nom que vous avez configuré). Ensuite : saisir l'identifiant → recevoir le code → saisir le code → connecté. Le flux est identique à la connexion par code e-mail : la vérification en deux étapes s'applique le cas échéant, et les comptes non activés arrivent toujours sur la page d'activation.

## Comportement de sécurité

- Les codes ne sont stockés qu'en hash, valables 10 minutes et invalidés après 5 erreurs ; un renvoi remplace l'ancien code.
- Limite d'envoi : un par identifiant toutes les 60 secondes, 10 par IP par heure (dépend de Redis ; si Redis est indisponible, la requête passe, conformément à la politique du noyau).
- La page de connexion ne distingue pas l'existence ou non de l'identifiant ; un identifiant non associé reçoit le même message « envoyé », ce qui évite l'énumération des comptes.
- Un envoi échoué n'écrit que dans le journal ; l'état de la passerelle n'est jamais exposé dans l'interface.

## License

Apache-2.0 ; voir [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) dans le dépôt du plugin.
