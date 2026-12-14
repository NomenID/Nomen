<h1>Publier un skin</h1>

Un skin est un projet indépendant : son propre dépôt, son propre numéro de version, sa propre licence, sans lien avec le rythme de publication du cœur.

## Numéro de version

`major.minor.patch`, inscrit dans `version` de `skin.json` :

| Partie | Quand la modifier |
| --- | --- |
| `patch` | Changer les couleurs, corriger la maquette, remplacer des textes |
| `minor` | Ajouter des choses : nouveaux remplacements de modèles, nouvelles options de configuration, nouveaux partiels |
| `major` | La structure de la mise en page a changé, ou une mise en page des anciennes versions du cœur n'est plus prise en charge |

## Manifeste

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` est le **texte d'origine en anglais** ; au rendu il passe par `t()`, et la traduction se trouve dans `i18n/<langue>.json`.
- `license` s'écrit avec un identifiant SPDX, conforme au texte intégral de `LICENSE` dans le répertoire.
- `slug` est simplement le nom du répertoire ; pas besoin de l'écrire dans le manifeste.

## Règles d'activation

`config/skins.php` :

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` est le skin par défaut du site ; la variable d'environnement `DEFAULT_SKIN` a priorité.
- `enabled` est la liste des skins autorisés ; la page de réglages de l'utilisateur n'affiche que ceux-ci. Si la clé est absente, aucune restriction.
- **Si `default` pointe vers un skin inexistant, on retombe automatiquement sur le premier skin disponible de la liste** ; le site ne reste pas sur un écran blanc.
- Le choix de l'utilisateur a priorité : réglages du compte → cookie → défaut du site. Si l'administrateur change donc le skin par défaut, les utilisateurs existants continuent de voir celui qu'ils ont choisi.

## Installation

Téléchargez le zip depuis Release, décompressez-le dans `skins/` du site, vérifiez que `skins/example/skin.json` existe ; puis écrivez `example` dans `enabled`.

Le CSS / JS se place dans le dossier `assets/` propre au skin ; le cœur le sert depuis `/skin-assets/example/`, pas besoin de le copier dans `public/`. Dans la mise en page, on génère l'adresse avec `Skins::assetUrl($self, 'file.css')`.

## Avant la publication

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Puis parcourez cette liste à la main, une fois :

- [ ] Page d'accueil (une fois dans chacun des trois modes)
- [ ] `/login` `/register` (les formulaires peuvent être envoyés)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` après connexion (mise en page `app`)
- [ ] `/admin` (mise en page `admin-app`)
- [ ] Mode clair / sombre, un passage chacun
- [ ] L'arabe, une fois pour le RTL
- [ ] Une fois à la largeur d'un téléphone

## Commit et publication

```bash
git tag v1.0.0
git push origin main --tags
```

Dans les notes de Release, décrivez clairement les **changements visibles** (« la page de connexion est passée à deux colonnes et s'empile sur écran étroit »), pas les titres des commits. Un skin n'a pas besoin de site de téléchargement dédié ; `git clone` est la méthode d'installation.

## Distribution avec le paquet du cœur

Parmi les skins officiels, seul `nomen-2026` est actuellement distribué avec le paquet de publication (`nomen-ssr` est passé en installation manuelle depuis le 2026-11-25). Pour qu'un skin tiers entre dans le paquet, il faut modifier `$bundledSkins` dans `code-scripts/build-dist.php` du cœur, et accepter que « chaque nouveau site l'embarque ». Ce n'est généralement pas conseillé : le skin est une question d'apparence ; il est plus adapté que l'administrateur fasse son propre clone.

## À revoir après une mise à jour du cœur

Quand le cœur ajoute de nouvelles variables de mise en page, de nouveaux hooks ou de nouveaux modèles, le skin doit peut-être suivre. Après la mise à jour, repassez la liste ci-dessus, en vérifiant surtout :

- Si le meta en tête de page est toujours là (si le hook `layout.head` a été modifié)
- Si les pages de plugins s'affichent toujours correctement (si la chaîne de recherche des modèles de plugins a changé)
- Si l'administration reste accessible (chemins des ressources de la mise en page `admin-app`)

**Un skin cassé se remarque généralement de façon spectaculaire** (un 500 sur tout le site ou tous les styles perdus) ; aussi le skin officiel doit être testé lors des mises à jour du cœur.
