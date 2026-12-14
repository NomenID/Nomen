# config/app.php

> Cette page est générée par `code-scripts/docgen.php` ; après une modification du code, il suffit de la régénérer — toute modification manuelle sera écrasée.
>
> Source : `config/app.php`

Configuration principale du framework : numéro de version, paramètres de sécurité, durée de vie des sessions, seuils de limitation de débit, interrupteurs des fonctions optionnelles, connexions à la base de données et à Redis. La plupart des clés peuvent être surchargées par `.env` ou par `config/installed.php` générée par l'installeur ; la « valeur par défaut » du tableau est la valeur de repli utilisée quand ni l'un ni l'autre n'est défini.

59 éléments au total.

## Basics

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `name` | — | ← brand.name | Provient de `name` dans `config/brand.php` |
| `version` | — | 1.17.3 | Numéro de version ; le seul endroit de tout le dépôt. À modifier ici lors d'une sortie de version ; le script d'empaquetage en tire le nom du paquet |
| `base_url` | — | ← brand.base_url | Provient de `base_url` dans `config/brand.php` |

## Security

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | ATTENTION : le pepper fait partie de chaque hash de mot de passe. Une fois en production, il ne doit plus jamais changer ; le changer rendrait chaque mot de passe existant invérifiable, sans possibilité de retour en arrière. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Actuellement inutilisée ; conservée pour un usage futur. |
| `csrf_enabled` | — | true | Si le jeton CSRF est vérifié. En temps normal, ne le désactivez pas ; s'il est désactivé, aucun formulaire n'a de protection entre sites |

## Session

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Durée de vie du cookie pour les visiteurs non connectés : 2 heures |
| `session_name` | — | ← brand.session_name | Provient de `session_name` dans `config/brand.php` |
| `login_ttl` | — | 2592000 | Durée de vie par défaut après la connexion : se reconnecter après 30 jours d'inactivité ; chaque visite la prolonge. |
| `login_max_ttl` | — | 7776000 | Plafond dur à partir du moment de la connexion : 90 jours, puis une nouvelle connexion est requise. |
| `login_captcha_threshold` | — | 5 | Protection de connexion : tentatives de connexion par IP par minute au-delà desquelles un captcha est exigé |
| `login_ip_hard_limit` | — | 20 | Limite dure des tentatives de connexion par IP par minute ; au-delà, rejet |
| `two_factor_pending_ttl` | — | 600 | Durée de vie d'une session de second facteur en attente (secondes) |
| `login_failed_method_ttl` | — | 900 | Combien de temps la page de connexion se souvient que « cette méthode a déjà été essayée » (secondes) ; ensuite l'info disparaît pour que le retour le lendemain ne soit pas déroutant. |
| `support_email` | — | ← brand.support_email | Adresse de contact publique affichée aux utilisateurs ; ne mettez pas ici une boîte mail d'administration personnelle. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Destinataire des notifications d'administration « nouveau ticket » : la boîte mail de l'administrateur lui-même, séparée de support_email. Les notifications sont regroupées selon admin_notify_window ci-dessous ; pas un mail par ticket. |
| `recovery_ctx_ttl` | — | 7200 | Durée de vie du contexte de compte pour la récupération de compte sur la page d'appel (secondes) |
| `recovery_submit_limit` | — | 5 | Soumissions d'appel par IP |
| `recovery_submit_window` | — | 3600 | Fenêtre pour la limite ci-dessus (secondes) |
| `recovery_token_ttl` | — | 604800 | Durée de vie du lien de connexion de récupération (secondes) |
| `recovery_attach_max_bytes` | — | 1048576 | Limite de preuve par image (1 Mo ; les fichiers plus grands sont rejetés) |
| `recovery_attach_max_count` | — | 5 | Nombre maximum d'images par appel |
| `recovery_attach_tmp_ttl` | — | 7200 | Combien de temps les images préparées non soumises sont conservées (secondes) |
| `recovery_upload_limit` | — | 40 | Envois par IP par heure |
| `recovery_upload_window` | — | 3600 | Fenêtre de statistiques du plafond d'envois ci-dessus (secondes) |
| `admin_notify_window` | — | 86400 | Fenêtre de limitation des notifications d'administration « nouveau ticket » (secondes). Une fenêtre est partagée à l'échelle du site : le premier ticket d'une fenêtre envoie immédiatement un mail récapitulatif ; les tickets suivants de la même fenêtre sont conservés sans mail et inclus dans la fenêtre suivante. 86400 = au plus un mail par jour (le défaut demandé) ; réduisez-la pour des notifications plus rapides. |

