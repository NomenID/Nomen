<h1>Tâches planifiées</h1>

Une ligne crontab sur le serveur appelle le noyau chaque minute ; ce qui s'exécute réellement est décidé par l'intervalle que chaque tâche déclare pour elle-même.

## Configuration

Ajoutez une ligne au crontab, en remplaçant le chemin par la racine du site :

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

Panneau BT : Tâches planifiées → Script Shell → une fois par minute, commande `php /www/wwwroot/.../bin/nomen schedule run`. La version PHP choisie dans le panneau doit correspondre à celle du site ; quand la commande `php` n'est pas dans le PATH, écrivez le chemin complet (`/www/server/php/83/bin/php`).

Après la configuration, attendez une minute — dans le panneau d'administration, « Paramètres → Tâches planifiées », l'heure du battement s'affiche ; s'il n'a pas tourné, il indique quand a eu lieu le dernier battement.

## Que se passe-t-il sans configuration

Le site continue de fonctionner normalement. Sans cron, les tâches ne s'exécutent pas à l'heure : le sitemap de Pages revient à un calcul à la demande, et les tâches enregistrées par les plugins exigent que l'administrateur du site clique sur « Exécuter maintenant » dans le panneau d'administration. Les fonctionnalités ne disparaissent pas sans cron — elles deviennent juste obsolètes.

## D'où viennent les tâches

- Noyau : `core.tick`, une fois par minute, ne fait rien en soi — son `last_run_at` est le signal de santé du cron.
- Noyau : `update.check` est appelé toutes les heures, mais s'il vérifie réellement, c'est `config/autoupdate.php` (`interval` / `check_at`) dans [Mise à jour automatique](auto-update.nomen) qui en décide ; interrupteur du panneau éteint, il ne fait que vérifier, sans installer.
- Plugins : enregistrent un hook `schedule.tasks` ; voir [Référence des hooks](../hooks/index.nomen).

Les id des tâches contiennent des points (`pages.sitemap`) ; pour un même id, le premier enregistré l'emporte, et les tâches du noyau ne peuvent pas être évincées par les plugins.

## Voir l'état / exécuter manuellement

```bash
php bin/nomen schedule list
```

Il liste l'intervalle de chaque tâche, la dernière / prochaine heure d'exécution, le nombre d'échecs et la ligne crontab à ajouter. Le panneau d'administration « Paramètres → Tâches planifiées » affiche les mêmes données ; « Exécuter maintenant » met seulement la tâche en file pour le prochain battement — il ne l'exécute pas dans la requête web.

## Comportement

- Avant de s'exécuter, il prend une ligne de verrou dans `scheduled_tasks`, détenue au maximum 10 minutes ; si deux processus démarrent dans la même minute, un seul s'exécute.
- Un `schedule run` dure au plus 45 secondes ; les tâches restantes attendent la minute suivante (`NOMEN_SCHEDULE_BUDGET` est modifiable).
- Une tâche en échec n'enregistre que `last_error` et le nombre d'échecs — elle n'est pas désactivée automatiquement et ne fait pas échouer le site.
- Les tâches manquées ne sont pas rattrapées : après une journée d'arrêt, une tâche s'exécute une fois puis se recalibre selon son propre intervalle.
- `daily_at` est calculé dans le fuseau horaire de PHP (`date_default_timezone_get()`), pas en UTC.

## La table

`scheduled_tasks`, créée par `php bin/nomen upgrade`. Les colonnes de temps sont des horodatages Unix. Pour mettre une tâche en pause temporairement, mettez son `next_run_at` très loin dans le futur (disons un an) — le battement ne comble que les lignes manquantes, il ne modifie pas cette valeur ; supprimer toute la ligne fait que le prochain battement la recrée, traitée comme « échue maintenant ».

## Relation avec la file des e-mails

Les relances des e-mails de notification passent toujours par le processus résident `scripts/mail-drain.php` (voir la section « E-mail » de [la documentation d'installation](../install.nomen)), pas par ce planificateur.
