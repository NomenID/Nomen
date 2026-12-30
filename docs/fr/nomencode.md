<h1>NomenCode 3.7</h1>

L'implémentation PHP de NomenCode est distribuée avec le noyau et ne peut pas être installée séparément ; l'analyseur C est un démon ou un exécutable facultatif. Le noyau ne reconnaît que les formes natives `{}` / `::` ; la compatibilité Markdown est gérée par le plugin Pages, et le HTML peut être écrit directement après avoir passé le filtre de liste blanche. La 2.0 a ajouté l'expansion des modèles et les tableaux natifs ; la 3.0 a ajouté le HTML sécurisé. L'analyse est effectuée par PHP par défaut, et les administrateurs de site peuvent également installer le démon ou l'exécutable NomenCode pour passer à l'analyseur C plus rapide. 3.7 : les liens non résolus conservent la cible comme href avec le marqueur `?nc-redlink=1`, `@redirect` vaut 301 par défaut, et les balises et fonctions inconnues émettent un avertissement ; les couches du langage sont dans <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> et les différences complètes dans <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## En ligne

| Syntaxe | Résultat |
| --- | --- |
| `{b}gras{/b}` | **gras** |
| `{i}italique{/i}` | *italique* |
| `{u}souligné{/u}` | <u>souligné</u> |
| `{s}barré{/s}` | ~~barré~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | indice / exposant |
| `{mark}surligné{/mark}` | <mark>surligné</mark> |
| `{small}petit texte{/small}` | <small>petit texte</small> |
| `{link:/w/start\|Début}` | [Début](/w/start) |
| `{url:https://example.com\|Site web}` | [Site web](https://example.com) |
| `{img:https://example.com/a.png\|Illustration}` | ![Illustration](https://example.com/a.png) |
| `{br}` | Saut de ligne |

- Les balises peuvent être imbriquées : `{b}gras avec {i}italique{/i}{/b}`. - Les `{...}` non enregistrées sont affichées telles quelles ; elles ne produisent pas d'erreur et ne sont pas exécutées. - Pour afficher un `{b}` littéral, place une barre oblique inversée devant les accolades pour les échapper ; le contenu des blocs `::code` n'est pas analysé. - Les cibles de liens prennent en charge `plugin:slug`, `/chemin`, `#ancre` et `?requête` ; les autres cibles sont résolues par le hook `nomencode.link`, et celles qui ne sont pas résolues s'affichent en liens rouges.

## Blocs

Les constructions natives de niveau bloc commencent toutes par `::` :

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- Le niveau d'imbrication de la liste dépend du nombre de `*` / `#`. - Un bloc de code s'écrit en trois parties : `::code php`, le contenu et `::end` ; les balises NomenCode dans le contenu ne sont pas analysées.

## Tableaux

Un tableau est entouré de `::table` et `::end`, et les lignes sont séparées par `|`. La première ligne est l'en-tête ; la deuxième ligne peut être une ligne d'alignement : `:---` aligne à gauche, `---:` aligne à droite, `:---:` centre. Les lignes d'alignement ne sont pas affichées sur la page.

| Clé | Description |
| :--- | ---: |
| `engine` | Implémentation de l'analyseur |
| `html` | Si le HTML est autorisé (`::html` et balises nues) |

- Un `{link:...|...}` dans une cellule, ou un `|` dans une balise de code, ne divise pas la colonne. - Pour une barre verticale littérale, échappe-la avec une barre oblique inversée devant ; l'analyseur de tableau la restitue comme barre verticale. - Les lignes de tableau doivent être écrites dans un bloc `::table` ; une ligne commençant par `|` hors d'un tel bloc reste un paragraphe ordinaire.

## HTML sécurisé

Le HTML peut être écrit directement dans le contenu ; il passe par la liste blanche avant la sortie. Une balise de niveau bloc sur sa propre ligne compte comme un bloc HTML :

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

Les balises en ligne sont insérées dans le texte comme d'habitude ; il en va de même pour le contenu des modèles :

```text
温度 <b>26°C</b>，适合出门。
```

Vous pouvez aussi envelopper une structure explicitement avec `::html` et `::end`, ce qui convient lorsqu'il y a des lignes vides à l'intérieur ou que vous voulez être explicite :

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- Les balises conservées incluent paragraphes, titres, listes, tableaux, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` et `time`. - Les `script`, `style`, `iframe`, `object`, les contrôles de formulaire, SVG et MathML sont supprimés ; les attributs d'événement (comme `onclick`) et les adresses `javascript:` / `data:` ne sont pas conservés non plus. - Les styles en ligne n'autorisent que des propriétés comme couleur, bordure, espacement, largeur/hauteur et alignement ; les valeurs contenant `url()` ou `expression` sont supprimées. - Un bloc HTML nu s'étend jusqu'à une ligne vide ; `pre` jusqu'à `</pre>` et les commentaires jusqu'à `-->`. Leur contenu est remis à la liste blanche tel quel et n'est plus analysé comme Markdown ou NomenCode. - Un site peut désactiver le HTML en réglant `html` sur `false` dans `config/nomencode.php` ; une fois désactivé, les `::html` et les balises nues sont affichés comme code. - La liste complète des balises, attributs, valeurs et exemples se trouve dans [la documentation HTML de NomenCode](https://nomenid.org/w/nomencode/html). - L'analyseur C en ligne de commande applique le même filtre de liste blanche ; ajoute `--allow-html` lors du traitement de fichiers locaux que vous avez écrits vous-même pour sortir le contenu de `::html` tel quel. Lorsque Nomen utilise le moteur C, les contenus avec du HTML sont toujours filtrés par PHP, afin que la sortie reste cohérente avec les pages Pages.

## Directives

Les lignes de contrôle restent une partie native de NomenCode :

```text
@redirect|target=/w/start
```

`@redirect` est une directive intégrée du noyau. Écrite sur sa propre ligne, elle décide comment cette adresse est servie sans laisser de trace dans le contenu. La cible peut s'écrire comme `target=` ou comme premier argument positionnel ; le code de statut accepte ces formes :

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Lorsqu'aucun code de statut n'est écrit, `redirect_status` de `config/nomencode.php` est utilisé, avec 301 par défaut. Les pages Pages utilisent `NomenCode::redirect()` pour obtenir la cible et le statut normalisés ; une cible invalide est traitée comme si elle était absente, et `way=temporary` des pages antérieures est toujours reconnu.

Les directives qui pourraient être confondues avec du texte doivent porter `@`. Les directives sans ambiguïté peuvent être enregistrées avec l'écriture nue activée :

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

L'écriture nue ne s'applique qu'aux noms explicitement enregistrés ; les directives comme `redirect` conservent le `@`.

## Modèles

Les modèles sont appelés avec des accolades doubles ; les arguments sont séparés par `|` et peuvent s'écrire comme `键=值` ou comme arguments positionnels :

```text
{{Notice|type=warning|正文}}
```

Dans le contenu du modèle, `{{{name}}}` lit l'argument de l'appel, et `{{{name|默认值}}}` utilise la valeur par défaut lorsqu'aucune n'est passée :

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- Le contenu du modèle est fourni par le hook `nomencode.template` ; le noyau lui-même ne lit pas de fichiers et n'exécute rien. - Le plugin Pages traite les pages publiées sous `templates/` comme des modèles : `{{Notice}}` lit la page `templates/notice`. - Les modèles peuvent appeler d'autres modèles ; la profondeur est de 1–32 (16 par défaut), l'entrée et la sortie sont limitées à 1 MiB, au maximum 512 expansions sont autorisées et le budget total d'expansion est de 4 MiB ; au-delà, le texte d'origine est conservé et une entrée de journal est écrite. - Les arguments de modèle sont évalués pendant l'expansion ; les directives comme `@redirect` écrites dans un modèle sont aussi d'abord générées puis analysées. - `{{{name}}}` n'a de sens qu'à l'intérieur d'un contenu de modèle ; dans le texte ordinaire, il reste littéral.

## Utiliser une page entière dans Pages

Les pages peuvent être écrites en Markdown ou en NomenCode, et Pages détecte le format d'après le contenu. `@nomencode` seul sur une ligne est une déclaration et rend toute la page avec NomenCode ; les titres reçoivent automatiquement des ancres et le sommaire à droite suit. Sans déclaration, la première caractéristique Markdown ou NomenCode du texte décide. Les modèles sont toujours pris depuis `templates/`.

## Analyseur

L'analyse utilise PHP par défaut et fonctionne dès l'installation. **Il est recommandé d'installer aussi un analyseur C** : avec la même syntaxe, l'analyse et le rendu sont bien plus rapides, surtout sur les sites de documentation où des pages entières sont en NomenCode ; lorsque C est indisponible ou en erreur, le noyau retombe sur PHP pour cet appel, sans affecter la sortie de la page.

Le plus rapide est de garder `nomencode daemon` résident : avec le processus actif et sa configuration déjà lue, un rendu n'est plus qu'un seul aller-retour local. Confiez-le à un gestionnaire de services comme systemd, puis faites connecter Nomen à un socket Unix :

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Sans démon, vous pouvez aussi lancer un sous-processus `nomencode` à chaque fois :

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Sous Windows, ou lorsque le démon tourne sur une autre machine, utilisez `endpoint` avec `host:port` ; `socket` a la priorité. Lorsque `engine` est `auto`, la présence de l'un des `socket` / `endpoint` / `binary` active C.

- La page de version affiche l'implémentation actuelle : l'édition PHP rapporte la version du langage, p. ex. `3.7 (PHP Edition)` ; l'édition C lit la version directement depuis le démon ou le binaire, p. ex. `3.7 (C Edition)`, en suivant les changements, et le résultat est mis en cache pendant un jour. - Si le démon ne peut pas être connecté, ou renvoie le statut 1 (une erreur d'analyse dans le contenu), cet appel bascule sur `binary` ; si cela échoue aussi, il retombe sur PHP. - Sur les hébergeurs comme les panneaux BaoTa qui restreignent `open_basedir` au répertoire du site, ajoutez le répertoire contenant le socket ou le répertoire du binaire à la liste autorisée ; sinon le noyau ne voit pas les fichiers et traite tout comme PHP. - Le processus C ne sert qu'à l'analyse et au rendu ; les modèles, la résolution des liens et la mise en cache restent de la responsabilité de PHP. - Lorsqu'un plugin enregistre des balises ou des fonctions, Nomen utilise automatiquement PHP, car le processus C ne peut pas exécuter les callbacks PHP. - Le HTML nu et les blocs `::html` sont toujours traités par PHP, afin que le filtre de liste blanche s'applique. - Le démon et les sous-processus s'exécutent tous avec `--safe` : aucune configuration de site n'est lue, aucun modèle de fichier n'est expansé et aucun Module n'est exécuté. - Le noyau ne fournit pas de Modules. Les sites qui ont besoin de Modules utilisent eux-mêmes la ligne de commande NomenCode et écrivent `"modules_enabled": true` dans leur configuration, ou ajoutent `--allow-modules` au moment de l'exécution ; les Modules ne démarrent pas lorsque aucun des deux n'est présent.

## Extensions de plugin

### Déclaration dans le manifest

Un plugin peut s'enregistrer directement dans `plugin.json` sans modifier le noyau :

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

Une fois le plugin activé et son autoloader attaché, le noyau les enregistre. Les callbacks de balises sont `($inner, $context)` et les callbacks de fonctions sont `($args, $context)` ; une fonction sans argument peut s'écrire comme `{references}` ou `{references:}`. Les descriptions des champs se trouvent dans [les champs du manifest](/w/local-docs/plugin-dev/manifest#nomencode).

### Un exemple Cite

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

Écrivez `{ref}来源一{/ref}` dans le contenu et `{references}` à la fin. Les balises avec état doivent renvoyer `0` depuis `nomencode.render.cache.ttl`, ou mettre la page / la requête dans `context` et dans la clé de cache ; sinon le second rendu touche directement le cache et la liste des références ne se met jamais à jour.

### Enregistrer des balises

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Utilisation : `{badge}新{/badge}`.

- Renvoyer une chaîne : sortie après échappement en texte brut. - Renvoyer `['html' => '...']` : sortie telle quelle ; le plugin est responsable de l'échappement. - Les noms de balises ne peuvent contenir que des lettres minuscules, des chiffres et des tirets.

### Enregistrer des fonctions

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Utilisation : `{upper:abc}`. Les arguments sont divisés par `|` et les espaces environnants sont supprimés.

### Hooks

| Hook | Objectif |
| --- | --- |
| `nomencode.link` | Résout une cible de lien interne en URL ; renvoyer `null` signifie qu'elle n'est pas résolue |
| `nomencode.template` | Fournit le contenu du modèle ; les arguments sont le nom du modèle et le contexte, renvoyer `null` signifie que le modèle n'existe pas |
| `nomencode.template.signature` | Version du contenu du modèle ; lorsqu'elle change, les anciens caches d'analyse / de rendu sont invalidés |
| `nomencode.tags` | Complète la table des balises, renvoyant `name => callable` |
| `nomencode.functions` | Complète la table des fonctions, renvoyant `name => callable` |
| `nomencode.render` | Modifie le résultat avant que tout le HTML soit sorti |
| `nomencode.render.cache.ttl` / `.key` | Cache de rendu ; renvoyer `0` le désactive, et la clé doit inclure le contexte qui affecte la sortie |
| `nomencode.link.cache.ttl` / `.key` | Cache de résolution de liens, mêmes règles que ci-dessus |
| `nomencode.parse` | Réécrit le résultat d'analyse de la directive une fois produit |
| `nomencode.directives` | Complète la table des directives `@` |

## Sécurité

- Les sorties des balises, fonctions et liens natifs sont échappées par défaut ; seule une sortie explicite de `['html' => ...]` par un plugin est émise telle quelle. - Les liens externes n'autorisent que `http` / `https` / `mailto` et les adresses relatives au site ; `javascript:` et `data:` ne deviennent jamais des liens. - Les `{...}` non enregistrés et les balises HTML sont traités comme du texte ; le HTML n'entre que par `::html` et passe la liste blanche.

## Mise en cache

- Les résultats d'analyse des directives et d'expansion des modèles sont mis en cache par hash du contenu, une heure par défaut ; la version du modèle entre dans la clé de cache. - Les résultats de rendu et la résolution des liens sont mis en cache séparément, une heure par défaut ; le contexte entre dans la clé de cache. - Si vos balises renvoient un contenu différent par utilisateur / requête, renvoyez `0` depuis `nomencode.render.cache.ttl`, ou ajoutez votre propre contexte à `nomencode.render.cache.key`.
