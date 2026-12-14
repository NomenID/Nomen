<h1>Aktualizacje automatyczne</h1>

Aktualizacje automatyczne są domyślnie włączone: kanał wskazuje oficjalne źródło wydań, główny przełącznik w panelu administracyjnym jest włączony, a gdy działa scheduler, witryna sprawdza co 12 godzin. Domyślnie automatycznie instalowany jest tylko ostatni człon (patch); zmiana drugiego / pierwszego członu tylko wyświetla komunikat. `config/autoupdate.php` należy do samej witryny — ani aktualizacje automatyczne, ani pakiety aktualizacji nie nadpisują istniejącej kopii.

> ⚠️ **Przy specjalnych wymaganiach najpierw wyłącz aktualizacje automatyczne.** Na przykład witryna z niestandardowymi katalogami, niestandardową bazą danych, dodatkowymi katalogami przesyłania lub specjalnymi wymaganiami dotyczącymi kopii zapasowych: najpierw wyłącz główny przełącznik w panelu administracyjnym, popraw `config/autoupdate.php`, uruchom `php bin/nomen update check`, aby potwierdzić, że kanał jest osiągalny, a potem zdecyduj, czy włączyć go ponownie, czy zmienić proces aktualizacji. Nie zmieniaj konfiguracji podczas działania aktualizacji automatycznych.

## Kanał aktualizacji

Pozostaw `feed` puste, aby użyć oficjalnego źródła wydań; ustaw go na `'off'` tylko wtedy, gdy chcesz całkowicie przestać sprawdzać aktualizacje:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Starsze witryny, które zaktualizowały się z `'feed' => ''` w pliku, po aktualizacji również będą sprawdzać względem oficjalnego źródła — ręczna zmiana nie jest potrzebna.

Można to też nadpisać zmiennymi środowiskowymi:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` zgłasza tylko wersję, którą faktycznie uruchomiono na tej witrynie. Oficjalne informacje o wydaniach udostępnia wtyczka `official` na oficjalnej stronie pod adresem `/official-api/releases/latest`, która czyta `data/releases.json` oficjalnej strony. Zwykła witryna domyślnie nie ma tego punktu końcowego — po prostu wskaż `feed` na oficjalny adres (albo na dowolny statyczny JSON w tym samym formacie). Oficjalna strona wymaga zainstalowanej i włączonej wtyczki `official`; zwykłe witryny nie. Ta wtyczka **nie jest dołączana do pakietu wydania rdzenia**; punkt końcowy i zwracany plik są pisane ręcznie w `config/plugins/official.json` samej oficjalnej strony:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Przy wydaniu edytujesz tylko `data/releases.json`; sama wtyczka pozostaje nietknięta.

## Co mogą robić aktualizacje automatyczne

`scope` domyślnie ma wartość `patch`: **może zmienić się tylko ostatni człon** (`1.7.0 → 1.7.1`).

| Wartość | Dozwolona automatyczna instalacja |
| --- | --- |
| `patch` (domyślnie) | Tylko `x.y.z → x.y.z+1` |
| `minor` | Dozwolony też drugi człon (`1.7 → 1.8`) |
| `major` | Dozwolony też pierwszy człon (`1.x → 2.0`) |

Zmiany drugiego / pierwszego członu są tylko komunikowane, nie instalowane automatycznie; aby je dopuścić, jawnie zmień `scope` w konfiguracji albo ustaw zmienną środowiskową `NOMEN_UPDATE_SCOPE`. To ten sam pomysł co w WordPressie — wersje bezpieczeństwa / drobne domyślnie automatycznie, większe opt-in — tylko domyślnie bardziej zachowawczo.

## Priorytet

Kanał niesie `priority` dla każdego wydania:

| Priorytet | Znaczenie | Zachowanie |
| --- | --- | --- |
| `security` | Poprawka bezpieczeństwa | Omija okno konserwacji, instalacja natychmiastowa |
| `critical` | Poważny problem | Omija okno konserwacji, instalacja natychmiastowa |
| `normal` (domyślnie) | Zwykła poprawka | Instalacja w oknie konserwacji |
| `feature` | Aktualizacja funkcji | Domyślnie tylko komunikat; automatyczna instalacja tylko gdy `min_priority` ma wartość `feature` |

`min_priority` domyślnie ma wartość `normal`, więc wydania `feature` nigdy nie instalują się automatycznie.

## Harmonogram witryny

Wszystko to mieszka w `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

