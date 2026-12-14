# config/activity.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles sont écrasées.
>
> Source : `config/activity.php`

Suivi de la dernière activité et liste en ligne : limitation de l'écriture, l'interrupteur de la carte « Utilisateurs en ligne » dans le panneau d'administration et la fenêtre de détermination de la présence en ligne (secondes). La table `user_activity` ne stocke que la dernière heure d'activité et l'IP ; elle ne modifie pas l'horodatage des profils utilisateurs.

3 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Secondes entre les écritures de dernière activité pour les utilisateurs connectés. 0 = chaque requête ; défaut 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Afficher la carte « Utilisateurs en ligne » sur le tableau de bord d'administration. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Secondes dans lesquelles un battement de cœur compte comme en ligne ; défaut 900 = 15 minutes. |
