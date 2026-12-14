<h1>Log e monitoraggio</h1>

Quando qualcosa si rompe, la cosa più preziosa sono i log. I log di Nomen si dividono in tre livelli: nginx, PHP-FPM e l'applicazione.

## Dove si trovano

| Log | Posizione (pannello BT) | Contenuto |
| --- | --- | --- |
| accessi nginx | `/www/wwwlogs/<domain>.log` | Per ogni richiesta: IP, UA, codice di stato, tempo |
| errori nginx | `/www/wwwlogs/<domain>.error.log` | Timeout dell'upstream, crash di PHP |
| PHP-FPM | Uguale (`error_log` punta lì) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Applicazione | Uguale | Output di `error_log()` |

Senza pannello BT: guarda `error_log` in `php.ini` e le direttive `access_log` / `error_log` di nginx.

## Convenzioni sui prefissi

| Prefisso | Origine | Vale la pena occuparsene? |
| --- | --- | --- |
| `[nomen]` | Errori del core; i 500 hanno un codice di 8 caratteri | Sì |
| `[Plugins]` | Caricamento plugin / registrazione hook falliti | Sì |
| `[SECURITY]` | Cose come un pepper non impostato | **Obbligatorio** |
| `[Session]` / `[redis]` / `[cache]` | Fallback del backend | Ogni tanto |
| `[GeoIP]` | Libreria mancante / errori di parsing | Ignora |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Come risalire all'errore segnalato dall'utente

L'utente ti dà un codice di 8 caratteri (quello mostrato nella pagina):

```bash
grep '3f9a1c7e' <域名>.error.log
```

I codici esistono solo per gli errori sopra il 500; i 4xx non ne generano uno (è un rifiuto normale).

Nessun codice? Dai un momento preciso più l'indirizzo della pagina:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Cosa mostra il log degli accessi

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Attenzione al log\_format di nginx**: il formato predefinito non include i tempi; aggiungi `$request_time` tu stesso nel vhost.

## Cosa non aspettarsi dai log

- **Il log errori di PHP potrebbe essere spento**: con `display_errors=Off` e `log_errors=Off` non viene scritto nulla. Controlla con `php -i | grep log_errors`.
- **I log di CLI e FPM non sono lo stesso posto**: gli errori di `php bin/nomen` finiscono su stderr, non nei log di nginx.
- **`error_log()` scrive nell'error\_log di PHP**, non in un file proprio dell'applicazione. Per separarli, usa `error_log($msg, 3, '/path')`.

## Monitoraggio

Se i probe esterni bastano, non installare un mucchio di agenti. Come minimo:

1. **Probe HTTP**: colpisci un indirizzo che renderizza davvero PHP (`/special/version`), una volta al minuto, alert dopo 3 fallimenti consecutivi.
1. **Disco**: alert oltre l'85%.
1. **Certificati**: alert 14 giorni prima della scadenza.
1. **Backup**: alert quando un file non viene aggiornato da più di 26 ore.

Se autogestisci Uptime Kuma, i dati heartbeat stanno in MySQL (non in SQLite). Per interrogare l'ultimo stato:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Quando qualcosa va giù, guarda prima la **linea temporale** (a che ora, quali siti, quale causa) — più affidabile che campionare da solo di continuo.

## Conservazione e privacy

- I log degli accessi contengono IP e UA — informazioni personali; scrivi il periodo di conservazione nella privacy policy.
- **Non loggare token, password o codici email**. Dopo il debug, ricorda di rimuovere la riga `error_log`.
- Conservare i log compressi per 14 giorni basta per individuare problemi recenti; le tendenze a lungo termine si guardano nel monitoraggio, non nei log.

## Lista di controllo

- [ ] `log_errors` è attivo e gli errori hanno dove finire
- [ ] La rotazione dei log è configurata e `logrotate -d` è stato eseguito a secco
- [ ] I codici dei 500 si trovano nei log
- [ ] C'è un probe HTTP che colpisce una pagina dinamica
- [ ] Nessun valore sensibile nei log
