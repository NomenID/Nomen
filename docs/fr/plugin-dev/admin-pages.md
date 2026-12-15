<h1>Pages d&#39;administration</h1>

L'interface d'administration est une application Vue monopage ; les pages d'extensions restent **du HTML renvoyé par le serveur** : le frontend récupère `{title, description, tabs, body}` depuis `/api/admin/plugin/<slug>` et insère `body` dans le panneau. Une extension n'a donc pas besoin de connaître Vue ; il lui suffit de produire du HTML.

## Enregistrement

Écrivez dans le manifeste :

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Ou écrivez du code dans `boot` (équivalent) :

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Champ | Description |
| --- | --- |
| `title` | Nom de la page, écrit comme la phrase anglaise d'origine ; passe par `t()` au rendu |
| `description` | La ligne de description sous le nom de la page ; passe aussi par `t()` |
| `handler` | Renvoie une chaîne HTML |
| `menu` | Chaîne = texte du menu ; `false` = pas dans le menu, accessible uniquement directement à `/admin/<slug>` |
| `ability` | Facultatif. Capacité nécessaire pour voir la page et appeler ses API de données (par ex. `bookmarks.manage`) ; si elle est omise, seul `admin.access` est exigé. Menus, `/api/admin/plugin/<slug>` et contrôleurs sont filtrés selon elle |
| `group` | Nom du groupe de la barre latérale ; s'il n'est pas renseigné, la page s'affiche à plat avec les pages du noyau |
| `order` | Plus c'est petit, plus c'est en avant ; les pages du noyau utilisent 10–30 |

Le slug n'accepte que `a-z`, `0-9` et le tiret ; s'il est mal écrit, une ligne est ajoutée au journal et la page n'est pas enregistrée. Les points de terminaison POST de soumission de formulaire doivent, lorsqu'ils enregistrent leur propre route, porter le même middleware de capacité, et non verrouiller seulement l'API de la page.

## Onglets

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Quand `tabs` est présent, `handler` n'est plus utilisé. Le frontend change d'onglet en modifiant `?tab=<id>` et en refetant le JSON ; le handler de chaque onglet doit donc pouvoir rendre indépendamment.

## Formulaires

Ajoutez `data-admin-ajax` au formulaire ; l'envoi est géré par l'interface : elle POST vers la `action` du formulaire et, en cas de succès, le panneau se rafraîchit automatiquement.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Pour afficher d'abord une boîte de confirmation : `data-admin-confirm="Delete this bookmark?"` (le texte est échappé, écrivez donc le texte directement).
- Pour revenir à une page d'administration après traitement : mettez `<input type="hidden" name="_return" value="admin">` dans le formulaire ; à vous de le gérer dans le contrôleur.
- **CSRF est obligatoire** : `Csrf::field()` émet un champ caché ; dans la fonction de traitement, `Csrf::verify()`.
- Les liens vers `/admin/...` sont pris en charge par la SPA ; ajoutez `target="_blank"` aux liens externes.

## Styles

L'administration fournit un jeu de classes ; utilisez-les directement, n'en recopiez pas d'autres :

| Classe | Usage |
| --- | --- |
| `a-card` | Conteneur de carte blanc |
| `a-table` | Tableau |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Boutons |
| `a-input` / `a-select` / `a-textarea` | Contrôles de formulaire |
| `a-field` | Enveloppe étiquette + contrôle |
| `a-tabs` | Barre d'onglets |
| `a-empty` | État vide |

Besoin de CSS / JS supplémentaire :

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Les deux ne sont émis que dans la mise en page d'administration. Les chemins sont relatifs à la racine du site, pas au répertoire de l'extension.

## Modifier les pages du noyau dans l'administration

Chaque liste de l'administration expose un `filter` ; les extensions peuvent ajouter des données (sans retirer la sémantique des champs du noyau) :

| Hook | Reçoit | Ajoute |
| --- | --- | --- |
| `admin.menu.items` | Éléments du menu latéral | Éléments de menu personnalisés (ceux qui n'entrent pas dans le registre `pages`) |
| `admin.dashboard.stats` | Chiffres de la page de synthèse | Soustraire les comptes spéciaux selon les critères du site |
| `admin.dashboard.cards` | Cartes de statistiques de la synthèse | Cartes de compteur propres à l'extension |
| `admin.dashboard.online` | Utilisateurs en ligne | Filtrer la liste des en ligne |
| `admin.dashboard.recent_logs` | Activité récente | Filtrer les journaux récents |
| `admin.dashboard.site` | Bloc d'infos du site dans la synthèse | Compléments comme l'état d'exécution, la version |
| `admin.dashboard.news` | Carte d'actualités de la synthèse | Annonces / nouveautés propres à l'extension |
| `admin.dashboard.data` | Tout le paquet de la synthèse | Dernier recours : modifier les champs ou la pagination |
| `admin.site_health.tests` | Liste des tests de santé du site | Contrôles de santé propres à l'extension |
| `admin.users.query` | Requête de la liste des utilisateurs | Ajouter `where` / `from` / `order` |
| `admin.users.filters` | Options de filtre de la liste des utilisateurs | Ajouter des options de filtre |
| `admin.users.sorts` | Options de tri de la liste des utilisateurs | Ajouter des méthodes de tri |
| `admin.users.rows` | Lignes de la liste des utilisateurs | Une colonne de données par utilisateur |
| `admin.users.data` | Tout le paquet de la liste des utilisateurs | Dernier recours : modifier les champs ou la pagination |
| `admin.user.detail` | Payload du détail utilisateur | Ajouter un bloc à la page de détail |
| `admin.apps.list` / `admin.apps.detail` | Liste / détail des applications | Idem ci-dessus |
| `admin.logs.rows` | Lignes du journal d'activité | Idem ci-dessus |
| `admin.settings.data` | Données de la page des paramètres | Ajouter une section à la page des paramètres |
| `admin.settings.saved` | Valeurs de paramètres enregistrées | Les persister ou vider le cache en conséquence |
| `admin.plugin.page.body` | HTML de la page d'administration de l'extension | Ajouter des choses aux pages d'autres extensions (peu utilisé) |

### Requête de la liste des utilisateurs

`admin.users.query` reçoit `select`, `from`, `where`, `params`, `order`, `limit`, `offset` et `search` / `filter` / `sort` / `page` et renvoie la même structure. `where` est un tableau de fragments SQL et `params` des placeholders nommés ; `from` et `order` sont insérés tels quels dans le SQL, l'extension assure elle-même la sécurité. Pour filtrer par une table liée, utilisez `EXISTS`, pas de JOIN un-à-plusieurs, sinon le total de la pagination sera dupliqué. Ajoutez les options de filtre dans `admin.users.filters` et, dans la requête, ajoutez le `where` correspondant selon `filter`.

### Format des tests de santé du site

Chaque élément ajouté à `admin.site_health.tests` :

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` sont traduits par l'extension elle-même ; le noyau ne fait que classer et afficher.

Les éléments d'actualités de la synthèse (`admin.dashboard.news`) utilisent `{id, title, date, url, priority, summary}` ; `priority` utilise `security` / `critical` / `normal` / `feature`, ce qui n'affecte que la couleur du badge.

En ajoutant des champs à `admin.users.rows`, attention : **ne mettez pas de valeurs sensibles** ; les listes de l'administration sont exportées en CSV.

## Un exemple complet

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

L'adresse de `save` n'est pas une page `/admin/...` mais une route POST ordinaire, enregistrée dans `boot` :

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

La cible POST d'un formulaire d'administration peut être n'importe quelle adresse ; `data-admin-ajax` exige seulement qu'un JSON soit renvoyé.
