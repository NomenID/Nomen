<h1>Plugins</h1>

Un plugin est un dossier `plugins/<slug>/` accompagné d'un `plugin.json`. Installer un plugin ne modifie pas le code du cœur : le dossier est placé dans `plugins/`, et le nom est inscrit dans `enabled` du fichier `config/plugins.php`.

```bash
php bin/nomen plugins list          # 看装了哪些、加载成功没
```

## Trois états

| État | Signification |
| --- | --- |
| Activé | Chargement normal |
| Non activé | Dans `plugins/` mais pas dans `enabled` |
| Activé mais échec du chargement | Dans `enabled` mais ignoré, la ligne au-dessus indique la raison (version non satisfaite / extension PHP manquante / classe non invocable) |

Un échec de chargement** ne fait pas planter le site** ; il se contente d'écrire une ligne dans `error_log`. Si un plugin « ne répond plus soudainement », commence par vérifier cet état.

## Intégrés et autonomes

- Six sont intégrés : `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code` (`search` et `api-code` sont désactivés par défaut après installation).
- Non intégrés : `quick-central-login`, `site-notice` – à cloner soi-même.
- Chacun est un dépôt indépendant sous licence Apache-2.0, sans lien avec le rythme des versions du cœur.

La liste figure dans [les plugins officiels](plugins/index.nomen).

## Le cœur reste générique

Le cœur de Nomen ne contient que ce dont tous les sites ont besoin. Les processus, pages, méthodes de connexion et composants de vérification propres à un site doivent être réalisés en plugin, plutôt qu'en modifiant le cœur – sinon ce site doit maintenir un fork à chaque mise à jour. Les sites first-party suivent aussi cette règle : le cœur est une dépendance en amont, et les personnalisations du site se placent dans `plugins/`. Les points d'extension front-end des pages de connexion, d'inscription et de double vérification sont décrits dans [les emplacements front-end](plugin-dev/ui-slots.nomen).

## Où placer le fichier de configuration

La configuration du plugin se trouve dans `config/plugins/<slug>.json`, pas dans le dossier du plugin. Mettre à jour un plugin n'écrase pas les réglages de l'administrateur du site.

```json
{"base_path": "/w"}
```

À la lecture, elle est fusionnée par-dessus les valeurs par défaut ; si le fichier n'existe pas, les valeurs par défaut s'appliquent. C'est ce fichier que l'entrée « point d'accès » de l'administration écrit lorsqu'on modifie le chemin.

## Écrire le vôtre

Partez du squelette : [https://github.com/NomenID/plugin-skeleton](https://github.com/NomenID/plugin-skeleton)

| Sujet | Documentation |
| --- | --- |
| Dossier, manifeste, premier changement | [Écrire un plugin](plugin-dev/index.nomen) |
| Chaque champ du manifeste | [Champs du manifeste](plugin-dev/manifest.nomen) |
| Hooks | [Hooks](plugin-dev/hooks.nomen) |
| Pages et routes | [Pages et routes](plugin-dev/pages-and-routes.nomen) |
| Pages d'administration | [Pages d'administration](plugin-dev/admin-pages.nomen) |
| Modèles et ressources | [Modèles et ressources](plugin-dev/templates-and-assets.nomen) |
| Tables et commandes | [Migrations et commandes](plugin-dev/migrations.nomen) |
| API du site | [API du site](plugin-dev/api.nomen) |
| Multilingue | [Multilingue](plugin-dev/i18n.nomen) |
| Publication | [Publier un plugin](plugin-dev/release.nomen) |

La liste complète des hooks se trouve dans [la référence des hooks](hooks/index.nomen) (elle est générée ; la CI signale une erreur si un hook est retiré du code sans que la doc suive).

## Ce qu'il ne faut pas faire

- **N'utilisez pas ALTER sur les tables du cœur**. La structure des tables du cœur n'est pas une API de plugin et change lors des mises à jour.
- **Ne mettez pas `vendor/` dans le dossier du plugin**. Les dépendances s'installent à la racine du projet.
- **N'écrivez pas de clés ni de jetons dans le journal d'activité ou dans le corps des notifications**.
- **Les plugins s'exécutent avec un PHP aux pleins droits**. N'installez que ce en quoi vous avez confiance.
