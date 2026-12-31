# config/csp.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après une modification du code — les modifications manuelles sont écrasées.
>
> Source : `config/csp.php`

Politique de sécurité du contenu : par défaut en mode rapport uniquement (Content-Security-Policy-Report-Only) ; passez en enforce après que l'administrateur du site a consulté les journaux de `/csp-report`. enforce bloque les scripts en ligne et les attributs `onclick` sans nonce dans les skins / plugins.

4 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Défaut | Description |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL du rapport de violation. Vide = pas de report-uri. |
| `script_src` | — | tableau vide | Sources supplémentaires ajoutées à `script-src`, p. ex. `['https://verify.example.com']`. Vide = uniquement ce site et les scripts inline avec le nonce de la requête. |
| `connect_src` | — | tableau vide | Sources supplémentaires ajoutées à `connect-src`, p. ex. `['https://api.example.com']`. Vide = requêtes same-origin uniquement. |
