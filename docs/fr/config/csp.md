# config/csp.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après une modification du code — les modifications manuelles sont écrasées.
>
> Source : `config/csp.php`

Politique de sécurité du contenu : par défaut en mode rapport uniquement (Content-Security-Policy-Report-Only) ; passez en enforce après que l'administrateur du site a consulté les journaux de `/csp-report`. enforce bloque les scripts en ligne et les attributs `onclick` sans nonce dans les skins / plugins.

2 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Défaut | Description |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL du rapport de violation. Vide = pas de report-uri. |
