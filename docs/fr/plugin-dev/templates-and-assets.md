<h1>Modèles et ressources</h1>

L'HTML d'un plugin n'a que deux issues : des fichiers PHP dans `templates/`, ou des chaînes assemblées directement dans la fonction de traitement. **Ne composez pas d'HTML de plus de vingt lignes**, mettez-le dans un modèle, et le skin pourra le remplacer.

## Modèles

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表页
├── layouts/
│   └── wide.php          插件自带的布局（可选）
└── assets/
    └── example.css
```

Rendu :

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站点默认布局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的布局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要布局
```

Après `@` vient le slug du plugin. Les variables disponibles dans le modèle sont les clés du tableau du deuxième paramètre (il passe par `extract()`), donc :

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

Le commentaire `@var` en tête de fichier est destiné aux humains ; il n'est pas obligatoire, mais les éditeurs PHP s'en servent pour l'auto-complétion, donc il vaut la peine d'être écrit.

**Toute sortie doit être échappée.** Les modèles sont du PHP pur, sans couche d'échappement automatique ; `<?= $row['title'] ?>` est du XSS.

### Les skins peuvent remplacer

Ordre de recherche (`Skins::template()`) :

1. Skin actuel `skins/<skin>/templates/@example/list.php`
1. Skin par défaut `skins/<skin>/templates/@example/list.php`
1. Le plugin lui-même `plugins/example/templates/list.php`

Il en va de même pour les layouts propres au plugin : le skin les place dans `skins/<skin>/layouts/@example/wide.php`. Le plugin gère donc le contenu, le skin l'apparence ; quand l'administrateur du site change de skin, les pages du plugin changent avec lui.

### Ne copiez pas vous-même les fragments communs

Pour les fragments déjà présents sur le site, utilisez ceux fournis par le noyau ; n'en copiez pas dans votre plugin :

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 语言选择器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移动端抽屉
```

`Skins::template()` renvoie un chemin ; faites un `require` dessus, et les variables viennent du périmètre courant. Les skins peuvent aussi remplacer ces fragments.

## Ressources statiques

Placez-les dans `plugins/example/assets/` ; elles sont servies via le chemin déjà enregistré `/plugin-assets/<slug>/<路径>`.

Privilégiez la déclaration dans le manifeste : le layout les émet automatiquement, et vous pouvez préciser les dépendances et sur quelles pages les charger :

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` est un joker de chemin ; vide signifie tout le site. Détails des champs : voir [champs du manifeste](manifest.md#assets).

Si vous devez décider quoi charger selon des valeurs runtime, enregistrez-les dans `boot` :

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Les deux méthodes sont fusionnées et dédupliquées ; celles déclarées dans le manifeste passent en premier.

Obtenir l'URL d'une ressource (pour écrire `<img>` à la main dans un modèle) :

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` génère `/plugin-assets/example/icon.svg?v=<内容哈希前 8 位>` : l'URL change quand le fichier change, pas besoin de modifier `?v=` à la main.

### Ce qui peut être servi

| Type | Extension |
| --- | --- |
| Styles | css |
| Scripts | js |
| Images | svg png jpg jpeg gif webp ico |
| Polices | woff woff2 ttf |
| Données | json |

Tout autre type renvoie 404. `.php`, `.sql`, `.env` et similaires ne sont jamais servis, et les chemins ne peuvent pas sortir de `assets/`.

Les réponses de ressources portent `Cache-Control: public, max-age=604800` (7 jours). **Si vous modifiez un fichier sans changer le numéro de version**, le CDN et le navigateur peuvent encore servir l'ancien ; le numéro de version basé sur mtime de `assetUrl()` règle cela ; pour une URL écrite à la main, ajoutez vous-même `?v=<8 位随机>`.

### Utiliser les variables du site en CSS

Les styles du plugin doivent suivre le thème clair/sombre du site ; ne figez pas les couleurs :

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

Le deuxième paramètre de `var()` est la valeur de repli ; il est utilisé quand le skin ne définit pas la variable. La liste complète des variables se trouve dans [Ressources statiques des skins](../skin-dev/assets.nomen). Les couleurs de marque seulement en accent, pas sur des blocs entiers.

## Ajouter des choses à d'autres composants

Il existe un cas où le plugin ne produit pas de page, mais ajoute une capacité à un composant du noyau. La convention est **objet global + détection de capacité** ; si le noyau ne l'obtient pas, il dégrade :

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿这两个字段画 <svg>
    }
};
```

Côté noyau :

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件给的能力
} else {
    // 降级：显示文字让用户手动输
}
```

L'exemple existant est le plugin `totp-qr` : il dessine dans le navigateur le code QR de la vérification en deux étapes ; le secret ne quitte pas le site ; sans ce plugin, la page de réglages n'affiche que le texte du secret. En écrivant ce genre de plugins, souvenez-vous : **le noyau doit pouvoir fonctionner sans connaître votre existence** ; ne laissez pas un plugin absent provoquer un écran blanc.

## Liste de contrôle

- [ ] Chaque `<?=` d'un modèle a son `htmlspecialchars()`
- [ ] `@<slug>` correspond au nom du répertoire
- [ ] Les ressources sont enregistrées via `Plugins::style()` / `script()` ; aucun `<link>` écrit à la main dans les modèles
- [ ] Les couleurs passent par des variables CSS ; testé en clair et en sombre
- [ ] Ouvert sur un téléphone (les pages de liste des plugins débordent le plus facilement horizontalement)
