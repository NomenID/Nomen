# Hooks : contenu et API du site

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après une modification du code — les modifications manuelles seront écrasées.
>
> Source : `docs-internal/docmeta/hooks.json` et les points d'appel de `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Arguments | Moment |
|---|---|---|---|
| `activity.levels` | filter | levels | avant l'écriture / l'affichage du journal d'activité ; le plugin ajoute ses propres couleurs via « nom d'action => white|blue|amber|red » |
| `api.request` | filter | params | après la fusion des paramètres de `/nomen-api` (`$_GET` + `$_POST`) et le filtrage de types, avant la validation de format / action ; permet de modifier les paramètres ou de router selon l'action |
| `api.response` | filter | data | avant l'encodage en JSON de la réponse normale de `/nomen-api` ; les réponses d'erreur (`api.error`) ne passent pas ici |
| `api.siteinfo` | filter | info, siprops, params | une fois le siteinfo de `/nomen-api` assemblé |
| `app.shell.props` | filter | props, userId, page | Après que le shell SPA de l'espace d'application a assemblé tous les props (viewer / brand / footerHtml / csrf / locales / page) ; partagé par `/api/app/*` et le premier affichage, `page` est le tableau page / data de la page courante. Retourner une valeur non null remplace l'ensemble des props |
| `asset.base_url` | filter | base, kind, config | lorsque `Assets::url()` détermine la base d'un type de ressource ; `base` est le préfixe calculé depuis `config/assets.php` et `asset.kinds` (chaîne vide = chemin relatif au site), `config` est le tableau de configuration chargé. Renvoyer non-null pour remplacer la base |
| `asset.deleted` | run | kind, file, context | après la suppression effective d'un ancien fichier local ; déclenché actuellement lors d'un changement d'avatar, `context` contient user_id |
| `asset.kinds` | filter | kinds | à la lecture de la table des types de ressources téléversées ; `kinds` associe type => préfixe par défaut du site (avatars / develops / recovery par défaut) ; les plugins peuvent ajouter des types ou modifier leur préfixe |
| `asset.stored` | run | kind, file, context | après l'écriture d'un fichier téléversé ; `file` est relatif à `/assets/<kind>/` (les pièces jointes de récupération utilisent `id de demande/nom de fichier`), `context` contient des informations de source (avatars : user_id / previous ; pièces jointes : request_id / name) |
| `asset.url` | filter | url, kind, path, context | lors de la génération d'une URL de ressource téléversée (avatars, icônes d'application / de connexion, pièces jointes de récupération de compte) ; `url` est l'URL finale assemblée, `kind` vaut `avatars` / `develops` / `recovery`, `path` est relatif à `/assets/<kind>/`, `context` contient `base` (préfixe externe, chaîne vide = relatif au site). Renvoyer non-null pour remplacer l'URL finale |
| `bot.action` | filter | actions | une fois la liste d'actions BotKey de ce site assemblée ; le plugin peut enregistrer, remplacer ou retirer des actions |
| `bot.action.approval` | filter | needs, action, key, input | avant de décider si une action doit passer par une approbation ; renvoyer true force l'approbation, false exécute directement (les actions destructives sont aussi exécutées directement) |
| `bot.approval.decide` | run | approval, approved | après que l'utilisateur a approuvé ou refusé une approbation BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | lors de la génération d'un événement d'approbation ; ajuste la durée de validité, le cœur la limite entre 60 et 3600 secondes |
| `bot.clients` | filter | clients | lors de la lecture du mappage « client OAuth → plateformes émettrices » ; le plugin peut ajouter ses propres clients sans modifier la configuration du site |
| `bot.event` | run | event | après l'écriture d'un événement BotKey ; `event` est le tableau brut (sans la clé secrète d'origine) |
| `bot.key.create` | filter | plan, user, clientId | avant la création d'une BotKey ; `plan` contient name / platforms / expires_at / full_access ; le plugin peut restreindre ou rejeter en lançant une exception ; après modification, le cœur revalide |
| `bot.key.created` | run | key, user | après l'écriture de la BotKey dans la base de données ; `key` est la ligne de la base de données (sans la clé secrète), le plugin peut notifier ou synchroniser à cette étape |
| `bot.key.deleted` | run | key, userId | après la suppression d'une BotKey révoquée / expirée ; le journal d'activité et les enregistrements d'approbation sont conservés |
| `bot.key.revoked` | run | key | après la révocation d'une BotKey |
| `bot.key.updated` | run | key, before, userId | après la modification du nom / de la plateforme / des permissions d'une BotKey ; `before` est la publicRow avant modification |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | lors de la vérification de la possibilité pour une clé d'opérer sur une ressource ; les types de ressources autres que sites (projets / dépôts / canaux) utilisent cette extension |
| `bot.resources` | filter | items, audience, user, meta | lors de l'assemblage de la liste des ressources d'une plateforme sur la page d'émission ; renvoyer un tableau (même vide) fait prendre la main au plugin ; renvoyer null utilise le provider de la configuration du site |
| `bot.scopes` | filter | audiences | une fois le catalogue audience / scope des BotKey assemblé ; le plugin peut ajouter des scopes de sites de l'écosystème ou modifier label / risk |
| `bot.verify` | filter | result, key, client | une fois la réponse de vérification BotKey du site de ressources assemblée, avant son renvoi ; le plugin peut changer le verdict (plages IP, niveau de risque) |
| `brand.data` | filter | data | Après que `Brand::all()` a chargé `config/brand.php` pour la première fois ; `data` est le tableau complet de configuration de la marque ; retourner un tableau le remplace ; filtré une seule fois puis mis en cache |
| `error.page` | filter | html, code, message, id | Après que la page d'erreur autonome a généré le HTML et avant l'affichage (`ErrorPage::show()` / exceptions non capturées / erreurs fatales) ; `id` n'existe que pour les 5xx en mode non-débogage. Retourner une chaîne remplace tout le HTML de la page |
| `gate.check` | filter | allowed, ability, userId, context | après le calcul du verdict de groupe par `Gate::userCan()` ; le plugin peut changer le verdict (par plage IP, par interrupteur du site) ; renvoyer un booléen remplace le résultat |
| `gate.groups` | filter | groups, userId | Après que `Gate::userGroups()` a lu les groupes de la base et avant l'évaluation des permissions ; `groups` est la liste des noms de groupes (l'anonyme n'a que `*`), les extensions peuvent ajouter ou retirer des groupes selon une source externe (mappage SSO d'entreprise, identité par plage IP, etc.), retourner un tableau remplace la liste ; les noms de groupes invalides sont ignorés |
| `http.headers` | filter | headers, kind | avant la sortie de la réponse ; `kind` est `view` / `json` / `redirect`. Renvoyer un tableau `名称 => 值` ; si la valeur est elle-même un tableau, plusieurs en-têtes du même nom sont envoyés. Ajouter uniquement des en-têtes, ne pas modifier le code de statut |
| `login.methods` | filter | methods | lors de l'assemblage des méthodes de connexion sur la page de connexion ; le plugin renvoie des entrées pour enregistrer ses propres méthodes (id / label texte fini / url entrée / logo facultatif / by nom d'affichage du plugin) ; la page de connexion les rend comme des options séparées, pouvant être définies comme méthode par défaut |
| `nomencode.cache.key` | filter | key, text, context | avant l'analyse NomenCode ; renvoyer une clé de cache personnalisée ; par défaut, générée à partir de la table des directives et du hachage du texte |
| `nomencode.cache.ttl` | filter | ttl, context | avant l'analyse NomenCode ; renvoyer le nombre de secondes de cache, 0 signifie pas de cache pour cette fois. `context` est le contexte passé par l'appelant |
| `nomencode.directives` | filter | directives | lors de l'assemblage de la table des directives NomenCode ; renvoyer `name => ['bare' => bool, 'strip' => bool]` ou une liste de noms ; seules les directives enregistrées sont analysées |
| `nomencode.functions` | filter | functions | lors de l'assemblage de la table des fonctions NomenCode ; renvoyer `name => callable` ; le plugin peut ajouter des fonctions natives `{name:arg|arg}` |
| `nomencode.link` | filter | url, target, context | lors de l'analyse des liens internes natifs `{link:目标}` ; renvoyer la chaîne URL ; renvoyer null si non résolu (rendu en lien rouge) |
| `nomencode.link.cache.key` | filter | key, target, context | clé de cache de l'analyse des liens internes ; quand le contexte influence le résultat de l'analyse, l'ajouter à la clé |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | cache d'analyse des liens internes ; renvoyer le nombre de secondes, 0 signifie pas de cache cette fois |
| `nomencode.parse` | filter | parsed, context | après l'analyse NomenCode ou un hit de cache ; renvoyer la structure `text` / `directives`, permet de réécrire le résultat |
| `nomencode.render` | filter | html, context | après le rendu HTML de NomenCode, avant le retour ; permet de modifier tout le résultat |
| `nomencode.render.cache.key` | filter | key, text, context | clé de cache du rendu NomenCode ; quand le contexte influence la sortie, l'ajouter à la clé |
| `nomencode.render.cache.ttl` | filter | ttl, context | cache du rendu NomenCode ; renvoyer le nombre de secondes, 0 signifie pas de cache cette fois |
| `nomencode.tags` | filter | tags | lors de l'assemblage de la table des tags NomenCode ; renvoyer `name => callable` ; le plugin peut ajouter des tags natifs `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | lors de l'expansion de `{{名称|参数}}`, le corps du modèle est récupéré ; les paramètres sont le nom du modèle et le contexte ; renvoyer une chaîne comme source du corps, renvoyer null si le modèle n'existe pas (le texte d'origine est conservé) |
| `nomencode.template.signature` | filter | signature | après un changement du corps du modèle, invalide les anciens caches d'analyse / de rendu ; renvoyer une chaîne représentant la version actuelle du modèle |
| `pages.admin.editor.extras` | filter | html, page | sous l'éditeur Markdown du panneau d'administration du plugin Pages ; la valeur renvoyée est affichée telle quelle, pour ajouter des fragments de formulaire supplémentaires à l'éditeur |
| `pages.content.before_save` | filter | data, existing, isNew | avant l'écriture en base par le plugin Pages ; permet de modifier les champs |
| `pages.content.deleted` | run | pageId, page, userId | avant la suppression par le plugin Pages |
| `pages.content.saved` | run | pageId, data, isNew, userId | après la sauvegarde par le plugin Pages |
| `permissions.changed` | run | event, context | Après l'enregistrement des changements de règles de permissions / application des rôles / groupes personnalisés / appartenances des utilisateurs ; `event` vaut `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, et `context` porte les champs correspondants group, ability, allowed, label, user_id, actor_id, etc. ; les extensions peuvent vider le cache ou synchroniser des systèmes externes à partir de là |
| `plugin.disabled` | run | slug, manifest | après la désactivation du plugin, une fois la liste enabled réécrite ; les données et les réglages sont conservés |
| `plugin.enabled` | run | slug, manifest, firstTime | après l'activation du plugin, une fois la liste enabled réécrite ; `firstTime` indique s'il s'agit de la première installation |
| `plugin.installed` | run | slug, manifest | après la première activation du plugin et l'exécution du callback install (`plugins enable` ; pas à chaque requête) |
| `plugin.settings.saved` | run | slug, changed, before | après l'écriture réussie des réglages du plugin ; `changed` ne contient que les clés réellement modifiées, `before` est la valeur complète avant la sauvegarde |
| `plugin.uninstalled` | run | slug, purge | après la désinstallation du plugin ; `purge` à true signifie que le fichier de configuration de ce site a été supprimé |
| `plugin.upgraded` | run | slug, from, to, manifest | après le changement de version du plugin et l'exécution des migrations et du callback upgrade (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | avant l'exécution de l'action lors de l'examen par l'administrateur d'une demande de récupération (approuver / rejeter / renvoyer le lien) ; `context` contient action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | avant l'écriture en base de la réclamation de récupération et l'envoi de la notification ; `context` contient user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block renvoie à la page de réclamation en conservant le contenu rempli |
| `response.html` | filter | html, layout | après le rendu de la mise en page, après `Url::filterHtml`, avant la sortie ; adapté aux traitements de toute la page comme l'injection de scripts d'analyse ou la modification des liens de tout le site |
| `response.json` | filter | data, status, context | Avant que `Response::json()` n'encode la sortie ; toutes les API JSON passant par Response (y compris /api/app/*, API d'administration, réponses d'envoi de fichiers, captchas) passent par ici. `context` est method / path / ajax ; retourner une valeur non null remplace les données de réponse ; le code de statut ne se modifie pas ici |
| `response.minify` | filter | enabled, layout | avant la sortie du HTML de la page ; renvoyer false pour sauter la compression des espaces et des indentations entre les tags ; le contenu dans `pre` / `textarea` / `script` / `style` n'est pas affecté |
| `response.redirect` | filter | url, status, context | Avant que `Response::redirect()` n'envoie l'en-tête Location ; `url` est déjà passée par `Url::to()`, et `context` est method / path / ajax. Retourner une chaîne non vide remplace l'URL finale de redirection |
| `robots.txt` | filter | body | avant la sortie de `/robots.txt` ; renvoyer le corps complet |
| `schedule.budget` | filter | budget | au début de `schedule run` ; renvoyer le nombre de secondes que ce battement peut utiliser, minimum 5 secondes |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | après que `Schedule::soon()` a écrit la tâche dans la table de la file d'attente ; `rowId` est l'id de la ligne de la file |
| `schedule.handlers` | filter | handlers | avant l'exécution d'une tâche de file unique ; renvoyer `id => callable(payload)` ; seules les tâches enregistrées peuvent être programmées via `Schedule::soon()` pour la minute suivante |
| `schedule.run.after` | run | lines | à la fin de `schedule run` ; `lines` sont les lignes de journal à afficher cette fois |
| `schedule.run.before` | run | budget | au début de `schedule run`, avant l'exécution de toute tâche ; `budget` est le budget de temps de cette exécution |
| `schedule.task.after` | run | id, source, status, error, seconds | après l'exécution d'une tâche normale ou en file ; `status` est `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | avant l'exécution d'une tâche normale ou en file ; `source` est `task` / `queue` ; renvoyer false pour ignorer cette tâche |
| `schedule.tasks` | filter | tasks | lors de l'assemblage de la liste des tâches planifiées (`schedule run`, page de réglages du panneau) ; renvoyer des entrées pour enregistrer les tâches du plugin ; l'id utilise `slug.name`, l'intervalle s'écrit `every` (secondes) ou `daily_at` (HH:MM), `run` est le callback |
| `site.settings.get` | filter | value, key, default | Lorsque `Settings::get()` lit un paramètre de site ; `value` est la valeur de la base ou la valeur par défaut, `key` le nom du paramètre et `default` la valeur par défaut transmise ; retourner une valeur non null remplace le résultat |
| `sitemap.xml` | filter | xml | avant la sortie de `/sitemap.xml` ; renvoyer le XML complet |
| `sudo.commands` | filter | commands, actorId | lors de l'assemblage de la table des commandes du terminal sudo (terminal du panneau, `php bin/nomen sudo`) ; renvoyer « nom de commande => entrée » pour ajouter ses propres commandes ; le `run` de l'entrée est `(Commander $shell, array $args, array $flags)`, `actorId` est le compte actuel |
| `update.completed` | run | from, to, info | première requête normale du site après une mise à jour automatique réussie (les plugins ont démarré avec le nouveau code) ; non déclenché dans le processus de mise à jour ; une mise à jour ne déclenche qu'une fois |
| `update.preflight` | filter | reason, offer, current | avant que la mise à jour automatique ne télécharge, ne vérifie le paquet et ne remplace les fichiers ; renvoyer une chaîne non vide interrompt la mise à jour (à ce stade les plugins sont encore sur l'ancien code, les fichiers et la base sont intacts, l'interruption est sûre) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Avant que la validation d'envoi ne vérifie le vrai MIME (avatar kind=avatars, icônes d'application / de connexion kind=develops, pièces jointes de récupération kind=recovery) ; retourner un tableau de types MIME autorisés ; un tableau vide ou non-tableau est traité comme la valeur par défaut |
| `upload.max_bytes` | filter | bytes, kind, context | Avant la vérification de la limite de taille du fichier envoyé ; `bytes` est la limite par défaut / configurée (2 Mo pour avatars et icônes ; les pièces jointes de récupération lisent `config/recovery.php`) ; retourner un entier positif la remplace ; 0 ou un non-nombre est traité comme la valeur par défaut |
| `view.data` | filter | data, template, layout | Avant que `Response::view()` ne rende le modèle ; `data` est le tableau des variables du modèle et peut être modifié ; si la valeur retournée n'est pas un tableau, le rendu utilise les données d'origine |

## Points d'appel

### activity.levels

- Type : filter
- Arguments : levels
- Moment : avant l'écriture / l'affichage du journal d'activité ; le plugin ajoute ses propres couleurs via « nom d'action => white|blue|amber|red »
- Points d'appel :
  - `src/ActivityLog.php` (filter)

### api.request

- Type : filter
- Arguments : params
- Moment : après la fusion des paramètres de `/nomen-api` (`$_GET` + `$_POST`) et le filtrage de types, avant la validation de format / action ; permet de modifier les paramètres ou de router selon l'action
- Points d'appel :
  - `src/Api.php` (filter)

### api.response

- Type : filter
- Arguments : data
- Moment : avant l'encodage en JSON de la réponse normale de `/nomen-api` ; les réponses d'erreur (`api.error`) ne passent pas ici
- Points d'appel :
  - `src/Api.php` (filter)

### api.siteinfo

- Type : filter
- Arguments : info, siprops, params
- Moment : une fois le siteinfo de `/nomen-api` assemblé
- Points d'appel :
  - `src/Api/Core.php` (filter)

### app.shell.props

- Type : filter
- Arguments : props, userId, page
- Moment : Après que le shell SPA de l'espace d'application a assemblé tous les props (viewer / brand / footerHtml / csrf / locales / page) ; partagé par `/api/app/*` et le premier affichage, `page` est le tableau page / data de la page courante. Retourner une valeur non null remplace l'ensemble des props
- Points d'appel :
  - `src/AppData.php` (filter)

### asset.base_url

- Type : filter
- Arguments : base, kind, config
- Moment : lorsque `Assets::url()` détermine la base d'un type de ressource ; `base` est le préfixe calculé depuis `config/assets.php` et `asset.kinds` (chaîne vide = chemin relatif au site), `config` est le tableau de configuration chargé. Renvoyer non-null pour remplacer la base
- Points d'appel :
  - `src/Assets.php` (filter)

### asset.deleted

- Type : run
- Arguments : kind, file, context
- Moment : après la suppression effective d'un ancien fichier local ; déclenché actuellement lors d'un changement d'avatar, `context` contient user_id
- Points d'appel :
  - `src/Assets.php` (run)

### asset.kinds

- Type : filter
- Arguments : kinds
- Moment : à la lecture de la table des types de ressources téléversées ; `kinds` associe type => préfixe par défaut du site (avatars / develops / recovery par défaut) ; les plugins peuvent ajouter des types ou modifier leur préfixe
- Points d'appel :
  - `src/Assets.php` (filter)

### asset.stored

- Type : run
- Arguments : kind, file, context
- Moment : après l'écriture d'un fichier téléversé ; `file` est relatif à `/assets/<kind>/` (les pièces jointes de récupération utilisent `id de demande/nom de fichier`), `context` contient des informations de source (avatars : user_id / previous ; pièces jointes : request_id / name)
- Points d'appel :
  - `src/Assets.php` (run)

### asset.url

- Type : filter
- Arguments : url, kind, path, context
- Moment : lors de la génération d'une URL de ressource téléversée (avatars, icônes d'application / de connexion, pièces jointes de récupération de compte) ; `url` est l'URL finale assemblée, `kind` vaut `avatars` / `develops` / `recovery`, `path` est relatif à `/assets/<kind>/`, `context` contient `base` (préfixe externe, chaîne vide = relatif au site). Renvoyer non-null pour remplacer l'URL finale
- Points d'appel :
  - `src/Assets.php` (filter)

### bot.action

- Type : filter
- Arguments : actions
- Moment : une fois la liste d'actions BotKey de ce site assemblée ; le plugin peut enregistrer, remplacer ou retirer des actions
- Points d'appel :
  - `src/BotActions.php` (filter)

### bot.action.approval

- Type : filter
- Arguments : needs, action, key, input
- Moment : avant de décider si une action doit passer par une approbation ; renvoyer true force l'approbation, false exécute directement (les actions destructives sont aussi exécutées directement)
- Points d'appel :
  - `src/BotActions.php` (filter, 2 points)

### bot.approval.decide

- Type : run
- Arguments : approval, approved
- Moment : après que l'utilisateur a approuvé ou refusé une approbation BotKey
- Points d'appel :
  - `src/BotApprovals.php` (run)

### bot.approval.ttl

- Type : filter
- Arguments : seconds, key, scope, action
- Moment : lors de la génération d'un événement d'approbation ; ajuste la durée de validité, le cœur la limite entre 60 et 3600 secondes
- Points d'appel :
  - `src/BotApprovals.php` (filter)

### bot.clients

- Type : filter
- Arguments : clients
- Moment : lors de la lecture du mappage « client OAuth → plateformes émettrices » ; le plugin peut ajouter ses propres clients sans modifier la configuration du site
- Points d'appel :
  - `src/BotScopes.php` (filter)

### bot.event

- Type : run
- Arguments : event
- Moment : après l'écriture d'un événement BotKey ; `event` est le tableau brut (sans la clé secrète d'origine)
- Points d'appel :
  - `src/BotEvents.php` (run)

### bot.key.create

- Type : filter
- Arguments : plan, user, clientId
- Moment : avant la création d'une BotKey ; `plan` contient name / platforms / expires_at / full_access ; le plugin peut restreindre ou rejeter en lançant une exception ; après modification, le cœur revalide
- Points d'appel :
  - `src/BotKeys.php` (filter)

### bot.key.created

- Type : run
- Arguments : key, user
- Moment : après l'écriture de la BotKey dans la base de données ; `key` est la ligne de la base de données (sans la clé secrète), le plugin peut notifier ou synchroniser à cette étape
- Points d'appel :
  - `src/BotKeys.php` (run)

### bot.key.deleted

- Type : run
- Arguments : key, userId
- Moment : après la suppression d'une BotKey révoquée / expirée ; le journal d'activité et les enregistrements d'approbation sont conservés
- Points d'appel :
  - `src/BotKeys.php` (run)

### bot.key.revoked

- Type : run
- Arguments : key
- Moment : après la révocation d'une BotKey
- Points d'appel :
  - `src/BotKeys.php` (run)

### bot.key.updated

- Type : run
- Arguments : key, before, userId
- Moment : après la modification du nom / de la plateforme / des permissions d'une BotKey ; `before` est la publicRow avant modification
- Points d'appel :
  - `src/BotKeys.php` (run)

### bot.resource.allowed

- Type : filter
- Arguments : allowed, key, resource, audience
- Moment : lors de la vérification de la possibilité pour une clé d'opérer sur une ressource ; les types de ressources autres que sites (projets / dépôts / canaux) utilisent cette extension
- Points d'appel :
  - `src/BotScopes.php` (filter)

### bot.resources

- Type : filter
- Arguments : items, audience, user, meta
- Moment : lors de l'assemblage de la liste des ressources d'une plateforme sur la page d'émission ; renvoyer un tableau (même vide) fait prendre la main au plugin ; renvoyer null utilise le provider de la configuration du site
- Points d'appel :
  - `src/BotScopes.php` (filter)

### bot.scopes

- Type : filter
- Arguments : audiences
- Moment : une fois le catalogue audience / scope des BotKey assemblé ; le plugin peut ajouter des scopes de sites de l'écosystème ou modifier label / risk
- Points d'appel :
  - `src/BotScopes.php` (filter)

### bot.verify

- Type : filter
- Arguments : result, key, client
- Moment : une fois la réponse de vérification BotKey du site de ressources assemblée, avant son renvoi ; le plugin peut changer le verdict (plages IP, niveau de risque)
- Points d'appel :
  - `controllers/BotApiController.php` (filter)

### brand.data

- Type : filter
- Arguments : data
- Moment : Après que `Brand::all()` a chargé `config/brand.php` pour la première fois ; `data` est le tableau complet de configuration de la marque ; retourner un tableau le remplace ; filtré une seule fois puis mis en cache
- Points d'appel :
  - `src/Brand.php` (filter)

### error.page

- Type : filter
- Arguments : html, code, message, id
- Moment : Après que la page d'erreur autonome a généré le HTML et avant l'affichage (`ErrorPage::show()` / exceptions non capturées / erreurs fatales) ; `id` n'existe que pour les 5xx en mode non-débogage. Retourner une chaîne remplace tout le HTML de la page
- Points d'appel :
  - `src/ErrorPage.php` (filter)

### gate.check

- Type : filter
- Arguments : allowed, ability, userId, context
- Moment : après le calcul du verdict de groupe par `Gate::userCan()` ; le plugin peut changer le verdict (par plage IP, par interrupteur du site) ; renvoyer un booléen remplace le résultat
- Points d'appel :
  - `src/Gate.php` (filter)

### gate.groups

- Type : filter
- Arguments : groups, userId
- Moment : Après que `Gate::userGroups()` a lu les groupes de la base et avant l'évaluation des permissions ; `groups` est la liste des noms de groupes (l'anonyme n'a que `*`), les extensions peuvent ajouter ou retirer des groupes selon une source externe (mappage SSO d'entreprise, identité par plage IP, etc.), retourner un tableau remplace la liste ; les noms de groupes invalides sont ignorés
- Points d'appel :
  - `src/Gate.php` (filter)

### http.headers

- Type : filter
- Arguments : headers, kind
- Moment : avant la sortie de la réponse ; `kind` est `view` / `json` / `redirect`. Renvoyer un tableau `名称 => 值` ; si la valeur est elle-même un tableau, plusieurs en-têtes du même nom sont envoyés. Ajouter uniquement des en-têtes, ne pas modifier le code de statut
- Points d'appel :
  - `src/Response.php` (filter)

### login.methods

- Type : filter
- Arguments : methods
- Moment : lors de l'assemblage des méthodes de connexion sur la page de connexion ; le plugin renvoie des entrées pour enregistrer ses propres méthodes (id / label texte fini / url entrée / logo facultatif / by nom d'affichage du plugin) ; la page de connexion les rend comme des options séparées, pouvant être définies comme méthode par défaut
- Points d'appel :
  - `src/LoginMethods.php` (filter)

### nomencode.cache.key

- Type : filter
- Arguments : key, text, context
- Moment : avant l'analyse NomenCode ; renvoyer une clé de cache personnalisée ; par défaut, générée à partir de la table des directives et du hachage du texte
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.cache.ttl

- Type : filter
- Arguments : ttl, context
- Moment : avant l'analyse NomenCode ; renvoyer le nombre de secondes de cache, 0 signifie pas de cache pour cette fois. `context` est le contexte passé par l'appelant
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.directives

- Type : filter
- Arguments : directives
- Moment : lors de l'assemblage de la table des directives NomenCode ; renvoyer `name => ['bare' => bool, 'strip' => bool]` ou une liste de noms ; seules les directives enregistrées sont analysées
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.functions

- Type : filter
- Arguments : functions
- Moment : lors de l'assemblage de la table des fonctions NomenCode ; renvoyer `name => callable` ; le plugin peut ajouter des fonctions natives `{name:arg|arg}`
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.link

- Type : filter
- Arguments : url, target, context
- Moment : lors de l'analyse des liens internes natifs `{link:目标}` ; renvoyer la chaîne URL ; renvoyer null si non résolu (rendu en lien rouge)
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.key

- Type : filter
- Arguments : key, target, context
- Moment : clé de cache de l'analyse des liens internes ; quand le contexte influence le résultat de l'analyse, l'ajouter à la clé
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.link.cache.ttl

- Type : filter
- Arguments : ttl, target, context
- Moment : cache d'analyse des liens internes ; renvoyer le nombre de secondes, 0 signifie pas de cache cette fois
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.parse

- Type : filter
- Arguments : parsed, context
- Moment : après l'analyse NomenCode ou un hit de cache ; renvoyer la structure `text` / `directives`, permet de réécrire le résultat
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.render

- Type : filter
- Arguments : html, context
- Moment : après le rendu HTML de NomenCode, avant le retour ; permet de modifier tout le résultat
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.key

- Type : filter
- Arguments : key, text, context
- Moment : clé de cache du rendu NomenCode ; quand le contexte influence la sortie, l'ajouter à la clé
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.render.cache.ttl

- Type : filter
- Arguments : ttl, context
- Moment : cache du rendu NomenCode ; renvoyer le nombre de secondes, 0 signifie pas de cache cette fois
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.tags

- Type : filter
- Arguments : tags
- Moment : lors de l'assemblage de la table des tags NomenCode ; renvoyer `name => callable` ; le plugin peut ajouter des tags natifs `{name}...{/name}`
- Points d'appel :
  - `src/NomenCode.php` (filter)

### nomencode.template

- Type : filter
- Arguments : template, name, context
- Moment : lors de l'expansion de `{{名称|参数}}`, le corps du modèle est récupéré ; les paramètres sont le nom du modèle et le contexte ; renvoyer une chaîne comme source du corps, renvoyer null si le modèle n'existe pas (le texte d'origine est conservé)
- Points d'appel :
  - `src/NomenCode/Templates.php` (filter)

### nomencode.template.signature

- Type : filter
- Arguments : signature
- Moment : après un changement du corps du modèle, invalide les anciens caches d'analyse / de rendu ; renvoyer une chaîne représentant la version actuelle du modèle
- Points d'appel :
  - `src/NomenCode.php` (filter)

### pages.admin.editor.extras

- Type : filter
- Arguments : html, page
- Moment : sous l'éditeur Markdown du panneau d'administration du plugin Pages ; la valeur renvoyée est affichée telle quelle, pour ajouter des fragments de formulaire supplémentaires à l'éditeur
- Note : c'est un hook propre au plugin Pages, le cœur ne le déclenche pas ; sans Pages activé, ce hook n'existe pas.
- Points d'appel : déclenché côté plugin Pages ; le code source se trouve dans son propre dépôt

### pages.content.before_save

- Type : filter
- Arguments : data, existing, isNew
- Moment : avant l'écriture en base par le plugin Pages ; permet de modifier les champs
- Points d'appel : déclenché côté plugin Pages ; le code source se trouve dans son propre dépôt

### pages.content.deleted

- Type : run
- Arguments : pageId, page, userId
- Moment : avant la suppression par le plugin Pages
- Points d'appel : déclenché côté plugin Pages ; le code source se trouve dans son propre dépôt

### pages.content.saved

- Type : run
- Arguments : pageId, data, isNew, userId
- Moment : après la sauvegarde par le plugin Pages
- Points d'appel : déclenché côté plugin Pages ; le code source se trouve dans son propre dépôt

### permissions.changed

- Type : run
- Arguments : event, context
- Moment : Après l'enregistrement des changements de règles de permissions / application des rôles / groupes personnalisés / appartenances des utilisateurs ; `event` vaut `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, et `context` porte les champs correspondants group, ability, allowed, label, user_id, actor_id, etc. ; les extensions peuvent vider le cache ou synchroniser des systèmes externes à partir de là
- Points d'appel :
  - `src/Permissions.php` (run, 8 points)

### plugin.disabled

- Type : run
- Arguments : slug, manifest
- Moment : après la désactivation du plugin, une fois la liste enabled réécrite ; les données et les réglages sont conservés
- Points d'appel :
  - `src/PluginLifecycle.php` (run)

### plugin.enabled

- Type : run
- Arguments : slug, manifest, firstTime
- Moment : après l'activation du plugin, une fois la liste enabled réécrite ; `firstTime` indique s'il s'agit de la première installation
- Points d'appel :
  - `src/PluginLifecycle.php` (run)

### plugin.installed

- Type : run
- Arguments : slug, manifest
- Moment : après la première activation du plugin et l'exécution du callback install (`plugins enable` ; pas à chaque requête)
- Points d'appel :
  - `src/PluginLifecycle.php` (run)

### plugin.settings.saved

- Type : run
- Arguments : slug, changed, before
- Moment : après l'écriture réussie des réglages du plugin ; `changed` ne contient que les clés réellement modifiées, `before` est la valeur complète avant la sauvegarde
- Points d'appel :
  - `src/PluginSettings.php` (run)

### plugin.uninstalled

- Type : run
- Arguments : slug, purge
- Moment : après la désinstallation du plugin ; `purge` à true signifie que le fichier de configuration de ce site a été supprimé
- Points d'appel :
  - `src/PluginLifecycle.php` (run)

### plugin.upgraded

- Type : run
- Arguments : slug, from, to, manifest
- Moment : après le changement de version du plugin et l'exécution des migrations et du callback upgrade (`plugins upgrade`)
- Points d'appel :
  - `src/PluginLifecycle.php` (run)

### recovery.review.pre

- Type : filter
- Arguments : screen, context
- Moment : avant l'exécution de l'action lors de l'examen par l'administrateur d'une demande de récupération (approuver / rejeter / renvoyer le lien) ; `context` contient action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Points d'appel :
  - `controllers/AdminController.php` (filter)

### recovery.submit.pre

- Type : filter
- Arguments : screen, context
- Moment : avant l'écriture en base de la réclamation de récupération et l'envoi de la notification ; `context` contient user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block renvoie à la page de réclamation en conservant le contenu rempli
- Points d'appel :
  - `controllers/RecoveryController.php` (filter)

### response.html

- Type : filter
- Arguments : html, layout
- Moment : après le rendu de la mise en page, après `Url::filterHtml`, avant la sortie ; adapté aux traitements de toute la page comme l'injection de scripts d'analyse ou la modification des liens de tout le site
- Points d'appel :
  - `src/Response.php` (filter)

### response.json

- Type : filter
- Arguments : data, status, context
- Moment : Avant que `Response::json()` n'encode la sortie ; toutes les API JSON passant par Response (y compris /api/app/*, API d'administration, réponses d'envoi de fichiers, captchas) passent par ici. `context` est method / path / ajax ; retourner une valeur non null remplace les données de réponse ; le code de statut ne se modifie pas ici
- Points d'appel :
  - `src/Response.php` (filter)

### response.minify

- Type : filter
- Arguments : enabled, layout
- Moment : avant la sortie du HTML de la page ; renvoyer false pour sauter la compression des espaces et des indentations entre les tags ; le contenu dans `pre` / `textarea` / `script` / `style` n'est pas affecté
- Points d'appel :
  - `src/Response.php` (filter)

### response.redirect

- Type : filter
- Arguments : url, status, context
- Moment : Avant que `Response::redirect()` n'envoie l'en-tête Location ; `url` est déjà passée par `Url::to()`, et `context` est method / path / ajax. Retourner une chaîne non vide remplace l'URL finale de redirection
- Points d'appel :
  - `src/Response.php` (filter)

### robots.txt

- Type : filter
- Arguments : body
- Moment : avant la sortie de `/robots.txt` ; renvoyer le corps complet
- Points d'appel :
  - `public/index.php` (filter)

### schedule.budget

- Type : filter
- Arguments : budget
- Moment : au début de `schedule run` ; renvoyer le nombre de secondes que ce battement peut utiliser, minimum 5 secondes
- Points d'appel :
  - `src/Schedule.php` (filter)

### schedule.enqueued

- Type : run
- Arguments : id, payload, dueAt, rowId
- Moment : après que `Schedule::soon()` a écrit la tâche dans la table de la file d'attente ; `rowId` est l'id de la ligne de la file
- Points d'appel :
  - `src/Schedule.php` (run)

### schedule.handlers

- Type : filter
- Arguments : handlers
- Moment : avant l'exécution d'une tâche de file unique ; renvoyer `id => callable(payload)` ; seules les tâches enregistrées peuvent être programmées via `Schedule::soon()` pour la minute suivante
- Points d'appel :
  - `src/Schedule.php` (filter)

### schedule.run.after

- Type : run
- Arguments : lines
- Moment : à la fin de `schedule run` ; `lines` sont les lignes de journal à afficher cette fois
- Points d'appel :
  - `src/Schedule.php` (run)

### schedule.run.before

- Type : run
- Arguments : budget
- Moment : au début de `schedule run`, avant l'exécution de toute tâche ; `budget` est le budget de temps de cette exécution
- Points d'appel :
  - `src/Schedule.php` (run)

### schedule.task.after

- Type : run
- Arguments : id, source, status, error, seconds
- Moment : après l'exécution d'une tâche normale ou en file ; `status` est `ok` / `skipped` / `error`
- Points d'appel :
  - `src/Schedule.php` (run, 2 points)

### schedule.task.before

- Type : run
- Arguments : id, source, payload
- Moment : avant l'exécution d'une tâche normale ou en file ; `source` est `task` / `queue` ; renvoyer false pour ignorer cette tâche
- Points d'appel :
  - `src/Schedule.php` (run, 2 points)

### schedule.tasks

- Type : filter
- Arguments : tasks
- Moment : lors de l'assemblage de la liste des tâches planifiées (`schedule run`, page de réglages du panneau) ; renvoyer des entrées pour enregistrer les tâches du plugin ; l'id utilise `slug.name`, l'intervalle s'écrit `every` (secondes) ou `daily_at` (HH:MM), `run` est le callback
- Points d'appel :
  - `src/Schedule.php` (filter)

### site.settings.get

- Type : filter
- Arguments : value, key, default
- Moment : Lorsque `Settings::get()` lit un paramètre de site ; `value` est la valeur de la base ou la valeur par défaut, `key` le nom du paramètre et `default` la valeur par défaut transmise ; retourner une valeur non null remplace le résultat
- Points d'appel :
  - `src/Settings.php` (filter)

### sitemap.xml

- Type : filter
- Arguments : xml
- Moment : avant la sortie de `/sitemap.xml` ; renvoyer le XML complet
- Points d'appel :
  - `public/index.php` (filter)

### sudo.commands

- Type : filter
- Arguments : commands, actorId
- Moment : lors de l'assemblage de la table des commandes du terminal sudo (terminal du panneau, `php bin/nomen sudo`) ; renvoyer « nom de commande => entrée » pour ajouter ses propres commandes ; le `run` de l'entrée est `(Commander $shell, array $args, array $flags)`, `actorId` est le compte actuel
- Points d'appel :
  - `src/Sudo/Commands.php` (filter)

### update.completed

- Type : run
- Arguments : from, to, info
- Moment : première requête normale du site après une mise à jour automatique réussie (les plugins ont démarré avec le nouveau code) ; non déclenché dans le processus de mise à jour ; une mise à jour ne déclenche qu'une fois
- Points d'appel :
  - `src/AutoUpdate.php` (run)

### update.preflight

- Type : filter
- Arguments : reason, offer, current
- Moment : avant que la mise à jour automatique ne télécharge, ne vérifie le paquet et ne remplace les fichiers ; renvoyer une chaîne non vide interrompt la mise à jour (à ce stade les plugins sont encore sur l'ancien code, les fichiers et la base sont intacts, l'interruption est sûre)
- Points d'appel :
  - `src/AutoUpdate.php` (filter)

### upload.allowed_mimes

- Type : filter
- Arguments : mimes, kind, context
- Moment : Avant que la validation d'envoi ne vérifie le vrai MIME (avatar kind=avatars, icônes d'application / de connexion kind=develops, pièces jointes de récupération kind=recovery) ; retourner un tableau de types MIME autorisés ; un tableau vide ou non-tableau est traité comme la valeur par défaut
- Points d'appel :
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### upload.max_bytes

- Type : filter
- Arguments : bytes, kind, context
- Moment : Avant la vérification de la limite de taille du fichier envoyé ; `bytes` est la limite par défaut / configurée (2 Mo pour avatars et icônes ; les pièces jointes de récupération lisent `config/recovery.php`) ; retourner un entier positif la remplace ; 0 ou un non-nombre est traité comme la valeur par défaut
- Points d'appel :
  - `src/IconUpload.php` (filter)
  - `controllers/DashboardController.php` (filter)
  - `controllers/RecoveryController.php` (filter)

### view.data

- Type : filter
- Arguments : data, template, layout
- Moment : Avant que `Response::view()` ne rende le modèle ; `data` est le tableau des variables du modèle et peut être modifié ; si la valeur retournée n'est pas un tableau, le rendu utilise les données d'origine
- Points d'appel :
  - `src/Response.php` (filter)