Gdy `window` jest puste, żaden z trybów nie ogranicza czasu instalacji (domyślnie można instalować o każdej porze). `window_mode` domyślnie ma wartość `allow`; aby odwrócić, wpisz `deny` — na przykład `window => '09:00-18:00', window_mode => 'deny'` oznacza: brak instalacji w godzinach pracy.

Czasy są liczone w strefie czasowej PHP (`date_default_timezone_get()`). Wydania `security` / `critical` nie są ograniczane oknem.

Sam scheduler wywołuje `update.check` raz na godzinę, a to zadanie decyduje, czy tym razem powinno nastąpić prawdziwe sprawdzenie; bez crona nic nie działa automatycznie, a panel administracyjny pokazuje komunikat.

## Kopia zapasowa: bez aktualizacji, gdy kopia się nie powiedzie

Przed aktualizacją wykonywane są dwie kopie zapasowe; jeśli któraś się nie powiedzie, aktualizacja natychmiast się zatrzymuje, a pliki witryny pozostają nietknięte:

- **Baza danych**: używa tej samej logiki co `php bin/nomen backup` (`VACUUM INTO` dla SQLite, `mysqldump` dla MySQL); plik ląduje w `data/backups/` z uprawnieniami `0600`. Przekroczenie czasu (domyślnie 300 sekund) również przerywa.
- **Pliki**: `data/updates/backup-<stara wersja>-<znacznik czasu>.zip`, zawierający co najmniej:
  - pliki programu, które zostałyby nadpisane / usunięte;
  - cały katalog `config/` (w tym `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - awatary / materiały weryfikacyjne / ikony programisty (można wyłączyć przez `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json` itd.
- Archiwum kopii jest ponownie otwierane do kontroli spójności — musi się zgadzać zarówno liczba wpisów, jak i lista plików; jeśli rozmiar przekroczy `backup.max_mb` (domyślnie 512 MB), aktualizacja przerywa się, aby nie zapełnić dysku.
- Użyj `backup.extra`, aby dodać dodatkowe pliki należące do witryny, a `backup.exclude`, aby je pominąć.

### Ochrona własnych plików witryny: `protect`

Aktualizacje znają tylko dwa rodzaje plików: **pliki programu** podążają za wersją, a **prywatne pliki witryny** nie są nigdy ruszane. Te drugie są zdefiniowane w `src/PackageRules.php` i obejmują `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, katalogi przesyłania i `public/.user.ini`. Aktualizacje automatyczne i `bin/nomen deploy` używają tych samych reguł.

Poza tym, jeśli umieszczasz na witrynie rzeczy, których program nie zna — niestandardowy szablon strony głównej `config/home-<slug>.php`, ręcznie zainstalowane zależności PHP, własne strony statyczne — **wpisz je w `protect` w `config/autoupdate.php`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Wpisanie katalogu chroni całe poddrzewo. Ścieżki w `protect` nie są ani nadpisywane, ani usuwane podczas aktualizacji.

`vendor/`, `composer.json`, `composer.lock`, pozostałe pliki pod `config/` oraz `public/assets/brand/` są "zachowywane, jeśli istnieją" — brakujące są tylko uzupełniane — więc ręcznie zainstalowane zależności nie znikną przy aktualizacji. Jedynym plikiem, który podąża za nową wersją, jest `config/app.php` (tak przekazywane są numer wersji i nowe klucze konfiguracji).

**Te reguły dotyczą logiki instalacji pakietów.** Jeśli ominiesz `bin/nomen deploy` i użyjesz zamiast tego `rsync --delete`, nie zna on `protect` i prywatne pliki witryny i tak zostaną usunięte. Użyj `bin/nomen deploy` albo wygeneruj argumenty rsync poleceniem `php bin/nomen deploy:exclude`.

**Wycofanie przywraca tylko pliki programu.** Migracje bazy danych są przyrostowe i nie są automatycznie cofane; jeśli migracja się nie powiedzie, przywróć kopię bazy danych sprzed aktualizacji z `data/backups/`. Kopie mogą zawierać hashe haseł i klucze — trzymaj je z dala od web root i nie udostępniaj. Kopie bazy danych nie są czyszczone automatycznie; od czasu do czasu ręcznie opróżniaj `data/backups/`.

## Co robi jedna aktualizacja

1. Odczytaj `config/autoupdate.php` i kanał; porównaj wersję, zakres i priorytet.
1. Pobierz politykę aktualizacji raz (`policy_url`, domyślnie oficjalna strona), aby ustalić, czy ta wersja musi być podpisana i którym kluczom publicznym ufać.
1. Pobierz pakiet wydania do `data/updates/` i zweryfikuj jego SHA-256; odmów, jeśli nie ma użytecznego hasha. Jeśli wymagany jest podpis, pobierz `.sig` z tego samego katalogu i zweryfikuj go; zatrzymaj się na tym kroku, jeśli to nie zadziała.
1. Rozpakuj bezpiecznie (odrzuć `..`, ścieżki bezwzględne, odwrotne ukośniki, dowiązania symboliczne i zbyt duże pakiety); sprawdź wersję wewnątrz pakietu.
1. Zrób kopię zapasową plików i wyeksportuj bazę danych; zatrzymaj się tutaj, jeśli któreś się nie powiedzie.
1. Wejdź w tryb konserwacji — odwiedzający widzą 503; nadpisz pliki, uruchom migracje rdzenia i wtyczek, wyczyść pamięci podręczne.
1. Wyjdź z trybu konserwacji i ponownie odwiedź `/api/version`, aby potwierdzić, że nowa wersja działa.
1. Przy sukcesie: zapisz manifest aktualizacji, wpisz wpis w dzienniku aktywności, wyślij e-mail o sukcesie. Przy porażce: automatycznie wycofaj pliki i wyślij e-mail o błędzie.

Nadpisywanie pomija rzeczy należące do witryny. Pełna lista mieszka w `src/PackageRules.php`; tutaj tylko zarys — powielenie go w dokumentacji dodałoby tylko miejsce, które się rozjeżdża:

- **Nigdy nie nadpisywane ani nie usuwane**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, katalogi awatarów / materiałów weryfikacyjnych / ikon programisty
- **Zachowywane, jeśli istnieją**: `vendor/`, `composer.json`, `composer.lock`, pliki pod `config/` inne niż `app.php`, `public/assets/brand/`
- **Podążają za nową wersją**: `config/app.php` plus pozostałe pliki programu niewymienione powyżej

## Podpisy pakietu wydania

Obok pakietu wydania może leżeć plik `<nazwa pakietu>.sig` z podpisem Ed25519:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

Podpis obejmuje skrót SHA-256 pakietu, nie cały plik zip. Klucze publiczne pochodzą z dwóch miejsc: oficjalnego klucza wbudowanego w rdzeń oraz `trusted_keys` w `config/autoupdate.php` (32-bajtowe klucze publiczne jako `key_id => base64`).

Wbudowane są dwa klucze: `nomen-2026` (główny, odcisk `9e806c401ddbb82a`) i `nomen-2027` (zapasowy, odcisk `a03b4a1b6818728c`); odcisk to pierwsze 16 znaków szesnastkowych SHA-256 klucza publicznego. Klucz zapasowy nie jest używany w normalnym działaniu; jeśli główny wycieknie, postępuj zgodnie z "Zmiana klucza / unieważnienie" w następnej sekcji.

- Bez skonfigurowanego klucza publicznego weryfikacja podpisu jest pomijana i zapisywana jest linia logu — własne kanały nie są blokowane.
- Przy skonfigurowanych kluczach, ale bez `.sig` z kanału albo przy nieudanej weryfikacji ta aktualizacja przerywa się bez dotykania plików witryny.
- Aby całkowicie wyłączyć: ustaw `verify_signature` na `false` (lub zmienną środowiskową `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Po wyłączeniu sprawdzane jest tylko SHA-256 — zaufanie idzie w całości do kanału.
- Które wersje muszą być podpisane i które klucze się liczą, może też regulować "polityka aktualizacji" z następnej sekcji (polityka też jest podpisana — jeśli nie da się jej zmienić, nie da się jej zmienić).

Wydawca podpisuje na dwa sposoby:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Jeśli `build-dist.php` nie dostanie `NOMEN_SIGNING_KEY`, wypisze "unsigned" i będzie pakował dalej; taki pakiet, raz opublikowany, zostanie odrzucony przez witryny ze skonfigurowanymi kluczami publicznymi.

Klucz prywatny pochodzi z pliku wskazywanego przez `NOMEN_SIGNING_KEY` (prywatny klucz 64-bajtowy w base64); trzymaj go z dala od repozytorium i CI. Aby wygenerować nową parę:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

Wpisz klucz publiczny do `trusted_keys` (albo wbuduj go w rdzeń) i przechowuj klucz prywatny w pliku wskazywanym przez `NOMEN_SIGNING_KEY`.

## Polityka aktualizacji: czy podpisywać, którym kluczom ufać

Niektóre rzeczy nie powinny czekać, aż użytkownik zaktualizuje: wersja, którą chcesz złagodzić do "podpis niewymagany", albo wyciekły klucz prywatny, który trzeba natychmiast wyłączyć. Dlatego przed każdą aktualizacją pobierana jest niewielka — **również podpisana** — polityka:

```
GET https://nomenid.org/api/update-policy
```

Wraca dokładnie podpisany plik, z `Cache-Control: public, max-age=1800` i ETag; witryny, które nigdy nie podpisały polityki, dostają 404 i wracają do lokalnej wartości domyślnej. Aby zmienić adres, edytuj `policy_url` w `config/autoupdate.php` (puste lub `off` = nie pobieraj).

### Co jest w polityce

`php bin/nomen policy:sign` czyta `data/update-policy.source.json` i zapisuje `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Pole | Cel |
| --- | --- |
| `signed_from` | Ta wersja i późniejsze muszą nieść `.sig`; starsze niższe wersje nie są ścigane |
| `unsigned` | Wyjątki: wersje jawnie dopuszczone bez podpisu (np. buildy snapshot, które nie zdążyły zostać podpisane) |
| `revoked_keys` | Unieważnione `key_id` — pakiety i polityki przez nie podpisane nie są już akceptowane |
| `add_keys` | Dodatkowe klucze publiczne `key_id => base64`, do użycia bez wydawania nowej wersji |
| `expires_at` | Czas wygaśnięcia; domyślnie rok, gdy pominięty; po wygaśnięciu obowiązuje lokalna wartość domyślna |

Podpis obejmuje `payload` (kanoniczny blob JSON w base64), owinięty w `{"payload": "...", "sig": {...}}`. Weryfikacja używa tylko **kluczy wbudowanych plus `trusted_keys`**, nigdy kluczy, które polityka dodaje sama — zaufanie nie może być nadawane samemu sobie.

### Jak witryna tego używa

- Pobrana, zweryfikowana, niewygasła: zdecyduj na podstawie `signed_from` / `unsigned`, czy ta wersja musi być podpisana, i dostosuj zestaw kluczy przez `add_keys` / `revoked_keys`.
- Nieosiągalna, nie do zweryfikowania albo wygasła: wróć do lokalnej wartości domyślnej (przy skonfigurowanych kluczach podpis jest wymagany), zostawiając linijkę w logu. **Weryfikacja nigdy nie jest wyłączana tylko dlatego, że punkt końcowy leży.**
- Buforowana lokalnie przez 6 godzin (`data/updates/policy.json`); nie każde sprawdzenie trafia w oficjalną stronę.

### Zmiana klucza / unieważnienie

1. Wygeneruj nowy klucz (patrz poprzednia sekcja), dodaj nowy klucz publiczny do `add_keys` i podpisz nową politykę **starym, jeszcze nieunieważnionym kluczem**.
1. Gdy witryny go pobiorą, nowy klucz dołącza do listy zaufania; następny pakiet można podpisać nowym kluczem.
1. Gdy stary klucz wycieknie, podpisz kolejną politykę nowym kluczem i wpisz stary `key_id` do `revoked_keys`. Pakiety i polityki podpisane starym kluczem są odtąd odrzucane.

Kolejności nie można odwrócić: najpierw dodaj nowy klucz, potem publikuj podpisane nim pakiety, a na końcu unieważnij stary klucz. W przeciwnym razie witryny wciąż trzymające starą politykę nie będą mogły zweryfikować nowych pakietów.

### Własne kanały

Własne lustro używające oficjalnych pakietów weryfikuje wbudowanymi kluczami — nic do zmiany. Jeśli pakujesz i publikujesz wszystko sam, dwie opcje:

- Podpisuj własną politykę: wskaż `policy_url` na własną witrynę, wpisz swój klucz publiczny do `trusted_keys` i podpisuj poleceniem `php bin/nomen policy:sign`;
- Albo pomiń to całkiem: ustaw `policy_url` na `off` i wróć do lokalnej reguły "podpis jest wymagany, gdy skonfigurowano klucze".

## Logi i status

Wszystko pod `data/updates/`:

| Plik | Zawartość |
| --- | --- |
| `state.json` | Ostatnie sprawdzenie, oczekująca wersja, rekordy niepowodzeń, powiadomienie o końcu wsparcia, ostatnie 10 wyników |
| `update.log` | Jedna linia JSON na krok; powyżej 2 MB rotowany do `.1` |
| `manifest.json` | Które pliki zainstalowała ostatnia aktualizacja automatyczna (używane do sprzątania starych plików następnym razem) |
| `backup-*.zip` | Kopie zapasowe plików; domyślnie zachowywane jest 5 ostatnich |
| `update.lock` | Tylko jeden proces aktualizacji naraz |

"Ustawienia → Dziennik aktualizacji" w panelu administracyjnym to osobna karta: filtruj według ERROR / WARNING / INFO (etykiety pokazują liczby), szukaj po słowie kluczowym (zarówno po nazwach kroków, jak i treści), 100 wierszy na stronę, najnowsze pierwsze; "Download" zwraca surowy `update.log` (w tym zrotowany `.1`), przydatny do grepa, gdy filtry na stronie nie wystarczą. Panel odświeża się automatycznie podczas trwającej aktualizacji i zatrzymuje się, gdy log nie był zapisywany przez dwie minuty — bez bezczynnego kręcenia.

Z poziomu CLI polecenie `php bin/nomen update status` pokazuje ostatnie 10 wpisów.

## Powiadomienia o końcu wsparcia

Kanał może nieść `min_supported` (globalna dolna granica), `support` (per gałąź) oraz `active_until` / `security_until` (daty końca wsparcia funkcji i wsparcia bezpieczeństwa). Gdy bieżąca wersja jest poniżej `min_supported` albo gałąź osiągnęła `eol`, zarówno karta ustawień w panelu administracyjnym, jak i Site Health pokazują powiadomienie. Gałąź w okresie wsparcia bezpieczeństwa pokazywana jest na żółto w pozycji "Wsparcie Nomen" w Site Health, z datą końca; wsparcie funkcji jest zielone; "nie można określić" (nie czerwone) jest pokazywane, gdy kanał jest nieosiągalny, wersja jest zbudowana samodzielnie albo administrator wyłączył kanał.

Gałęzie z końcem wsparcia nie są od razu przepychane do najnowszej wersji:

- Bieżąca gałąź ma jeszcze wyższą wersję (zwykle ostatni patch) → najpierw zainstaluj tę; dopiero kontrola po niej sugeruje przechodzenie między gałęziami.
- Aktualizacje między gałęziami **nigdy nie instalują się automatycznie**; panel administracyjny pokazuje sugerowaną ścieżkę, np. `1.7.3 → 1.8.5`, a administrator klika "Aktualizuj teraz" albo uruchamia `php bin/nomen update run`.

## Niepowodzenia i ponawianie

- **Pobieranie nieudane, niezgodność hasha, rozpakowanie nieudane, pełny dysk**: chwilowe niepowodzenia — pierwszy raz bez e-maila, automatyczna ponowna próba po godzinie; e-mail o błędzie wychodzi dopiero po dwóch niepowodzeniach z rzędu.
- **Kopia zapasowa nieudana / kopia za duża / eksport bazy nieudany**: natychmiastowe przerwanie, pliki nietknięte.
- **Nadpisanie nieudane, migracja nieudana albo ponowne odwiedzenie pokazuje, że witryna nie wstała**: automatycznie rozpakuj kopię i wycofaj, wyślij e-mail o błędzie.
- **Wycofanie też się nie powiodło**: wyślij pilny e-mail; panel administracyjny zachowuje rekord niepowodzenia i wstrzymuje automatyczne ponawianie tej samej wersji.
- Potem możesz kliknąć "Wyczyść rekordy nieudanych aktualizacji" w panelu administracyjnym albo uruchomić `php bin/nomen update reset`.

## Operacje ręczne

Gdy "Ustawienia → Aktualizacje automatyczne" w panelu administracyjnym znajdzie nową wersję, pokazuje "Aktualizuj teraz do x.y.z". Kliknięcie tylko **kolejkuje** zadanie — scheduler wykonuje je w następnej minucie (zadanie rdzenia `update.manual`), a strona odpytuje postęp. Instalacja ręczna omija główny przełącznik, `scope`, `min_priority` i okno konserwacji, ale nadal przechodzi preflight, kopie plików / bazy i pamięć niepowodzeń; wersja, która nie udała się ostatnim razem, najpierw wymaga "Wyczyść rekordy nieudanych aktualizacji". Żądanie w kolejce, którego scheduler nie podejmie w ciągu 10 minut, jest odrzucane.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP bez CA / serwer nie sięga kanału

Niektóre środowiska PHP nie dostarczają certyfikatów CA, więc własne żądania serwera do kanału zawodzą (`update.log` pokazuje `kanał nieosiągalny`). "Sprawdź w przeglądarce" przy "Ustawienia → Aktualizacje automatyczne" w panelu administracyjnym pozwala przeglądarce czytać kanał bezpośrednio: wysyła pojedynczy GET i wyświetla numer wersji na stronie. **Wynik żyje tylko w pamięci strony — nic nie jest zapisywane z powrotem na tę witrynę i "Aktualizuj teraz" nie zostaje włączone** — instalacja nadal wymaga, by serwer sięgał kanału. Aby naprawić to porządnie, napraw konfigurację CA w PHP: zaktualizuj `ca-certificates` systemu albo ustaw `openssl.cafile` / `curl.cainfo` w `php.ini`.

Kanał (wtyczka `official` oficjalnej strony) odpowiada na ten GET nagłówkiem `Access-Control-Allow-Origin: *`; zewnętrzne kanały też muszą zezwalać na żądania cross-origin, inaczej przeglądarka ich nie odczyta.

## Format kanału

Obie postacie są akceptowane; klient decyduje, których reguł użyć, na podstawie obecności `support`.

**Pojedynczy wpis** (stary format, tylko jedna "najnowsza wersja"):

```json
{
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

**Lista per gałąź** (gdy utrzymywanych jest kilka gałęzi naraz):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` ma tylko trzy wartości: `active` (wydania idą normalnie dalej), `maintenance` (tylko poprawki bezpieczeństwa) i `eol` (nie jest już wspierany; może nieść `last` wskazujące ostatnią wersję). Od 1.20 gałąź można opisać samymi `active_until` / `security_until` (`YYYY-MM-DD`); klient oblicza fazę z dat: po dacie bezpieczeństwa to `eol`, po dacie funkcji `maintenance`, a sam dzień wygaśnięcia wciąż liczy się jako wspierany. Jawne `status: eol` kończy wsparcie wcześniej; `status` jest używany tylko wtedy, gdy nie ma dat. `until` jest równoważny `security_until`, zachowany dla starszych klientów. Gałęzie niewymienione są traktowane jako `eol`.

Jak wybiera klient:

| Obecny stan | Co jest instalowane | Automatycznie? |
| --- | --- | --- |
| Bieżąca gałąź ma wyższą wersję | Najwyższa w bieżącej gałęzi | Decyduje `scope` (domyślnie tylko ostatni człon) |
| Gałąź `active` / `maintenance` bez wyższej wersji | Nic | — |
| Gałąź `eol` albo nieobecna w `support` | Najbliższa wspierana gałąź o poziom wyżej, ze ścieżką aktualizacji | **Nie** — tylko komunikat |
| Brak tabeli `support` (stary format) | Globalnie najwyższa wersja | Decyduje `scope` |

Przy wydaniu użyj `build-dist.php --feed=<istniejący releases.json>`: scala on ten wpis do `releases`, zachowuje `support` i stempluje każde wydanie polem `min_supported`. Gdy daty miną, nie edytujesz pliku — klient obniża wersję po dacie; aby zakończyć gałąź wcześniej, wpisz ręcznie `status: eol`.

Starsi klienci (1.9.0 i wcześniej) czytają listę i biorą tylko wpis o najwyższej wersji, zachowując się dokładnie jak przy formacie pojedynczego wpisu — nowy format ich nie złamie.

## Dwa pułapki środowiska

- **Uruchamianie crona jako root jest w porządku**: pliki zapisane przez nadpisanie są automatycznie zmieniane z powrotem na właściciela `public/index.php` — nie kończą jako własność roota.
- **Gdy opcache ma wyłączoną walidację znaczników czasu** (`opcache.validate_timestamps=0`), FPM po aktualizacji plików nadal uruchamia stary kod, a ponowne odwiedzenie widzi starą wersję i wywołuje wycofanie. Albo włącz walidację znaczników czasu (zalecane), albo ręcznie przeładuj PHP-FPM po aktualizacji.

## Rozwiązywanie problemów

- **Panel mówi, że sprawdzanie aktualizacji jest wyłączone**: `feed` w `config/autoupdate.php` jest ustawiony na `'off'` albo adres nie jest adresem http(s). Zmień go z powrotem na oficjalny adres (albo usuń wpis `feed`).
- **Ciągle "już aktualna", a oficjalna strona wydała nową wersję**: sprawdź, czy kanał jest osiągalny, albo uruchom `update check`, aby zobaczyć dokładny błąd.
- **Serwer zgłasza "kanał nieosiągalny", ale przeglądarka otwiera go bez problemu**: PHP nie ma certyfikatów CA — najpierw napraw konfigurację CA; tymczasowo "Sprawdź w przeglądarce" w panelu administracyjnym może pokazać wersję, ale tylko powiadamia, nie instaluje.
- **Żaden e-mail nie przychodzi**: status poczty w "Ustawieniach" panelu administracyjnego pokazuje, czy jest skonfigurowana; `update.log` ma też krok `email`.
- **Witryna po aktualizacji zwraca 503**: najpierw sprawdź, czy `data/maintenance.json` nadal istnieje (normalna aktualizacja go usuwa; sam wygasa po maksymalnie 15 minutach); potem zajrzyj do logu błędów PHP i `data/updates/update.log`.
- **Chcesz to całkiem wyłączyć**: wyłącz główny przełącznik w panelu administracyjnym albo ustaw `feed` na `'off'`; już zainstalowane wersje nie są wycofywane.
