<h1>Open Platform: portal dla deweloperów</h1>

Samodzielne wejście dla aplikacji zewnętrznych: zarejestruj się jako deweloper, twórz aplikacje OAuth, przeglądaj swoje aplikacje oraz zmieniaj adres zwrotny i zakresy (scopes). Nawet bez włączenia tej wtyczki administrator może tworzyć aplikacje na stronie «Aplikacje» w panelu administracyjnym — rdzeń `OAuthClients` nie zależy od wtyczki.

## Instalacja

Dostarczana razem z pakietem, domyślnie włączona. Jeśli jej nie chcesz, usuń ją z `enabled` — `/open` natychmiast znika, a istniejące aplikacje mogą dalej autoryzować jak zwykle.

## Konfiguracja

`config/plugins/open-platform.json`:

```json
{
    "base_path": "/open"
}
```

Można zmienić na stronie «Punkty dostępu» w panelu administracyjnym.

## Jakie adresy otwiera

| Adres | Dla kogo | Do czego służy |
| --- | --- | --- |
| `GET /open` | Publiczny | Strona główna portalu, przedstawia, co można robić |
| `GET /open/dashboard` | Zalogowany | Lista moich aplikacji |
| `GET /open/settings` | Zalogowany | Profil dewelopera |
| `POST /open/register` | Zalogowany | Rejestracja jako deweloper |
| `POST /open/profile` | Zalogowany | Zmiana profilu dewelopera |
| `GET/POST /open/apps/create` | Zalogowany | Utworzenie nowej aplikacji |
| `GET /open/apps/{clientId}` | Zalogowany | Szczegóły aplikacji |
| `POST /open/apps/{clientId}/update` | Zalogowany | Zmiana adresu zwrotnego, zakresów i nazwy |
| `POST /open/apps/{clientId}/reset-secret` | Zalogowany | Reset secret (stary traci ważność natychmiast) |
| `POST /open/apps/{clientId}/delete` | Zalogowany | Usunięcie aplikacji |

W panelu administracyjnym jest też strona «Deweloperzy» (`/admin/developers`), na której administrator widzi wszystkich deweloperów i może włączać lub wyłączać dowolne konto.

## Dane

| Tabela | Co przechowuje |
| --- | --- |
| `developers` | Profile deweloperów: konto właściciela, nazwa, ikona, hash tokenu API, status |
| `oauth_clients` | Sama aplikacja (tabela rdzenia); `developer_id` wskazuje dewelopera |

Deweloperzy widzą tylko aplikacje, których `developer_id` należy do nich. **To sprawdzenie własności żyje we wtyczce**, rdzeń się tym nie zajmuje.

## Podział zadań z rdzeniem

| Zadanie | Kto to robi |
| --- | --- |
| Tworzenie / zmiana / usuwanie aplikacji | Wtyczka (możliwe też z panelu administracyjnego) |
| Strona autoryzacji, wydawanie kodu, wymiana na token | Rdzeń `OAuthController` |
| Rejestr autoryzacji użytkownika | Rdzeń `user_authorizations` |
| Kolumna «Deweloper» na liście aplikacji | Wtyczka dodaje ją przez hook `admin.apps.list` |

Więc po wyłączeniu wtyczki aplikacje zostają i nadal mogą autoryzować — tylko deweloperzy nie widzą już interfejsu zarządzania.

## Pułapki

- **Secret jest pokazywany tylko raz**. Po resecie stary secret traci ważność natychmiast i podłączona strona traci połączenie — uprzedź użytkownika przed resetem.
- **Adres zwrotny musi się zgadzać bajt po bajcie**. Po zmianie w portalu powiadom podłączoną stronę, by zmieniła go tak samo; w przeciwnym razie `invalid_grant`.
- **Deweloper ≠ administrator**. Deweloper może tworzyć aplikacje, ale nie wchodzi do panelu administracyjnego; administrator może zmienić konfigurację dowolnej aplikacji.
- **Usunięcie aplikacji nie unieważnia już wydanych tokenów**. Nawet po usunięciu aplikacji access\_token, które użytkownicy już otrzymali, pozostają ważne do wygaśnięcia.

## Lista kontrolna

- [ ] `base_path` nie koliduje z innymi trasami
- [ ] Strona główna portalu się otwiera
- [ ] Zwykłym kontem przejść «Rejestracja jako deweloper → Utworzenie aplikacji → Pobranie secret»
- [ ] Strona autoryzacji nowej aplikacji potwierdza normalnie
