<h1>Weryfikacja dwustopniowa</h1>

Dwa poziomy: zasady witryny (panel administracyjny) i zasady użytkownika (strona ustawień).**Obowiązują oba, liczy się ten bardziej restrykcyjny**.

## Zasady witryny

Panel administracyjny → "Ustawienia" → "Weryfikacja dwustopniowa przy logowaniu", przechowywana w `security.login_2fa` w `site_settings`:

| Wartość | Zachowanie |
| --- | --- |
| `off` (domyślne) | Brak kroku drugiego czynnika |
| `new_device` | Drugi czynnik wymagany tylko, gdy bieżące urządzenie nie jest zaufane |
| `every_login` | Wymagany przy każdym logowaniu |

**Sprawdź, zanim to włączysz**: witryna ma skonfigurowany SMTP, użytkownicy mają już skonfigurowany TOTP albo powiązane konto strony trzeciej. W przeciwnym razie użytkownik może nie mieć żadnego dostępnego drugiego czynnika — w takim przypadku system go przepuszcza (patrz "Degradacja" poniżej), co czyni to bezsensownym.

## Zasady użytkownika

Strona ustawień pozwala wybrać "Tylko nowe urządzenia" lub "Weryfikuj przy każdym logowaniu" (`POST /settings/two-factor/policy`).

Wybranie opcji "Weryfikuj przy każdym logowaniu" wymaga, aby konto miało co najmniej jeden dostępny drugi czynnik; w przeciwnym razie **backend odmawia zapisania** — aby nie zablokować się na zewnątrz.

Gdy zasady witryny mają wartość `off`, zasady użytkownika nie działają.

## Drugie czynniki

W panelu administracyjnym → "Metody logowania" → "Metody weryfikacji dwustopniowej" można wyłączyć daną kategorię dla całej witryny; domyślnie wszystko jest włączone. Czynnik pojawia się tylko wtedy, gdy konto rzeczywiście go posiada. Kody odzyskiwania nie podlegają przełącznikom i zawsze pozostają fallbackiem.

Typ już użyty jako pierwszy czynnik nie pojawi się ponownie (logowanie hasłem nie wymaga hasła w drugim kroku; logowanie przez GitHub nigdy więcej nie oferuje GitHub).

| Czynnik | Warunek | Gdzie się znajduje |
| --- | --- | --- |
| Kod e-mail | Dostępny SMTP + konto ma zweryfikowany e-mail | Brak (kody tymczasowe przechodzą przez sesję) |
| Aplikacja uwierzytelniająca (TOTP) | Włączona przez użytkownika na stronie ustawień | `user_totp_secrets` |
| Kody odzyskiwania | Wygenerowane i pozostały niewykorzystane | `user_recovery_codes` |
| Hasło | Dostępne tylko, gdy pierwszym czynnikiem nie jest hasło | `users.password_hash` |
| Konto strony trzeciej | Dostawca włączony + konto powiązane + nie wyłączone w panelu | `user_identities` |

### Konto strony trzeciej jako drugi czynnik

Po wybraniu tej opcji użytkownik przechodzi do autoryzacji dostawcy; po powrocie akceptowane są tylko tożsamości **już powiązane z bieżącym kontem**; konto nie jest tworzone ani automatycznie powiązywane. Siła bezpieczeństwa samego dostawcy decyduje o sile tego kroku.

### Degradacja: przepuszczanie, gdy nie ma żadnego dostępnego czynnika

To **celowy projekt**, nie błąd: jeśli witryna ma włączone `every_login`, ale użytkownik nie ma TOTP, ani e-maila, ani kodów odzyskiwania, ani powiązanego konta strony trzeciej, twarde blokowanie zamknęłoby go na zewnątrz. Dlatego w takim przypadku po prostu się przepuszcza.

Koszt: **włączenie weryfikacji dwustopniowej na poziomie witryny nie oznacza, że wszyscy są chronieni**. Aby naprawdę chronić, użyj TOTP lub wymuszaj weryfikację e-mail.

## Konfiguracja TOTP

Strona ustawień → "Weryfikacja dwustopniowa" → "Aplikacja uwierzytelniająca":

1. Serwer generuje sekret i link `otpauth://` (`/2fa/totp/setup`).
1. Strona pokazuje kod QR (rysowany w przeglądarce, gdy wtyczka `totp-qr` jest zainstalowana) oraz sekret do ręcznego wpisania.
1. Użytkownik wpisuje 6-cyfrowy kod; gdy `/2fa/totp/verify` go zweryfikuje i ustawi `verified = 1`, TOTP zostaje oficjalnie włączony.
1. Wyłączenie (`/2fa/totp/disable`) również wymaga potwierdzenia tożsamości.

Dla każdego konta przechowywany jest tylko jeden rekord. Sekret znajduje się w `user_totp_secrets`; **usunięcie tego wiersza równa się wyłączeniu weryfikacji dwustopniowej**.

## Kody odzyskiwania

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 na raz, każdy 12-cyfrowy, **pokazywane tylko raz**.
- Wygenerowanie nowej partii usuwa starą.
- Każdy kod można użyć tylko raz; po użyciu zapisywane jest `used_at`.
- Zarówno generowanie, jak i usuwanie wymaga podania hasła; w trybie odzyskiwania konta jest to pomijane (stare hasło jest właśnie problemem).

Kody odzyskiwania to **tylko drugi czynnik przy logowaniu**, nie odzyskiwanie konta. Gdy konto jest całkowicie niedostępne, skorzystaj z [Odzyskiwanie konta](recovery.nomen).

## Oczekujące sesje

Gdy pierwszy czynnik przejdzie, a wymagany jest drugi czynnik, zapisywana jest sesja `2fa_pending` ważna przez `two_factor_pending_ttl` (domyślnie 600 sekund). Przekroczenie czasu lub zmiana przeglądarki wymaga ponownego logowania.

Sesja niesie też migawkę konta: kliknięcie "nie można zweryfikować" na stronie weryfikacji dwustopniowej przenosi ją do procesu odwoławczego, więc użytkownik nie musi ponownie wpisywać nazwy użytkownika ani e-maila.

## Pełny łańcuch logowania

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Pułapki

- **Witryna ma włączone `every_login`, ale nikt nie skonfigurował TOTP**: to tak, jakby było wyłączone.
- **Panel wyłączył kategorię, a konto nie ma innych dostępnych czynników**: przechodzi to przez opisaną wyżej degradację.
- **SMTP nie działa, a ścieżka kodu e-mail jest odcięta**: użytkownikowi zostają tylko TOTP, kody odzyskiwania lub powiązane konto strony trzeciej.
- **Kody odzyskiwania są pokazywane tylko raz**: jeśli użytkownik ich nie zapisze, jedyną opcją jest wygenerowanie nowych, a wygenerowanie wymaga logowania — kompletna blokada.
- **`two_factor_pending_ttl` za krótki**: użytkownik, który nieco wolniej wpisuje kod, dostaje timeout, a objawem jest «kod był poprawny, ale strona logowania wraca».

## Lista kontrolna

- [ ] Przed włączeniem zasad witryny upewnij się, że SMTP działa lub że jakiś użytkownik skonfigurował TOTP
- [ ] Co najmniej jedno konto administratora skonfigurowało TOTP i zapisało kody odzyskiwania
- [ ] Strona `/2fa/verify` poprawnie pokazuje kod QR
- [ ] Kody odzyskiwania zapisz od razu po wygenerowaniu (pokazywane tylko raz)
- [ ] Wyłączenie weryfikacji dwustopniowej wymaga potwierdzenia tożsamości
