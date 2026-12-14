<h1>Habillages officiels</h1>

Ce sont tous des dépôts indépendants sous Apache-2.0. `nomen-2026` est distribué avec le paquet ; `nomen-ssr` est passé en installation manuelle depuis le 2026-11-25 :

| Habillage | Rôle | Installation |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Habillage par défaut : fond étoilé, pages d'authentification en forme de cartes | Inclus dans le paquet |
| [nomen-ssr](nomen-ssr.nomen) | Léger : sans ciel étoilé, sortie PHP pure, lecture sur colonne étroite | Installation manuelle |

Installation de `nomen-ssr` : clonez dans `skins/nomen-ssr/`, puis ajoutez `nomen-ssr` à `enabled` dans `config/skins.php`.

## Activation et changement

`config/skins.php` :

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default` : l'habillage vu par les visiteurs non connectés ; la variable d'environnement `DEFAULT_SKIN` est prioritaire.
- `enabled` : ceux que les utilisateurs peuvent choisir dans la page des paramètres. Omettre toute la clé signifie aucune restriction.
- Quand `default` pointe vers un habillage inexistant, on retombe automatiquement sur le premier disponible de la liste.

Le choix de l'utilisateur prime sur le défaut du site : réglages du compte → cookie `nomen_skin` → défaut du site. Changer l'habillage par défaut **n'affecte donc pas les utilisateurs existants**.

## Structure commune

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Tous les styles réutilisent le `public/css/style.css` du cœur ; l'habillage n'embarque pas de fichiers CSS propres — les couleurs se changent via les variables CSS, pas en écrasant des feuilles de style.

## Créer le vôtre

Voir [Écrire un habillage](../skin-dev/index.nomen) et le dépôt squelette [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
