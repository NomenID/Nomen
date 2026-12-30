<h1>API witryny</h1>

`/nomen-api` to interfejs tylko do odczytu, przez który programy pobierają dane; parametry zgodnie z konwencją MediaWiki: `action=query` plus `meta` / `list` / `titles`. Zwracane jest zawsze JSON o stałym kształcie `{...}`; nie podlega negocjacji z nagłówkami żądania. Wszystkie opisy w pomocy, opisy modułów i komunikaty błędów są zawsze po angielsku, niezależnie od języka witryny.

## Podstawowe użycie

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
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
| `meta=siteinfo` | query | nazwa witryny, adres, język, wersja, logo |
| `meta=version` | query | wersja programu (`product` / `version` / `url`) |
| `list=allpages` | query | opublikowane strony Pages (wymaga wtyczki Pages) |
| `list=search` | query | wyszukiwanie opublikowanych stron (wymaga wtyczki Search) |
| `prop=info` | titles | metadane strony |
| `prop=content` | titles | treść strony z `contentmodel` (`markdown` lub `nomencode`) |
| `prop=revisions` | titles | historia strony (wymaga wtyczki Pages) |

`allpages` / `info` / `content` / `revisions` rejestruje wtyczka Pages, `search` — wtyczka Search; bez wtyczki jej moduły nie istnieją. `meta=siteinfo` przyjmuje w `siprop`: `general` / `extensions` / `skins` / `rights`; `rights` zwraca też `groups`.

Wpisy stron z `allpages` i `info` zawierają `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at` i `updated_at`. `prop=revisions` zwraca wersje od najnowszej; `content=1` dodaje treść i format każdej wersji. Publiczność historii zależy od ustawienia `history` w Pages.

## Ograniczenia i uprawnienia

- **120 razy / minutę / IP dla całej witryny**; powyżej — 429 + `Retry-After`.
- Dostęp może być `public` (wszyscy), `admin` (sesja administratora lub token OAuth Bearer administratora) lub nazwą uprawnienia, np. `users.manage` (konto sesji lub tokenu OAuth musi je mieć).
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
| `missingparam` | brak wymaganego parametru |
| `nosuchaction` | nie ma takiej akcji |
| `unknownmodule` | nie ma takiego modułu meta / list / prop |
| `toomanyvalues` | za dużo tytułów w jednym zapytaniu |
| `ratelimited` | przekroczono limit zapytań |
| `api-disabled` | główny przełącznik wyłączony |
| `permissiondenied` | brak wystarczających uprawnień |
| `internalerror` | wtyczka wpisała złą nazwę uprawnienia lub poziom dostępu |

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
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` jest od najnowszej; `support` według wersji podrzędnej.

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
