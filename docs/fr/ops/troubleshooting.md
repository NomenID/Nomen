<h1>Résolution des problèmes</h1>

Procédez par symptôme. Chaque entrée indique « quoi regarder d'abord » et « comment vérifier » ; ne redémarrez pas d'emblée.

## Le site ne s'ouvre pas

Déterminez d'abord s'il s'agit de la **couche réseau** ou de la **couche application**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Résultat | Diagnostic |
| --- | --- |
| TCP injoignable | Problème de machine ou de réseau, pas de Nomen |
| TCP joignable, HTTP ne répond pas | Couche application bloquée : PHP-FPM saturé, base de données injoignable |
| HTTP répond mais 5xx | Consultez le journal des erreurs, voir « 500 » plus bas |

**TCP joignable mais l'authentification SSH bloque** : la machine est peut-être saturée (plus de CPU, sshd lui-même ne répond plus). Ne réessayez pas ; vérifiez toutes les une à deux minutes et préparez l'accès via le panneau / la console.

## 500

1. La page affiche un identifiant de 8 caractères (`[3f9a1c7e]`) ; faites un `grep` dessus.
1. Le journal contient le type d'exception, le fichier et le numéro de ligne.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Causes fréquentes :

| Vu dans le journal | Cause |
| --- | --- |
| `SQLSTATE` | Base de données injoignable / base inexistante / permissions |
| `Class "..." not found` | Le préfixe d'autoload du plugin et son namespace ne correspondent pas |
| `Undefined variable` / appel de méthode sur `null` | Variables de template manquantes (le plus fréquent avec les overrides de skin) |
| `Allowed memory size exhausted` | Mémoire insuffisante ; vérifiez si une requête charge trop de données |

Pour activer temporairement les erreurs détaillées : `APP_DEBUG=1` dans `.env`, puis **remettez immédiatement 0 après la vérification**.

## 404

| Symptôme | Cause |
| --- | --- |
| Seule la page d'accueil s'ouvre, tout le reste renvoie 404 | `try_files` manque dans nginx |
| Adresses de répertoire (`/w/`) en 404 | `$uri/` manque dans `try_files` |
| Pages de plugin en 404 | Plugin non activé, ou route non enregistrée (vérifiez le statut avec `plugins list`) |
| `/special/*` en 404 | Slug mal orthographié, ou plugin non chargé |
| La page a du contenu mais renvoie 404 | Les règles de fichiers sensibles du panneau bloquent selon l'extension ; examinez les règles de blocage de nginx |
| Le service est vivant mais le test renvoie 404 | Testé avec `curl -I` (HEAD) : la route n'enregistre que GET, HEAD renvoie toujours 404. Pour vérifier, utilisez `curl -s -o /dev/null -w '%{http_code}'` ; `-I` ne vaut que pour les en-têtes de cache des ressources statiques |

## Styles / scripts de plugin tous perdus

Symptôme : la page s'ouvre, mais le CSS et le JS du plugin ne sont pas chargés (icônes décalées, interactions inopérantes).

Cause : le vhost contient un bloc regex du type `location ~ .*\.(js|css)?$` qui cherche `/plugin-assets/xxx.css` sur le disque avant PHP ; s'il ne trouve rien, il renvoie 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

Le préfixe `^~` a priorité sur les regex. Après l'ajout, faites `nginx -t` puis `reload`.

## Boucle 302 vers /activate

Le compte n'a aucune adresse e-mail vérifiée.

- Compte créé soi-même : recevez l'e-mail d'activation, ou renvoyez-le.
- E-mail changé mais non vérifié : l'entrée dans `user_emails` a `verified = 0`.
- Compte enfant : le consentement des parents (`consent_at`) vaut aussi validation ; vérifiez `family_members`.

## Boucle 302 vers /recovery/secure

