<h1>Rozwiązywanie problemów</h1>

Szukaj po objawie. Każda pozycja podaje «czego najpierw poszukać» i «jak to potwierdzić» — nie restartuj od razu.

## Strona się nie otwiera

Najpierw rozstrzygnij, czy to **warstwa sieciowa** czy **warstwa aplikacji**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Wynik | Ocena |
| --- | --- |
| TCP w ogóle nie działa | To sprawa maszyny lub sieci, nie Nomen |
| TCP działa, HTTP nie odpowiada | Warstwa aplikacji jest zapchana: PHP-FPM na 100%, baza nieosiągalna |
| HTTP odpowiada, ale 5xx | Zobacz logi błędów, patrz «500» poniżej |

**TCP działa, ale uwierzytelnianie SSH się zawiesza**: maszyna może być przeciążona (CPU nie do zdobycia, nawet sshd nie odpowiada). Nie próbuj ponownie; sprawdzaj co minutę lub dwie i przygotuj wejście przez panel / konsolę.

## 500

1. Na stronie jest 8-znakowy kod (`[3f9a1c7e]`), `grep` go.
1. W logach będą typ wyjątku, plik i numer linii.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Częste przyczyny:

| Widzisz w logach | Przyczyna |
| --- | --- |
| `SQLSTATE` | Baza nieosiągalna / baza nie istnieje / uprawnienia |
| `Class "..." not found` | Prefiks autoload wtyczki nie zgadza się z namespace |
| `Undefined variable` / wywołanie metody na `null` | Brakuje zmiennej szablonu (najłatwiej przy nadpisywaniu przez skórkę) |
| `Allowed memory size exhausted` | Za mało pamięci; sprawdź, czy któreś zapytanie nie pobiera za dużo |

Tymczasowo włącz szczegółowe błędy: `APP_DEBUG=1` w `.env`, **zaraz po weryfikacji wróć do 0**.

## 404

| Objaw | Przyczyna |
| --- | --- |
| Działa tylko strona główna, reszta 404 | W nginx brakuje `try_files` |
| Adres katalogu (`/w/`) daje 404 | W `try_files` brakuje `$uri/` |
| Strona wtyczki daje 404 | Wtyczka nie włączona albo trasa niezarejestrowana (status przez `plugins list`) |
| `/special/*` daje 404 | Slug źle napisany albo wtyczka niezaładowana |
| Strona ma treść, ale status 404 | Reguła wrażliwych plików panelu blokuje po rozszerzeniu; sprawdź reguły blokowania nginx |
| Test pokazuje 404, choć strona żyje | Test `curl -I` (HEAD): trasa rejestruje tylko GET, HEAD zawsze 404. Do weryfikacji użyj `curl -s -o /dev/null -w '%{http_code}'`; `-I` tylko do nagłówków cache statycznych plików |

## Style / skrypty wtyczki wszystkie zniknęły

Objaw: strona się otwiera, ale CSS i JS wtyczki się nie ładują (ikonki się rozjechały, interakcje nie działają).

Przyczyna: w vhoście jest blok regexp taki jak `location ~ .*\.(js|css)?$`, który przed PHP szuka na dysku `/plugin-assets/xxx.css`; jak nie znajdzie, zwraca 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

Dopasowanie prefiksu `^~` ma pierwszeństwo przed regexp. Po dodaniu najpierw `nginx -t`, potem `reload`.

## Ciągłe 302 do /activate

Konto nie ma żadnego zweryfikowanego adresu e-mail.

- Rejestracja własna: odbierz e-mail aktywacyjny albo wyślij go ponownie.
- Zmieniono e-mail bez weryfikacji: ten rekord w `user_emails` ma `verified = 0`.
- Konto dziecka: zgoda rodzica (`consent_at`) też się liczy jako przejście; sprawdź `family_members`.

## Ciągłe 302 do /recovery/secure

Konto jest w «trybie odzyskiwania» (naprawa bezpieczeństwa nie została dokończona).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Zostanie zdjęte, gdy procedura odzyskiwania dobiegnie końca (`status = completed`). Jak się zawiesza, sprawdź, czy token został zużyty, ale procedura nie została dokończona.

