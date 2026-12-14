<h1>Pages : documentation du site</h1>

Écrivez des pages Markdown dans votre site, sans héberger un site de documentation séparé. Il est monté sur `/w` par défaut.

## Installation

Fourni avec le paquet, activé par défaut :

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Configuration

`config/plugins/pages.json` :

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` est le point de montage. La page « Points de montage » du panneau d'administration permet aussi de le modifier (elle édite le même fichier). Le plugin fait retomber `/` et les valeurs vides sur `/w`, donc ne comptez pas dessus pour placer la documentation à la racine du site — cela entrerait en collision avec la page d'accueil.

## Les routes qu'il ouvre

| Route | Qui | Rôle |
| --- | --- | --- |
| `GET /w` | Public | Index des répertoires, liste les pages groupées par répertoire |
| `GET /w/{slug}` | Public | Page unique ; les slugs acceptent l'imbrication (`local-docs/install`) |
| `GET /w/{slug}/edit` | Admin | Éditeur Markdown (un ancien formulaire rendu côté serveur ; le panneau d'administration est maintenant une SPA) |
| `POST /w/{slug}/edit` | Admin | Enregistrer |
| `POST /w/{slug}/delete` | Admin | Supprimer |
| `POST /w/-/nav` | Admin | Enregistrer la barre latérale |
| `GET /w/sitemap` | Public | Le sitemap de la documentation (généré automatiquement ; `/w/sitemap.xml` est un alias) |
| `GET /w/assets/pages` | Public | La feuille de style de la documentation |

Dans le panneau d'administration, il se trouve sous « Contenu » : trois onglets « Tous / Publiés / Brouillon », plus une page « Répertoires » qui gère la barre latérale et les entrées de répertoire.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) est généré à partir des pages publiées dans la base, donc rien à mettre à jour à la main après la création, la modification ou la suppression d'une page. Les brouillons n'apparaissent jamais ; la page `index` d'un répertoire est émise à l'adresse du répertoire (`/w/local-docs`), et `/w/local-docs/index` n'est conservé que si le répertoire a lui-même une page de ce nom. Les entrées de page portent `lastmod`, et la réponse porte `ETag` et `Cache-Control: public, max-age=...` (plafonné à 3600 secondes).

`sitemap` est activé par défaut ; `sitemap_interval` est l'intervalle de régénération (en secondes, 60–86400, défaut 3600). Après une création, une modification, une suppression ou un import de page, la clé de cache change avec lui, donc la requête suivante régénère le sitemap — l'ancien n'est jamais servi périmé.

Si le site a [des tâches planifiées](../ops/schedule.nomen) configurées, `pages.sitemap` le pré-génère selon `sitemap_interval` ; les sites sans cron le calculent à la demande et le mettent en cache pour la même durée. Passer `sitemap` à `false` fait renvoyer un 404 à `/w/sitemap`, et le `/sitemap.xml` du cœur émet aussi un `urlset` vide.

Le `/sitemap.xml` à la racine du site est fourni par le cœur et sert d'index qui pointe vers ce sitemap de documentation ; `/robots.txt` y pointe déjà aussi.

## Mise en cache

La liste des pages est mise en cache 10 minutes ; le HTML du corps et le sommaire de la page sont mis en cache par hachage du corps pendant 7 jours ; le sitemap est mis en cache pour `sitemap_interval` (défaut 1 heure, rafraîchi par la tâche planifiée, calculé à la demande avec la même durée de cache si une requête n'en trouve pas). Créer, modifier, supprimer, importer ou changer le menu des répertoires incrémente le numéro de génération, donc les anciennes clés ne font plus mouche immédiatement ; changer un seul caractère du corps donne un nouveau hachage. « Réglages → Cache → Vider le cache » dans le panneau d'administration efface tout.

## Données

Deux tables, créées par le plugin lui-même (`CREATE TABLE IF NOT EXISTS` ; aucune migration nécessaire) :

| Table | Ce qu'elle stocke |
| --- | --- |
| `pages` | Pages : slug, titre, corps (Markdown), statut, ordre de tri, résumé, date de mise à jour |
| `page_menus` | Entrées de répertoire : chemin, titre, résumé, ordre de tri, `mode` (`auto` / `manual`) |

Les colonnes de `page_menus` sont **complétées automatiquement** : à la première visite après la mise à niveau d'un ancien site vers 1.2.0, le plugin exécute son propre `ALTER TABLE` pour ajouter `title` / `summary` / `sort_order` / `mode` — pas de migration manuelle.

## Deux modes de barre latérale

- `manual` : une liste d'entrées écrite à la main dans le panneau d'administration ; les anciens sites ont ce mode par défaut et le comportement n'a pas changé.
- `auto` : généré à la volée à partir de l'arbre des slugs. Les sous-répertoires forment un groupe, **seule la chaîne contenant la page courante est dépliée**, les autres sont repliées ; les feuilles sont triées par `sort_order` puis par titre. Le titre du groupe est un lien vers le premier document du groupe (la page `index` est privilégiée) — sans JavaScript il navigue directement, avec JavaScript un clic ne fait que déplier ou replier, et Ctrl / clic central ouvre toujours un nouvel onglet.

Après le passage à auto, les pages ajoutées apparaissent automatiquement dans la barre latérale, plus besoin d'en ajouter une à la main.

## Navigation de lecture

- **Sommaire de la page** : les titres h2 / h3 du corps génèrent un sommaire, affiché dans la colonne de droite sur les écrans larges et replié en un bloc « Sur cette page » dépliable au-dessus du corps sur les écrans étroits ; les pages sans h2 / h3 n'affichent rien. Chaque titre a une ancre (`## 安装` → `#安装`), pour pouvoir créer un lien direct vers une section.
- **Fil d'Ariane** : une ligne au-dessus du corps, `文档 / 目录 / 子目录 / 当前页`. Le nom du répertoire vient du titre de son entrée de répertoire ; s'il n'y en a pas, le titre de la page `index` du répertoire est utilisé, et s'il n'y en a toujours pas, les traits d'union du slug deviennent des espaces.
- **Précédent / Suivant** : ordonnés selon la barre latérale courante (identique pour auto et les menus écrits à la main) ; les pages sans entrée de barre latérale sont ordonnées par `sort_order` dans leur répertoire.
- **Replier la barre latérale** : sur les écrans larges, la barre latérale de gauche et la colonne de sommaire de droite ont chacune un « Masquer » ; une fois repliées, un petit bouton au-dessus du corps les rouvre. L'état replié est conservé dans un cookie (`nomen_docs_panes`) et survit aux changements de page et aux rafraîchissements. Sous 1080px, les deux boutons ne sont pas affichés.

