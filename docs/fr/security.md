<h1>Politique de sécurité</h1>

Cette page traite des réglages par défaut liés à la sécurité à ne pas modifier. Les aspects de déploiement (nginx, permissions, sauvegardes) sont abordés dans [proxy inverse](integrate/reverse-proxy.nomen) et [sauvegarde et restauration](integrate/backup-restore.nomen).

## Hachage des mots de passe

L'algorithme et les paramètres se trouvent dans `config/passwords.php`, par défaut `auto` : si l'hôte dispose d'Argon2id et que `memory_limit` suffit (PHP exige 64 MiB par défaut), Argon2id est utilisé, sinon bcrypt automatiquement.

- Les hôtes à faible mémoire n'ont pas besoin de passer directement à bcrypt : abaisser Argon2id aux paramètres minimaux de l'OWASP (`'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`) est plus avantageux. Nota : cela ne touche que les nouveaux hachages ; la vérification des hachages Argon2id existants continue d'allouer la mémoire selon leur propre `memory_cost`.
- Un PHP compilé sans Argon2 du tout retombe sur bcrypt, avec dans les journaux `[SECURITY] 密码哈希配置已降级` ; la santé du site le marque `recommended`.
- Le pepper du chemin bcrypt passe par un pré-hachage HMAC-SHA-384, sans heurter la troncature à 72 octets de bcrypt.
- Changer d'algorithme ou de paramètres** n'empêchera pas les utilisateurs existants de se connecter** : la vérification suit l'algorithme propre au hachage stocké en base.
- Les anciens hachages sont réécrits automatiquement à la connexion réussie (`upgrade => 'on_login'`) ; les hachages historiques sans pepper suivent aussi ce chemin. Passer à `off` revient à attendre que l'utilisateur change lui-même son mot de passe.
- **N'appelez pas `password_hash` directement dans les contrôleurs** ; passez systématiquement par `Nomen\Src\Password`, sinon des cas passeront entre les mailles lors d'un changement d'algorithme.

## pepper

Le pepper est ajouté au texte en clair (Argon2id) ou sert de clé HMAC (bcrypt) ; il n'est pas stocké en base.

- Il est dans `APP_PEPPER` du `.env` (ou `pepper` dans `installed.php`).
- **Ne jamais le modifier une fois qu'il y a des utilisateurs** : tout changement rendrait tous les mots de passe invalides, sans retour possible.
- S'il n'est pas configuré, le démarrage écrit dans les journaux `[SECURITY] APP_PEPPER 未配置`.

## CSRF

Tous les formulaires POST portent un jeton, émis par `Csrf::field()` et vérifié par `Csrf::verify()`.

- Les gestionnaires POST des plugins doivent appeler `Csrf::verify()` eux-mêmes ; la couche de routage ne le fait pas.
- Les modules d'écriture de l'API du site doivent aussi vérifier eux-mêmes (le cœur ne gère que les droits de lecture).
- Quand un formulaire du back-office utilise `data-admin-ajax`, le jeton est géré par la couche externe, mais** le formulaire doit quand même contenir `Csrf::field()`**.

## Protection de la connexion

| Configuration | Défaut | Rôle |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Le captcha n'est demandé que si les tentatives de connexion d'une IP dépassent ce seuil par minute |
| `login_ip_hard_limit` | 20 | Plafond strict par IP et par minute ; au-delà, refus direct |
| `login_failed_method_ttl` | 900 | Durée de conservation de l'avertissement « cette méthode vient de ne pas aboutir » |
| `two_factor_pending_ttl` | 600 | Durée de validité des sessions en attente de double vérification |

La limitation se calcule par **IP**. S'il y a un CDN devant, il doit transmettre la vraie IP, sinon tout un bureau partage un même seau de limitation.

## Limitation des points de terminaison

