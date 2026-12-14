<h1>Cache</h1>

Le cache est une couche d'accélération, pas un stockage de données. **Quand le cache tombe en panne, les pages ne doivent pas afficher d'erreur — elles deviennent simplement plus lentes.**

## Les quatre backends

Administration "Réglages" → "Cache":

| Valeur | Description |
| --- | --- |
| `auto` (défaut) | Redis s'il est disponible, sinon les fichiers |
| `redis` | force Redis ; bascule sur les fichiers s'il est indisponible |
| `file` | fichiers, dans `data/cache/` |
| `db` | la table de base de données `cache_items` |

Le numéro de base de données Redis provient de `redis.db` dans `config/app.php` ; `REDIS_DB` dans `.env` peut le remplacer. Quand plusieurs programmes partagent le même Redis, **attribuez une base de données différente à chaque site** : avec le même numéro de base, même un préfixe sur les clés n'évite que les suppressions accidentelles — il n'empêche pas `SCAN` / `DBSIZE` de voir les clés des autres.

Les plugins peuvent enregistrer leurs propres pilotes :

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

Un pilote implémente `Nomen\Src\Cache\Driver` (`get` / `put` / `forget` ; un échec renvoie `null`). Pour prendre en charge la vidange en un clic depuis l'administration, implémentez aussi `flush()` de `Nomen\Src\Cache\Flushable` — **en supprimant uniquement vos propres clés**.

## Chaîne de repli

```
backend sélectionné → file → none
```

Chaque repli écrit une ligne `[cache] ... indisponible` dans le journal des erreurs. `none` n'est pas un état d'erreur : tout fonctionne normalement, il effectue simplement une vraie recherche à chaque fois.

**Pourquoi revenir aux fichiers plutôt que d'abandonner** : le cache fichier n'a pas de dépendance externe et ne tombe presque jamais en panne. Si Redis tombe, le site ne doit pas tomber avec lui.

## Ce qui est mis en cache actuellement

| Contenu | Clé | TTL |
| --- | --- | --- |
| Page de version `/special/version` | `special:version:<locale>` | 60 secondes |
| Vérification de la "dernière version stable" | `update_check.latest` | 30 minutes |
| Liste des pages Pages | `pages:v<génération>:all:<public\\|drafts>` | 10 minutes |
| HTML du contenu Pages + table des matières | `pages:md:v<version>:<hash du contenu>` | 7 jours |
| Résultats de recherche (avec le plugin search installé) | `search:<sha1>` | `cache_ttl`, 300 secondes par défaut |

La page de version doit lire les manifestes des plugins / skins et les fichiers de licence ; 60 secondes de cache suffisent pour bloquer les analyses répétées. **La clé porte la locale** : elle manquait auparavant, et changer de langue rendait toute la page anglaise (corrigé en 1.3.5).

Le cache du contenu Pages est indexé par le **hash du contenu** : changer un caractère crée une nouvelle clé, et l'ancienne entrée expire d'elle-même.

## Invalidation lors des modifications de contenu

Chaque création, édition, suppression, importation et modification du menu de répertoire de Pages appelle `Cache::bump('pages')` : le numéro de génération augmente de un, et toutes les anciennes clés correspondant à `pages:v<génération>:*` ne correspondent plus immédiatement — pas besoin de les chercher une par une. La TTL n'est qu'un filet de sécurité.

