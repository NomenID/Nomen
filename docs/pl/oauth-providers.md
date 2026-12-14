<h1>Logowanie przez zewnętrznych dostawców</h1>

Użytkownicy mogą logować się przez GitHub, Google, Microsoft, CaelLabID lub dowolnego dostawcę zgodnego z OAuth2 / OIDC. Dostawcy są przechowywani w bazie danych `identity_providers`; `config/identity-providers.php` to tylko „preset dla nowych rekordów".

## Utwórz nowego

Panel administracyjny → „Metody logowania" → Dodaj:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

Znaczenie pól: zobacz [podłączanie zewnętrznego dostawcy tożsamości](integrate/oauth-provider.nomen).

**Adres zwrotny (callback) jest stały**: `https://你的站点/auth/<slug>/callback`; jest wyświetlany na żywo w formularzu panelu administracyjnego z przyciskiem kopiowania. Podczas wypełniania go w panelu dostawcy musi być zgodny co do bajtu.

## Szczegóły protokołu

- Przepływ z kodem autoryzacyjnym; `state` chroni przed CSRF, **PKCE S256** (włączane, jeśli dostawca to obsługuje).
- Limitowanie po adresie IP żądającego: `/auth/<slug>/redirect` 120 razy na minutę.
- `type` to `oauth2` lub `oidc`; przy `oidc` punkty końcowe są pobierane z dokumentu discovery (jeśli dostawca go udostępnia).
- `token_auth` to `post` lub `basic`; decyduje, gdzie trafiają poświadczenia przy wymianie tokena.

## Zasady powiązywania kont

| Sytuacja | Zachowanie |
| --- | --- |
| Dostawca zwraca **zweryfikowany** e-mail, a w serwisie istnieje już konto z tym e-mailem | Automatyczne powiązanie z tym kontem |
| E-mail niezweryfikowany / brak e-maila | Utworzenie nowego konta (konflikt nazwy użytkownika automatycznie dodaje przyrostek) |
| To samo zewnętrzne konto loguje się ponownie | Użycie istniejącego powiązania |

**Pozostawienie `email_verified_field` pustego oznacza zaufanie do e-maila zwróconego przez dostawcę**. To kompromis bezpieczeństwa: przy pustym polu niezweryfikowany e-mail może zostać scalony z istniejącym kontem, co umożliwia podszywanie się. Jeśli dostawca udostępnia znacznik weryfikacji, pole trzeba wypełnić.

## Presety

| Identyfikator | Typ | Domyślny zakres (scope) | Uwagi |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | E-mail w danych użytkownika może być pusty; wtedy dodatkowo sprawdzane jest `/user/emails` |
| `google` | oidc | `openid profile email` | Sprawdza `email_verified` |
| `microsoft` | oidc | `openid profile email` | Używa `sub` jako ID, nie `id` |
| `caellabid` | oidc | `openid profile` | `avatar` to względna ścieżka w serwisie; zakres e-maila nie jest domyślnie włączony |

## Relacja z głównym przełącznikiem metod logowania

- „Logowanie przez zewnętrznych dostawców" na stronie „Metody logowania" to **główny przełącznik**; po wyłączeniu wszystkie `/auth/*` zwracają 404.
- „Włącz" pojedynczego dostawcy kontroluje tylko, czy przycisk jest widoczny i czy można rozpocząć autoryzację.
- Gdy główny przełącznik jest wyłączony, kontrola dostępności nie liczy logowania przez zewnętrznych dostawców jako dostępnej metody.

## Rozwiązywanie problemów

| Objaw | Przyczyna |
| --- | --- |
| 400 `invalid_client` | Błędny client\_id / secret lub błędny `token_auth` |
| 500 na stronie zwrotnej | Błąd mapowania pól lub nieudana wymiana tokena; sprawdź logi |
| Brak scalenia z istniejącym kontem po zalogowaniu | E-mail dostawcy nie jest zweryfikowany |
| Przycisk się nie wyświetla | Dostawca nie jest włączony lub główny przełącznik jest wyłączony |
| Ciągłe przekierowanie z powrotem do strony logowania | `state` się nie zgadza (wyczyszczone ciasteczka? inna domena?) |

## Lista kontrolna

- [ ] Wpisanie adresu zwrotnego co do bajtu w panelu dostawcy
- [ ] `subject_field` to stabilne pole
- [ ] `email_verified_field` wypełnione (jeśli dostawca go udostępnia)
- [ ] E-mail zażądany w zakresie (scope)
- [ ] Jedno pełne logowanie wykonane nowym kontem
