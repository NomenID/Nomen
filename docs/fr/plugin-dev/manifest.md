<h1>Champs du manifeste</h1>

`plugin.json` est du JSON strict (pas de commentaires `//` possible — une seule ligne et tout le plugin ne se charge plus). Au minimum, il faut `name`, `version` et au moins un élément parmi `autoload` / `boot`; ajoutez le reste selon vos besoins.

Le manifeste du squelette :

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Aperçu des champs

| Champ | Type | Description |
| --- | --- | --- |
| `name` | Chaîne | Nom affiché, listé sur `/special/version` |
| `version` | Chaîne | La version propre du plugin, sans rapport avec la version du noyau |
| `description` | Chaîne | **Écrivez-le comme phrase source en anglais**; au rendu, il passe par `t()`; les traductions vont dans `i18n/<langue>.json` |
| `license` | Chaîne | Identifiant SPDX, par exemple `Apache-2.0`, `GPL-3.0-only` |
| `author` | Tableau | Nom(s) de l'auteur, un ou plusieurs |
| `homepage` | Chaîne | URL de la page de présentation du plugin, liée depuis `/special/version` |
| `requires.Nomen` | Chaîne | Contrainte de version comme `>=1.2.0`, `>=1.5`; si elle n'est pas satisfaite, tout le plugin est ignoré |
| `requires.php` | Tableau | Extensions PHP requises; s'il en manque une, le plugin est ignoré, ex. `["curl", "fileinfo"]` |
| `autoload` | Objet | PSR-4 : préfixe d'espace de noms → répertoire, relatif à la racine du plugin |
| `boot` | Tableau | `[classe, méthode]`, appelé une fois après tous les enregistrements |
| `hooks` | Objet | Nom d'événement → callback, voir [Hooks](hooks.nomen) |
| `nomenCode` | Objet | Enregistrer des balises / fonctions / directives NomenCode dans le manifeste |
| `provides` | Objet | Hooks que vous déclencherez → description; doit commencer par le slug du plugin plus un point; voir [Vos propres hooks](hooks.md#vos-propres-hooks) |
| `specialPages` | Objet | Pages `/special/<slug>` |
| `adminPages` | Objet | Pages `/admin/<slug>` |
| `mounts` | Objet | Déclarations de points de montage publics; la page « Points de montage des plugins » de l'administration affiche et modifie les chemins |
| `requires.plugins` | Objet | Autres plugins dont vous dépendez, déterminant l'ordre de chargement; s'ils manquent, pas de chargement |
| `requires.message` | Chaîne | Expliquer les prérequis en NomenCode; sinon, l'administration liste l'état automatiquement à partir des dépendances |
| `permissions` | Objet | Déclarer les capacités (abilities) et les autorisations par défaut |
| `settings` | Objet | Déclarer les champs de réglage; le noyau les valide et les stocke |
| `assets` | Objet | Déclarer les styles / scripts avec dépendances et conditions de pages |
| `schedule` | Objet | Déclarer les tâches planifiées |
| `lifecycle` | Objet | Callbacks d'activation / désactivation / mise à niveau / désinstallation |

## Les deux types de requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

La comparaison de versions utilise le `version_compare` de PHP; les formes comme `>=`, `<` et `^` sont toutes acceptées. Pour les numéros de version quick-build (`1.5.0+qb.20261112`), la partie après `+` est retirée avant la comparaison, donc développer contre une version qb ne demande aucun changement de contrainte.

**Un prérequis non satisfait ne produit pas de page d'erreur** — seulement une ligne dans `error_log`, et `php bin/nomen plugins list` affiche `non activé` ou `activé mais chargement impossible`. Si vous vous demandez pourquoi un plugin ne réagit pas, commencez ici.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Le préfixe doit se terminer par `\\` (une barre oblique inversée échappée dans le JSON). La classe `Nomen\Plugin\Example\Hooks` correspond à `src/Hooks.php`. Le nom de fichier et le nom de classe doivent correspondre exactement, y compris la casse — Linux est sensible à la casse, et les tests en minuscules sous Windows trompent.

Un plugin peut enregistrer plusieurs préfixes, ou écrire un plugin qui n'a besoin d'aucun répertoire `src/` (fonctions de hook pures écrites dans `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Ordre d'enregistrement : `autoload` → `hooks` → `provides` (simple enregistrement) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Donc `boot` peut utiliser directement tout ce qui est déjà enregistré, mais le code dans les hooks ne peut pas supposer que `boot` a déjà tourné (il tourne en dernier).

`boot` convient pour : enregistrer des routes (`Plugins::route()`), enregistrer des pages d'administration (`Admin::page()`), enregistrer des commandes (`Plugins::command()`) et enregistrer des pilotes de cache (`Cache::registerDriver()`).

Pas pour : requêtes de base de données, envoi d'e-mails, écriture de journaux. `boot` s'exécute à chaque requête.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- L'adresse est `/special/<slug>`, le slug étant la clé ici.
- `title` s'écrit comme phrase source en anglais et passe par `t()` au rendu.
- `access` peut valoir `public`, `auth`, `admin` ou `can:bookmarks.manage` (pour plusieurs, `can:a|b`). `admin` exige d'être connecté et administrateur ; `can:` exige d'être connecté et de posséder cette capacité ; sinon 302 vers la page de connexion ou 403.
- `handler` renvoie une chaîne HTML; le noyau la place dans l'enveloppe de la page spéciale (`templates/special.php`).

Détails dans [Pages et routes](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` en chaîne est le texte du menu; en `false`, la page reste hors du menu (accessible uniquement directement sur `/admin/<slug>`).
- `ability` est la capacité nécessaire pour voir la page et appeler ses API de données ; si elle est omise, seul `admin.access` est exigé. Menus, API de la page et contrôleurs sont filtrés selon elle.
- `group` est le nom du groupe de la barre latérale; sans lui, la page reste à plat à côté des pages du noyau.
- Plus `order` est petit, plus la page apparaît tôt.

Détails dans [Pages d'administration](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

Un point de montage est une **déclaration d'un point d'entrée public**, pas une route. Son rôle : la page « Points de montage des plugins » de l'administration liste quelle adresse le plugin occupe et le propriétaire du site peut changer le chemin; la modification est réécrite dans `config/plugins/<slug>.json` et le plugin le relit avec `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

Les vraies routes sont quand même enregistrées dans `boot` avec `Plugins::route()`, en prenant le chemin depuis `mountUrl()` — ne le câblez pas en dur.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- Au démarrage, l'ordre est trié selon ce tableau; les plugins dépendus se chargent en premier.
- Une dépendance non installée, non activée ou dont la version n'est pas satisfaite signifie : **ce plugin ne se charge pas du tout**; la raison apparaît dans `error_log` et `plugins list`.
- Les contraintes s'écrivent comme `requires.Nomen` : `>=1.4`, `^1.4`, `~1.4.2`; une chaîne vide signifie n'importe quelle version.
- Les intégrations qui « fonctionnent s'il est présent et tournent bien sans lui » n'ont pas leur place ici; décidez avec `class_exists` / hooks.

## requires.message

Facultatif, un morceau de NomenCode expliquant pourquoi ces plugins sont nécessaires. La page `/special/plugins` de l'administration le rend comme texte descriptif; sans lui : avec des dépendances, des étiquettes d'état sont listées (activé / non installé / version trop ancienne / échec de chargement), et sans dépendances, « Aucun prérequis de plugin » s'affiche.

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` s'écrit comme phrase source en anglais et passe par `t()` avant le rendu; pour le traduire, copiez toute la phrase (y compris la syntaxe `{}`) dans le `i18n/<langue>.json` propre du plugin. La syntaxe est dans [NomenCode](../nomencode.nomen).

## nomenCode

Un plugin peut enregistrer sa propre syntaxe NomenCode sans toucher au noyau. Une fois installé, activé et avec l'autoload branché, le noyau l'enregistre à partir de ce tableau :

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags` : `{ref}...{/ref}`, callback `($inner, $context)`.
- `functions` : `{references}` / `{references:arg|arg}`, callback `($args, $context)`.
- `directives` : `@cite|...`, valeurs identiques aux options de `NomenCode::registerDirective()`; pour une utilisation nue, écrivez `"bare": true`.
- Un callback renvoyant une chaîne est échappé comme texte brut; renvoyer `['html' => ...]` l'affiche tel quel.
- Vous pouvez aussi appeler `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` directement dans `boot`; même effet. La syntaxe est dans [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- Les noms de capacités utilisent des lettres minuscules, des chiffres et des points; un préfixe de plugin (`bookmarks.`) est recommandé pour éviter les collisions avec le noyau ou d'autres plugins.
- `label` / `description` sont des clés de dictionnaire, passées par `t()` au rendu.
- `defaults` ne remplit que les vides où personne n'a statué : les règles écrites dans l'administration et `config/permissions.php` le surpassent toutes les deux. Une mise à niveau de plugin qui change les valeurs par défaut ne revient pas silencieusement sur les choix du propriétaire.
- L'évaluation repose toujours uniquement sur les capacités : dans le middleware de route, écrivez `['can:bookmarks.manage']`, ou dans le code `Gate::can('bookmarks.manage')`. Pour n'importe quelle capacité, utilisez `Gate::canAny()` / `Gate::userCanAny()` ou le middleware `can:a|b`.
- L'évaluation de propriété s'appelle dans `boot` via `Permissions::register('bookmarks.edit', [...], $checker)`, ou directement via `Permissions::owns()`.
- Le hook de filtre `gate.groups` peut ajouter ou retirer des groupes à l'utilisateur selon une source externe ; `permissions.changed` se déclenche après modification des règles, rôles, groupes personnalisés et appartenances des utilisateurs, pour vider le cache ou synchroniser avec des systèmes externes. Les deux ne s'utilisent que dans le code d'extension côté serveur.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Clé | Description |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Utilisé quand aucune valeur n'a été stockée; une valeur invalide retombe sur le défaut du type et est journalisée |
| `label` / `description` | Clés de dictionnaire |
| `required` | Refuse l'enregistrement quand la soumission est vide |
| `secret` | Non réaffiché dans les exports de l'administration; seul un masque apparaît |
| `min` / `max` | Plage pour les champs numériques |
| `max_length` | Longueur de troncature pour les chaînes |
| `pattern` | La regex que la chaîne doit matcher, ex. `/^[a-z0-9-]+$/` |
| `options` | Valeurs candidates pour `enum` |

Les valeurs vivent dans `config/plugins/<slug>.settings.json`, pas dans le répertoire du plugin, donc une mise à niveau du plugin ne les écrase pas. Lecture et écriture :

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

La ligne de commande peut aussi les changer :

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- Les chemins sont relatifs au répertoire `assets/` du plugin; `styles` n'accepte que du `.css` et `scripts` que du `.js`.
- `deps` garantit l'ordre en pointant vers un autre fichier du même type; une coquille n'est que journalisée, la ressource n'est pas perdue.
- `when` est un joker de chemin, `*` matche n'importe quel caractère; sans lui, chargement sur tout le site. `/admin*` matche à la fois `/admin` et `/admin/users`.
- Plus `priority` est petit, plus la sortie est tôt; la comparaison ne se fait qu'entre ressources sans relation de dépendance.
- Vous pouvez aussi continuer d'enregistrer dynamiquement dans `boot` avec `Plugins::style()` / `Plugins::script()`; les deux se fusionnent et se dédupliquent.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- Les ids de tâche sans point reçoivent automatiquement un préfixe `<slug>.`; `every` est en secondes, minimum 30.
- `daily_at` utilise le `HH:MM` du fuseau horaire du site; choisissez soit lui, soit `every`.
- Les tâches apparaissent dans la liste des tâches de la page de réglages de l'administration et s'exécutent aussi via `php bin/nomen schedule run`.
- Pour plus de contrôle (enregistrement dynamique, tâches conditionnelles), le hook `schedule.tasks` reste disponible.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Elles ne tournent que via `php bin/nomen plugins enable/disable/upgrade/uninstall`; les requêtes normales n'y touchent pas.
- Ordre : migrations → `install` (première fois uniquement) → `enable`. `enable` reçoit un argument indiquant si c'est la première installation.
- `upgrade($from, $to)` n'est appelé que lorsque la version du manifeste change; le `$purge` de `uninstall($purge)` signifie que le propriétaire du site a demandé de vider la configuration du site.
- Une exception dans un callback interrompt l'activation / la désactivation; la liste `enabled` n'est pas écrite.
- Détails et retour en arrière dans [Cycle de vie](lifecycle.nomen).

## Erreurs courantes

| Symptôme | Cause |
| --- | --- |
| La liste des plugins affiche `activé mais chargement impossible` et le journal dit « non appelable » | Un nom de classe ou de méthode dans `hooks` est mal orthographié, ou le préfixe `autoload` ne correspond pas au `namespace` |
| Les modifications ne prennent pas effet | Les fichiers existent mais n'ont pas été ajoutés à `enabled`; ou opcache n'a pas été rafraîchi |
| `plugin.json` déclare `specialPages` et pourtant 404 | Si la casse de la clé est bonne, vérifiez si `handler` est appelable; les slugs de pages spéciales matchent en minuscules |
| La description est encore en anglais sur le site chinois | `i18n/zh-hans.json` ne contient pas cette entrée; la clé de `description` est la phrase source anglaise elle-même |

En lisant la configuration / les variables d'environnement, pour les clés où 0 est une valeur légitime (comme une borne supérieure d'interrupteur), **ne faites pas de repli avec `?:`** — en PHP, `"0"` est falsy, donc un 0 posé par l'utilisateur retombe silencieusement sur le défaut sans qu'aucune erreur ne soit visible. Utilisez `??` pour les tableaux et une vérification explicite de vacuité pour les variables d'environnement :

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
