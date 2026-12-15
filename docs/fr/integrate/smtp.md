<h1>E-mail (SMTP)</h1>

Le site fonctionne sans SMTP configuré, mais il n'envoie alors aucun courriel : l'activation à l'inscription, la récupération de mot de passe et les e-mails de notification sont tous ignorés silencieusement, sans erreur affichée sur la page. **Ainsi, si vous ne recevez pas d'e-mail après l'inscription, la première chose à vérifier est la configuration SMTP.**

## Configuration

`config/email.php` (ou les variables `SMTP_*` de `.env`, ou la section `smtp` que l'installateur écrit dans `config/installed.php`) :

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Priorité : `.env` → `installed.php` → les littéraux ici présents. Un `host` vide = aucun envoi.

Combinaisons courantes :

| Port | encryption | Description |
| --- | --- | --- |
| 587 | `tls` | Port de soumission standard, d'abord en clair puis STARTTLS. **Recommandé** |
| 465 | `ssl` | TLS dès le départ ; courant chez les anciens prestataires |
| 25 | vide | Livraison entre serveurs ; beaucoup de fournisseurs cloud bloquent le 25 sortant |

`from_email` doit correspondre au domaine de `host`, sinon le destinataire le rejettera. `from_name` est le nom affiché ; laissez-le vide pour utiliser le nom du site.

## Les trois enregistrements DNS du domaine expéditeur

Configurer SMTP ne veut dire que « pouvoir envoyer » ; l'arrivée en boîte de réception dépend de ces trois éléments :

| Enregistrement | Rôle |
| --- | --- |
| SPF | Déclare quels serveurs peuvent envoyer du courrier en votre nom. `v=spf1 include:... ~all` |
| DKIM | Signe les e-mails pour prouver qu'ils n'ont pas été modifiés. Le prestataire fournit un enregistrement TXT ; il suffit de l'ajouter |
| DMARC | Indique au destinataire quoi faire si SPF/DKIM échouent. `v=DMARC1; p=none; rua=mailto:...` |

Commencez par `p=none`, observez pendant un moment et collectez les rapports, puis resserrez vers `quarantine` / `reject`. **Si vous sautez SPF et envoyez quand même, Gmail mettra quasiment directement vos e-mails dans les spams.**

## Politique e-mail

`config/email-policy.php` bloque les adresses manifestement inventées :

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Les domaines réservés et les suffixes réservés proviennent des RFC 2606 / 6761 / 7686 ; ils ne peuvent jamais recevoir de courrier sur le DNS.
- `blocked_domains` sert à l'administrateur du site à ajouter les domaines qu'il n'aime pas.
- Toutes les adresses bloquées reçoivent **le même message** (`EmailPolicy::REJECT_MESSAGE`) ; la raison n'est pas distinguée par domaine — la détailler reviendrait à dire à l'expéditeur « il ne manque plus qu'un domaine ».

## Limitation des e-mails de notification

L'alerte « nouveau ticket » pour l'administrateur est regroupée selon `admin_notify_window` : un e-mail est envoyé à l'arrivée du premier ticket dans la fenêtre, les autres sont simplement stockés et partent ensemble à la fenêtre suivante. Par défaut 86400 secondes (au maximum un par jour).

Les interrupteurs de catégorie de notifications côté utilisateur se trouvent dans `user_notification_settings` ; aucune entrée signifie comportement par défaut (envoi).

## Tests

Le plus rapide est de passer par « mot de passe oublié » :

1. Saisissez une adresse qui **peut réellement recevoir du courrier**.
1. Vérifiez si la page annonce un succès (qu'il soit envoyé ou non, la page annonce toujours un succès — pour empêcher de sonder l'existence de l'adresse).
1. Allez chercher le courrier ; s'il n'arrive pas, consultez le journal des erreurs.

Le journal contient le résultat de la connexion SMTP et les codes d'erreur. Courants :

| Erreur | Cause |
| --- | --- |
| `Connection refused` | host / port erronés, ou trafic sortant bloqué |
| `Authentication failed` | Nom d'utilisateur ou mot de passe incorrect, ou il faut un « code d'autorisation » au lieu du mot de passe de connexion |
| `Sender address rejected` | Le domaine de `from_email` n'est pas autorisé pour ce compte SMTP |
| `Certificate verify failed` | Connexion en `ssl` à un service qui ne le prend pas en charge, ou heure du serveur incorrecte |

Vérification rapide en ligne de commande (sans passer par Nomen) :

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## À ne pas faire

- **Ne mettez pas l'adresse de l'utilisateur dans `from_email`.** Elle sera traitée comme une usurpation et ira directement dans les spams.
- **Ne renvoyez pas sans cesse le même e-mail.** Les e-mails d'activation sont limités (`email_verify_last_sent_at`) ; contourner ne fait qu'attirer une limitation de débit.
- **Ne mettez pas d'informations privées autres que le jeton dans le corps de l'e-mail.** Les e-mails sont transférés et archivés.
- **Ne committez pas le mot de passe SMTP dans le dépôt.** `config/email.php` est distribué avec le paquet ; le mot de passe va dans `.env` ou `installed.php`.

## Liste de contrôle

- [ ] `host` non vide
- [ ] Le port et encryption correspondent (587+tls / 465+ssl)
- [ ] Le domaine de `from_email` correspond au compte SMTP
- [ ] SPF / DKIM / DMARC sont tous configurés
- [ ] Réception réussie une fois avec une vraie boîte aux lettres
- [ ] Aucun échec d'authentification dans le journal des erreurs
