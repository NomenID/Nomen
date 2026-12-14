<h1>Obsługa błędów</h1>

Zasada jest tylko jedna: **sam krok zgłaszania błędu nie może się wyłożyć**. Dlatego strona błędu nie czyta pakietu językowego, nie czyta skórki i nie odpytuje bazy danych — jeśli cokolwiek z tych trzech się zepsuje, nadal zobaczysz czytelne zdanie, a nie biały ekran.

## Strona błędu

`src/ErrorPage.php` obsługuje wszystkie wyjścia:

| Punkt wejścia | Wyzwalacz |
| --- | --- |
| `Response::error($code, $message)` | Kontroler sam zgłasza błąd |
| `set_exception_handler` | Nieprzechwycony wyjątek |
| `register_shutdown_function` | Prawdziwy błąd krytyczny (brak pamięci, błąd parsowania) |

Najpierw wyrzuca cały niedokończony HTML z bufora, a potem renderuje, więc nie pojawi się „strona wyrenderowana w połowie + pod spodem czerwony tekst".

`Response::error()` obsługuje kody: `400` `403` `404` `405` `429` `500` `503`. Wystarczy wywołać je w pluginie:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Przekroczenie uprawnień zawsze zwracaj 404, nie 403**: 403 potwierdza, że „ten rekord istnieje", i może być wykorzystane do sondowania.

## Numer dla 500

Przy 500 i wyżej generowany jest 8-cyfrowy numer szesnastkowy, zapisywany jednocześnie do logu błędów i na stronie:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Niech użytkownik przekaże ci ten numer; `grep 3f9a1c7e` pozwala namierzyć ten konkretny przypadek. 4xx nie generuje numeru (to normalna odmowa, nie awaria).

## APP\_DEBUG

Gdy w `.env` jest `APP_DEBUG=1`, strona 500 pokazuje typ wyjątku, komunikat, numer linii w pliku i stos wywołań; po wyłączeniu pokazuje tylko numer.

**Nigdy nie włączaj tego na produkcji.** Ujawnia ścieżki plików i wewnętrzną strukturę. Lokalnie debugowanie z nim jest wygodne, ale przed wydaniem sprawdź:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Log

Wszystko idzie przez `error_log()` i trafia do logu błędów PHP-FPM (przy 宝塔 jest to `/www/wwwlogs/<域名>.error.log`). Z prefiksem w nawiasach kwadratowych, żeby łatwo było grepować:

| Prefiks | Źródło |
| --- | --- |
| `[nomen]` | Błąd rdzenia |
| `[Plugins]` | Ładowanie pluginów, rejestracja hooków |
| `[SECURITY]` | Problemy konfiguracyjne, np. nie ustawionego pepper |
| `[Session]` / `[redis]` | Fallback backendu sesji |

Debugowanie w pluginie też pisz w tym formacie:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Nie zapisuj danych użytkownika do logu**: e-mail, prywatne dane poza IP, tokeny i hashe haseł — nic z tego. Logi zobaczy admin, bywają backupowane i mogą zostać wklejone publicznie.

## Typowe kody błędów

| Kod | Kiedy używać |
| --- | --- |
| 400 | Parametry niepoprawne (nie chodzi o brak CSRF; tam ustal semantykę 419/403 sam) |
| 403 | Wiadomo, kto to jest, ale nie ma uprawnień |
| 404 | Zasób nie istnieje albo nie chcesz zdradzić, czy istnieje |
| 405 | Zła metoda (interfejs GET wywołany przez POST) |
| 429 | Limit żądań (nagłówek odpowiedzi z `Retry-After`) |
| 500 | Problem z kodem/konfiguracją |
| 503 | Konserwacja, zależność niedostępna |

## Biały ekran / ucięta strona

| Objaw | Na co patrzeć najpierw |
| --- | --- |
| Całkiem biało, zero wyniku | Błąd krytyczny PHP przechwycony przez shutdown, ale w logu powinno być `[nomen] [xxxx]` |
| Pół strony + dalej urwane | Szablon `require`uje nieistniejący plik albo `exit` przerywa działanie przedwcześnie |
| 500, ale w logu brak `[nomen]` | Może być błąd na poziomie nginx / php-fpm (502, odrzucone połączenie), nie PHP |
| Znaki zamieniają się w znaki zapytania | Połączenie z bazą nie ma ustawionego utf8mb4 albo sam plik nie jest UTF-8 |

`php -l` sprawdza tylko składnię; błędy runtime (wywołanie nieistniejącej metody, niezgodność typów) trzeba namierzyć przez log. PHP 8 jest surowy jeśli chodzi o typy, więc fallback w rodzaju `$x ?? ''` musi być tam, gdzie jest potrzebny.

## Modyfikacja strony błędu

Styl i tekst `ErrorPage` są wbudowane i **nie przechodzą przez skórkę** (pokazują się nawet gdy skórka jest zepsuta). Zmienić można je tylko w `src/ErrorPage.php` — w publicznie wydawanych projektach to niezalecane, bo aktualizacja nadpisze zmiany. Jeśli naprawdę chcesz branding, zmień statyczne stringi w tym miejscu, nie podpinaj bazy danych.

## Lista kontrolna

- [ ] `APP_DEBUG` na produkcji wyłączony
- [ ] Nowe `Response::error()` używa właściwego kodu (nie wszędzie 500)
- [ ] Przekroczenie uprawnień zwraca 404
- [ ] Numer 500 da się znaleźć w logu
- [ ] W logu nie ma haseł, tokenów ani kluczy prywatnych
