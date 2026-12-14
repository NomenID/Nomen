# config/passwords.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `config/passwords.php`

Hachage des mots de passe. Par défaut, Argon2id est choisi automatiquement selon les capacités de l'hôte ; quand PHP n'a pas Argon2 ou que `memory_limit` ne suffit pas, bcrypt est utilisé automatiquement. Le changement n'affecte que les nouveaux hachages écrits ensuite ; les hachages existants sont réécrits automatiquement lors de la prochaine connexion de l'utilisateur selon `upgrade`.

3 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | tableau vide | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
