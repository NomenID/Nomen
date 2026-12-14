<h1>nomen-ssr (skin léger)</h1>

Pas de ciel étoilé, pas de cartes empilées — le texte d'abord, lecture en colonne étroite. La page d'accueil et la documentation sont toutes deux générées directement par PHP.

> **Depuis le 2026-11-25, il n'est plus distribué avec le paquet de version.** Installez-le manuellement si besoin : `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, puis ajoutez `nomen-ssr` à `enabled` dans `config/skins.php`. Si le site a été mis à niveau depuis un ancien paquet, la mise à niveau supprimera la vieille copie fournie avec le paquet ; si vous voulez encore l'utiliser, installez-le d'abord et ajoutez `skins/nomen-ssr` à `protect` dans `config/autoupdate.php`.

## Répertoire

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Caractéristiques

- **`templates/home.php`** remplace la page d'accueil par défaut du cœur : un titre, un paragraphe de description et quelques liens — pas de cartes de capacités ni de groupes de boutons.
- **Pas de ciel étoilé** : il ne fait pas de `require` sur `_site_sky`, donc le fond de la page est simplement `--color-bg`.
- **Colonne étroite** : `max-width` est réduit et l'interligne est détendu, adapté aux textes longs.
- **Utilise toujours le CSS du cœur** : il n'écrit pas de feuille de style séparée ; passer dessus ne change que la disposition et l'apparence de la page d'accueil.

## Quand le choisir

- Le site sert surtout à écrire de la documentation (avec le plugin Pages) et les visiteurs viennent pour lire.
- Le serveur est faible et vous voulez moins charger (sa disposition n'a pas d'ornements superflus).
- Vous n'aimez pas l'aspect du ciel étoilé sombre.

## Différences avec le skin par défaut

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Fond étoilé | Oui | Non |
| Page d'accueil | Page d'accueil par défaut du cœur (titre + boutons + sections) | Remplacée par une disposition qui privilégie le texte |
| Pages d'authentification | Cartes centrées | Mêmes styles du cœur, colonne étroite |
| Pied de page | Copyright + liens + Powered by | Les trois mêmes choses, plus sobres |
| Artefacts front-end | Requis | **Requis** (la zone d'application et l'admin sont en Vue ; cette partie ne peut pas être économisée) |

**Ce n'est pas un skin « sans JS »** : `/dashboard`, `/settings` et `/admin` restent des applications Vue mono-page. Ce qui est économisé, c'est la décoration du premier écran, pas le framework front-end.

## Pièges

- **Il remplace `home.php`** : quand l'administrateur change la page d'accueil en « page Pages » ou « modèle personnalisé » depuis le panneau, ce remplacement ne s'applique plus.
- **Colonne étroite + tableaux larges** : les grands tableaux de la documentation débordent horizontalement ; les styles de Pages gèrent déjà cela, mais pensez à `overflow-x: auto` pour vos propres modèles.
- **Ne supprimez pas `app.php`** : quelqu'un a cru qu'« un skin SSR n'a pas besoin de Vue » et l'a supprimé, et `/dashboard` a alors renvoyé un 500 direct.

## Source

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
