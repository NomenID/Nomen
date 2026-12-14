<h1>Skins</h1>

Un skin décide de l'apparence du site ; il ne touche ni au routage ni aux données. Un skin est un dossier `skins/<slug>/` plus un `skin.json`.

## Activer et choisir

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default` : ce que voient les visiteurs déconnectés ; la variable d'environnement `DEFAULT_SKIN` a priorité.
- `enabled` : ce que les utilisateurs peuvent choisir dans la page de réglages. Omettre la clé entière signifie aucune restriction.
- Quand `default` pointe vers un skin inexistant, on retombe automatiquement sur le premier skin utilisable de la liste.
- Le choix de l'utilisateur l'emporte : réglages du compte → cookie `nomen_skin` → défaut du site.

## Les trois mises en page doivent exister

| Mise en page | Utilisée pour |
| --- | --- |
| `default` | Toutes les pages rendues directement |
| `app` | La zone d'application après connexion (coquille Vue) |
| `admin-app` | La zone d'administration (coquille Vue) |

**Le noyau n'a pas de mise en page de secours** : une mise en page manquante ne retombe que sur la mise en page homonyme du skin par défaut ; si ce skin est lui-même le skin par défaut, cette page renvoie directement 500.

## Skins officiels

| Skin | Positionnement | Installation |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Défaut : fond de ciel étoilé, pages d'authentification façon carte | Inclus |
| [nomen-ssr](skins/nomen-ssr.nomen) | Léger : pas de ciel étoilé, texte d'abord, colonne étroite | Installation manuelle |

Depuis le 2026-11-25, `nomen-ssr` n'est plus distribué avec le paquet de version ; si besoin, clonez-le manuellement dans `skins/nomen-ssr/`.

Les deux utilisent le `public/css/style.css` du noyau ; les skins ne fournissent pas de feuille de style propre — les couleurs se changent via des variables CSS.

## Écrire le vôtre

Partez du squelette : [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Sujet | Documentation |
| --- | --- |
| Dossier, installation, premiers changements | [Écrire un skin](skin-dev/index.nomen) |
| Rôles des mises en page et appels requis | [Mises en page](skin-dev/layouts.nomen) |
| Ordre de recherche pour écraser les gabarits | [Écrasements de gabarits](skin-dev/templates.nomen) |
| Variables CSS, clair/sombre, RTL, `?v=` | [Ressources statiques](skin-dev/assets.nomen) |
| Règles de publication et d'activation | [Publier un skin](skin-dev/release.nomen) |
