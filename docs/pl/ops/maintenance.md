<h1>Codzienna konserwacja</h1>

Uporządkowane według częstotliwości. Każdą pozycję można potwierdzić jednym poleceniem, bez polegania na pamięci.

## Codziennie (lub gdy uruchomi się alarm)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Co tydzień

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

Kryterium oceny kopii zapasowej to «możliwość przywrócenia», a nie «istnienie pliku». Przeprowadzaj ćwiczenie co najmniej raz w miesiącu (zob. [Kopia zapasowa i przywracanie](../integrate/backup-restore.nomen)).

## Co miesiąc

| Pozycja | Jak sprawdzić |
| --- | --- |
| Ważność certyfikatu | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| Aktualizacja bazy GeoIP | Pobierz ponownie mmdb (GeoLite2 aktualizuje się co tydzień; bez aktualizacji lokalizacja miasta będzie się przesuwać) |
| Wzrost dziennika aktywności | `SELECT COUNT(*) FROM activity_logs;` — jeśli za duży, archiwizuj według czasu |
| Bezpieczeństwo zależności | `composer audit` (jeśli jest composer) |
| Wolne zapytania | Sprawdź, czy w `slow_query_log` pojawiło się coś nowego |

## Co kwartał

- **Ćwiczenie przywracania**: Przywróć raz z kopii zapasowej w środowisku testowym; zaliczone tylko wtedy, gdy uda się zalogować.
- **Przegląd uprawnień**: `SELECT id, unid, username, role FROM users WHERE role='admin';` Odbierz, co należy odebrać.
- **Czyszczenie tokenów**: Wygasłe `oauth_access_tokens` / `oauth_refresh_tokens` można usunąć.
- **Aktualizacje wtyczek**: Użyj `php bin/nomen plugins list`, aby sprawdzić, czy coś zostało pominięte z powodu wymagań wersji.

## Rotacja logów

Bez rotacji logi prędzej czy później zapełnią dysk.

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

Należy objąć zarówno dziennik błędów PHP-FPM, jak i logi nginx. **Po zmianie wykonaj próbę na sucho poleceniem `logrotate -d`**, aby potwierdzić dopasowanie plików.

## Co monitorować

| Metryka | Normalnie | Próg alarmowy |
| --- | --- | --- |
| Kod statusu HTTP | 2xx/3xx | 5xx pojawiający się ciągle |
| Czas odpowiedzi | \< 500ms | \> 2s utrzymujące się przez 1 minutę |
| Obciążenie pamięci `full avg300` | \< 5 | \> 10 |
| Obciążenie IO `full avg300` | \< 10 | \> 20 |
| Użycie dysku | \< 80% | \> 90% |
| Liczba połączeń z bazą danych | Stabilna | Blisko limitu |

Do zewnętrznych sond zaleca się adres, **który naprawdę renderuje PHP** (np. `/special/version`) — lepiej oddaje rzeczywisty stan niż statyczna strona główna.

## Aktualizacja programu

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

Pełną procedurę i wyjątki znajdziesz w [Instalacja / Aktualizacja](../install.nomen) oraz [Zgodność i aktualizacje](../internals/compatibility.nomen).

## Sprawy sezonowe

- Sprawdź wydajność przed początkiem roku szkolnego / wydarzeniem; nie zwiększaj jej w samym dniu wydarzenia.
- Zapisz daty wygaśnięcia domeny i certyfikatu w kalendarzu.
- Przed przekazaniem operacji (w tym własnej pamięci za trzy miesiące) zapisz, «która maszyna, który katalog, gdzie są kopie zapasowe».
