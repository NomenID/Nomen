# config/report.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles sont écrasées.
>
> Source : `config/report.php`

Rapport sortant. Une fois après l'installation terminée et une fois après chaque mise à niveau, le nom d'hôte du site, la version de Nomen et le type d'événement (`install` / `upgrade`) sont signalés ; les adresses localhost, privées et réservées ne sont pas envoyées. `enabled` est activé lorsqu'il est omis et désactivé lorsqu'il vaut `false` ; un `endpoint` vide le désactive aussi.

1 élément au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | L'adresse qui reçoit les rapports. Vide ou adresse invalide = non envoyé ; la valeur par défaut est `/official-api/install` du site officiel. |
