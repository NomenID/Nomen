<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Une galaxie libre de comptes.

Nomen est un logiciel libre qui fournit le système de comptes de vos sites : inscription, connexion et autorisation, il s'occupe de tout. Déployez une instance et plusieurs de vos sites peuvent partager les mêmes comptes — les utilisateurs ne gardent qu'une seule identité et n'ont pas à se réinscrire sur chaque site.

Les données des comptes sont stockées sur votre propre serveur et ne transitent jamais par un tiers. Le code est publié sous GPL-3.0-only : vous pouvez le déployer, le modifier et le redistribuer vous-même.

La pile technique est PHP + MySQL / MariaDB / SQLite.

## Instances officielles

- [nomenid.org](https://nomenid.org/) : le site officiel, avec la documentation intégrée (`/w`), les téléchargements et les informations de version
- [id.caellab.com](https://id.caellab.com/)

Les deux instances utilisent le même noyau.

## Comment ça marche

Nomen ne s'occupe que des comptes et des identités ; chaque site connecté gère ses propres activités. Quand un utilisateur se connecte sur le site A, il est redirigé vers Nomen pour terminer l'authentification et revient sur le site A avec le résultat ; sur le site B, l'identité déjà connectée fonctionne directement.

Les sites se connectent à Nomen via OAuth 2.0. Un client OIDC standard peut aussi s'intégrer directement en lisant le document de découverte (`/.well-known/openid-configuration`).

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Que chaque site utilise Nomen ou non, et qu'il partage ou non des comptes avec d'autres sites, c'est l'administrateur de ce site qui en décide.

## Démarrage rapide

1. Téléchargez la version correspondante depuis [le paquet de distribution](https://dl.caellab.com/file/nomen/) et décompressez-la dans le répertoire du site
1. Pointez la racine Web vers `public/`
1. Visitez le site et suivez l'assistant d'installation

Vous pouvez aussi installer depuis la ligne de commande : `php bin/nomen install`.

Une fois l'installation et chaque mise à niveau terminées, le nom d'hôte du site, le numéro de version et le type d'événement (installation / mise à niveau) sont signalés une fois à nomenid.org ; les sites installés sur une machine locale ou sur un réseau privé n'envoient rien. Si vous préférez ne pas signaler, mettez `enabled` à `false` dans `config/report.php` — avant l'installation ou avant la mise à niveau, l'un ou l'autre convient.

Nginx nécessite une règle de réécriture ; l'environnement du serveur, les tâches planifiées et les mises à niveau sont décrits ci-dessous dans [Déploiement](#déploiement), et le reste des détails se trouve dans [INSTALL.nomen](INSTALL.nomen).

## Fonctionnalités

**Comptes**

- Un nom d'utilisateur peut être associé à 5 adresses e-mail au maximum, dont une définie comme principale
- Six méthodes de connexion : mot de passe, code de vérification par e-mail, clé temporaire, Passkey (WebAuthn), connexion via un tiers et connexion par code QR
- La connexion via un tiers prend en charge GitHub, Google, Microsoft et CaelLabID, et peut se brancher sur n'importe quel fournisseur OAuth 2.0 standard
- Une session de connexion reste active 30 jours par défaut, prolongée à chaque utilisation, jusqu'à 90 jours au maximum. Quand « Ceci est un appareil public » est coché, elle ne vaut que pour la session du navigateur
- Consultez les appareils actifs et mettez fin à une session individuellement
- Avatar, langue et préférences de skin, gestion des e-mails, changement de mot de passe et suppression du compte

**Sécurité**

- Connexion sans mot de passe avec Passkey ; la vérification en deux étapes peut utiliser TOTP, un code de vérification par e-mail, le mot de passe du compte ou une connexion tierce activée, et les codes de récupération restent toujours disponibles
- Les méthodes de connexion et de vérification en deux étapes peuvent être activées ou désactivées une par une dans le panneau d'administration ; vous pouvez aussi définir une méthode de connexion par défaut pour le site, et les plugins peuvent enregistrer de nouvelles méthodes
- En cas de perte des identifiants, un processus de demande de récupération s'applique : l'utilisateur soumet une demande, un administrateur la révise, et un lien de récupération à usage unique est envoyé une fois approuvée
- CAPTCHA arithmétique, limitation de débit sur la connexion et les API, et en-têtes de réponse de sécurité comme CSP

**Identité et API pour les tiers**

- Flux du code d'autorisation OAuth 2.0, avec PKCE limité à S256
- OpenID Connect : `/oidc/jwks.json`, avec un nonce dans l'id\_token
- `/api/userinfo` renvoie `sub`, le nom d'utilisateur, le nom d'affichage, l'avatar et l'e-mail selon le scope accordé
- Les développeurs peuvent créer leurs propres applications sur la plateforme ouverte et configurer les URL de rappel et les scopes
- API du site en lecture seule : `/nomen-api`
- Clés Bot (optionnel) : délivrez des clés restreintes aux scripts, aux CI et aux sites connectés, autorisées par plateforme et par scope, avec liste blanche de sites et date d'expiration en option, révocables à tout moment

**Famille et protection des mineurs (optionnel)**

- Un mécanisme de consentement parental, qui nécessite l'adresse e-mail d'un parent
- Les parents peuvent réinitialiser le mot de passe de l'enfant et verrouiller temporairement le compte, mais ne voient pas les autres données personnelles de l'enfant
- Les règles d'âge de consentement s'appliquent selon le pays ou la région choisi à l'inscription

**Documentation et recherche**

- Pages de documentation intégrées : le texte peut être écrit en Markdown ou en NomenCode, avec table des matières, arborescence de pages dans la barre latérale et navigation précédent/suivant ; chaque modification garde une capture, avec comparaison ligne par ligne. Les documents peuvent être importés et un sitemap est généré automatiquement
- La recherche intégrée interroge la base de données par défaut et peut être remplacée par Meilisearch, OpenSearch ou Elasticsearch
- Notifications intégrées

**Administration et exploitation**

- Panneau d'administration monopage en Vue : pages utilisateurs, applications, endpoints, tickets de récupération, permissions, journaux, terminal, réglages du site et plugins
- Les permissions du panneau sont attribuées par groupe : configurez les capacités d'un groupe sur la page « Permissions » et cochez les groupes dans les détails de l'utilisateur ; menus et API prennent effet ensemble
- Installer des mises à jour, exécuter les tâches planifiées, vider les journaux, supprimer n'importe quel compte et ouvrir le terminal ne sont pas couverts par le caractère générique `*` — il faut les cocher individuellement pour un groupe ; le groupe `superadmin` les possède tous, et l'administrateur créé à l'installation en fait partie
- Un administrateur disposant de la permission terminal tape `sudo` sur la page « Terminal » du panneau pour entrer dans Nomen Sudo Mode : ouvrez le lien de vérification, avec Passkey, TOTP, un code de vérification par e-mail ou un mot de passe. Sur le serveur, `php bin/nomen sudo` entre dans le même ensemble de commandes
- Le panneau peut créer des comptes, réinitialiser des mots de passe et désactiver la vérification en deux étapes d'un compte ; les comptes que vous avez créés vous-même depuis moins de 3 jours peuvent être supprimés, et tout le reste se supprime dans Nomen Sudo Mode
- Le journal d'activité est divisé en quatre niveaux de gravité, filtrables par niveau, type, acteur et cible, avec comparaison avant/après des champs et export CSV
- Contrôle de santé du site : PHP et extensions, base de données, permissions des répertoires, cron, e-mail, cache, mises à jour, disque, etc. ; les plugins peuvent ajouter leurs propres contrôles
- Les cartes d'activité / nouvelles de la page de vue d'ensemble peuvent être réordonnées et enregistrées par administrateur
- Les tâches planifiées n'ont besoin que d'une seule entrée cron. Sans cron, l'utilisation n'est pas affectée — les tâches planifiées ne s'exécutent simplement pas à l'heure
- Mises à jour automatiques dans le panneau : activées par défaut, elles n'installent que les versions de correctif ; la base de données et les fichiers sont sauvegardés avant une mise à jour, un retour en arrière automatique s'opère en cas d'échec, et les paquets officiels sont vérifiés par signature
- Le cache prend en charge Redis, les fichiers et la base de données, avec repli automatique quand Redis est injoignable
- Le titre, les boutons et les modèles de la page d'accueil sont modifiables dans le panneau, et n'importe quelle page du site peut être désignée comme page d'accueil

**Interface et extensions**

- 25 langues d'interface ; la langue par défaut et la possibilité pour les utilisateurs de changer sont décidées par le propriétaire du site
- Les skins sont remplaçables — deux sont fournis avec le paquet et vous pouvez écrire les vôtres ; les utilisateurs choisissent lequel utiliser dans leurs réglages
- Les fonctionnalités s'étendent via des plugins
- Le nom du site, l'icône, le copyright, le pied de page et les liens juridiques sont tous configurables

Certaines fonctionnalités sont désactivées par défaut ; vous pouvez les sélectionner à l'installation, ou modifier `config/installed.php` après coup.

---

## Déploiement

### Environnement

| Composant | Exigence |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Base de données | MySQL 8+, MariaDB 10.6+ ou SQLite 3.35+ — au choix |
| Composer | Nécessaire uniquement pour un déploiement depuis les sources ; le paquet de distribution inclut déjà `vendor/` |
| Redis | Optionnel, pour la limitation de débit, le cache et la déconnexion des sessions sur plusieurs appareils |
| Node.js | 20.19+ ou 22.12+, nécessaire uniquement pour travailler sur le frontend |

### Nginx

Une règle de réécriture est nécessaire :

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Sans cette règle, en général seule la page d'accueil s'ouvre. Si le serveur ne permet pas la réécriture, vous pouvez désactiver les « URL courtes » dans l'assistant d'installation et utiliser à la place des adresses de la forme `index.php?page=…`.

La préparation de la base de données, les permissions des répertoires, l'e-mail, GeoIP et le dépannage sont traités dans [INSTALL.nomen](INSTALL.nomen).

### Tâches planifiées

Nomen fonctionne sans cron, mais la pré-génération du sitemap de Pages, les tâches planifiées des plugins et les vérifications de mise à jour automatique en dépendent. Une seule ligne suffit :

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

Dans le panneau BaoTa, ajoutez-la dans « Tâches planifiées → Script Shell » et choisissez une période d'une minute.

Sans cron, le sitemap est calculé à la demande et les tâches des plugins peuvent être exécutées manuellement dans le panneau.

### Mises à niveau

Depuis la 1.9.1, il est recommandé d'installer un paquet local avec `bin/nomen deploy` : il fait d'abord une répétition, puis à la confirmation sauvegarde automatiquement, ignore les fichiers privés du site et exécute les migrations.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Un remplacement manuel fonctionne aussi — veillez à conserver ces éléments :

- `config/installed.php`
- `.env`
- `data/`
- Le répertoire des téléversements

Avec un déploiement via Git, un simple `git pull` suffit. Après la mise à jour du code, exécutez :

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Un déploiement depuis les sources nécessite en plus d'exécuter `composer install --no-dev` une fois. `upgrade` exécute les migrations de base de données du noyau et des plugins ; les exigences de sauvegarde avant mise à niveau sont dans [la documentation de mise à niveau](INSTALL.nomen#mises-à-niveau).

Sur les sites où les mises à jour automatiques sont activées, ces étapes sont faites par le panneau lui-même.

### Prise en charge des versions

Depuis la 1.20, chaque version mineure (x.y) a une période de prise en charge fixe, à compter du jour de la sortie de x.y.0 :

| Phase | Mises à jour incluses | Durée |
| --- | --- | --- |
| Prise en charge fonctionnelle | Correctifs, petites fonctionnalités, correctifs de sécurité | 1 mois |
| Prise en charge de sécurité | Correctifs de sécurité uniquement | Jusqu'à 6 mois après la sortie |

Les dates sont fixées à la sortie et ne peuvent que reculer, jamais avancer. Les versions mineures sortent environ une fois par mois.

La prise en charge fonctionnelle des versions 1.11 à 1.17 est terminée ; leur prise en charge de sécurité dure jusqu'à 6 mois après chacune de leurs sorties. Les versions antérieures à 1.11 ont toutes atteint la fin de vie. Les dates de chaque ligne figurent dans [le cycle de prise en charge des versions](docs/ops/version-lifecycle.nomen).

Rester sur une version qui n'est plus prise en charge signifie ne plus recevoir de correctifs de sécurité. L'élément « Prise en charge Nomen » sous « Contrôle de santé du site » dans le panneau affiche l'état de la version actuelle.

---

## Exploitation

`bin/nomen` est le point d'entrée en ligne de commande et ne dépend pas de l'environnement Web. La référence complète se trouve dans [docs/cli.nomen](docs/cli.nomen) ; voici les commandes courantes :

| Commande | Rôle |
| --- | --- |
| `install` | Installation interactive : création de la base de données, import des tables, création de l'administrateur, écriture de `config/installed.php` |
| `upgrade` | À exécuter après avoir remplacé les fichiers par une nouvelle version : migrations du noyau + migrations des plugins |
| `plugins enable <插件>` | Active un plugin : exécute les migrations, les rappels d'installation et écrit `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Installe un paquet de distribution local : répétition, sauvegarde, ignore les fichiers privés du site, exécute les migrations |
| `doctor` | Autodiagnostic : extensions, répertoires inscriptibles, configuration, connexion à la base de données, migrations en attente |
| `backup [目录]` | Sauvegarde la base de données, par défaut dans `data/backups/` |
| `restore <文件>` | Restaure depuis une sauvegarde ; la base actuelle est sauvegardée une fois de plus avant la restauration |
| `user:passwd <账号>` | Modifie directement un mot de passe et révoque au passage les jetons de l'utilisateur |
| `auth:reset` | Quand toutes les méthodes de connexion sont désactivées et que le panneau est inaccessible, permet de rétablir les valeurs par défaut |
| `sudo [--as <账号>]` | Entre dans le terminal en ligne de commande de Nomen Sudo Mode, partageant un même ensemble de commandes avec le terminal du panneau |
| `schedule run` / `schedule list` | Exécute les tâches arrivées à échéance / liste les tâches et leurs prochaines exécutions |
| `hooks [事件]` | Voir qui s'abonne à un hook et les hooks déclarés par un plugin |
| `update status` / `check` / `run` / `reset` | Mises à jour automatiques : état, recherche de nouvelles versions, installation immédiate, effacement des enregistrements d'échec |

Il y a aussi `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list`, etc. — voir la documentation de la ligne de commande.

Exportez la base de données avec `php bin/nomen backup`, sauvegardez directement le répertoire du site pour les fichiers, et le cache et les fichiers temporaires peuvent être exclus ; la procédure complète est dans [sauvegarde et restauration](docs/integrate/backup-restore.nomen).

Les contrôles de santé se trouvent sur la page « Contrôle de santé du site » du panneau, et peuvent aussi être demandés via `GET /api/admin/site-health`. L'emplacement des journaux et les adresses des sondes sont décrits dans [exploitation courante](docs/ops/maintenance.nomen) et [journaux et supervision](docs/ops/logs.nomen).

---

## Développement et extensions

Ajoutez des fonctionnalités avec des plugins et changez l'interface avec des skins — aucune des deux approches ne nécessite de toucher au code du noyau.

### Plugins

Les plugins se placent dans `plugins/<slug>/` et sont décrits par `plugin.json`. Une fois le répertoire en place, exécutez `php bin/nomen plugins enable <slug>` : il exécute les migrations, les rappels d'installation et écrit dans `config/plugins.php`. `plugins list`, `plugins disable` et `plugins uninstall` fonctionnent de la même façon.

Les plugins se branchent sur le noyau par des hooks, et le manifeste peut déclarer des permissions, des réglages, des ressources statiques, des tâches planifiées et des rappels de cycle de vie ; `php bin/nomen hooks` affiche les abonnements actuels.

Le paquet de distribution en inclut sept :

| Plugin | Sélectionné par défaut à l'installation | Rôle |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Oui | Documentation intégrée |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Oui | Plateforme ouverte pour développeurs |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Oui | Connexion par code QR : utilisez le compte déjà connecté sur votre téléphone pour scanner le code QR affiché sur votre ordinateur |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Oui, sauf en cas d'installation en ligne de commande | Génère les codes QR de vérification en deux étapes localement |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Non | Recherche du pays et du lieu par IP (nécessite d'installer geoip2 et un mmdb vous-même) |
| [`search`](https://github.com/NomenID/plugin-search) | Non | Recherche intégrée |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Non | Liaison d'identifiants : connexion par code via une interface HTTP |

Trois autres ne sont pas distribués avec le paquet ; installez-les vous-même si besoin : `attribution` (enregistre la source d'inscription), `quick-central-login` (connexion sans confirmation pour les applications propriétaires) et `site-notice` (bandeau d'avis sur les pages de connexion / d'inscription).

Documentation de développement : [développement de plugins](docs/plugin-dev/index.nomen)

### Skins

Les skins se placent dans `skins/<slug>/` et sont décrits par `skin.json` ; ils peuvent remplacer n'importe quel modèle, donc toute l'apparence du système de comptes peut être changée. Les skins officiels sont publiés séparément, et le paquet de distribution en inclut deux :

| Skin | Description |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Skin par défaut (fourni avec le paquet) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Fourni avec le paquet, sélectionnable dans les réglages juste après l'installation ; clair / sombre suit le système, avec un fond étoilé |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Skin léger (installation manuelle requise) |

Documentation de développement : [développement de skins](docs/skin-dev/index.nomen)

### Frontend et tests

Le frontend utilise Vue 3 + Vite ; les sources sont dans `frontend/` et la sortie de build va dans `public/assets/dist/`. Un déploiement depuis un paquet de distribution signifie que vous n'avez pas besoin de le construire vous-même.

```bash
cd frontend
npm install
npm run build
```

Les tests ne nécessitent pas d'installer les dépendances Composer et couvrent la logique centrale comme TOTP, UNID, les codes de vérification et OIDC :

```bash
php tests/run.php
```

### Structure des répertoires

| Chemin | Contenu |
| --- | --- |
| `src/` | Classes du noyau : routage, sessions, base de données, e-mail, i18n, cache, journal d'activité |
| `controllers/` `templates/` | Traitement des requêtes et modèles PHP |
| `frontend/` | Sources du frontend Vue + Vite |
| `public/` | Répertoire racine Web |
| `bin/nomen` | Outil en ligne de commande |
| `database/` | Schémas de tables, migrations, données initiales |
| `config/` | Configuration de l'application, de la marque, de l'e-mail, de la plateforme ouverte, etc. |
| `locales/` | Les fichiers de messages des 25 langues du noyau (ceux des plugins et des skins se trouvent dans leurs propres répertoires `i18n/`) |
| `plugins/` `skins/` | Plugins et skins |
| `docs/` | Documentation fournie avec le paquet |
| `tests/` | Tests |
| `code-scripts/` | Scripts de construction et de génération de documentation (non fournis dans le paquet de distribution) |
| `scripts/` | Scripts d'arrière-plan : file d'e-mails de notification, reconstitution de l'index des sessions |

---

## Documentation

- [Documentation intégrée](https://nomenid.org/w) : installation, configuration, développement d'extensions, exploitation
- [docs/README.nomen](docs/README.nomen) : index et ordre de lecture de la documentation fournie avec le paquet
- [INSTALL.nomen](INSTALL.nomen) : installation, déploiement, mises à niveau
- [Clés Bot](docs/ops/bot-keys.nomen) : délivrer des clés restreintes aux scripts et aux sites externes
- Le [journal des modifications](https://nomenid.org/w/changelog) et [GitHub Releases](https://github.com/NomenID/Nomen/releases) : ce qui a changé dans chaque version, et les téléchargements
- [SECURITY.nomen](SECURITY.nomen) : signalement des vulnérabilités de sécurité

Les fichiers sources de la documentation sont écrits en NomenCode (`README.nomen` et `docs/**/*.nomen`) ; les `.md` du dépôt sont générés par `php code-scripts/docs-build.php`.

## Retours et participation

Pour les questions, les suggestions et les corrections de documentation, ouvrez une Issue directement ou contactez-nous via [cette page](https://caellab.org/who-we-are/contact/).

S'il s'agit d'un problème de sécurité, lisez d'abord [SECURITY.nomen](SECURITY.nomen) et ne le rendez pas public.

---

## Licence

| Portée | Licence |
| --- | --- |
| Code, modèles, configuration et messages de langue (dépôt du noyau et paquets de distribution) | [GPL-3.0-only](LICENSE) |
| Documentation et textes d'aide (`docs/`, `README.md`, `INSTALL.md`, etc.) | [CZS v1](LICENSES/CZS-v1.txt) |
| Contenu des pages du site officiel [nomenid.org](https://nomenid.org/) (sauf mention contraire) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

Le logiciel est sous licence GPL-3.0-only — uniquement la version 3, sans clause « ou toute version ultérieure ». La documentation et les textes d'aide sont sous licence CaelLab Zero Subject License, Version 1 (CZS v1), et la documentation intégrée du site officiel (`/w`) est aussi sous cette licence.

Le code, les plugins, les skins, la documentation et les messages de langue sont l'œuvre conjointe de NomenID Team et d'autres contributeurs. La ligne de copyright indique le titulaire du copyright, pas la liste complète des auteurs.

### À propos de NOTICE

[NOTICE](NOTICE) n'est pas une licence et n'ajoute aucune condition — ce n'est qu'un ensemble de suggestions :

- Conservez la mention de copyright, la déclaration de licence et l'attribution d'auteur. GPLv3 le requiert déjà lors de la distribution ; ce n'est qu'une suggestion lorsque vous déployez pour vous-même.
- Conservez la page de version `/special/version`, qui liste l'attribution du programme, de PHP, de la base de données, des bibliothèques de dépendances, des plugins et des skins. Les licences propres des plugins et des skins peuvent exiger l'affichage de mentions ; c'est un point à vérifier vous-même.
- Un Nomen non modifié peut continuer à s'appeler Nomen ; pour un fork qui modifie le code, il est conseillé de choisir un autre nom. Le nom et le logo ne sont pas couverts par l'octroi de GPLv3 — c'est une demande, pas une licence de marque.
- Dès que vous distribuez, toutes les exigences de GPLv3 redeviennent applicables : fournir le code source, conserver les mentions de copyright et de licence, et signaler vos modifications. Changer le nom n'est pas une distribution et ne vous dégage pas de ces obligations.

La mention « Powered by Nomen » sur les pages peut être désactivée dans `config/brand.php` — à vous de voir.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
