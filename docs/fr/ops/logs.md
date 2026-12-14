<h1>Journaux et supervision</h1>

Quand quelque chose casse, les journaux sont ce qu'il y a de plus précieux. Les journaux de Nomen se répartissent en trois couches : nginx, PHP-FPM et l'application.

## Où ils se trouvent

| Journal | Emplacement (panneau BT) | Contenu |
| --- | --- | --- |
| accès nginx | `/www/wwwlogs/<domain>.log` | Par requête : IP, UA, code de statut, temps |
| erreurs nginx | `/www/wwwlogs/<domain>.error.log` | Dépassements de délai en amont, plantages PHP |
| PHP-FPM | Identique (`error_log` y pointe) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Application | Identique | Sortie de `error_log()` |

Sans panneau BT : regardez `error_log` dans `php.ini` et les directives `access_log` / `error_log` de nginx.

## Conventions de préfixes

| Préfixe | Source | Faut-il s'en occuper ? |
| --- | --- | --- |
| `[nomen]` | Erreurs du cœur ; les 500 portent un code de 8 caractères | Oui |
| `[Plugins]` | Chargement de plugins / enregistrement de hooks en erreur | Oui |
| `[SECURITY]` | Des choses comme un pepper non configuré | **Obligatoire** |
| `[Session]` / `[redis]` / `[cache]` | Repli du backend | Parfois |
| `[GeoIP]` | Bibliothèque manquante / erreurs d'analyse | Ignorer |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Comment enquêter sur une erreur signalée par l'utilisateur

L'utilisateur vous donne un code de 8 caractères (celui affiché sur la page) :

```bash
grep '3f9a1c7e' <域名>.error.log
```

Les codes n'existent que pour les erreurs au-dessus de 500 ; les 4xx n'en génèrent pas (c'est un refus normal).

Pas de code ? Donnez un moment précis plus l'adresse de la page :

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Que montre le journal d'accès

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Attention au log\_format de nginx** : le format par défaut n'inclut pas le temps ; ajoutez `$request_time` vous-même dans le vhost.

## À ne pas attendre des journaux

- **Le journal d'erreurs PHP peut être désactivé** : avec `display_errors=Off` et `log_errors=Off`, rien n'est écrit. Vérifiez avec `php -i | grep log_errors`.
- **Les journaux CLI et FPM ne sont pas au même endroit** : les erreurs de `php bin/nomen` vont sur stderr, pas dans les journaux nginx.
- **`error_log()` écrit dans l'error\_log de PHP**, pas dans un fichier propre à l'application. Pour les séparer, utilisez `error_log($msg, 3, '/path')`.

## Supervision

Si des sondes externes suffisent, n'installez pas tout un tas d'agents. Au minimum :

1. **Sonde HTTP** : touchez une adresse qui rend vraiment du PHP (`/special/version`), une fois par minute, alerte après 3 défaillances consécutives.
1. **Disque** : alerte au-dessus de 85 %.
1. **Certificats** : alerte 14 jours avant l'expiration.
1. **Sauvegardes** : alerte quand un fichier n'a pas été mis à jour depuis plus de 26 heures.

Si vous auto-hostez Uptime Kuma, les données de heartbeat vivent dans MySQL (pas dans SQLite). Pour consulter le dernier statut :

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

En cas de coupure, regardez d'abord la **frise chronologique** (à quelle heure, quels sites, quelle cause) — plus fiable que de sonder soi-même sans arrêt.

## Conservation et confidentialité

- Les journaux d'accès contiennent des IP et des UA — des informations personnelles ; inscrivez la durée de conservation dans la politique de confidentialité.
- **Ne loguez pas de tokens, mots de passe ni codes de messagerie**. Après le débogage, pensez à supprimer la ligne `error_log`.
- Conserver les journaux compressés 14 jours suffit pour localiser les problèmes récents ; pour les tendances long terme, regardez la supervision, pas les journaux.

## Liste de contrôle

- [ ] `log_errors` est activé et les erreurs ont un endroit où atterrir
- [ ] La rotation des journaux est configurée et `logrotate -d` a été exécuté à blanc
- [ ] Les codes 500 se retrouvent dans les journaux
- [ ] Il existe une sonde HTTP qui vise une page dynamique
- [ ] Pas de valeurs sensibles dans les journaux
