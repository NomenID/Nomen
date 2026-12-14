<h1>Tägliche Wartung</h1>

Nach Frequenz geordnet. Jeder Punkt lässt sich mit einem einzigen Befehl überprüfen – ohne aufs Gedächtnis zu bauen.

## Täglich (oder wenn ein Alarm ausgelöst wird)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Wöchentlich

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

Der Maßstab für ein Backup ist „wiederherstellbar", nicht „Datei vorhanden". Mindestens einmal im Monat üben (siehe [Backup und Wiederherstellung](../integrate/backup-restore.nomen)).

## Monatlich

| Punkt | So prüfen |
| --- | --- |
| Gültigkeit des Zertifikats | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| GeoIP-Datenbank aktualisieren | mmdb neu herunterladen (GeoLite2 wird wöchentlich aktualisiert; ohne Update driften die Stadtangaben) |
| Wachstum des Aktivitätsprotokolls | `SELECT COUNT(*) FROM activity_logs;` – falls zu groß, zeitlich archivieren |
| Sicherheit der Abhängigkeiten | `composer audit` (falls composer vorhanden) |
| Langsame Abfragen | In `slow_query_log` prüfen, ob etwas Neues aufgetaucht ist |

## Vierteljährlich

- **Wiederherstellungsübung**: Einmal in einer Testumgebung aus einem Backup wiederherstellen; erst wenn man sich anmelden kann, gilt es als bestanden.
- **Berechtigungsüberprüfung**: `SELECT id, unid, username, role FROM users WHERE role='admin';` Entziehen, was entzogen werden muss.
- **Token-Bereinigung**: Abgelaufene `oauth_access_tokens` / `oauth_refresh_tokens` können gelöscht werden.
- **Plugin-Updates**: Mit `php bin/nomen plugins list` prüfen, ob etwas wegen Versionsanforderungen übersprungen wurde.

## Log-Rotation

Ohne Rotation füllen die Logs früher oder später die Platte.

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

Sowohl das Fehlerprotokoll von PHP-FPM als auch die nginx-Logs müssen abgedeckt sein. **Nach der Änderung `logrotate -d` als Trockenlauf ausführen**, um zu bestätigen, dass die Dateien gematcht werden.

## Was zu überwachen ist

| Metrik | Normal | Alarmschwelle |
| --- | --- | --- |
| HTTP-Statuscode | 2xx/3xx | 5xx tritt durchgehend auf |
| Antwortzeit | \< 500ms | \> 2s für 1 Minute |
| Speicherdruck `full avg300` | \< 5 | \> 10 |
| IO-Druck `full avg300` | \< 10 | \> 20 |
| Festplattennutzung | \< 80% | \> 90% |
| Datenbankverbindungen | Stabil | Nahe am Limit |

Für externe Sonden sollte eine URL verwendet werden, **die PHP tatsächlich rendert** (z. B. `/special/version`) – das spiegelt den echten Zustand besser wider als eine statische Startseite.

## Das Programm aktualisieren

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Den vollständigen Ablauf und Ausnahmen findest du unter [Installation / Upgrade](../install.nomen) und [Kompatibilität und Upgrades](../internals/compatibility.nomen).

## Saisonale Angelegenheiten

- Vor Schulbeginn / einer Veranstaltung die Kapazität prüfen, nicht erst am Veranstaltungstag erweitern.
- Die Ablaufdaten von Domain und Zertifikat im Kalender notieren.
- Vor der Übergabe der Wartung (auch an das eigene Gedächtnis in drei Monaten) aufschreiben: „Welche Maschine, welches Verzeichnis, wo die Backups liegen".