## OAuth

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Durée de vie du code d'autorisation : 10 minutes |
| `access_token_ttl` | — | 3600 | Durée de vie du jeton d'accès : 1 heure |
| `refresh_token_ttl` | — | 15552000 | Durée de vie du jeton d'actualisation : 180 jours |
| `token_hash_algorithm` | — | sha512 | Algorithme de hachage des jetons (maintient vérifiables les anciennes lignes SHA-256) |

## features

Fonctions optionnelles : toutes désactivées par défaut, afin que les sites n'activent que ce dont ils ont besoin. guardians — surveillance familiale et des mineurs (consentement parental, e-mail du parent, page familiale) ; country — demander le pays / la région à l'inscription (avec pré-remplissage par IP). L'étape « Extensions » de l'installeur peut les activer ; ensuite modifiez la section features dans config/installed.php ou utilisez les variables d'environnement.

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `features.guardians` | — | désactivé (activez via FEATURE_* ou `installed.php`) | Surveillance familiale et des mineurs : consentement parental, e-mail du parent, page familiale |
| `features.country` | — | désactivé (activez via FEATURE_* ou `installed.php`) | Renseigner le pays / la région à l'inscription (avec pré-remplissage par IP) |
| `features.botkeys` | — | désactivé (activez via FEATURE_* ou `installed.php`) | — |

## Autres

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Langue de repli quand l'utilisateur n'est pas connecté et que la langue du navigateur ne correspond à rien ; l'étape « Site » de l'installeur la définit. |
| `language_allow_switch` | — | true | Quand il est désactivé, le site utilise toujours la langue par défaut : le sélecteur de langue, ?lang= et la préférence par compte cessent de fonctionner. |

## Database

Le pilote est mysql / mariadb / sqlite ; SQLite utilise path, relatif à la racine du projet ; les autres champs sont ignorés.

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite` ; en écrivant `sqlite`, seul `path` est pris en compte |
| `db.host` | `DB_HOST` | 127.0.0.1 | Nom d'hôte MySQL ou IP |
| `db.port` | `DB_PORT` | 3306 | Port MySQL |
| `db.name` | `DB_NAME` | nomen | Nom de la base de données |
| `db.user` | `DB_USER` | nomen | Compte de la base de données. Chaque base avec son propre compte dédié ; n'utilisez pas root |
| `db.pass` | `DB_PASS` | '' | Mot de passe de la base de données |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Chemin du fichier SQLite ; les chemins relatifs se calculent depuis la racine du projet |

## Redis

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Nom d'hôte Redis ou IP |
| `redis.port` | `REDIS_PORT` | 6379 | Port Redis |
| `redis.db` | `REDIS_DB` | 0 | Numéro de base Redis ; décalez-le quand l'instance est partagée avec d'autres programmes |
| `redis.password` | `REDIS_PASSWORD` | '' | Mot de passe Redis ; laissez vide s'il n'y a pas de mot de passe |

## Cache

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Limite du répertoire de cache de fichiers ; les entrées les plus anciennes sont évacuées en premier. 0 = illimité. |

## OAuth scopes

Scopes OAuth disponibles

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `scopes.openid` | — | Profil de base | Ne donne que `sub`, l'identifiant d'identité |
| `scopes.profile` | — | nom d'utilisateur, nom affiché, avatar | Nom affiché et avatar |
| `scopes.email` | — | E-mail vérifié | E-mail vérifié |
| `scopes.gender` | — | Sexe | — |
| `scopes.birthdate` | — | Date de naissance | — |
| `scopes.bot.keys` | — | Créer et gérer les clés de bot pour vous | — |

## scope_risks

Niveaux de risque de la page d'autorisation (low / medium / high). Ce qui n'est pas écrit utilise les valeurs par défaut du cœur (voir OAuthClients) : identité faible, contact et profil moyen, ce qui peut agir au nom de l'utilisateur élevé. Les scopes ajoutés par les plugins sont high par défaut.

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Autres

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | Le RP ID de WebAuthn ; doit correspondre au site dans la barre d'adresse du navigateur |
| `webauthn_rp_name` | — | ← brand.name | Nom du site affiché dans la fenêtre WebAuthn |
