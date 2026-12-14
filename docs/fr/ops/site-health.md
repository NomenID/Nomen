<h1>Santé du site</h1>

La page « Santé du site » de l'administration (`/admin/site-health`) regroupe en une seule liste de contrôle : PHP, extensions, base de données, migrations, permissions des répertoires, tâches planifiées, e-mail, adresse du site, cache, mises à jour automatiques, support Nomen, Opcache, disque, hachage des mots de passe et dépendances des plugins. L'élément Version de PHP vérifie également PHP2Shell (CVE-2026-109618 / CVE-2026-109619) ; si le site est concerné, il affiche un avertissement recommandant une mise à niveau ou la fermeture du site, avec des liens de référence. « Hachage des mots de passe » calcule réellement un hachage et le vérifie, tout en comptant combien de comptes utilisent encore l'ancien algorithme ; si l'hôte ne dispose pas d'Argon2 ou rétrograde automatiquement vers bcrypt faute de mémoire, il affiche une remarque. Chaque résultat appartient à l'un des trois niveaux :

| État | Signification |
| --- | --- |
| `critical` | Affecte déjà l'utilisation, à traiter en premier |
| `recommended` | N'affecte pas le fonctionnement, mais une modification est recommandée |
| `good` | Normal |

La page peut être relancée à tout moment en cliquant sur « Relancer la vérification » ; la page de vue d'ensemble affiche aussi une carte récapitulative. Chaque vérification est repliée par défaut ; en la dépliant, on voit la description complète, les liens de référence et « Ignorer cet élément ».

## Ignorer des vérifications

Les vérifications ignorées ne comptent pas dans le statut global et n'apparaissent pas dans la liste groupée ; elles restent seulement dans « Vérifications ignorées » en bas de page et peuvent être restaurées à tout moment. Les règles d'ignorance sont stockées dans `health.ignored` de `site_settings` (un tableau JSON). Lorsqu'un plugin est désactivé, ses vérifications ne peuvent plus s'exécuter, mais elles restent dans la liste des ignorées pour être facilement restaurées.

Ignorer n'arrête que la notification ; cela ne change rien d'autre. Pour des vérifications comme la version PHP ou les migrations de base de données, le problème subsiste après l'ignorance.

## Ajouter des vérifications via un plugin

Les vérifications s'ajoutent avec le filtre `admin.site_health.tests`, format :

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` doit commencer par une lettre minuscule et ne contenir que `a-z0-9._-`, 64 caractères au maximum ; si `status` n'est pas l'un des trois niveaux, il est traité comme `good`. `label` / `description` fournissent directement le texte final ; c'est le plugin qui les traduit. `links` s'affichent dans l'élément déplié.

## Cartes de la page de vue d'ensemble

Les cartes « Santé du site », « Redis », « Plugins », « Actualités » et « Activité » de la vue d'ensemble peuvent être déplacées vers le haut ou le bas ; l'ordre est enregistré par administrateur, dans `users.dashboard_order` ; les statistiques numériques en haut restent fixes. Les plugins peuvent ajouter des entrées à la carte des actualités :

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
