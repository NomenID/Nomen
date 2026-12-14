# config/sudo.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `config/sudo.php`

Mode sudo : durée de validité de la session en inactivité, limitation des tentatives de vérification et nombre de fois où l'avertissement classique est affiché. Le terminal web re-vérifie via un lien de vérification (TOTP ou mot de passe) ; la CLI continue d'accepter le mot de passe.

4 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `ttl` | — | 900 | Après combien d'inactivité la session sudo expire (secondes), défaut 900 = 15 minutes. Chaque commande sudo repousse la fenêtre ; l'interface n'affiche pas de compte à rebours. |
| `max_attempts` | — | 5 | Tentatives de mot de passe / code échouées autorisées dans `window` secondes, défaut 5. |
| `window` | — | 600 | Fenêtre de limitation (secondes), défaut 600. |
| `lecture` | — | until_success | Combien de fois l'avertissement classique de sudo est affiché : `until_success` l'affiche à chaque fois avant la première vérification réussie (défaut), `once` seulement la première fois que chaque compte exécute sudo, `always` à chaque fois, `off` jamais. |
