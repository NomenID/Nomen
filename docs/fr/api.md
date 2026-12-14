<h1>API du site</h1>

`/nomen-api` est une interface en lecture seule permettant aux programmes de lire des données ; les paramètres suivent la convention de MediaWiki : `action=query` avec `meta` / `list` / `titles`. La réponse est toujours du JSON, avec une forme fixe `{...}` ; aucune négociation avec les en-têtes de la requête.

## Utilisation de base

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
```

| Paramètre | Description |
| --- | --- |
| `action` | `query` / `help` / actions enregistrées par les plugins ; sans valeur, équivaut à `help` |
| `format` | Seul `json` est accepté (les autres valeurs donnent 400) |
| `meta` | Module d'informations au niveau du site |
| `list` | Module de listes ; accepte `limit` / `offset` |
| `titles` / `prop` | Récupère des champs par titre ; plusieurs valeurs séparées par `\|` |

**Les paramètres de type tableau sont ignorés** (comme `?x[]=1`) ; toutes les valeurs sont traitées comme des chaînes.

## Modules principaux

| Module | Forme | Contenu |
| --- | --- | --- |
| `meta=siteinfo` | query | Nom du site, adresse, langue, version, skin, liste des plugins |
| `meta=version` | query | Version du programme, version de PHP, type de base de données |
| `list=allpages` | query | Pages Pages publiées (nécessite le plugin Pages) |
| `prop=info` | titles | Métadonnées de la page |
| `prop=content` | titles | Contenu de la page (Markdown) |

`allpages` / `info` / `content` sont enregistrés par le plugin Pages ; sans Pages, ces trois-là n'existent pas.

## Limites de débit et permissions

- **120 requêtes par minute par IP sur tout le site** ; au-delà, 429 + `Retry-After`.
- Les modules ont deux niveaux de permission : `public` (anonyme) et `admin` (session administrateur, ou jeton OAuth Bearer d'un administrateur).
- Un module de plugin dont le nom de permission est mal orthographié renvoie **directement 500** ; il n'est pas autorisé par défaut.

## Interrupteur général

`api.nomen_api` se trouve dans les Réglages de la zone d'administration, activé par défaut. Une fois désactivé, tout `/nomen-api` répond 404, y compris les modules enregistrés par les plugins.

Si le site utilise des programmes externes pour dialoguer avec cette interface, confirmez avant de la désactiver.

## Erreurs

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Signification |
| --- | --- |
| `badvalue` | Paramètre invalide (par exemple `format=xml`) |
| `nosuchaction` | Cette action n'existe pas |
| `ratelimited` | Limite de débit atteinte |
| `api-disabled` | L'interrupteur général est coupé |
| `permissiondenied` | Un administrateur est requis |

## Ajouter vos propres modules

Voir [Développement de plugins / API du site](plugin-dev/api.nomen).

## Sur les sites sans réécriture d'URL

L'adresse devient :

```
/index.php?page=nomen-api&action=query&list=allpages
```

La partie `page=nomen-api` est la route ; les paramètres suivants fonctionnent comme en mode normal.

## Version et flux de versions

Ce sont deux petites interfaces, indépendantes de `/nomen-api` :

| Point de terminaison | Description |
| --- | --- |
| `GET /api/version` | La version réellement exécutée par ce site (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | Flux officiel des versions, fourni par le plugin `official` du site officiel ; les sites normaux ne l'ont pas par défaut |

Le flux de versions renvoie :

```json
{
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

`priority` est `security` / `critical` / `normal` / `feature`. Les règles de l'actualisation automatique sont décrites dans [Actualisation automatique](ops/auto-update.nomen).

## Pièges

- **`formatversion`** : la forme de la réponse est fixée au style de `formatversion=2` (tableau d'objets) ; le paramètre `formatversion` n'est pas reconnu.
- **`continue`** : si la liste ne tient pas entièrement, `continue` est fourni ; le client l'utilise pour paginer, ne calculez pas l'offset vous-même.
- **Trop de titres à la fois dans `titles`** : quelques dizaines ne posent pas de problème ; plus d'un millier provoque un timeout — procédez par lots.
- **Modules `admin` avec jeton OAuth** : le jeton doit avoir été émis par un compte administrateur ; le jeton d'un utilisateur normal donne aussi 403.

## Liste de contrôle

- [ ] `action=help` peut lister les modules
- [ ] Les programmes externes utilisent `/nomen-api` au lieu de lire directement la base de données
- [ ] La limite de débit est suffisante (120 requêtes/minute/IP)
- [ ] On a communiqué avant de couper l'interrupteur général
- [ ] Les modules contenant des données privées sont tous marqués `admin`
