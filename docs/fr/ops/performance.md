<h1>Performances et capacité</h1>

Le coût d'une requête tient principalement à quatre choses : le démarrage de PHP et le chargement du framework, les requêtes de base de données, les modèles et les hooks, et les services externes (Redis / recherche / SMTP). Optimisez dans cet ordre ; le gain va du plus élevé au plus faible.

## Mesurer d'abord

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Journal des requêtes lentes de la base de données (MySQL) :

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

PHP doit analyser tous les fichiers à chaque requête. Avec opcache, le résultat de la compilation reste en mémoire ; **c'est l'optimisation au meilleur rapport qualité-prix**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` signifie que les modifications de fichiers prennent effet en 2 secondes au maximum ; **pas de reload nécessaire lors du déploiement**. Si vous le désactivez (`=0`), les performances sont un peu meilleures, mais il faut recharger PHP-FPM à chaque changement de code ; sinon, c'est le fameux « ça a changé, mais ça ne se voit pas ».

```bash
php -i | grep opcache
```

## Redis

Les sessions et le cache peuvent tous deux reposer sur Redis. Si Redis tombe, on retombe sur les fichiers, mais les écritures concurrentes dans le cache de fichiers s'attendent mutuellement sur des verrous ; la différence se fait sentir en forte concurrence.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Un taux de succès durablement inférieur à 80 % indique un problème de conception des clés de cache (TTL trop court, clés trop fragmentées) ; ajouter du cache ne sert à rien.

Si vous partagez l'instance Redis, réglez `maxmemory-policy` sur `volatile-lru`. `noeviction` refuse carrément l'écriture quand la mémoire est pleine : un cache qui ne peut pas écrire n'est qu'un miss ; **une session qui ne peut pas écrire, c'est une déconnexion**. Chaque site utilise un `REDIS_DB` différent ; ne vous entassez pas dans la même base.

## Base de données

| Problème | Symptôme | Traitement |
| --- | --- | --- |
| Index manquant | Les pages de liste ralentissent au fil de la pagination | Créer un index selon le `WHERE` / `ORDER BY` |
| `LIKE '%mot%'` | Recherche lente (moteur par défaut du plugin de recherche) | Passer à Meilisearch au-delà de 10 000 pages |
| `COUNT(*)` sur grandes tables | Total de pagination lent | Mettre le total en cache, ou passer à « il y en a plus » |
| Requêtes N+1 | Des centaines de requêtes sur les pages de liste | Tout ramener d'un coup avec un `IN (...)` |

Vérifier si l'index est réellement utilisé :

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

Si `type` vaut `ALL`, c'est un balayage complet de la table.

## Disque : lecture aléatoire et lecture/écriture séquentielles sont deux choses différentes

Deux disques sur la même machine : l'écriture séquentielle peut être rapide sur les deux, **mais la lecture aléatoire peut différer de plusieurs dizaines de fois** :

| Scénario | Où le mettre |
| --- | --- |
| Journaux, sauvegardes, archives | Le disque lent convient (écriture séquentielle) |
| Base de données, index de recherche | Doit être sur le disque rapide (lecture aléatoire intensive) |

Données mesurées : en mettant l'index Meilisearch sur le disque lent, la même requête est passée de **60 ms à 9645 ms** ; remis sur le disque rapide, elle est immédiatement revenue à 46 ms.

Pour mesurer la vitesse réelle d'un disque (**`iflag=direct` est obligatoire**, sinon on lit le cache de pages et les deux disques semblent ultra rapides) :

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Ne vous fiez pas à `/sys/block/*/queue/rotational` : sur une machine virtuelle, cette valeur est souvent inversée.

## Mémoire

**Ne jugez pas avec le `used` de `free` ni avec la somme des RSS de `ps`** : les bibliothèques partagées et opcache sont comptés deux fois, le chiffre est gonflé de deux à trois fois.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` au-delà de 10, c'est vraiment tendu. Un usage élevé du swap alors que `so` dans `vmstat` est à 0, ce ne sont que des pages froides du pic historique ; **ne les nettoyez pas avec `swapoff -a`** — si la mémoire disponible ne peut pas contenir ces pages, c'est un OOM direct.

## Concurrence

`pm.max_children` de PHP-FPM fixe la limite de concurrence. Valeur d'expérience :

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

L'occupation réelle par processus se calcule en Pss (pas en RSS). Trop grand → mémoire épuisée ; trop petit → les requêtes font la queue (502 / 504).

## Artefacts frontend

`public/assets/dist/` contient le JS/CSS compilé. Il est fourni dans le paquet de version ; pas besoin de compiler sur place.

- Si vous modifiez le code source de `frontend/`, lancez `npm run build`.
- Les ressources statiques portent `?v=` ; en cas de modification, changez le numéro de version.
- N'excluez pas `dist/` de la sauvegarde en vous disant « c'est reconstruisible, donc pas grave » — le serveur n'a pas node installé, pas moyen de reconstruire.

## Référence de capacité

| Échelle | Recommandation |
| --- | --- |
| Quelques centaines d'utilisateurs, quelques milliers de pages | Une machine 2C4G + SQLite ou MySQL, le cache de fichiers suffit |
| Des dizaines de milliers d'utilisateurs, cent mille pages | 4C8G + MySQL + Redis, Meilisearch pour la recherche (sur disque rapide) |
| Au-delà | Base de données et recherche sur des machines séparées, avec un CDN devant |

**Mesurez d'abord, passez à l'échelle ensuite**. Ajouter de la mémoire et passer à un disque rapide est souvent plus efficace que de changer d'architecture, et « passer en microservices » n'apporte rien à cette échelle.
