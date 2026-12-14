<h1>Logowanie kodem API</h1>

Logowanie kodem API to wbudowany plugin (`plugins/api-code/`), **domyślnie nieaktywny**. Rejestruje nowy sposób logowania: użytkownik przypisuje identyfikator (numer telefonu, adres e-mail lub cokolwiek, co Twoje API może osiągnąć); przy logowaniu witryna wysyła kod weryfikacyjny przez skonfigurowany przez Ciebie punkt końcowy HTTP. Wpisujesz kod i jesteś zalogowany. Działają bramki SMS, usługi wysyłki e-mail przez API i samodzielnie hostowane webhooki.

## Włączanie

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Jeśli plugin jest zainstalowany, ale nie skonfigurowano punktu końcowego wysyłki, ta metoda **nie pojawia się** na stronie logowania; zajmuje tylko stronę `/api-code`. Konfiguracja znajduje się w `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Klucz | Opis |
| --- | --- |
| `url` | **Wymagany**. Metoda pojawia się na stronie logowania tylko, gdy nie jest pusty; wyczyszczenie go wyłącza metodę |
| `method` | `POST` (domyślnie) lub `GET`. W trybie GET sam umieszczasz `{{identifier}}` / `{{code}}` w adresie URL; wartości są kodowane w URL |
| `headers` | wysyłane bez zmian; klucz tajny wpisz tutaj, nie zatwierdzaj go w repozytorium |
| `body` | szablon treści POST; `{{identifier}}` i `{{code}}` są zastępowane bez zmian; Content-Type deklarujesz sam w headers |
| `timeout` | sekundy, 1–15, domyślnie 5 |
| `label` | nazwa wyświetlana na stronie logowania; domyślnie ze słownika „Kod weryfikacyjny API” |
| `base_path` | adres strony pluginu, domyślnie `/api-code`; można też zmienić w „Punkty montażu” w panelu administracyjnym |

Odpowiedź 2xx z interfejsu liczy się jako udane wysłanie; plugin nie parsuje treści odpowiedzi bramki. **API dostawców chmurowych z podpisywaniem żądań** (SMS z podpisem HMAC z Alibaba Cloud lub Tencent Cloud, tego typu) nie pasują do tego generycznego szablonu — wystarczy przed nimi umieścić własną usługę przekazującą.

## Wiązanie

Po zalogowaniu użytkownik odwiedza `/api-code`: dodaj identyfikator → odbierz kod i potwierdź → wiązanie udane. Samo wiązanie również wymaga przejścia kodu weryfikacyjnego, więc powiązane zostają tylko identyfikatory naprawdę osiągalne. Każde konto może powiązać maksymalnie 5; pierwszy automatycznie staje się głównym identyfikatorem; główny identyfikator można zmienić, a po usunięciu automatycznie przejmuje go najstarszy pozostały.

Identyfikator jest unikalny globalnie i wskazuje dokładnie jedno konto — przy logowaniu nie ma dwuznaczności „wyboru konta”.

## Logowanie

Strona logowania pokazuje opcję „Kod weryfikacyjny API” (lub skonfigurowaną przez Ciebie nazwę). Po wejściu: wpisz identyfikator → odbierz kod → wpisz kod → zalogowano. Przebieg jest zgodny z logowaniem kodem e-mail: weryfikacja dwustopniowa działa, gdy jest wymagana, a nieaktywowane konta i tak trafiają na stronę aktywacji.

## Zachowanie bezpieczeństwa

- Kody są przechowywane tylko jako hashe, ważne 10 minut i unieważniane po 5 błędnych próbach; ponowne wysłanie zastępuje stary kod.
- Limit wysyłki: jeden na identyfikator co 60 sekund, 10 na IP na godzinę (zależy od Redis; gdy Redis jest niedostępny, żądanie przechodzi, zgodnie z polityką rdzenia).
- Strona logowania nie rozróżnia, czy identyfikator istnieje; niepowiązany identyfikator otrzymuje ten sam komunikat „wysłano”, co zapobiega enumeracji kont.
- Nieudane wysłanie tylko zapisuje w logu; stan bramki nigdy nie jest ujawniany w interfejsie.

## License

Apache-2.0; zobacz [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) w repozytorium pluginu.
