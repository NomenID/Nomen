<h1>Ressources statiques</h1>

Le CSS/JS du skin se trouve dans le répertoire `assets/` propre au skin, servi par la route `/skin-assets/<slug>/` du noyau, avec un hash de contenu et un cache de 7 jours. Ne copiez plus de fichiers dans `public/assets/skins/`.

Le CSS du noyau se trouve dans `public/css/` et est partagé par tous les skins. **Ne modifiez pas les fichiers du noyau dans le skin** : ils seront écrasés à la mise à niveau.

## Sous forme de fichiers

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

Dans le layout, générez les adresses avec `Skins::assetUrl()` :

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` correspond aux 8 premiers caractères du md5 du contenu du fichier ; il change automatiquement quand le fichier change, pas besoin de l'écrire à la main. Les ressources ne sont servies que si le skin est installé (existence de `skins/<slug>/skin.json`) ; le path traversal et les extensions hors liste blanche sont refusés. Cette fonctionnalité nécessite Nomen 1.14.3+.

Des ajustements de quelques dizaines de lignes peuvent aussi être intégrés directement dans le layout, mais ils ne sont pas mis en cache et chaque modification alourdit toute la page ; un vrai skin utilise le `assets/` ci-dessus.

## Variables CSS

Pour changer les couleurs d'un skin, remplacez ces variables ; ne touchez pas aux couleurs dans les sélecteurs. Le noyau définit un jeu dans `public/css/style.css` (le sombre est le défaut, le clair sous `[data-theme="light"]`) ; il suffit de remplacer `:root` et `[data-theme="light"]` :

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

Pour le thème clair, écrivez `[data-theme="light"] { --color-bg: #ffffff; ... }`. **Il faut fournir les deux jeux**, sinon l'utilisateur qui change de thème verra la moitié des couleurs qui ne suivent pas.

Utilisation dans les composants :

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Ajouter une valeur de repli `var(--color-bg-secondary, #161b22)` est plus robuste : si le skin oublie une définition, la couleur ne devient pas transparente.

## Sombre / Clair

- Écrire un seul jeu de couleurs signifie ne prendre en charge qu'un seul thème. Soit on écrit les deux jeux, soit on passe tout par des variables.
- La valeur finale du thème est écrite par le layout sur `<html data-theme>` : sans préférence de l'utilisateur, il suit le système ; l'utilisateur peut aussi fixer clair/sombre. Le CSS des composants ne reconnaît que `[data-theme="light"]` ; n'écoutez pas `prefers-color-scheme` vous-même, sinon cela entre en conflit avec la préférence locale du site.
- Éviter le flash au premier affichage : dans le layout, avant le CSS, définissez `data-theme` avec un script en ligne (le squelette contient ce passage).

## RTL

L'arabe, l'hébreu et le persan doivent être mis en miroir. Le noyau possède `public/css/rtl.css`, chargé pour les langues RTL :

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

N'écrivez pas dans le CSS du skin de propriétés directionnelles comme `margin-left` / `padding-right` ; utilisez `margin-inline-start`, `padding-inline-end` et `text-align: start`. Si vous écrivez des propriétés directionnelles, il faudra les remettre en miroir dans `rtl.css`, ce qui est facile à oublier.

`<html dir="...">` est émis par le layout (`I18n::dir()`) ; ne le fixez pas en dur à `ltr`.

## Polices

`--font` contient déjà un repli chinois (`Noto Sans SC`). Si le skin veut changer de police :

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Les fichiers de police fournis vont dans `assets/fonts/` et sont référencés dans le CSS par des chemins relatifs comme `url("fonts/foo.woff2")` — le CSS est servi depuis `/skin-assets/<slug>/skin.css`, donc les chemins relatifs tombent dans le `assets/` propre au skin. Privilégiez `.woff2`, avec `.woff` en repli. **Ne référencez pas de CDN de polices externe** : dans certaines régions, il ne charge pas du tout et la page clignote.

## Images

- Pour les icônes du skin, privilégiez SVG ; placez-les dans `assets/`.
- Dans le CSS, utilisez le chemin relatif `url("images/foo.svg")`, ou dans le PHP générez l'adresse absolue avec `Skins::assetUrl($self, 'images/foo.svg')`.
- Ajoutez `alt=""` aux images décoratives ; écrivez un `alt` clair pour les images informatives.

## Liste de contrôle

- [ ] Les ressources sont générées avec `Skins::assetUrl()` ; aucun chemin `/assets/skins/` écrit à la main
- [ ] Vérifié sous le thème clair (pas seulement le sombre)
- [ ] Vérifié dans une langue RTL
- [ ] Ouvert sur un téléphone ; pas de barre de défilement horizontale
- [ ] Aucun fichier de `public/css/` modifié