| Point de terminaison | Limite |
| --- | --- |
| `POST /oauth/token` | 30 / minute / IP |
| `GET /api/userinfo` | 60 / minute / IP |
| `GET /api/token-info` | 30 / minute / IP |
| `GET /api/version` | 60 / minute / IP |
| `GET /auth/<slug>/redirect` | 120 / minute / IP |

Au-delà, réponse 429 avec `Retry-After`.

## Sessions

| Élément | Valeur |
| --- | --- |
| Visiteur non connecté | `session_lifetime` (2 heures) |
| Validité glissante après connexion | `login_ttl` (30 jours, prolongée à chaque visite) |
| Plafond strict après connexion | `login_max_ttl` (90 jours à compter de la connexion) |
| Appareil public | cookie de session du navigateur, expire à la fermeture du navigateur |

Le `gc_maxlifetime` de PHP est relevé à 90 jours (PHP ne permet qu'un réglage global), donc les données serveur des sessions anonymes restent aussi 90 jours.

## Jetons

- Les jetons access / refresh **sont stockés uniquement hachés** ; le texte en clair n'est renvoyé qu'une fois, à l'émission.
- Code d'autorisation 10 minutes, access 1 heure, refresh 180 jours.
- Un refresh utilisé une fois invalide immédiatement l'ancien (rotation).
- `sub` est généré par application ; aucune confusion d'identité n'est possible entre applications.

## En-têtes de réponse

Définis globalement dans `public/index.php` :

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS est ajouté de façon uniforme par nginx ; le code ne le répète pas. **Ne serrez pas la CSP au point d'interdire les scripts inline** — la mise en page contient des scripts inline anti-scintillement, sinon l'écran reste blanc.

## Envois

- Avatar 135×135, 2 Mo maximum, dans `public/assets/avatars/`.
- Les justificatifs dans `public/assets/recovery/`, 1 Mo chacun, 5 au maximum.
- Les ressources statiques des plugins ne sont servies que pour les types en liste blanche (css/js/images/polices/json) ; les chemins ne doivent pas sortir de `assets/`.
- **Les répertoires d'envoi ne doivent pas exécuter de PHP** : les `.php` sous `public/assets/*` doivent être refusés en exécution par nginx.

## Interrupteur de débogage

`APP_DEBUG` du `.env` : activé, les pages 500 incluent le type d'exception, la ligne du fichier et la trace d'appel.

**Toujours désactivé en production.** Contrôle avant livraison :

```bash
grep -i '^APP_DEBUG' .env
```

## Plugins et skins

Les plugins s'exécutent en PHP avec tous les droits ; les modèles de skins sont aussi `require`s directement. **Installer une extension tierce revient à lui donner les droits sur le code du site** ; n'installez que ce dont vous avez confiance. Les invariants du cœur (mots de passe, double protection, examen de la restauration) **ne sont pas exposés en hooks modifiables**.

## Politique de mot de passe

Pas de règles de complexité imposées (longueur, types de caractères) — ces règles ont un réel bénéfice faible et poussent à `Password1!`. Ce qui agit vraiment :

- Argon2id (bcrypt si l'hôte ne le supporte pas) + pepper ;
- limitation de connexion + captcha ;
- double vérification facultative ;
- le processus de récupération de compte exige un examen humain.

Pour ajouter vos règles, ajoutez la validation dans `handleRegister` ; le hachage passe uniformément par `Nomen\Src\Password`, sans appeler `password_hash` directement dans les contrôleurs.

## Liste de vérification

- [ ] `APP_PEPPER` aléatoire, sauvegardé, jamais modifié
- [ ] `APP_DEBUG` désactivé en production
- [ ] le CDN transmet la vraie IP (sinon la limitation ne sert à rien)
- [ ] les répertoires d'envoi n'exécutent pas de PHP
- [ ] tous les plugins / skins installés sont dignes de confiance
- [ ] double vérification activée selon les besoins et SMTP disponible
- [ ] les fichiers de sauvegarde ne sont pas dans la racine web
