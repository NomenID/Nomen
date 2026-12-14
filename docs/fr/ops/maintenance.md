<h1>Maintenance quotidienne</h1>

Classé par fréquence. Chaque élément peut être vérifié avec une seule commande, sans se fier à la mémoire.

## Tous les jours (ou lorsqu'une alerte se déclenche)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Hebdomadaire

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

Le critère d'une sauvegarde, c'est « pouvoir la restaurer », pas « le fichier existe ». Entraînez-vous au moins une fois par mois (voir [Sauvegarde et restauration](../integrate/backup-restore.nomen)).

## Mensuel

| Élément | Comment vérifier |
| --- | --- |
| Validité du certificat | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| Mise à jour de la base GeoIP | Re-téléchargez le mmdb (GeoLite2 est mis à jour chaque semaine ; sans mise à jour, la localisation en ville dérive) |
| Croissance du journal d'activité | `SELECT COUNT(*) FROM activity_logs;` — s'il devient trop gros, archivez par période |
| Sécurité des dépendances | `composer audit` (si composer est présent) |
| Requêtes lentes | Vérifiez si quelque chose de nouveau est apparu dans `slow_query_log` |

## Trimestriel

- **Exercice de restauration** : Restaurez une fois à partir d'une sauvegarde dans un environnement de test ; ce n'est validé que si vous pouvez vous connecter.
- **Révision des permissions** : `SELECT id, unid, username, role FROM users WHERE role='admin';` Révoquez ce qui doit l'être.
- **Nettoyage des tokens** : Les `oauth_access_tokens` / `oauth_refresh_tokens` expirés peuvent être supprimés.
- **Mises à jour des plugins** : Utilisez `php bin/nomen plugins list` pour voir si quelque chose a été sauté à cause des exigences de version.

## Rotation des journaux

Sans rotation, les journaux finiront par remplir le disque.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

Le journal d'erreurs de PHP-FPM et les journaux de nginx doivent tous être couverts. **Après la modification, faites un essai à blanc avec `logrotate -d`** pour confirmer que les fichiers correspondent.

## Ce qu'il faut surveiller

| Métrique | Normal | Seuil d'alerte |
| --- | --- | --- |
| Code de statut HTTP | 2xx/3xx | 5xx apparaissant de façon continue |
| Temps de réponse | \< 500ms | \> 2s pendant 1 minute |
| Pression mémoire `full avg300` | \< 5 | \> 10 |
| Pression IO `full avg300` | \< 10 | \> 20 |
| Utilisation du disque | \< 80% | \> 90% |
| Connexions à la base de données | Stables | Proche de la limite |

Pour les sondes externes, visez une URL **qui rend réellement du PHP** (par exemple `/special/version`) : elle reflète mieux l'état réel qu'une page d'accueil statique.

## Mise à jour du programme

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Pour la procédure complète et les exclusions, voir [Installation / Mise à niveau](../install.nomen) et [Compatibilité et mises à niveau](../internals/compatibility.nomen).

## Sujets saisonniers

- Vérifiez la capacité avant la rentrée / un événement ; n'étendez pas le jour même de l'événement.
- Notez dans le calendrier les dates d'expiration du domaine et du certificat.
- Avant de passer la main sur l'exploitation (y compris à votre propre mémoire dans trois mois), écrivez « quelle machine, quel répertoire, où sont les sauvegardes ».