Le compte est en « mode de récupération » (la correction de sécurité n'est pas terminée).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Il est levé une fois la procédure de récupération terminée (`status = completed`). S'il bloque, vérifiez si le jeton a été consommé sans que la procédure ne soit allée au bout.

## Impossible de se connecter

| Symptôme | Cause |
| --- | --- |
| Mot de passe correct, erreur affichée | Le pepper a changé (la base et `installed.php` ne correspondent pas) |
| Mot de passe correct, retour sans fin à la page de connexion | Cookies effacés, `session_name` changé, cross-domain |
| Deuxième facteur correct mais renvoi en arrière | `two_factor_pending_ttl` trop court, ou stockage de session non inscriptible |
| L'admin ne peut pas entrer dans l'administration | `users.role` n'est pas `admin` ; `php bin/nomen user:promote <nom d'utilisateur>` |
| Les cinq méthodes sont toutes désactivées | `php bin/nomen auth:reset` |

## E-mails non reçus

1. `smtp.host` est-il vide ? (vide = aucun envoi, et la **page affiche quand même un succès**).
1. Cherchez `SMTP` dans le journal des erreurs.
1. Testez séparément en ligne de commande : `swaks ...` (voir [SMTP](../integrate/smtp.nomen)).
1. Spam du destinataire : vérifiez SPF / DKIM / DMARC.

## Contenu modifié mais la page reste ancienne

Procédez dans cet ordre :

1. **Couche PHP** : opcache activé avec la vérification de timestamp désactivée → reload PHP-FPM.
1. **Cache** : `data/cache/` ou Redis (page des versions 60 secondes, vérification des mises à jour 30 minutes).
1. **CDN** : avec `curl -skI -A 'Mozilla/5.0' <url>`, regardez `cf-cache-status`. `HIT` = en cache ; ajoutez un `?v=1` inutile pour contourner et vérifier.
1. **Navigateur** : rechargement forcé (Ctrl+F5).

Après une modification des ressources statiques (CSS/JS), changez le `?v=` ; sinon ni le navigateur ni le CDN n'iront chercher la nouvelle version.

## Upload en erreur

| Symptôme | Cause |
| --- | --- |
| Succès affiché mais fichier inchangé | `public/assets/...` non inscriptible (le propriétaire n'est pas `www`) |
| 413 | `client_max_body_size` de nginx trop petit |
| Seuls les avatars échouent | GD / fileinfo manquants ; l'upload retombe automatiquement sur « fournir un lien » |
| Upload des justificatifs en erreur | Limite : 1 Mo par image, 5 images au maximum |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Soudainement très lent

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Indicateur | Normal | Critique |
| --- | --- | --- |
| `full avg300` de `pressure/memory` | \< 5 | \> 10 |
| `full avg300` de `pressure/io` | \< 10 | \> 20 |
| `si` / `so` du swap | 0 | constamment non nul |

**Ne jugez pas la mémoire avec la somme de used ou de RSS de `free`** : les pages partagées sont comptées plusieurs fois. Pour l'occupation réelle, additionnez les `Pss` de `/proc/*/smaps_rollup`.

## Disque plein

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Classez d'abord, puis supprimez : déchets ponctuels (vieux journaux, vieilles sauvegardes), caches qui grossissent (journaux, fichiers temporaires), vraies données. **Ne lancez pas de vérification complète sur des fichiers de plusieurs Go** ; sur un disque lent, c'est très long.

La rotation des journaux non configurée est la cause la plus fréquente du « disque qui se remplit lentement ».

## Ordre de base du diagnostic

1. **Lecture seule** : journaux, codes de statut, `df`/`free`/`uptime`.
1. **Confirmation** : est-ce reproductible, tout le monde est-il concerné ?
1. **Changement minimal** : essayez d'abord un reload, envisagez ensuite un redémarrage.
1. **Plan de rollback** : avant d'agir, réfléchissez à comment revenir en arrière.

« Je pense que ça va crasher » n'est pas une raison d'agir soi-même — pour arrêter un service, changer la configuration ou déplacer des données, dites d'abord clairement quoi, pourquoi et comment revenir en arrière.