## Importer du Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` est le préfixe de chemin de l'import dans le site et détermine le slug (`local-docs/install`).
- Pour le titre, `title` du frontmatter gagne ; sinon, le premier H1 du corps est utilisé (cette ligne est retirée du corps) ; si aucun des deux n'existe, le nom de fichier est utilisé.
- `--update` écrase les pages existantes ; sans lui, seules les pages manquantes sont ajoutées et les pages modifiées sur le site ne sont jamais écrasées. Quand un fichier n'a pas de `sort:`, l'ordre défini sur le site est conservé.
- Les répertoires sont **récursifs** : ne placez pas dans un répertoire importé des répertoires que vous ne voulez pas importer (par exemple, ne mettez pas de notes internes sous `docs/`).
- Les liens `.md` relatifs sont réécrits automatiquement en `/w/<前缀>/xxx` ; les références qui sortent du répertoire doivent utiliser des adresses absolues, sinon ce sont des liens morts.

## Modèles et skins

Les modèles de corps (`templates/page.php` et `templates/index.php`) vivent dans le répertoire du plugin et sont **chargés par un `require` direct, donc les skins ne peuvent pas les surcharger**. L'enveloppe extérieure utilise le `templates/special.php` du cœur, que les skins peuvent surcharger, donc les en-têtes et pieds de page correspondent au reste du site.

Pour changer la mise en page des pages de documentation :

- Changer la feuille de style : le CSS servi sur `GET /w/assets/pages` (fourni avec le plugin), ou ajouter des règles de surcharge dans votre propre skin.
- Changer l'enveloppe : surcharger le modèle `special` du cœur ; notez qu'il porte trois variables, `hideTitle` / `pageClass` / `extraCss`.

## Pièges

- **`README` dans un slug** : le `/w/*` de Pages a une liste blanche nginx (`pages-mount.conf`), donc les mots sensibles utilisés comme slugs ne renvoient pas 404 ; mais ne tentez pas de traversée de chemins avec des choses comme `..`.
- **Les anciennes adresses ne redirigent pas après un changement de `base_path`** : les anciens liens renvoient un 404, les liens internes sont réécrits, et les externes sont à votre charge.
- **Les corps de pages n'existent que dans la base** : les pages comme `/w/readme` et `/w/download` se modifient dans le panneau d'administration, pas dans le dépôt ; le `docs/` du dépôt n'est qu'une source d'import.
- **Markdown ne prend pas en charge le HTML brut** : il passe par `htmlspecialchars` avant le rendu, donc écrire `<div>` s'affiche littéralement comme du texte.

## Liste de contrôle

- [ ] `base_path` n'entre pas en collision avec d'autres routes
- [ ] L'import a utilisé le bon `--prefix`
- [ ] Le mode de barre latérale est correct (auto est recommandé pour les nouveaux sites)
- [ ] Les liens internes ont été vérifiés ; rien comme `/w/../`
