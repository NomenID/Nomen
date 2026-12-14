<h1>nomen-2026 (thème par défaut)</h1>

Fond de ciel étoilé + pages d'authentification façon cartes. C'est le thème par défaut ; un site fraîchement installé en est équipé d'office.

## Sommaire

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Caractéristiques

- **Fond de ciel étoilé** : `require Skins::template('_site_sky')` inclut le fragment du noyau et le place en couche de fond de la page. Si vous n'en voulez pas, remplacez `_site_sky` par un fichier vide — c'est aussi l'exemple que « un thème peut remplacer les fragments partagés ».
- **Clair/sombre** : `data-theme` est posé sur la balise `<html>`, avec deux jeux de variables dans `style.css`. Un script intégré au premier écran évite le flash.
- **Pages d'authentification façon cartes** : connexion / inscription / vérification en deux étapes sont des cartes centrées ; les styles viennent du CSS du noyau et le thème ne gère que la disposition.
- **Panneau latéral mobile** : le fragment `_mobile_menu`, avec badge de notifications après connexion.

## Ce que voit l'utilisateur

- Accueil : titre + sous-titre + deux boutons + blocs de contenu (les blocs viennent du hook `homepage.sections`).
- En-tête : logo, navigation (`Nav::items()`), sélecteur de langue (quand le changement est autorisé), commutateur de thème, icône de notifications.
- Pied de page : ligne de copyright (supporte `[texte](lien)`), liens de politique, `Powered by Nomen`.

## Suggestions de personnalisation

| À modifier | Où |
| --- | --- |
| Couleurs | Remplacer les variables CSS aux deux endroits `:root` et `[data-theme="light"]` |
| Textes / boutons de l'accueil | Administration « Accueil », sans toucher au thème |
| Retirer le ciel étoilé | Remplacer le modèle `_site_sky` |
| Pied de page | Copier `config/footer.example.php` vers `config/footer.php` |
| Éléments de navigation de l'en-tête | Le hook `nav.items`, ne pas modifier la disposition |

## Pièges

- **Ne confondez pas `landing.php` et `home.php`** : le premier est le modèle de page d'atterrissage propre à ce thème, le second la page d'accueil par défaut du noyau. Quand l'administration passe l'accueil en « mode par défaut », c'est `home.php` qui est utilisé.
- **N'ajoutez pas d'en-tête PHP à `app.php` / `admin-app.php`** : les composants Vue dessinent leur propre navigation ; en ajouter un empile deux couches.
- **Après une modification du CSS, pensez à changer `?v=`** : le numéro de version de `style.css` est en dur dans la disposition ; si vous changez le fichier sans changer la version, le navigateur et le CDN servent encore la version ancienne.

## Code source

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
