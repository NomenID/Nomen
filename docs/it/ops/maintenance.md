<h1>Manutenzione quotidiana</h1>

Elencato per frequenza. Ogni voce può essere verificata con un solo comando, senza affidarsi alla memoria.

## Ogni giorno (o quando scatta un allarme)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Settimanalmente

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

Il criterio per un backup è «ripristinabile», non «il file esiste». Esercitati almeno una volta al mese (vedi [Backup e ripristino](../integrate/backup-restore.nomen)).

## Mensilmente

| Voce | Come verificare |
| --- | --- |
| Validità del certificato | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| Aggiornamento database GeoIP | Scarica di nuovo il mmdb (GeoLite2 si aggiorna ogni settimana; senza aggiornamento, la posizione della città si sposta) |
| Crescita del registro attività | `SELECT COUNT(*) FROM activity_logs;` — se troppo grande, archivia per periodo |
| Sicurezza delle dipendenze | `composer audit` (se composer è disponibile) |
| Query lente | Controlla se è apparso qualcosa di nuovo in `slow_query_log` |

## Trimestralmente

- **Esercitazione di ripristino**: Ripristina una volta da un backup in un ambiente di test; vale solo se riesci ad accedere.
- **Revisione dei permessi**: `SELECT id, unid, username, role FROM users WHERE role='admin';` Revoca ciò che va revocato.
- **Pulizia dei token**: I `oauth_access_tokens` / `oauth_refresh_tokens` scaduti possono essere eliminati.
- **Aggiornamenti dei plugin**: Usa `php bin/nomen plugins list` per vedere se qualcosa è stato saltato per requisiti di versione.

## Rotazione dei log

Senza rotazione, i log riempiranno il disco prima o poi.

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

Vanno coperti sia il log degli errori di PHP-FPM sia i log di nginx. **Dopo la modifica, fai un dry run con `logrotate -d`** per confermare che i file corrispondano.

## Cosa monitorare

| Metrica | Normale | Soglia di allarme |
| --- | --- | --- |
| Codice di stato HTTP | 2xx/3xx | 5xx consecutivi |
| Tempo di risposta | \< 500ms | \> 2s per 1 minuto |
| Pressione memoria `full avg300` | \< 5 | \> 10 |
| Pressione IO `full avg300` | \< 10 | \> 20 |
| Utilizzo del disco | \< 80% | \> 90% |
| Connessioni al database | Stabile | Vicino al limite |

Per i probe esterni si consiglia di puntare a un URL **che renderizzi davvero PHP** (ad esempio `/special/version`), perché riflette lo stato reale meglio di una home page statica.

## Aggiornare il programma

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Per la procedura completa e le esclusioni, vedi [Installazione / Aggiornamento](../install.nomen) e [Compatibilità e aggiornamenti](../internals/compatibility.nomen).

## Questioni stagionali

- Controlla la capacità prima dell'inizio dell'anno scolastico / di un evento; non espandere il giorno stesso dell'evento.
- Annota nel calendario le date di scadenza del dominio e del certificato.
- Prima di passare la mano sull'operatività (incluso alla tua memoria di tre mesi dopo), scrivi «quale macchina, quale directory, dove sono i backup».
