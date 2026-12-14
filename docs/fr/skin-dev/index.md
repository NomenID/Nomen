<h1>Écrire un skin</h1>

Un skin décide de l'apparence du site ; il ne touche ni au routage ni aux données. Un skin est un répertoire `skins/<slug>/` contenant un `skin.json`.

Cet article part du squelette. Les articles suivants traitent des layouts, des surcharges de templates, des ressources statiques et de la publication.

## 1. Obtenir le squelette

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

Le squelette contient les trois layouts, le fragment de pied de page et deux entrées :

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Activation :

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Pour en faire l'apparence par défaut d'un nouveau site, mets aussi `default` sur `example`. Le choix personnel de l'utilisateur est stocké dans `users.skin` ; les visiteurs non connectés utilisent `default`.

## 2. Il faut les trois layouts

| Layout | Qui l'utilise |
| --- | --- |
| `default` | Toutes les pages "rendues directement" : accueil, connexion, inscription, documentation, pages spéciales, pages de plugins |
| `app` | La zone applicative après connexion (tableau de bord, réglages, messages) ; le contenu est le point de montage de la SPA Vue |
| `admin-app` | L'administration, également une SPA Vue |

**S'il en manque un, pas de repli sur le cœur** (le cœur n'a pas de layouts) : on retombe seulement sur le layout homonyme du **skin par défaut**. Si ce skin est lui-même le skin par défaut, la page renvoie un 500 direct. Écris donc les trois, même si `app` / `admin-app` ne font que copier le squelette.

## 3. À quoi un skin a le droit de toucher

| Il peut | Il ne peut pas |
| --- | --- |
| Modifier layouts, couleurs et typographie | Modifier le routage ou la logique de traitement des POST |
| Surcharger n'importe quel template du cœur | Contourner le CSRF |
| Surcharger les templates de plugins pour qu'ils suivent l'apparence du site | Partir du principe qu'un plugin est forcément installé |
| Ajouter son propre CSS / JS | Faire des calculs de données métier dans les templates |

Les templates de skin sont du PHP `require` directement, **soit des permissions de code du site**. Installer un skin tiers demande la même prudence que d'installer un plugin tiers.

## 4. Première modification

Modifie le bloc `<header>` dans `layouts/default.php` et tu verras l'effet : il suffit de sauvegarder et d'actualiser, sans purger de cache.

Les couleurs se règlent par variables CSS, pas une à une :

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Les noms de variables suivent ceux du cœur dans `public/css/style.css` (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary`, etc. ; la liste complète figure dans [Ressources statiques](assets.nomen)). **Ne modifie pas les fichiers CSS du cœur** : tous les skins les partagent.

## 5. Vérification

- Ouvrir une fois chacune : accueil, `/login`, `/register`, `/w/*` (seulement si Pages est installé), `/special/version`.
- Après connexion, aller dans `/dashboard` et `/settings` — ils utilisent le layout `app`.
- Aller dans `/admin` — il utilise le layout `admin-app`.
- Ouvrir une fois sur mobile ; la navigation et les tableaux cassent le plus facilement.
- Passer une fois en arabe pour voir si le RTL s'inverse mal.

## 6. Avant de commencer, lis d'abord ces trois articles

| Ce que tu veux voir | Où |
| --- | --- |
| Quels hooks régler dans les layouts, quelles variables existent | [Layouts](layouts.nomen) |
| L'ordre de recherche des surcharges de templates | [Surcharge de templates](templates.nomen) |
| Où vont les CSS / JS, comment sont générées les URL de ressources | [Ressources statiques](assets.nomen) |
| Les règles de publication et d'activation | [Publication](release.nomen) |
