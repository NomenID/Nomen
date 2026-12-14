# config/assets.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles sont écrasées.
>
> Source : `config/assets.php`

Préfixes d'URL pour les ressources téléversées (avatars, icônes d'application, icônes de connexion, pièces jointes de récupération de compte). Retourne des chemins relatifs au site /assets/... par défaut ; avec un domaine externe configuré, seuls les liens générés par Nomen changent — les fichiers restent dans public/assets/ sur ce site et le propriétaire du site doit les synchroniser ou les proxifier lui-même vers ce domaine. Les types dans `buckets` placent les nouveaux envois dans un sous-répertoire de hachage à deux caractères (actuellement avatars) ; les fichiers existants restent en place.

3 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|---|
| `base_url` | — | '' | URL de base pour tous les types de téléversement, en conservant le chemin /assets/<type>/. Exemple : https://static.example.com -> https://static.example.com/assets/avatars/a.png Vide = URL relatives sur ce site. |
| `types` | — | tableau vide | Préfixes d'URL par type ; remplacent /assets/<type>/ pour ce type. Exemple : 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Types d'envoi stockés dans des sous-répertoires de hachage à deux caractères (actuellement avatars). Exemple : ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Vide = répertoires plats /assets/<type>/ ; les fichiers existants ne sont pas déplacés. |
