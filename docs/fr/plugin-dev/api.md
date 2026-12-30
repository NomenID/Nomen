<h1>API du site</h1>

`/nomen-api` est une interface en lecture seule permettant à des programmes externes de récupérer des données ; les paramètres suivent la convention de MediaWiki : `action=query` plus `meta` / `list` / `titles`. Le cœur fournit les modules informations du site et version ; les modules liés aux pages sont enregistrés par le plugin Pages — les autres plugins peuvent de la même façon attacher leurs modules dans `boot`.

## Enregistrement

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

Les quatre méthodes d'enregistrement partagent la même signature : `(name, callback, access, description, parameters)`. `parameters` associe un nom de paramètre à une description en anglais et apparaît tel quel dans `action=help` ; rédigez descriptions et messages d'erreur en anglais — la sortie de l'API n'est pas traduite. L'accès a trois valeurs :

| Valeur | Qui peut lire |
| --- | --- |
| `public` | N'importe qui peut lire, même anonyme |
| `admin` | Session administrateur, ou `Authorization: Bearer` avec un jeton OAuth administrateur |
| Nom d'une capacité, p. ex. `users.manage` | Le compte associé à la session ou au jeton possède cette capacité (enregistrée d'abord avec `Permissions::register()`) |

**Un nom de permission mal écrit renvoie directement un 500**, il n'est pas traité comme public. C'est voulu : les erreurs de contrôle des permissions doivent être bruyantes.

Les noms de capacités s'enregistrent dans le `boot()` du plugin ; une colonne supplémentaire apparaît alors sur la page « Permissions » de l'administration, et l'administrateur du site décide à quel groupe l'attribuer :

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Les quatre types de modules

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

Le tableau renvoyé sert directement de corps de réponse.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

Le tableau renvoyé est incorporé dans `query`. Une clé `continue` est remontée au niveau supérieur (comme chez MediaWiki) ; le client s'en sert pour paginer.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

Le cœur compose `query.pages` dans l'ordre de `titles` ; les entrées absentes de la réponse sont marquées `missing`. **L'ordre est garanti par le cœur** ; vous n'avez qu'à fournir le tableau.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Fusionné dans le même niveau de `query`, convient aux « petites statistiques à l'échelle du site ».

## Paramètres

`$params` contient les paramètres bruts fusionnés (`$_GET` + `$_POST`) ; analysez et bornez vous-même `limit`, `offset`, etc. **Ne supposez pas que les clés absentes existent** — donnez-leur toutes une valeur par défaut. Seul un rappel `prop` reçoit le tableau `titles` découpé (sur `|`).

Limitez vous-même `limit`. Ne laissez pas une seule requête tirer toute la table — l'API est publique, elle sera sondée.

## Erreurs

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

La sortie est uniforme :

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` appelle directement `exit`, donc plus besoin de `return`.

## Opérations d'écriture

Le cœur ne gère que la**lecture**. Pour proposer une interface d'écriture, faites vos propres contrôles :

- Session + CSRF : `Api::requireAdmin()` gère la permission ; vérifiez vous-même le CSRF avec `Csrf::verify()`
- Jeton Bearer : concevez le vôtre, ne réutilisez pas les jetons d'autres comptes dans `oauth_access_tokens`

Placer une interface d'écriture sur `/nomen-api` demande réflexion : son interrupteur général est prévu pour des « données en lecture seule » ; si l'administrateur du site le coupe, vos interfaces d'écriture disparaissent avec lui. Si vous avez besoin d'opérations d'écriture, une route ordinaire séparée est généralement plus claire.

## Interrupteur général

Dans « Paramètres » de l'administration se trouve `api.nomen_api`, activé par défaut. Une fois coupé, tout `/nomen-api` répond 404, y compris les modules que vous avez enregistrés.

`action=help` liste chaque module installé avec sa description, son accès et la documentation de ses paramètres — **rédigez la description (quatrième argument) et la documentation des paramètres (cinquième argument) en anglais** ; descriptions et messages d'erreur ne passent pas par `t()`.

## Essayer

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Sans URLs propres en local, le chemin est `/index.php?page=nomen-api&action=...` (voir [mode sans URLs propres](../config.nomen)).

## Liste de contrôle

- [ ] Chaque module a une description compréhensible dans `action=help`
- [ ] `limit` a un plafond
- [ ] `titles` ne plante pas avec 200 valeurs d'un coup (requêter par lots)
- [ ] Les modules publics ne divulguent aucune donnée personnelle (ni e-mail, ni IP, ni identifiants internes)
