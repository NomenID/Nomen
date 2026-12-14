<h1>Liste de contrôle pour l&#39;upgrade et la publication</h1>

Le code est terminé, le paquet est construit — le vrai point sensible, c'est l'étape de « déploiement ». En suivant cette liste dans l'ordre, vous évitez la grande majorité des incidents.

## 1. Avant la publication

- [ ] `git status` est propre, aucun fichier temporaire inconnu (`.tmp_*`, scripts de débogage)
- [ ] Le numéro de version n'a été modifié qu'à un seul endroit : `version` dans `config/app.php`
- [ ] `php code-scripts/docgen.php --check` passe
- [ ] `php docs-internal/i18n/extract.php --check` passe
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` ne signale aucune erreur de syntaxe
- [ ] Si le front-end a changé, il a été construit (`npm run build`), les résultats sont dans `public/assets/dist/`
- [ ] Paquet : `php code-scripts/build-dist.php --priority=normal --min-supported=<version minimale supportée>` (si le front-end n'a pas changé, on peut ajouter `--skip-frontend`)
- [ ] `dist/release.json` a été placé comme `data/releases.json` sur le site officiel (le canal de publication de l'actualisation automatique le lit)
- [ ] Le paquet contient `vendor/` et `public/assets/dist/` (s'ils manquent, le paquet est nettement plus petit, visible d'un coup d'œil)
- [ ] Le paquet contient `.nomen-package.json` (l'actualisation automatique s'en sert pour vérifier la liste des fichiers)
- [ ] La taille du paquet est comparable à la version précédente (une trop grande différence signifie qu'il manque quelque chose)

## 2. Upload

### Privilégié : laisser le programme installer (recommandé)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Il utilise la même `UpdatePackage` que l'actualisation automatique : les mêmes règles sur les fichiers à ne pas toucher, la même simulation, le même backup et le même rollback. La liste « ignorés » qu'affiche `--dry-run` correspond exactement à ce qui appartient au site (`config/`, `vendor/`, répertoires d'upload…) — pas un seul octet n'est touché. Ce chemin **ne vous oblige pas à retenir une liste d'exclusions**.

L'ajout de `--sha256=<valeur>` permet en plus de vérifier l'origine du paquet ; sans lui, la valeur calculée localement est utilisée et seule l'intégrité est garantie.

### Alternative : rsync (uniquement pour un contrôle fin)

Le seul piège du rsync manuel : `--delete` traite de la même façon « présent dans le paquet mais en version différente sur le site » et « présent sur le site mais absent du paquet ». **Ne pas retranscrire la liste d'exclusions à la main** — la générer par une commande :

```bash
php bin/nomen deploy:exclude
```

La sortie contient une ligne d'arguments rsync directement utilisables. Les règles viennent de `src/PackageRules.php`, partagées avec l'actualisation automatique, elles ne peuvent pas dériver. L'essentiel tient en une règle : exclure `config/` entièrement, ne laisser passer que `config/app.php` (c'est par lui que sont livrés le numéro de version et les nouvelles clés de configuration).

Quelle que soit la voie choisie, avant l'envoi :

- [ ] Sauvegarder le site en ligne : base + fichiers, **backup dans `/tmp`, pas dans la racine web**
- [ ] Si l'actualisation automatique est activée sur le site, vérifier d'abord que `data/updates/` ne contient aucune mise à jour en cours (`update.lock` / `maintenance.json`), ou couper temporairement l'interrupteur principal, pour éviter que le déploiement manuel et l'actualisation automatique se télescopent
- [ ] Comparer les md5 des fichiers en ligne pour s'assurer que personne d'autre n'est en train de modifier (les modifications parallèles sont fréquentes)

## 3. Ordre d'upload

1. **D'abord les ressources, ensuite les modèles**. Envoyer tout le CSS/JS, et seulement à la fin les modèles qui référencent le nouveau `?v=`. Dans le sens inverse, on obtient « le modèle référence la nouvelle version, les ressources sont encore anciennes » — les visiteurs reçoivent les anciens octets.
1. Les fichiers extraits du paquet sont en 666 ; après l'envoi, uniformiser :

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Après l'envoi, vérifier les md5 un par un — ne pas se fier uniquement au code de sortie de rsync.

## 4. Après le déploiement

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` indique le nouveau numéro de version
- [ ] Accueil / connexion / documentation / page de version renvoient tous 200
- [ ] Les ressources de plugin renvoient 200 (`/plugin-assets/<slug>/...`)
- [ ] Le journal d'erreurs ne contient aucun nouveau `[nomen]` / `[Plugins]`
- [ ] Se connecter une fois (vraiment entrer), pas seulement voir que la page s'ouvre
- [ ] Le panneau d'administration s'ouvre, les données de la page de synthèse sont normales

## 5. CDN

- [ ] Le `?v=` des ressources statiques a changé, `cf-cache-status` n'est pas un vieux `HIT`
- [ ] Les pages HTML sont en `DYNAMIC` (non mises en cache)
- [ ] Après écrasement d'un fichier du même nom (par ex. `nomen-x.y.z.zip`), la sha256 publique correspond à celle de l'origine ; sinon, demander à l'utilisateur de purger cette URL dans le panneau CF

## 6. Rollback

Y penser avant d'agir :

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Les migrations ne sont pas toujours annulables** (ajouter une colonne passe encore, en supprimer une non). Les migrations destructives doivent donc avoir leur propre version — publier d'abord un tour « on ajoute seulement, on ne supprime rien ».
- Après un rollback, exécuter `php bin/nomen upgrade` pour réaligner le numéro de version enregistré, sinon `/api/version` affichera un mauvais numéro.

## 7. Notes de version

Le journal des modifications destiné aux utilisateurs est groupé par « Ajouté / Amélioré / Corrigé », chaque entrée une phrase simple qui décrit **un changement perceptible** — pas de titres de commit, pas de noms de modules internes.

À la fin, les faits sur l'artefact : nom du fichier, taille, SHA-256, adresse de téléchargement.

## Incidents fréquents et prévention

| Incident | Prévention |
| --- | --- |
| Fichiers privés du site supprimés (`config/home-*.php`, dépendances installées à la main dans `vendor/`) | Regarder d'abord avec `php bin/nomen deploy --dry-run` ; ne pas associer `rsync --delete` à une liste écrite à la main |
| Répertoires d'upload supprimés par `--delete` | Si rsync est indispensable : générer les arguments avec `php bin/nomen deploy:exclude`, vérifier « would delete » dans `--dry-run` d'abord |
| `config/installed.php` / `config/plugins.php` écrasés | Ces deux fichiers sont dans `PackageRules::PROTECTED_FILES`, l'installation du paquet ne les touche jamais |
| Styles totalement perdus après le déploiement | Ressources d'abord, modèles ensuite ; vérifier que `/plugin-assets/` est autorisé |
| Migration interrompue à mi-chemin | Sauvegarder d'abord ; écrire les migrations réentrantes |
| Ça n'a l'air nouveau que dans son propre navigateur | Vérifier le CDN et `?v=` |
| Migration oubliée | `bin/nomen deploy` l'exécute automatiquement ; en cas d'envoi manuel, toujours la prévoir, puis vérifier le numéro de version avec curl |
