<h1>Status mobilny i potwierdzanie na telefonie</h1>

Status, który odpytują klienci mobilni (na przykład żądania logowania czekające na potwierdzenie), pochodzi z jednego endpointu: `GET /api/mobile/status`. Wtyczki dodają własne sekcje przez hook `mobile.status`. Rdzeń definiuje tylko kopertę i nie zależy od żadnej wtyczki.

## Endpointy

| Endpoint | Cel |
| --- | --- |
| `GET /api/mobile/status` | Agreguje status mobilny; wtyczki zwracają sekcje |
| `POST /api/mobile/device-token` | Serwer aplikacji wymienia swój token dostępu OAuth na długotrwały token urządzenia |

`/api/mobile/status` akceptuje dwa rodzaje uwierzytelniania:

- `Authorization: Bearer <access token>`: token dostępu OAuth lub token urządzenia z zakresem `mobile.status`.
- Sesja przeglądarki z tego samego origin: używana przez stronę potwierdzenia; sprawdzana tylko, gdy nie ma tokenu Bearer.

Parametr `access_token` w query nie jest akceptowany. Brak tokenu zwraca 401; token bez `mobile.status` zwraca 403 z `missing_scope: ["mobile.status"]`, aby klient mógł ponownie autoryzować. Odpowiedzi niosą `Cache-Control: no-store` i mają limit tempa na token/sesję; przekroczenie zwraca 429 z `poll_after`.

## Odpowiedź

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` jest w sekundach. Wartość najwyższego poziomu to sugestia na bezczynność (domyślnie 15); sekcja może poprosić o mniejszą wartość, gdy ma pracę (na przykład 1–2, gdy żądania czekają), a klienci używają najmniejszej obecnej wartości. Wtyczki pomijają swoją sekcję, gdy nie mają nic do zgłoszenia; bez nasłuchiwaczy `mobile.status` odpowiedź nadal ma `ok` i puste `sections`. Jeśli jeden callback rzuci wyjątek, brakuje tylko jego sekcji. Jeśli cała odpowiedź przekroczy 64 KB, sekcje są odrzucane od końca i dodawane jest `truncated: true`.

## Zakresy

Tabela zakresów rdzenia zawiera `mobile.status` (średnie ryzyko). Wtyczki rejestrują własne zakresy przez `oauth.scopes`; sekcja czytająca wrażliwe dane musi sprawdzić `context.scopes` dla własnego zakresu, a nie tylko podstawowego zakresu `mobile.status` — inaczej token wydany przed instalacją wtyczki automatycznie zobaczy nowe dane.

## Hook mobile.status

W zwykłym `Hooks::filter` wyjątek w jednym callbacku przerwałby cały łańcuch; agregacja statusu izoluje każdy callback. Jest to równoważne `Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` zawiera `user_id`, `scopes` (zakresy nadane tokenowi; przy uwierzytelnianiu sesją wszystkie zakresy), `via` (`token` / `session`), `client_id`, `user_agent` i `ip`. Zasady:

- Tylko odczyt, bez efektów ubocznych, serializowalny do JSON; klucz sekcji to slug wtyczki.
- Nie umieszczaj zapisów w endpoincie statusu (zatwierdzanie/anulowanie nadal idzie przez własne POST-y wtyczki).
- Odpowiedź statusu nigdy nie jest buforowana między żądaniami.

## Tokeny urządzenia

Aplikacja mobilna zwykle nie może po zalogowaniu wywołać bezpośrednio strony ID. Jej serwer może wymienić własny token dostępu na dłużej żyjący token urządzenia z określonymi zakresami:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Zwraca `token` (używany tak samo w `Authorization: Bearer`), `token_type`, `expires_in` i `scope`. Jeśli `scope` zostanie pominięty, używane są wszystkie zakresy tokenu nadrzędnego; żądane zakresy muszą już należeć do tokenu nadrzędnego, a brakujące zwracają 403 + `missing_scope`. Czas życia jest kontrolowany przez `device_token_ttl` w `config/app.php` (domyślnie 30 dni); tokeny urządzenia żyją w tej samej tabeli co zwykłe tokeny dostępu i można je unieważnić w ten sam sposób.

## Dyscyplina pollingu

- Polluj tylko na pierwszym planie; zatrzymaj się, gdy strona jest ukryta lub aplikacja przejdzie w tło, i sprawdź raz po powrocie.
- Na bezczynności użyj `poll_after` najwyższego poziomu (domyślnie 15 sekund). Gdy żądania czekają, użyj wartości sekcji (zwykle 1–2 sekundy).
- Przy 429 wycofaj się zgodnie z `poll_after` / `Retry-After`; wycofaj się też przy błędach.
- Nie ma pusha. Telefon bez otwartej strony lub aplikacji nic nie dostanie; zostaw logowanie QR lub inne obejście na stronie logowania komputera.

## Implementacja referencyjna

Dołączona wtyczka `device-login` to kompletny przykład: na komputerze `/device-login/start` przyjmuje konto i pokazuje dwucyfrowy kod; na telefonie `/device-login/confirm` lub aplikacja polluje z tokenem mającym zakresy `mobile.status` + `device-login` i zatwierdza lub anuluje przez `POST /device-login/approve` / `deny`.