## Nie można się zalogować

| Objaw | Przyczyna |
| --- | --- |
| Hasło dobre, a komunikat mówi błąd | Pepper się zmienił (baza i `installed.php` to nie ta sama para) |
| Hasło dobre, ale ciągle wraca do logowania | Cookie wyczyszczone, `session_name` zmienione, cross-domain |
| Kod dwustopniowy dobry, ale wraca | `two_factor_pending_ttl` za krótki albo magazyn sesji nie jest zapisywalny |
| Administrator nie wejdzie do panelu | `users.role` to nie `admin`; `php bin/nomen user:promote <用户名>` |
| Wszystkie pięć metod wyłączone | `php bin/nomen auth:reset` |

## Brak e-maili

1. Czy `smtp.host` jest pusty (pusty = nic nie wysyła, a **strona i tak pokazuje sukces**).
1. W logach błędów szukaj `SMTP`.
1. Spróbuj osobno z linii poleceń: `swaks ...` (patrz [SMTP](../integrate/smtp.nomen)).
1. Spam odbiorcy: sprawdź SPF / DKIM / DMARC.

## Treść zmieniona, a strona wciąż stara

Sprawdzaj w tej kolejności:

1. **Warstwa PHP**: opcache włączony i kontrola znaczników czasu wyłączona → reload PHP-FPM.
1. **Cache**: `data/cache/` albo Redis (strona wersji 60 sekund, sprawdzanie aktualizacji 30 minut).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>` i patrz na `cf-cache-status`. `HIT` to cache; dorzuć bezużyteczny `?v=1`, żeby to ominąć i sprawdzić.
1. **Przeglądarka**: twarde odświeżenie (Ctrl+F5).

Statyczne pliki (CSS/JS), które się zmieniły, wymagają nowego `?v=`, inaczej ani przeglądarka, ani CDN nie pobiorą nowej wersji.

## Upload nie działa

| Objaw | Przyczyna |
| --- | --- |
| Komunikat sukcesu, ale plik bez zmian | `public/assets/...` niezapisywalny (właścicielem nie jest `www`) |
| 413 | `client_max_body_size` w nginx za mały |
| Nie działa tylko awatar | Brak GD / fileinfo; upload automatycznie degraduje do «wklejenia linku» |
| Nie działa upload dokumentów | Limit 1 MB na sztukę, maksymalnie 5 sztuk |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Nagłe spowolnienie

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Metryka | Normalnie | Napięcie |
| --- | --- | --- |
| `full avg300` z `pressure/memory` | \< 5 | \> 10 |
| `full avg300` z `pressure/io` | \< 10 | \> 20 |
| `si` / `so` swap | 0 | ciągle niezerowe |

**Nie oceniaj pamięci po sumach used lub RSS z `free`**: strony współdzielone są liczone podwójnie. Do rzeczywistego użycia sumuj `Pss` z `/proc/*/smaps_rollup`.

## Dysk pełny

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Najpierw posegreguj, potem usuń: jednorazowe śmieci (stare logi, stare kopie zapasowe), rosnące cache (logi, pliki tymczasowe), prawdziwe dane. **Nie rób pełnej weryfikacji plików GB-owych**; na wolnym dysku to bardzo wolne.

Brak skonfigurowanej rotacji logów to najczęstszy powód «dysku powoli się zapełniającego».

## Podstawowa kolejność diagnozowania

1. **Tylko do odczytu**: logi, kody statusu, `df`/`free`/`uptime`.
1. **Potwierdzenie**: czy da się to odtworzyć, czy dotyczy wszystkich.
1. **Minimalna zmiana**: najpierw reload, restart dopiero w ostateczności.
1. **Plan wycofania**: przed działaniem pomyśl, jak się wycofać.

«Myślę, że to zaraz padnie» nie jest powodem, żeby działać na własną rękę — żeby zatrzymać usługę, zmienić konfigurację albo przenieść dane, najpierw powiedz, co zmieniasz, dlaczego i jak się wycofasz.
