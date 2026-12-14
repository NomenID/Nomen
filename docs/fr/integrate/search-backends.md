<h1>Backends de recherche</h1>

Le plugin de recherche (`search`) interroge directement la base de données par défaut et fonctionne dès son installation. Quand les pages se multiplient, vous pouvez passer à Meilisearch, OpenSearch ou Elasticsearch.

**Confirmez que vous en avez vraiment besoin avant de changer de backend** : le backend base de données fonctionne encore à l'échelle de dizaines de milliers de pages (requêtes `LIKE` + index) ; passer à un backend externe, c'est un service de plus à maintenir, à sauvegarder et qui peut tomber.

## Configuration

`config/plugins/search.json` :

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<clé-de-recherche>",
        "index": "nomen_pages"
    }
}
```

| Clé | Description |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Résultats par page, 1–50, défaut 10 |
| `cache_ttl` | Cache des résultats en secondes, défaut 300 ; `0` désactive le cache |
| `<engine>` | Paramètres de connexion du backend correspondant |

Paramètres de chaque backend :

| Backend | Clés |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` peut se passer de la barre oblique finale ; le code s'en charge. `index` vaut `nomen_pages` par défaut.

**Si le backend est mal configuré ou injoignable, on retombe automatiquement sur la base de données** ; la page de recherche n'affiche pas d'erreur, elle est seulement plus lente. Donc si "Meili est configuré mais semble sans effet", regardez d'abord le journal des erreurs.

## Construire l'index

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Sans `--fresh` : seuls les nouveaux documents sont ajoutés (écrits par écrasement selon le slug).
- Avec `--fresh` : **d'abord tous les documents de l'index homonyme sont vidés**, puis l'ensemble complet est poussé.

Quand `engine` est `db`, cette commande ne fait rien et vous dit directement qu'aucun index n'est nécessaire.

## La fenêtre d'une reconstruction complète

`--fresh` signifie "vider sur place puis remplir" : entre le vidage et la fin, la recherche ne renvoie rien. Avec seulement quelques centaines de pages, c'est l'affaire de secondes ; avec des dizaines de milliers, cela peut prendre des dizaines de secondes.

**Si le site est grand et que vous ne voulez pas d'interruption**, n'utilisez pas `--fresh` ; faites-le en deux étapes :

1. Créez à la main un nouveau nom d'index dans Meilisearch (p. ex. `nomen_pages_new`), pointez le `index` de `config/plugins/search.json` vers lui et exécutez une fois `search:reindex` sans `--fresh` (le nouvel index est de toute façon vide).
1. Une fois terminé, remettez `index` au nom réel, échangez atomiquement avec `POST /swap-indexes` de Meilisearch, puis supprimez l'ancien index.

**Les sites dont le disque ne peut pas contenir les deux copies "ancienne + nouvelle" doivent décider eux-mêmes** : `--fresh` laisse une fenêtre vide, et le swap demande de l'espace en plus.

## Où vit Meilisearch

Sur une machine avec des disques mécaniques, **l'index doit aller sur un disque rapide**. Mesuré : mettre l'index LMDB de Meilisearch sur un disque lent a fait passer la latence de recherche de 60 ms à 9,6 secondes. Les journaux et sauvegardes en accès séquentiel vont bien sur un disque lent ; les données à forte lecture aléatoire, non.

```bash
# confirmer le répertoire de données
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

En production, donnez à Meilisearch au moins son propre processus et un `master_key` ; pour `api_key`, utilisez une clé de recherche en lecture seule et ne mettez jamais l'admin key dans la configuration du plugin — le plugin n'a besoin que d'écrire des documents et de chercher.

## Que met-on dans l'index

Le plugin pousse **les pages publiées de Pages** : titre, résumé, corps en texte brut, slug et heure de mise à jour. Si la page de recherche ne trouve rien du tout après `--fresh`, vérifiez dans cet ordre :

1. Si la page est `published` (les brouillons n'entrent jamais dans l'index).
1. Si le nombre de lignes de la sortie de `search:reindex` correspond au nombre de pages de la zone d'administration.
1. Si le nom de `index` dans le backend correspond à la configuration (casse, et s'il s'est glissé un espace en trop).

## La page de recherche

Le point de montage est `/search` par défaut et se modifie dans les "Points de connexion" de la zone d'administration. La chaîne de requête est `?q=` et le numéro de page `?page=`.

Vous pouvez aussi utiliser l'API du site :

```
GET /nomen-api?action=query&list=search&srsearch=<mot-clé>
```

Les résultats portent un champ `engine` qui indique quel backend a répondu cette fois — utile pour résoudre les problèmes.

## Cache

`cache_ttl` vaut 300 secondes par défaut. Les résultats de recherche sont mis en cache par "backend + mot-clé + numéro de page + quantité par page", donc :

- Après une modification du contenu d'une page, la recherche ne le reflète qu'au bout de 5 minutes au plus ; nettoyez le cache pour le voir immédiatement.
- Le backend du cache est celui commun au site (Redis / fichiers / base de données) ; sans Redis, il atterrit dans des fichiers.

## Liste de contrôle

- [ ] `engine` est bien orthographié
- [ ] `host` est joignable depuis ce site (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` est une clé de recherche, pas la master key
- [ ] `search:reindex` a été exécuté et les nombres correspondent
- [ ] Sur un grand site, la marge disque et la fenêtre vide ont été confirmées acceptables avant de reconstruire
- [ ] La durée du cache a été ajustée à la fréquence de mise à jour du contenu
