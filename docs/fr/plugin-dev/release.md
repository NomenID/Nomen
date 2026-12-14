<h1>Publier des extensions</h1>

Le numéro de version, le README, la licence et le processus de publication d'une extension sont des choses indépendantes du noyau. Une mise à niveau du noyau ne devrait pas forcer l'extension à être mise à niveau avec lui, et une extension ne devrait pas supposer qu'elle est toujours publiée en synchronisation avec le noyau.

## Numéro de version

`major.minor.patch`, écrit dans `version` du `plugin.json` :

| Position | Quand la changer |
| --- | --- |
| `patch` | uniquement des corrections de bugs, des changements de texte, un changement de licence |
| `minor` | ajout de capacités (nouveaux hooks, nouvelles pages, nouvelles commandes) |
| `major` | changements incompatibles : clés de configuration supprimées, structure de table modifiée, exigence d'une version supérieure du noyau |

`requires.Nomen` suit : si tu utilises une interface qui n'existe que dans un noyau récent, remonte la limite minimale. **Mettre la limite un peu plus bas ne fait pas de mal** ; la mettre trop haut revient à exclure d'anciens sites qui fonctionnent encore.

## Avant la publication

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

Le point 4 est facile à oublier : si correct que soit `.mysql.sql`, la version SQLite peut avoir une différence de syntaxe ; si tu ne testes pas en local, tu attendras que les utilisateurs le signalent.

## Ce que le paquet doit contenir

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

La première section du `LICENSE` écrit la déclaration propre de l'auteur, puis une ligne vide, puis le texte complet de la licence ; `license` dans `plugin.json` écrit l'identifiant SPDX, et les deux doivent correspondre. Les en-têtes des fichiers sources suivent le même schéma (l'habitude de ce dépôt est de sept lignes : copyright, licence, renvoi vers LICENSE, Source, Project).

## Ce que le README doit préciser

- Ce que fait l'extension, où elle s'installe (`enabled` dans `config/plugins.php`)
- Quelles adresses elle ouvre : pages spéciales, points de montage, pages d'administration, routes
- Si elle crée des tables, quelles migrations elle a exécutées
- Quelles commandes elle enregistre
- Quelles extensions PHP elle nécessite, exigences sur la version du noyau
- Licence

**Ne laisse pas la prochaine personne qui maintient le code deviner.** C'est le seul point du contrat d'extension qui ne peut pas être vérifié automatiquement, mais c'est celui qui influence le plus la maintenance à long terme.

## Publication

```bash
git tag v1.2.0
git push origin main --tags
```

Dans GitHub Release, écris ce qui a changé dans cette version (des changements que les utilisateurs peuvent ressentir, pas des titres de commits), et joins le zip ou le paquet de sources. Les extensions n'ont généralement pas besoin d'un site de téléchargement séparé : `git clone` est la méthode d'installation.

## Distribution avec le paquet du noyau

Si l'extension doit être distribuée avec le paquet de publication du noyau (actuellement six : `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), trois choses à faire :

1. Ajouter le slug à `$bundledPlugins` dans `code-scripts/build-dist.php` du dépôt du noyau ;
1. La liste par défaut de `enabled` dans `config/plugins.php` décide si elle est activée par défaut après l'installation — **sois prudent**, l'activation par défaut signifie que chaque nouveau site reçoit une surface d'attaque et une charge de maintenance supplémentaires ; `search` est un exemple d'extension incluse mais désactivée par défaut ;
1. Ajouter une ligne au tableau officiel des extensions dans `docs/plugins/index.md`.

La machine d'empaquetage clone ces extensions dans `plugins/` avant d'empaqueter ; s'il en manque une, le script sort directement avec une erreur.

## Non distribué avec le paquet

Une extension peut toujours être publiée uniquement dans son propre dépôt ; les utilisateurs la clonent dans `plugins/<slug>` puis l'activent. Ainsi, le paquet du noyau ne grossit pas à cause de l'extension. L'extension officielle `quick-central-login` est de ce type.

## Ne perds pas les données des utilisateurs lors de la mise à niveau

- Les migrations n'ajoutent que vers l'avant ; les fichiers déjà publiés ne sont pas modifiés.
- Renommer une clé de configuration doit lire en même temps l'ancienne clé (`Plugins::config()` fusionne le fichier sur les valeurs par défaut, l'ancienne clé reste lisible), et la supprimer dans la prochaine version majeure.
- Désinstaller une extension **n'est pas** supprimer des tables. Que les données restent dans la base de données après que l'utilisateur a supprimé le répertoire est une bonne chose ; si tu veux vraiment nettoyer, fournis une commande `example:uninstall` et laisse l'utilisateur décider.
