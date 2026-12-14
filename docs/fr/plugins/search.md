<h1>Search：recherche sur le site</h1>

Recherche les pages de documentation publiées par mot-clé. Par défaut, il interroge la base de données et fonctionne dès l'installation ; lorsque les pages se multiplient, vous pouvez brancher Meilisearch / OpenSearch / Elasticsearch.

**Inclus dans le paquet mais désactivé par défaut** — tous les sites n'ont pas besoin d'un champ de recherche sur la page d'accueil.

## Installation

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Sans le plugin Pages, il ne trouve rien (il recherche dans la table `pages`).

## Configuration

`config/plugins/search.json` (sans ce fichier, le moteur de base de données est utilisé) :

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

La configuration complète pour passer à un moteur externe se trouve dans [backends de recherche](../integrate/search-backends.nomen).

## Routes ouvertes

| Route | Rôle |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | Page de recherche |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | Forme API |

Le point de montage est `/search` par défaut ; il peut être modifié dans le panneau via « Points d'accès ».

## Commandes

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

Avec le moteur `db`, cette commande ne fait rien (la base de données n'a pas besoin d'index).

## Comment il recherche

| Moteur | Comportement |
| --- | --- |
| `db` | Recherche dans les titres et le contenu de `pages` avec `LIKE '%词%'`, avec index et pagination |
| `meilisearch` | Pousse les documents et classe selon la pertinence de Meilisearch |
| `opensearch` / `elasticsearch` | Idem, via leurs propres API HTTP |

**Quand un moteur externe est injoignable, on retombe automatiquement sur la base de données** ; la page de recherche n'affiche pas d'erreur, seuls les résultats et la vitesse suivent la base de données. Donc si vous avez « configuré Meili mais il semble sans effet », regardez d'abord le journal des erreurs.

## Cache

Les résultats sont mis en cache pendant `cache_ttl` secondes selon « moteur + mot-clé + numéro de page + nombre par page » (par défaut 300). Après une modification du contenu d'une page, la recherche le reflète au maximum 5 minutes plus tard. Régler `0` désactive le cache.

## Pièges

- **Les brouillons ne sont pas indexés**. Seules les pages `published` sont envoyées, donc il est normal que le contenu fraîchement écrit ne soit pas trouvé.
- **Segmentation du chinois** : le moteur de base de données est `LIKE`, il correspond au chinois au sens littéral, sans segmentation nécessaire ; avec Meilisearch, il faut choisir le bon tokenizer pour le chinois, sinon le résultat est pire.
- **`--fresh` laisse un vide** : il vide d'abord, puis remplit ; pendant ce temps, la recherche est vide. Si un gros site exige zéro interruption, n'utilisez pas `--fresh` ; voir la méthode d'échange d'index dans [backends de recherche](../integrate/search-backends.nomen).
- **Il faut ajouter la page de recherche à la navigation soi-même**. Le plugin n'insère pas d'entrée dans la navigation principale ; ajoutez-en une avec le hook `nav.items`, ou laissez-la simplement hors du menu du panneau.

## Liste de contrôle

- [ ] Ajouté dans `enabled`
- [ ] Le plugin Pages est aussi activé
- [ ] `/search?q=测试` renvoie des résultats
- [ ] Le moteur externe a exécuté `search:reindex` et le nombre correspond
- [ ] La navigation contient une entrée (si souhaité)
