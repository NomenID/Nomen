<h1>E-mail (SMTP)</h1>

Witryna działa bez problemu bez skonfigurowanego SMTP; po prostu nie wysyła e-maili: aktywacja rejestracji, odzyskiwanie hasła i e-maile z powiadomieniami są po cichu pomijane, a na stronie nie pojawiają się żadne błędy. **Więc pierwszą rzeczą do sprawdzenia, gdy "po rejestracji nie przychodzi e-mail", jest to, czy SMTP jest skonfigurowane.**

## Konfiguracja

`config/email.php` (lub wpisy `SMTP_*` w `.env`, albo sekcja `smtp`, którą instalator zapisuje do `config/installed.php`):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Priorytet: `.env` → `installed.php` → literały tutaj. Pusty `host` oznacza, że e-mail nie jest wysyłany.

Typowe kombinacje:

| Port | encryption | Opis |
| --- | --- | --- |
| 587 | `tls` | Standardowy port wysyłki; najpierw plaintext, potem STARTTLS. **Zalecany** |
| 465 | `ssl` | TLS od początku; częste u starszych dostawców |
| 25 | pusty | Dostarczanie między serwerami; wielu dostawców chmurowych blokuje wychodzący 25 |

`from_email` musi zgadzać się z domeną `host`, w przeciwnym razie druga strona go odrzuci. `from_name` to nazwa wyświetlana; gdy jest pusta, używana jest nazwa witryny.

## Trzy rekordy DNS domeny nadawcy

Skonfigurowane SMTP oznacza tylko "można wysłać"; czy trafi do skrzynki odbiorczej, zależy od tych trzech rzeczy:

| Rekord | Cel |
| --- | --- |
| SPF | Deklaruje, które serwery mogą wysyłać pocztę w Twoim imieniu. `v=spf1 include:... ~all` |
| DKIM | Podpisuje e-mail, aby udowodnić, że nie został zmieniony. Dostawca daje Ci rekord TXT; wystarczy go dodać |
| DMARC | Mówi drugiej stronie, co zrobić, gdy SPF/DKIM zawiodą. `v=DMARC1; p=none; rua=mailto:...` |

Zacznij od `p=none`, obserwuj przez jakiś czas i zbieraj raporty, a następnie zacieśnij do `quarantine` / `reject`. **Jeśli pominiesz SPF i po prostu wyślesz, Gmail niemal na pewno wrzuci to od razu do spamu.**

## Polityka e-mail

`config/email-policy.php` blokuje adresy, które są oczywiście zmyślone:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Zarezerwowane domeny i zarezerwowane TLD pochodzą z RFC 2606 / 6761 / 7686; poczta do nich nigdy nie może zostać dostarczona.
- `blocked_domains` służy administratorowi witryny do dodawania domen, których nie lubi.
- Zablokowane adresy dostają **tę samą wiadomość** (`EmailPolicy::REJECT_MESSAGE`); powody nie są dzielone per domena — podawanie ich osobno to to samo, co powiedzenie dzwoniącemu "brakuje Ci tylko jednej domeny, żeby się przebić".

## Ograniczanie e-maili z powiadomieniami

Powiadomienie "nowy bilet" dla administratora jest grupowane przez `admin_notify_window`: gdy pojawia się pierwszy bilet w oknie, wysyłany jest jeden e-mail, reszta tylko trafia do bazy danych i jest wysyłana razem przy następnym oknie. Domyślnie 86400 sekund (maksymalnie jeden dziennie).

Przełączniki powiadomień per kategoria po stronie użytkownika znajdują się w `user_notification_settings`; brak wiersza oznacza wartość domyślną (wyślij).

## Testowanie

Najszybszy sposób to przejście przez "Nie pamiętasz hasła":

1. Wpisz adres e-mail, który **może faktycznie odbierać pocztę**.
1. Sprawdź, czy strona zgłasza sukces (wysłane czy nie, strona zawsze zgłasza sukces — aby uniemożliwić sprawdzanie, czy adres istnieje).
1. Odbierz w skrzynce; jeśli nie dotrze, sprawdź dziennik błędów.

Dziennik zawiera wyniki połączenia SMTP i kody błędów. Typowe:

| Błąd | Przyczyna |
| --- | --- |
| `Connection refused` | Zły host / port lub zablokowany ruch wychodzący |
| `Authentication failed` | Zła nazwa użytkownika lub hasło, albo potrzebny jest "kod autoryzacyjny" zamiast hasła logowania |
| `Sender address rejected` | Domena `from_email` nie jest jedną z dozwolonych dla tego konta SMTP |
| `Certificate verify failed` | Połączono z `ssl` z usługą, która tego nie obsługuje, albo zegar serwera jest zły |

Szybka weryfikacja w wierszu poleceń (bez przechodzenia przez Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## Czego nie robić

- **Nie umieszczaj e-maila użytkownika w `from_email`**. Zostanie potraktowany jako sfałszowany i pójdzie prosto do spamu.
- **Nie wysyłaj ponownie tego samego e-maila wielokrotnie**. Poczta aktywacyjna ma ogranicznik (`email_verify_last_sent_at`); ominięcie go to proszenie się o limity.
- **Nie umieszczaj żadnych prywatnych danych poza tokenem w treści e-maila**. E-maile są przekazywane dalej i archiwizowane.
- **Nie commituj hasła SMTP do repozytorium**. `config/email.php` to plik rozpowszechniany z pakietem; umieść hasło w `.env` lub `installed.php`.

## Lista kontrolna

- [ ] `host` nie jest pusty
- [ ] Port i encryption do siebie pasują (587+tls / 465+ssl)
- [ ] Domena `from_email` zgadza się z kontem SMTP
- [ ] SPF / DKIM / DMARC są wszystkie skonfigurowane
- [ ] Odebrano raz prawdziwy e-mail
- [ ] Brak błędów uwierzytelniania w dzienniku błędów