Les plugins qui mettent en cache "un ensemble de données qui expire entièrement avec un changement" devraient faire de même :

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// Après la modification des données
Cache::bump('bookmarks');
```

## Vider le cache

Administration "Réglages" → "Cache" → "Vider le cache". Seules les clés sous **le préfixe de ce site** sont supprimées :

- Fichiers : supprimer `data/cache/*.cache`
- Base de données : vider `cache_items`
- Redis : `SCAN` des `nomen:cache:<hash du site>:*` puis suppression — **pas `FLUSHDB`**, d'autres programmes peuvent partager la même base

Si le backend d'un pilote de plugin n'implémente pas `Flushable`, l'administration indique que ce n'est pas pris en charge au lieu de faire semblant d'avoir vidé.

Opérations équivalentes en ligne de commande :

```bash
# Cache fichier
rm -rf data/cache/*

# Redis : uniquement le préfixe de ce site (le numéro de base est dans REDIS_DB dans .env)
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<hash du site>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Quand faut-il vider :

- Après une mise à niveau, la page de version affiche encore l'ancien numéro (attendre 60 secondes fonctionne aussi).
- Les manifestes des plugins / skins ont changé mais la page de version n'a pas changé.
- Le backend de cache a été changé ; l'ancien cache fichier n'est plus lu (vous pouvez supprimer manuellement `data/cache/`).

## Taille et récupération

Le cache ne doit jamais faire tomber le site parce qu'il est "plein". Chaque couche a sa propre limite :

| Backend | Récupération |
| --- | --- |
| `file` | chaque écriture a 1 chance sur 50 de faire le ménage : les fichiers expirés d'abord ; au-delà de `file_max_mb`, suppression des plus anciens d'abord jusqu'à 80 % |
| `db` | les lignes expirées sont supprimées à l'écriture ; les entrées de plus de 8 Mo ne sont simplement pas mises en cache |
| `redis` | chaque entrée a une TTL et Redis l'expire ; les entrées de plus de 8 Mo ne sont simplement pas mises en cache |

**La `maxmemory-policy` de Redis est un paramètre au niveau de l'instance : elle ne regarde ni les préfixes ni les bases de données.** Si l'instance est réglée sur `noeviction`, toutes les écritures échouent lorsque la mémoire est pleine (une écriture de cache qui échoue est un miss ; une écriture de session qui échoue, c'est la déconnexion). Le préfixe garantit "au nettoyage, nous ne supprimons que les nôtres", mais pas "à saturation, seuls les nôtres sont expulsés". Sur une instance partagée, réglez la politique sur `volatile-lru` (n'expulser que les clés avec TTL), ou lancez une instance Redis séparée pour ce site.

## Configuration

| Élément | Emplacement |
| --- | --- |
| Choix du backend | `site_settings.cache.backend`, administration "Réglages" |
| Limite du cache fichier | `cache.file_max_mb` dans `config/app.php` (défaut 64), ou la variable d'environnement `CACHE_FILE_MAX_MB` |
| Connexion Redis | la section `redis` de `config/app.php`, `REDIS_*` dans `.env` |
| Répertoire du cache fichier | `data/cache/` |

Quand la connexion Redis échoue, les sessions basculent aussi (`[Session] Redis indisponible, repli sur le stockage fichier`) ; ces deux jugements sont indépendants.

## L'utiliser dans les plugins

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Quatre règles :

- **Donnez aux clés un préfixe et une dimension suffisants** (`bookmarks:top`, pas `top`). Plusieurs plugins partagent un même espace de cache.
- **Fixez la TTL selon "à quel point les données anciennes sont acceptables"**, pas "plus c'est long, mieux c'est".
- **Ne mettez pas en cache ce qui doit être en temps réel** : les soldes, les vérifications de permissions et les compteurs de limite de débit ne devraient pas passer par le cache.
- **Quand un ensemble expire ensemble, utilisez `generation` / `bump`** ; n'appelez pas `forget` un par un à l'enregistrement — en oublier un, c'est de la donnée sale durable.

## Pièges

- **Locale manquante dans la clé** : les sites multilingues obtiennent des erreurs de type "page entière en anglais", et elles sont difficiles à reproduire (il faut changer de langue pour les voir).
- **Mélanger Redis et fichiers** : après un changement de backend, les anciennes clés ne sont pas lues ; ne comptez pas sur "revenir en arrière re-hit".
- **Traiter le cache comme un stockage** : ce qu'une vidange efface ne doit pas servir de source de données.
- **Deux caches écrivent chacun une copie** : ne cachez pas les mêmes données une fois dans le cœur et une fois dans le plugin — la logique d'invalidation finira par diverger.

## Liste de contrôle

- [ ] La production utilise Redis ou `auto`
- [ ] Chaque programme sur un même Redis utilise une base différente
- [ ] La politique d'une instance Redis partagée n'est pas `noeviction`
- [ ] La vidange ne supprime que le préfixe de ce site
- [ ] Toutes les clés écrites par les plugins ont un préfixe et une TTL
- [ ] Le répertoire de cache est surveillé (le cache fichier a une limite, mais le disque lui-même doit aussi être surveillé)
