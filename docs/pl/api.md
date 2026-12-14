<h1>API witryny</h1>

`/nomen-api` to interfejs tylko do odczytu, przez który programy pobierają dane; parametry zgodnie z konwencją MediaWiki: `action=query` plus `meta` / `list` / `titles`. Zwracane jest zawsze JSON o stałym kształcie `{...}`; nie podlega negocjacji z nagłówkami żądania.

## Podstawowe użycie

```bash
# 列出所有模块
curl -s 'https://你的站点/nomen-api?action=help'

# 站点信息
curl -s 'https://你的站点/nomen-api?action=query&meta=siteinfo'

# 列出页面
curl -s 'https://你的站点/nomen-api?action=query&list=allpages&limit=20'

# 取页面内容
curl -s 'https://你的站点/nomen-api?action=query&titles=start&prop=content'
```

| Parametr | Opis |
| --- | --- |
| `action` | `query` / `help` / akcje zarejestrowane przez wtyczki; brak wartości oznacza `help` |
| `format` | obsługuje tylko `json` (inne wartości dają 400) |
| `meta` | moduł informacji na poziomie witryny |
| `list` | moduł listy, obsługuje `limit` / `offset` |
| `titles` / `prop` | pobiera pola po tytule; wiele wartości rozdziel `\|` |

**Parametry tablicowe są odrzucane** (np. `?x[]=1`); wszystkie wartości są traktowane jako ciągi znaków.

## Moduły podstawowe

| Moduł | Kształt | Zawartość |
| --- | --- | --- |
| `meta=siteinfo` | query | nazwa witryny, adres, język, wersja, skórka, lista wtyczek |
| `meta=version` | query | wersja programu, wersja PHP, typ bazy danych |
| `list=allpages` | query | opublikowane strony Pages (wymaga wtyczki Pages) |
| `prop=info` | titles | metadane strony |
| `prop=content` | titles | treść strony (Markdown) |

`allpages` / `info` / `content` są rejestrowane przez wtyczkę Pages; bez Pages tych trzech nie ma.

## Ograniczenia i uprawnienia

- **120 razy / minutę / IP dla całej witryny**; powyżej — 429 + `Retry-After`.
- Moduły mają dwa poziomy uprawnień: `public` (anonimowy) i `admin` (sesja administratora lub token OAuth Bearer administratora).
- Moduł wtyczki z błędnie wpisaną nazwą uprawnienia**zwróci 500** i nie zostanie domyślnie przepuszczony.

## Główny przełącznik

`api.nomen_api` w „Ustawienia" w backendzie; domyślnie włączony. Po wyłączeniu cały `/nomen-api` zwraca 404 — łącznie z modułami zarejestrowanymi przez wtyczki.

Jeśli witryna łączy się z tym interfejsem za pomocą programów zewnętrznych, najpierw to potwierdź.

## Błędy

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Znaczenie |
| --- | --- |
| `badvalue` | nieprawidłowy parametr (np. `format=xml`) |
| `nosuchaction` | brak takiej akcji |
| `ratelimited` | przekroczono limit |
| `api-disabled` | główny przełącznik wyłączony |
| `permissiondenied` | wymaga administratora |

## Dodawanie własnych modułów

Zobacz [Tworzenie wtyczek / API witryny](plugin-dev/api.nomen).

## Na witrynach bez przepisywania adresów URL

Adres przybiera postać:

```
/index.php?page=nomen-api&action=query&list=allpages
```

Fragment `page=nomen-api` to trasa; parametry po nim są takie same jak w trybie normalnym.

## Wersja i źródło wydań

Te dwa to małe interfejsy niezależne od `/nomen-api`:

| Punkt końcowy | Opis |
| --- | --- |
| `GET /api/version` | wersja faktycznie działająca na tej witrynie (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | oficjalne źródło wydań, dostarczane przez wtyczkę `official` oficjalnej witryny; zwykłe witryny nie mają go domyślnie |

Źródło wydań zwraca:

```json
{
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

`priority` ma wartość `security` / `critical` / `normal` / `feature`. Zasady automatycznej aktualizacji znajdziesz w [Automatyczna aktualizacja](ops/auto-update.nomen).

## Pułapki

- **`formatversion`**: zwracany kształt jest zawsze w stylu `formatversion=2` (tablica obiektów) i parametr `formatversion` nie jest rozpoznawany.
- **`continue`**: gdy lista się nie mieści, zwracane jest `continue`; klient używa go do przewijania stron — nie licz offsetu samodzielnie.
- **podawanie zbyt wielu `titles` naraz**: kilkadziesiąt jest w porządku, tysiące spowodują przekroczenie limitu czasu — wysyłaj partiami.
- **moduły `admin` z tokenami OAuth**: token musi być wydany przez konto administratora; token zwykłego użytkownika również zwróci 403.

## Lista kontrolna

- [ ] `action=help` potrafi wypisać moduły
- [ ] programy zewnętrzne korzystają z `/nomen-api`, a nie czytają bazy danych bezpośrednio
- [ ] limit jest wystarczający (120 razy / minutę / IP)
- [ ] uzgodniono przed wyłączeniem głównego przełącznika
- [ ] moduły z danymi prywatnymi są oznaczone jako `admin`
