<h1>Dagelijks onderhoud</h1>

Geordend op frequentie. Elk onderdeel kan met één opdracht worden gecontroleerd, zonder op het geheugen te vertrouwen.

## Dagelijks (of wanneer een melding wordt geactiveerd)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Wekelijks

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

Het criterium voor een back-up is «dat je hem kunt terugzetten», niet «dat het bestand bestaat». Oefen minstens één keer per maand (zie [Back-up en herstel](../integrate/backup-restore.nomen)).

## Maandelijks

| Onderdeel | Hoe te controleren |
| --- | --- |
| Geldigheid van het certificaat | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| GeoIP-database bijwerken | Download de mmdb opnieuw (GeoLite2 wordt wekelijks bijgewerkt; zonder update loopt de stadslocatie af) |
| Groei van het activiteitenlogboek | `SELECT COUNT(*) FROM activity_logs;` — als het te groot wordt, archiveren op tijd |
| Beveiliging van afhankelijkheden | `composer audit` (als composer aanwezig is) |
| Trage queries | Kijk of er iets nieuws is verschenen in `slow_query_log` |

## Per kwartaal

- **Hersteloefening**: Zet één keer een back-up terug in een testomgeving; het is pas geslaagd als je kunt inloggen.
- **Rechtencontrole**: `SELECT id, unid, username, role FROM users WHERE role='admin';` Trek in wat ingetrokken moet worden.
- **Token-opruiming**: Verlopen `oauth_access_tokens` / `oauth_refresh_tokens` kunnen worden verwijderd.
- **Plugin-updates**: Gebruik `php bin/nomen plugins list` om te zien of iets is overgeslagen vanwege versie-eisen.

## Logrotatie

Zonder rotatie vullen de logs vroeg of laat de schijf.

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

Zowel het foutenlogboek van PHP-FPM als de logs van nginx moeten worden gedekt. **Voer na de wijziging een dry run uit met `logrotate -d`** om te bevestigen dat de bestanden matchen.

## Wat te bewaken

| Metriek | Normaal | Alertdrempel |
| --- | --- | --- |
| HTTP-statuscode | 2xx/3xx | 5xx die aanhoudend verschijnt |
| Reactietijd | \< 500ms | \> 2s gedurende 1 minuut |
| Geheugendruk `full avg300` | \< 5 | \> 10 |
| IO-druk `full avg300` | \< 10 | \> 20 |
| Schijfgebruik | \< 80% | \> 90% |
| Databaseverbindingen | Stabiel | Nabij het maximum |

Voor externe probes is het aan te raden een URL te gebruiken **die PHP echt rendert** (bijvoorbeeld `/special/version`); dat geeft de werkelijke staat beter weer dan een statische homepage.

## Het programma updaten

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Voor de volledige procedure en uitzonderingen, zie [Installatie / Upgrade](../install.nomen) en [Compatibiliteit en upgrades](../internals/compatibility.nomen).

## Seizoensgebonden zaken

- Controleer de capaciteit vóór het nieuwe schooljaar / een evenement; breid niet op de dag van het evenement zelf uit.
- Noteer de vervaldatums van domein en certificaat in de agenda.
- Schrijf vóór de overdracht van het beheer (ook aan je eigen geheugen over drie maanden) op: «welke machine, welke map, waar de back-ups staan».
