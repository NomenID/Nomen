<h1>Otwarta platforma</h1>

Samoobsługowe wejście dla aplikacji stron trzecich: deweloperzy rejestrują się, tworzą aplikacje OAuth, zmieniają adres zwrotny i zakresy. **Aplikacje można tworzyć w panelu nawet bez jego instalacji**;  rdzeń `OAuthClients` nie zależy od wtyczek.

## Gdzie się włącza

`config/plugins/open-platform.json`:

```json
{"base_path": "/open"}
```

Można zmienić na stronie „Punkt dostępu" w panelu. Domyślny adres `/open`.

## Co mogą robić deweloperzy

| Adres | Funkcja |
| --- | --- |
| `/open` | Strona główna portalu |
| `/open/dashboard` | Moje aplikacje |
| `/open/apps/create` | Utwórz aplikację |
| `/open/apps/{clientId}` | Szczegóły, zmiana konfiguracji, reset secret, usunięcie |
| `/open/settings` | Profil dewelopera |

Administratorzy widzą wszystkie aplikacje na stronie „Aplikacje" w panelu i mogą włączać lub wyłączać konta deweloperów na stronie „Deweloperzy".

## Po wyłączeniu

Aplikacje pozostają i mogą nadal autoryzować; tylko deweloperzy nie widzą już interfejsu zarządzania. Przepływy autoryzacji i tokenów w rdzeniu pozostają całkowicie nietknięte.

## Szczegóły

Tabele danych, lista tras, pułapki: zobacz [Oficjalna wtyczka / Open Platform](plugins/open-platform.nomen). Jak podmioty integrujące się używają tych aplikacji do uzyskania tożsamości: zobacz [OpenID Connect](oidc.nomen).
