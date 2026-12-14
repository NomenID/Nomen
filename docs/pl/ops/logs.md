<h1>Logi i monitorowanie</h1>

Gdy coś się psuje, najcenniejsze są logi. Logi Nomen dzielą się na trzy warstwy: nginx, PHP-FPM i aplikacja.

## Gdzie się znajdują

| Log | Lokalizacja (panel BT) | Zawartość |
| --- | --- | --- |
| dostęp nginx | `/www/wwwlogs/<域名>.log` | Na każde żądanie: IP, UA, kod statusu, czas |
| błędy nginx | `/www/wwwlogs/<域名>.error.log` | Przekroczenia czasu upstream, awarie PHP |
| PHP-FPM | To samo (`error_log` wskazuje na nie) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Aplikacja | To samo | Wynik `error_log()` |

Bez panelu BT: sprawdź `error_log` w `php.ini` oraz dyrektywy `access_log` / `error_log` nginx.

## Konwencje prefiksów

| Prefiks | Źródło | Czy warto reagować? |
| --- | --- | --- |
| `[nomen]` | Błędy rdzenia; 500 niosą 8-znakowy kod | Tak |
| `[Plugins]` | Błędy ładowania wtyczek / rejestracji hooków | Tak |
| `[SECURITY]` | Rzeczy takie jak nieustawiony pepper | **Musisz** |
| `[Session]` / `[redis]` / `[cache]` | Awaryjne mechanizmy zaplecza | Czasem |
| `[GeoIP]` | Brakująca biblioteka / błędy parsowania | Ignoruj |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Jak sprawdzić błąd zgłoszony przez użytkownika

Użytkownik podaje ci 8-znakowy kod (ten wyświetlany na stronie):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Kody istnieją tylko dla błędów powyżej 500; 4xx ich nie generuje (to normalna odmowa).

Brak kodu? Podaj punkt w czasie plus adres strony:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## Co widać w logu dostępu

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Uważaj na log\_format nginx**: domyślny format nie zawiera czasu; dodaj `$request_time` sam w vhoście.

## Czego nie oczekiwać od logów

- **Log błędów PHP może być wyłączony**: przy `display_errors=Off` i `log_errors=Off` nic nie jest zapisywane. Sprawdź `php -i | grep log_errors`.
- **Logi CLI i FPM to nie to samo miejsce**: błędy `php bin/nomen` trafiają do stderr, nie do logów nginx.
- **`error_log()` zapisuje do error\_log PHP**, nie do pliku aplikacji. Aby je rozdzielić, użyj `error_log($msg, 3, '/path')`.

## Monitorowanie

Jeśli zewnętrzne sondy wystarczą, nie instaluj stosu agentów. Przynajmniej:

1. **Sonda HTTP**: traf w adres, który naprawdę renderuje PHP (`/special/version`), raz na minutę, alarm po 3 kolejnych awariach.
1. **Dysk**: alarm powyżej 85%.
1. **Certyfikaty**: alarm 14 dni przed wygaśnięciem.
1. **Kopie zapasowe**: alarm, gdy plik nie był aktualizowany przez ponad 26 godzin.

Jeśli samodzielnie hostujesz Uptime Kuma, dane heartbeat znajdują się w MySQL (nie w SQLite). Aby sprawdzić ostatni status:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Gdy coś pada, najpierw spójrz na **oś czasu** (kiedy, które strony, z jakiego powodu) — to pewniejsze niż ciągłe własne próbkowanie.

## Przechowywanie i prywatność

- Logi dostępu zawierają adresy IP i UA — to dane osobowe; wpisz okres przechowywania do polityki prywatności.
- **Nie loguj tokenów, haseł ani kodów e-mail**. Po debugowaniu pamiętaj o usunięciu linii `error_log`.
- Skompresowane logi przechowywane przez 14 dni wystarczą, by znaleźć ostatnie problemy; długoterminowe trendy obserwuj w monitorowaniu, nie w logach.

## Lista kontrolna

- [ ] `log_errors` jest włączony, a błędy mają gdzie lądować
- [ ] Rotacja logów jest skonfigurowana i `logrotate -d` został przetestowany na sucho
- [ ] Kody 500 można znaleźć w logach
- [ ] Jest sonda HTTP i trafia w dynamiczną stronę
- [ ] W logach nie ma wrażliwych wartości
