<h1>API du site</h1>

`/nomen-api` est une interface en lecture seule permettant aux programmes de lire des données ; les paramètres suivent la convention de MediaWiki : `action=query` avec `meta` / `list` / `titles`. La réponse est toujours du JSON, avec une forme fixe `{...}` ; aucune négociation avec les en-têtes de la requête. Toutes les descriptions de l'aide, des modules et des erreurs sont toujours en anglais, quelle que soit la langue du site.

## Utilisation de base

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | nom du site, adresse, langue, version, logo |
| `meta=version` | query | version du programme (`product` / `version` / `url`) |
| `list=allpages` | query | Pages Pages publiées (nécessite le plugin Pages) |
| `list=search` | query | rechercher les pages publiées (nécessite le plugin Search) |
| `prop=info` | titles | Métadonnées de la page |
| `prop=content` | titles | corps de la page avec `contentmodel` (`markdown` ou `nomencode`) |
| `prop=revisions` | titles | historique de la page (nécessite le plugin Pages) |

`allpages` / `info` / `content` / `revisions` sont enregistrés par le plugin Pages, `search` par le plugin Search ; sans le plugin, ses modules n'existent pas. `meta=siteinfo` accepte dans `siprop` : `general` / `extensions` / `skins` / `rights` ; `rights` renvoie aussi `groups`.

Les entrées de `allpages` et `info` contiennent `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` et `updated_at`. `prop=revisions` renvoie les versions de la plus récente à la plus ancienne ; `content=1` ajoute le corps et le format de chaque version. La visibilité de l'historique suit le réglage `history` de Pages.

## Limites de débit et permissions

- **120 requêtes par minute par IP sur tout le site** ; au-delà, 429 + `Retry-After`.
- L'accès peut être `public` (tout le monde), `admin` (session d'administrateur ou jeton OAuth Bearer d'administrateur), ou un nom de capacité comme `users.manage` (le compte de la session ou du jeton OAuth doit posséder cette capacité).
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
| `badvalue` | paramètre invalide (par exemple `format=xml`) |
| `missingparam` | un paramètre requis est manquant |
| `nosuchaction` | cette action n'existe pas |
| `unknownmodule` | ce module meta / list / prop n'existe pas |
| `toomanyvalues` | trop de titres dans une seule requête |
| `ratelimited` | limite de débit atteinte |
| `api-disabled` | interrupteur principal désactivé |
| `permissiondenied` | permissions insuffisantes |
| `internalerror` | un plugin a écrit un nom de permission ou un niveau d'accès incorrect |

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
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` est trié du plus récent au plus ancien ; `support` est classé par version mineure.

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
