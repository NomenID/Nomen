<h1>Logs en bewaking</h1>

Als er iets misgaat, zijn logs het meest waardevol. De logs van Nomen bestaan uit drie lagen: nginx, PHP-FPM en de applicatie.

## Waar ze staan

| Log | Locatie (BT-paneel) | Inhoud |
| --- | --- | --- |
| nginx-toegang | `/www/wwwlogs/<域名>.log` | Per verzoek: IP, UA, statuscode, duur |
| nginx-fout | `/www/wwwlogs/<域名>.error.log` | Upstream-timeouts, PHP-crashes |
| PHP-FPM | Zelfde (`error_log` wijst ernaar) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Applicatie | Zelfde | Uitvoer van `error_log()` |

Zonder het BT-paneel: kijk naar `error_log` in `php.ini` en de `access_log`- en `error_log`-richtlijnen van nginx.

## Prefixconventies

| Prefix | Bron | De moeite waard om op te reageren? |
| --- | --- | --- |
| `[nomen]` | Kernfouten; 500s dragen een code van 8 tekens | Ja |
| `[Plugins]` | Fouten bij laden van plugins / registreren van hooks | Ja |
| `[SECURITY]` | Dingen zoals een niet ingestelde pepper | **Moet** |
| `[Session]` / `[redis]` / `[cache]` | Backend-fallbacks | Af en toe |
| `[GeoIP]` | Ontbrekende bibliotheek / parseerfouten | Negeer |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Een fout van een gebruiker opzoeken

De gebruiker geeft je een code van 8 tekens (die op de pagina wordt getoond):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Codes bestaan alleen voor fouten boven 500; 4xx levert er geen op (dat is een normale afwijzing).

Geen code? Geef dan een tijdstip plus het pagina-adres:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Wat de toegangslog laat zien

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Let op de log\_format van nginx**: de standaardindeling bevat geen tijdsduur; voeg `$request_time` zelf toe in de vhost.

## Wat je niet van logs moet verwachten

- **PHP's foutlog kan uit staan**: met `display_errors=Off` en `log_errors=Off` wordt er niets geschreven. Controleer met `php -i | grep log_errors`.
- **CLI- en FPM-logs staan niet op dezelfde plek**: fouten van `php bin/nomen` gaan naar stderr, niet naar de nginx-logs.
- **`error_log()` schrijft naar PHP's error\_log**, niet naar een bestand van de applicatie zelf. Gebruik `error_log($msg, 3, '/path')` om ze te scheiden.

## Bewaking

Als externe probes genoeg zijn, installeer dan geen stapel agents. Minimaal:

1. **HTTP-probe**: sla een adres aan dat echt PHP rendert (`/special/version`), één keer per minuut, waarschuwing na 3 opeenvolgende fouten.
1. **Schijf**: waarschuwen boven 85%.
1. **Certificaten**: waarschuwen 14 dagen voor vervaldatum.
1. **Back-ups**: waarschuwen als een bestand langer dan 26 uur niet is bijgewerkt.

Als je Uptime Kuma zelf host, staat de heartbeat-data in MySQL (niet in SQLite). Om de laatste status op te vragen:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Kijk bij een storing eerst naar de **tijdlijn** (wanneer, welke sites, waardoor) — betrouwbaarder dan zelf keer op keer samplen.

## Bewaartermijn en privacy

- Toegangslogs bevatten IP's en UA's — persoonlijke gegevens; zet de bewaartermijn in het privacybeleid.
- **Log geen tokens, wachtwoorden of e-mailcodes**. Verwijder na het debuggen de `error_log`-regel.
- Gecomprimeerde logs 14 dagen bewaren is genoeg om recente problemen te vinden; volg lange-termijntrends in bewaking, niet in logs.

## Checklist

- [ ] `log_errors` staat aan en fouten hebben een plek om te landen
- [ ] Logrotatie is geconfigureerd en `logrotate -d` is drooggedraaid
- [ ] 500-codes zijn terug te vinden in de logs
- [ ] Er is een HTTP-probe die een dynamische pagina raakt
- [ ] Geen gevoelige waarden in de logs
