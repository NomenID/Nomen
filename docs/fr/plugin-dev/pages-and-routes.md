<h1>Pages et routes</h1>

Un plugin peut exposer des adresses de trois manières, chacune avec un usage différent :

| Méthode | Adresse | Usage |
| --- | --- | --- |
| Page spéciale | `/special/<slug>` | Pages d'état, pages d'information, pages de vérification destinées aux administrateurs |
| Point de montage + route | Tu la définis toi-même ; par défaut `/example` | L'entrée principale du plugin ; l'administrateur du site peut modifier le chemin |
| Enregistrer uniquement une route | Chemin fixe | Interfaces internes, sorties de ressources, adresses de callback |

## Page spéciale

Il suffit de la déclarer dans le manifeste, pas besoin d'écrire de route :

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

Le slug peut contenir des barres obliques : `"pages/allpages"` correspond à `/special/pages/allpages` ; aucun préfixe propre au plugin n'est requis.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- Le gestionnaire renvoie une **chaîne HTML** ; le noyau la place dans le gabarit `templates/special.php` (le titre et le fil d'Ariane sont gérés par ce gabarit).
- `access` vaut `public`, `auth`, `admin` ou `can:bookmarks.manage` (pour plusieurs, `can:a|b`). `auth` renvoie 302 vers la page de connexion avec l'URL de retour si l'on n'est pas connecté ; `admin` bloque aussi les non-administrateurs ; `can:` exige d'être connecté et d'avoir la capacité correspondante.
- `styles` est une liste d'adresses de feuilles de style supplémentaires, présentes dans le \<head\> de la page ; les fichiers de style sont servis par toi via une route ou un point de montage.
- `title` s'écrit comme phrase originale en anglais et passe par `t()` au moment du rendu.

L'avantage des pages spéciales, c'est que tu n'as rien à gérer : adresse fixe, aucune place dans la navigation, et le gabarit est cohérent avec la skin du site. **Si tu peux utiliser une page spéciale, ne crée pas ta propre route.**

## Point de montage + route

Le point de montage déclare « quelle adresse publique ce plugin occupe » ; l'administrateur du site peut la voir et la modifier dans la page « Points d'accès » du panneau d'administration :

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` désigne le nom de clé dans `config/plugins/<slug>.json`. Quand l'administrateur change le chemin, il l'écrit dans ce fichier et le plugin le relit :

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` renvoie `null` si le plugin n'est pas installé ; au sein de ton propre site, tu peux simplement retomber sur la valeur par défaut.

Les routes doivent être enregistrées dans `boot`, le chemin étant pris depuis `basePath()` :

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Paramètres de chemin

`{name}` correspond à un segment (sans `/`) ; `{path:.*}` correspond à plusieurs segments. Les paramètres sont passés au gestionnaire par leur **nom** :

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

Le nom doit correspondre exactement à celui entre `{}`. Écrire `$name` alors que la route contient `{slug}` provoque une erreur de paramètres.

Deux façons de l'écrire :

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

Le troisième argument est un tableau de middlewares :

| Nom | Effet |
| --- | --- |
| `auth` | Non connecté : 302 vers `/login`, avec l'adresse de retour |
| `admin` | En plus de `auth`, exige d'être administrateur, sinon 403 |
| `can:<capacité>` | Exige que l'utilisateur actuel possède cette capacité, sinon 403 ; pour plusieurs, `can:a\|b`, une seule suffit |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

Dans les gestionnaires POST, tu dois valider toi-même le CSRF (`Csrf::verify()`) ; la couche de routage ne le fait pas.

## Deux garde-fous globaux

Les deux garde-fous (e-mail non vérifié et « mode de récupération ») s'exécutent avant les routes :

- Un compte avec un e-mail non vérifié est redirigé (302) vers `/activate`. Les pages de plugin ne figurent pas dans la liste blanche, **ne compte donc pas sur la possibilité d'offrir des pages aux utilisateurs non vérifiés**.
- Quand le mode de récupération est actif, les pages ordinaires sont bloquées, mais les interfaces POST du plugin restent accessibles. Si tu dois vraiment bloquer quelque chose, décide toi-même :

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Ordre des routes

Les routes de plugin sont enregistrées **avant** celles du noyau ; un chemin exact identique est écrasé par le noyau. Donc :

- un plugin ne peut pas écraser une adresse (c'est voulu) ;
- une route générique trop large (par exemple `/{path:.*}`) intercepte toutes les adresses du noyau ; ne fais pas ça.

## Ressources statiques

Deux possibilités :

1. Le répertoire `assets/` + `/plugin-assets/<slug>/<path>` ; le noyau l'a déjà enregistré, il suffit de déclarer les styles :

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Enregistrer ta propre route pour servir des fichiers (quand il faut vérifier les permissions, ou quand le fichier n'est pas dans `assets/`). Le `/plugin-assets/` du noyau ne sert que les types de la liste blanche (css, js, images, polices, json) et le chemin ne peut pas sortir de `assets/`.

Les détails figurent dans [Gabarits et ressources](templates-and-assets.nomen).

## Un exemple complet

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` utilise le layout par défaut du site ; si tu veux que le plugin embarque son propre layout, écris `'@<slug>/<布局名>'` ; la skin peut toujours le remplacer.
