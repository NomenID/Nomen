# config/time.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `config/time.php`

Heure et fuseau horaire : le fuseau du site (nom IANA ou décalage fixe), si les utilisateurs peuvent choisir leur propre fuseau horaire, le fuseau source utilisé pour convertir les anciennes données en UTC, et un rappel `resolver` pour les règles spéciales. La base de données stocke toujours l'UTC.

4 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Lors d'une mise à niveau, les anciennes données sont converties une fois en UTC avec ce fuseau. À définir avant la mise à niveau d'un site existant sur le fuseau réellement utilisé par les anciennes données ; les nouvelles installations n'exigent aucune attention. Vide = utiliser d'abord `timezone` ; si c'est encore l'UTC par défaut, le fuseau par défaut avant le démarrage de PHP est utilisé comme secours. Lorsque le fuseau du serveur MySQL et PHP diffèrent, il faut l'écrire explicitement. Avant la conversion, la base de données est sauvegardée automatiquement et un marqueur est enregistré dans `app_meta` ; elle ne s'exécute qu'une fois. |
| `resolver` | — | null | Règles de fuseau horaire personnalisées : prend l'instant UTC actuel et renvoie un `DateTimeZone` ou un nom de fuseau / chaîne de décalage. Adapté à une logique basée sur des dates historiques ou un DST inhabituel ; lorsqu'il renvoie null / une valeur invalide, il retombe sur `timezone`. |

