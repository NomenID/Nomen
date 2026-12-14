<h1>Pages du site (Pages)</h1>

Écrivez des pages Markdown dans le site, sans monter un site de documentation séparé. Par défaut, elles sont servies sur `/w`.

## Activation

Fourni avec le paquet et activé par défaut. Point de montage :

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Le point de montage se modifie dans le panneau d'administration. `history` vaut `public`, `editors` ou `admin` ; avec `admin`, seuls les administrateurs peuvent voir l'historique des pages, les visiteurs ordinaires (y compris ceux qui peuvent modifier) reçoivent un 404 en ouvrant l'adresse de l'historique. `html` est activé par défaut ; le HTML du corps de page passe par un filtre de liste blanche ; avec `false`, tout est échappé comme texte. `sitemap` est activé par défaut, et `sitemap_interval` est l'intervalle de régénération (en secondes, 60–86400, défaut 3600) ; dès qu'une page change, la clé de cache change et la requête suivante régénère immédiatement.

## Créer des pages

Panneau d'administration → « Contenu » → Nouveau, ou importez un dossier :

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Les pages peuvent être écrites en Markdown ou en NomenCode, et Pages détecte le format d'après le contenu : `@nomencode` seul sur une ligne est une déclaration et rend toute la page avec NomenCode. Sans déclaration, la première caractéristique rencontrée décide — Markdown (`#` de titre, liste, lien) ou NomenCode (`::` de titre, balise en ligne) ; si aucune n'apparaît, Markdown est utilisé. Les titres et le sommaire de droite sont toujours générés.
- Le corps peut contenir du HTML directement : les éléments de bloc (`<div>`, `<table>`, `<details>`, etc.) se terminent à une ligne vide, et les éléments en ligne (`<b>`, `<span>`, `<a>`, etc.) se mêlent normalement au texte. Étiquettes et attributs passent par une liste blanche ; les scripts, les attributs d'événement et les adresses `javascript:` sont supprimés.
- Les pages `@nomencode` et les modèles de `templates/` peuvent aussi utiliser du HTML ; après l'expansion des paramètres du modèle, le contenu repasse par le filtre.
- `--prefix` détermine le chemin dans le site (`local-docs/install`).
- `--update` écrase les pages existantes ; sans lui, seules les pages manquantes sont ajoutées.
- Le dossier est lu **récursivement** ; ne placez pas de notes internes dans le dossier importé.
- Les liens relatifs `.md` sont réécrits en adresses internes ; les références entre dossiers doivent utiliser des adresses absolues.

Ajoutez `?view=nomenpagesraw` à l'adresse d'une page pour voir le corps non rendu ; la sortie est `text/plain`. Les brouillons ne sont accessibles qu'à ceux qui peuvent modifier.

## Historique

Chaque enregistrement conserve une version ; le bouton « Historique » en haut à droite de la page permet de comparer et de restaurer. Sur la page d'historique, les administrateurs peuvent supprimer des versions individuelles et aussi vider tout l'historique de la page ; le corps de la page n'est pas affecté. La suppression de versions est consignée dans le journal d'activité.

## Barre latérale

`page_menus` a deux modes :

- `manual` : entrées écrites à la main dans le panneau (défaut des anciens sites).
- `auto` : généré à partir de l'arborescence de slugs ; les sous-dossiers forment un groupe, et le groupe de la page courante est déplié. Les nouvelles pages apparaissent automatiquement.

## Données

Deux tables créées par le plugin lui-même (`CREATE TABLE IF NOT EXISTS`, aucune migration à exécuter) : `pages`, `page_menus`. Après une mise à niveau, un ancien site ajoute automatiquement les nouvelles colonnes de `page_menus` à la première visite.

## Notes détaillées

La liste des adresses, les détails d'importation, la frontière entre modèles et skins et les limites des capacités de Markdown : voir [Plugin officiel / Pages](plugins/pages.nomen).
