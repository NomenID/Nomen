# config/nomencode.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code ; toute modification manuelle sera écrasée.
>
> Source : `config/nomencode.php`

Paramètres de l'analyseur NomenCode : utiliser PHP ou un démon résident / l'exécutable C installé localement, déployer ou non les modèles de fichiers, l'interrupteur de la liste blanche HTML, ainsi que la valeur par défaut utilisée lorsque `@redirect` ne précise pas de code de statut.

9 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `engine` | — | php | Analyseur : `php` utilise l'implémentation intégrée au cœur (par défaut), `c` utilise le démon résident ou l'exécutable NomenCode désigné par `binary`, et `auto` utilise C si l'une des deux est disponible. |
| `socket` | — | '' | Chemin du socket Unix de `nomencode daemon --socket`, par exemple `/run/nomencode/render.sock`. S'il est défini, le processus résident est utilisé en premier ; un rendu ne coûte qu'un aller-retour local ; en cas d'échec de connexion, on retombe automatiquement sur `binary` et PHP. |
| `endpoint` | — | '' | `host:port` du démon, pour Windows ou une autre machine ; `socket` est prioritaire. |
| `binary` | — | '' | Chemin absolu de l'analyseur C ; il sert à lancer un sous-processus lorsqu'il n'y a pas de démon. Laisser vide équivaut à ne pas utiliser C. Sur les hôtes BaoTa, ce répertoire doit être ajouté à `open_basedir`. |
| `templates` | — | true | S'il faut déployer `{{Name\|arg}}` via le hook `nomencode.template`. Le cœur ne lit pas de fichiers lui-même ; les modèles sont fournis par Pages. |
| `template_depth` | — | 16 | Profondeur d'imbrication maximale des modèles ; au-delà, le texte original est conservé et un journal est écrit. |
| `html` | — | true | S'il faut autoriser le HTML brut et les blocs `::html`. Une fois désactivé, les deux formes sont affichées comme du code et tout le contenu est échappé. |
| `timeout` | — | 1 | Nombre maximal de secondes d'attente pour un rendu C (démon ou sous-processus) ; au-delà, ce rendu retombe sur PHP. |
| `redirect_status` | — | 301 | Code de statut utilisé lorsque `@redirect` ne précise pas `code=` / `status=` / `permanent` / `temporary` ; uniquement 301 ou 302. Pages utilise 301 par défaut ; indiquez 302 pour correspondre à la version C en ligne de commande. |
