<h1>Écrire un plugin</h1>

Un plugin est un répertoire `plugins/<slug>/` contenant un `plugin.json`. L'installer ne touche pas au code du noyau : déposez-le dans `plugins/` et activez-le avec `php bin/nomen plugins enable <slug>` (ce qui écrit le nom du répertoire dans `enabled` de `config/plugins.php`).

Cette page part du dépôt squelette et le transforme en un plugin fonctionnel, étape par étape. Les pages suivantes couvrent le manifeste, les hooks, les pages, les pages d'administration, les modèles, les emplacements front-end, les migrations, l'API et le multilingue.

## 1. Récupérer le squelette

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Ou copiez simplement le répertoire. Le squelette fournit déjà une page spéciale, un hook et une feuille de style :

```
example/
├── plugin.json            清单
├── src/Plugin.php         boot + 钩子处理函数
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Activez-le :

```bash
php bin/nomen plugins enable example
```

Cette étape exécute les migrations du plugin, appelle les rappels `install` / `enable` du manifeste, puis écrit `config/plugins.php`. Vous pouvez aussi modifier directement le tableau `enabled` de ce fichier — même effet, seuls les rappels sont ignorés.

Consultez `/special/example` pour voir le petit tableau fourni par le squelette ; la page de connexion gagne une ligne d'avis en haut.

```bash
php bin/nomen plugins list
```

liste tous les plugins et leurs trois états : `activé` / `non activé` / `activé mais échec du chargement`. Une ligne en échec a généralement une ligne de raison au-dessus, par exemple `exige Nomen >=1.5.0, version actuelle 1.3.10`.

## 2. Ce qui se passe quand une requête arrive

1. `public/index.php` appelle `Plugins::boot()`.
1. Lit `enabled` dans `config/plugins.php`, trie l'ordre selon `requires.plugins`, puis lit chaque `plugins/<slug>/plugin.json`.
1. Valide `requires` (la version de Nomen, les extensions PHP, les plugins dont il dépend). Ce qui n'est pas satisfait fait passer le plugin ; une ligne va dans `error_log` et rien ne s'affiche sur la page.
1. Enregistre le préfixe PSR-4 de `autoload`, attache `hooks`, `provides`, `permissions`, `settings`, les pages, les points de montage, `assets` et `schedule`, puis appelle `boot` en dernier.
1. Les routes du noyau sont enregistrées après celles des plugins, donc les plugins ne peuvent pas écraser des entrées comme `/login` ou `/oauth/*`.

`boot` s'exécute une fois par processus et convient pour enregistrer des routes, des pages d'administration et des commandes CLI. **Ne faites pas** de requêtes en base, n'envoyez pas de courrier et n'écrivez pas de journaux dans `boot` — il s'exécute à chaque requête.

## 3. Premier changement : renommer le slug

Le slug du squelette est `example` ; le renommer en votre propre nom (disons `bookmarks`) touche quatre endroits :

| Emplacement | Ce qu'il faut modifier |
| --- | --- |
| Le nom du répertoire | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, le préfixe de `autoload` et les noms de classes dans `boot` et les hooks |
| `src/Plugin.php` | La ligne `namespace Nomen\Plugin\Bookmarks;` |
| L'enregistrement de `Assets` | `Plugins::style('bookmarks', 'bookmarks.css')`, plus le nom du fichier de ressources |

Le préfixe d'espace de noms habituel est `Nomen\Plugin\<slug avec majuscule initiale>`, avec le répertoire `src/`. Les noms de classes et de fichiers doivent correspondre, sinon PSR-4 ne peut pas les trouver.

## 4. Modifier cette page

`renderStatus()` de `src/Plugin.php` renvoie une chaîne HTML et le noyau la place dans l'enveloppe de la page spéciale :

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<modèle>', $données)` rend `templates/status.php` et renvoie le résultat sous forme de chaîne. Les données sont passées en tableau associatif et utilisées directement comme variables dans le modèle (il est passé à `extract()`).

Chaque sortie dans les modèles doit être échappée — c'est une exigence stricte :

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Changer un texte, c'est changer le dictionnaire

Les clés de `t()` sont **les phrases sources en anglais**, pas des identifiants courts. `t('Bookmarks')` est affiché tel quel sur un site anglais ; sur un site chinois, il cherche la traduction de `"Bookmarks"` dans `i18n/zh-hans.json` et se replie sur la phrase anglaise s'il n'y en a pas.

Donc ajouter un nouveau texte implique deux choses : écrire `t('English sentence.')` dans le code, puis ajouter la phrase à `i18n/en.json` (clé = valeur) et à `i18n/zh-hans.json` (clé = traduction chinoise). Les langues manquantes retombent simplement sur l'anglais, sans erreur.

## 6. Débogage

- **Page blanche / 500** : vérifiez le journal d'erreurs PHP (`/www/wwwlogs/<domaine>.error.log` ; localement, regardez la sortie de `php -S`). Un plugin qui ne charge pas n'est pas forcément une erreur fatale ; `plugins list` le signale.
- **Les changements ne prennent pas effet** : avec opcache activé et la vérification d'horodatage désactivée, rechargez PHP-FPM ; les fichiers PHP purs prennent généralement effet après une sauvegarde et un rafraîchissement.
- **La route renvoie 404** : `Plugins::route()` ne fonctionne que dans `boot` ; même avec un point de montage déclaré dans `plugin.json`, vous devez enregistrer les routes vous-même.
- **Les hooks ne s'exécutent pas** : confirmez d'abord que le plugin est `activé` avec `php bin/nomen plugins list`, puis vérifiez que les noms de classes et de méthodes dans le `hooks` du manifeste sont bien orthographiés.

## 7. Ce qu'il ne faut pas faire

- **N'exécutez pas d'ALTER sur les tables du noyau.** Les structures des tables du noyau ne sont pas une API de plugins et changent lors des mises à niveau. Pour stocker des données, utilisez vos propres tables (voir [Migrations et commandes](migrations.nomen)).
- **Ne mettez pas `vendor/` dans le répertoire du plugin.** Installez les dépendances à la racine du projet ; le plugin se contente d'utiliser l'autoloader.
- **N'écrivez pas de secrets, de jetons ou de mots de passe dans `ActivityLog` ni dans les corps de notifications.** La zone d'administration et les exportations CSV les exporteront tous les deux.
- **Les plugins exécutent du PHP en pleins pouvoirs**, équivalent au code du site. N'installez que des plugins de confiance.

## Et ensuite

| Ce que vous voulez voir | Aller à |
| --- | --- |
| Chaque champ de `plugin.json` | [Champs du manifeste](manifest.nomen) |
| Écrire des descriptions, enregistrer de la syntaxe | [NomenCode](../nomencode.nomen) |
| Vous accrocher et changer le comportement | [Hooks](hooks.nomen) |
| Ajouter des pages, des routes et des points d'entrée publics | [Pages et routes](pages-and-routes.nomen) |
| Ajouter des pages d'administration | [Pages d'administration](admin-pages.nomen) |
| Attacher de l'interface aux pages front-end | [Emplacements front-end](ui-slots.nomen) |
| Modèles et ressources statiques | [Modèles et ressources](templates-and-assets.nomen) |
| Créer des tables, exécuter des migrations, enregistrer des commandes | [Migrations et commandes](migrations.nomen) |
| Activer, désactiver, désinstaller, mettre à niveau | [Cycle de vie](lifecycle.nomen) |
| Ajouter des modules à `/nomen-api` | [API du site](api.nomen) |
| Multilingue | [Multilingue](i18n.nomen) |
| Interrogation du statut mobile | [Statut mobile et confirmation sur téléphone](mobile-status.nomen) |
| Publier | [Publication](release.nomen) |
