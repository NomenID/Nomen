<h1>Activer, désactiver, désinstaller, mettre à niveau</h1>

Placer un répertoire de plugin dans `plugins/` signifie seulement « installé ». Quand la logique d'installation s'exécute et quand la configuration est nettoyée, ce sont les quatre commandes suivantes qui le décident :

```bash
php bin/nomen plugins enable <slug>          # 第一次装也是这条
php bin/nomen plugins disable <slug>
php bin/nomen plugins uninstall <slug> [--purge]
php bin/nomen plugins upgrade [<slug>]
```

`enable` modifie le tableau `enabled` de `config/plugins.php` ; avant la modification, il conserve une copie `config/plugins.php.bak`. Les commentaires et le reste de la configuration du fichier sont conservés tels quels. Modifier le fichier à la main peut aussi activer, mais les migrations et les rappels de cycle de vie sont alors ignorés.

## enable 做了什么

1. Vérifie `requires` : la version de Nomen, les extensions PHP et les dépendances de `requires.plugins` doivent déjà être activées.
1. Exécute `plugins/<slug>/database/migrations/*.sql`.
1. À la première activation, appelle `lifecycle.install` du manifeste, puis `lifecycle.enable`.
1. Écrit le slug dans `config/plugins.php`.
1. Enregistre la version installée et l'heure dans `config/plugins/state.json`.

Tout échec d'un des pas interrompt l'opération et `enabled` n'est pas écrit. En cas d'échec de migration, l'erreur SQL est imprimée telle quelle ; corrige d'abord le SQL, puis réessaie.

## disable 做了什么

Appelle `lifecycle.disable`, puis retire le slug de `enabled`. **Les données et les réglages sont conservés** ; un `enable` ultérieur ne relance pas `install` (le numéro de version figure encore dans `state.json`).

## uninstall 做了什么

`disable` doit avoir été exécuté au préalable, sinon l'opération est refusée. Appelle `lifecycle.uninstall($purge)`. La commande **n'efface pas le répertoire du plugin** ; le répertoire du code, tu le supprimes toi-même (ou il est nettoyé par le flux de déploiement/packaging) :

- Par défaut, seul le code du plugin est supprimé ; `config/plugins/<slug>.json` et `<slug>.settings.json` sont conservés.
- Ce n'est qu'avec `--purge` que ces deux fichiers de configuration du site sont supprimés, et les enregistrements retirés de `state.json`.
- **Les tables de données ne sont jamais supprimées automatiquement.** Une exécution accidentelle ne doit pas emporter des années de données ; pour nettoyer les tables, écris toi-même le SQL.

## upgrade 做了什么

Compare une à une la version enregistrée dans `state.json` avec la `version` de `plugin.json` :

1. Ne traite que si la version est plus élevée ; les rétrogradations et les versions identiques sont ignorées.
1. Exécute les migrations nouvellement ajoutées.
1. Appelle `lifecycle.upgrade($from, $to)`.
1. Met à jour `state.json` et déclenche `plugin.upgraded`.

Sans slug, tous les plugins activés sont mis à niveau. La mise à jour automatique du cœur exécute au passage les migrations des plugins, mais n'appelle pas le rappel `lifecycle.upgrade` ; si un plugin doit déplacer des données entre ses propres versions, exécute une fois `php bin/nomen plugins upgrade` après la mise à jour.

## 状态文件

`config/plugins/state.json` :

```json
{
    "bookmarks": {
        "installed_version": "1.2.0",
        "installed_at": "2026-12-04 08:00:00",
        "enabled_at": "2026-12-04 08:00:00",
        "disabled_at": "2026-12-05 09:00:00"
    }
}
```

Il suit le site, il n'est pas dans le répertoire du plugin ; il ne se perd ni lors d'un remplacement ni d'une réinstallation du plugin. Supprimer ce fichier équivaut à « oublier ce qui était installé » ; le prochain `enable` réexécutera `install`.

## 生命周期钩子

Les actions comme activer/désactiver sont aussi des événements vers l'extérieur ; d'autres plugins peuvent s'y greffer :

| Crochet | Moment | Paramètres |
| --- | --- | --- |
| `plugin.installed` | À la première activation, après le rappel `install` | `slug, manifest` |
| `plugin.enabled` | Une fois l'activation terminée, `enabled` déjà écrit | `slug, manifest, firstTime` |
| `plugin.disabled` | Une fois la désactivation terminée | `slug, manifest` |
| `plugin.uninstalled` | Après la désinstallation | `slug, purge` |
| `plugin.upgraded` | Une fois la mise à niveau de version terminée | `slug, from, to, manifest` |

Attention en écrivant les rappels : ces crochets ne sont déclenchés qu'en ligne de commande (ou dans les opérations en arrière-plan qui seront branchées plus tard) ; ne suppose pas qu'il existe un utilisateur connecté.

## 回滚

- Activation cassée : exécute `php bin/nomen plugins disable <slug>`, ou restaure `plugins.php.bak` par-dessus.
- Migration cassée : le fichier de migration est déjà inscrit dans la table `plugin_migrations` ; modifier le SQL ne le réexécutera pas. Commence par annuler la structure des tables manuellement, puis supprime la ligne correspondante dans `plugin_migrations` et réexécute `enable`.
- Mise à niveau cassée : reviens au répertoire du plugin en version précédente, remets `installed_version` dans `state.json` à l'ancien numéro de version, puis exécute une fois `plugins upgrade` (si l'ancienne version n'a pas de migration correspondante, elle est simplement ignorée).
