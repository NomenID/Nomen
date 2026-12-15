<h1>Instalacja</h1>

Instalację można przeprowadzić na dwa sposoby: przez kreator internetowy (zalecany) lub z wiersza poleceń. Po instalacji trzeba zrobić kilka rzeczy; jeśli je pominiesz, pozostaną zagrożenia.

## Wymagania środowiskowe

| Element | Wymaganie | Polecenie sprawdzające |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Rozszerzenia | `openssl`, `mbstring`, `pdo_mysql` lub `pdo_sqlite` | `php -m` |
| Rozszerzenia opcjonalne | `gd`, `fileinfo`, `curl`, `redis` | Jak wyżej |
| Baza danych | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Serwer WWW | nginx (Apache też może; przykłady dotyczą nginx) | — |

Brak opcjonalnego rozszerzenia powoduje **degradację** bez komunikatu o błędzie: bez `gd` przesyłanie awatarów zamienia się w podanie linku, bez `fileinfo` rozpoznawanie odbywa się po rozszerzeniu pliku, a bez `redis` sesje i pamięć podręczna wracają do plików. `php bin/nomen doctor` wypisze aktualne możliwości.

Argon2 również jest opcjonalne: gdy PHP nie zostało skompilowane z Argon2, hasła automatycznie przechodzą na bcrypt, a w logach pojawia się wpis `[SECURITY] 密码哈希配置已降级`. Na hostach z ograniczoną pamięcią można w `config/passwords.php` ustawić `memory_cost` na 19456 (19 MiB) i nadal używać Argon2id.

## 1. Umieszczenie plików

```bash
cd /www/wwwroot
unzip nomen-<版本>.zip -d nomenid
```

**Katalog główny (web root) ma wskazywać na `public/`, a nie na katalog główny projektu.** Jeśli wskażesz błędnie, `config/` i `data/` będą mogły zostać pobrane.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Bez `try_files` działa tylko strona główna; bez `/plugin-assets/` znikną wszystkie style wtyczek; bez `/.well-known/` dokument odkrywania OIDC zwróci 404.

## 2. Uprawnienia

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Pliki rozpakowane z pakietu wydania często mają uprawnienia 666; **trzeba je zmienić na 644**, inaczej panel i skrypty nie będą mogły ich zmienić, a pliki mogą też zostać potraktowane jako wykonywalne.

## 3. Uruchomienie kreatora instalacji

Otwórz katalog główny witryny w przeglądarce — nastąpi przekierowanie 302 na `/nomen-install/`. Kroki:

1. **Sprawdzenie środowiska**: rozszerzenia, uprawnienia do zapisu katalogów, wersja PHP. Najpierw napraw to, co jest oznaczone na czerwono.
1. **Baza danych**: podaj host, nazwę bazy, użytkownika i hasło. **Użyj dedykowanego konta dla tej bazy, a nie root**.
1. **Informacje o witrynie**: nazwa witryny, adres (zaczynający się od `https://`, bez ukośnika na końcu), język domyślny oraz to, czy przełączanie języka jest dozwolone. Na tym kroku jest też przełącznik „krótkich adresów" — wyłącz go, jeśli serwer nie ma skonfigurowanych reguł przepisywania (pseudo-statycznych).
1. **Administrator**: login, e-mail, hasło.
1. **Rozszerzenia**: zaznacz wtyczki, które chcesz włączyć.
1. **Poczta**: SMTP. Może pozostać puste; można je uzupełnić później w panelu.
1. **Potwierdzenie**: sprawdź wszystko jeszcze raz i kliknij instaluj.

Po instalacji usuń lub zmień nazwę `public/nomen-install/` (opcjonalnie, ale w przypadku witryn publicznych zaleca się usunięcie).

## 4. Obowiązkowe po instalacji

### 1. Ustaw pepper

```env
APP_PEPPER=<64 位随机字符串>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Gdy tylko pojawią się użytkownicy, pepper nie wolno już zmieniać**: bierze udział we wszystkich hashach haseł; jeśli go zmienisz, nikt nie będzie mógł się zalogować i nie będzie można tego cofnąć. Kreator instalacji wygeneruje go, ale **przy starej witrynie migrowanej z innego programu należy sprawdzić ustawienie**. Jeśli nie jest ustawiony, w dzienniku błędów pojawia się `[SECURITY] APP_PEPPER 未配置`.

### 2. Wyłącz debugowanie

```env
APP_DEBUG=0
```

### 3. Skonfiguruj SMTP

Bez konfiguracji też działa, tylko nie wysyła poczty (aktywacja rejestracji, odzyskiwanie hasła i powiadomienia są po cichu pomijane).

### 4. Sprawdź wszystko

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://你的站点/api/version
```

`doctor` zgłosi połączenie z bazą danych, uprawnienia katalogów, pepper i rozszerzenia opcjonalne.

Wtyczki takie jak GeoIP i wyszukiwanie wymagają dodatkowych zależności (geoip2 / mmdb, zewnętrzna wyszukiwarka); bez nich też działają, tylko ich funkcje są puste; sposób instalacji opisano w [Oficjalne wtyczki](plugins/index.nomen).

## 5. Instalacja z wiersza poleceń

Jeśli nie chcesz używać kreatora internetowego:

```bash
php bin/nomen install
```

Interaktywnie pyta o te same rzeczy. Nadaje się do instalacji skryptowej; po instalacji obowiązują te same cztery punkty co wyżej.

## 6. Aktualizacja

Od wersji 1.9.1 zaleca się używanie `bin/nomen deploy` — działa według tych samych zasad co automatyczne aktualizacje: najpierw próba, po potwierdzeniu automatyczna kopia zapasowa, pomijanie prywatnych plików witryny i uruchamianie migracji.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Przy ręcznym nadpisywaniu:

```bash
# 1. 备份
mysqldump --single-transaction -u<用户> -p <库> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. 替换文件，排除这些
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini（被 chattr +i 锁着）
#    config/autoupdate.php（改过更新源 / 备份 / 计划的话）
#
#    plugins.php 和 skins.php 里的 enabled 列表是站点配置，不是发行包模板——
#    被包覆盖会把你启用的插件 / 皮肤重置回默认。

# 3. 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 验证
curl -s https://你的站点/api/version
```

Witryna może też sama przejść przez [automatyczne aktualizacje](ops/auto-update.nomen) — najpierw tworzy kopię zapasową bazy i plików, a potem nadpisuje, migruje i wraca.

Szczegóły aktualizacji i „co uznaje się za zmianę destrukcyjną" znajdziesz w [Zgodność i aktualizacje](internals/compatibility.nomen).

## 7. Uruchomienie lokalnie

Można działać bez nginx; wbudowany serwer PHP wystarczy:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` symuluje `try_files` z nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP 内置服务器对带扩展名的地址会把 SCRIPT_NAME 设成请求路径本身，
// 真实 nginx 下是 /index.php。不修正的话 /plugin-assets/*.css、/sitemap.xml 会 404。
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Rozwiązywanie problemów

| Objaw | Przyczyna |
| --- | --- |
| Wszystkie strony zwracają 404, działa tylko strona główna | Brakuje `try_files` |
| Adresy katalogów (`/w/`) zwracają 404 | W `try_files` brakuje `$uri/` |
| Style wtyczek zniknęły, strony się otwierają | W vhost jest `location ~ .*\.(js\|css)?$` przechwytujący zapytania przed PHP; dodaj `^~ /plugin-assets/` |
| 500, a w logach jest `[nomen] [xxxxxxxx]` | Użyj tego numeru do przeszukania dziennika błędów (grep) |
| Ciągłe przekierowanie 302 na `/nomen-install/` | Nie wygenerowano `config/installed.php`; instalacja nie została ukończona |
| Nikt nie może się zalogować | Pepper się zmienił albo baza i `installed.php` nie są z jednego zestawu |
| Chińskie znaki zamieniają się w znaki zapytania | Połączenie z bazą nie używa utf8mb4 |

## Lista kontrolna

- [ ] root wskazuje na `public/`
- [ ] `try_files` zawiera `$uri/`; `/plugin-assets/` i `/.well-known/` są przepuszczane
- [ ] Właściciel plików `www:www`, 644; katalogi do zapisu 775
- [ ] `APP_PEPPER` jest wartością losową zapisaną w bezpiecznym miejscu
- [ ] `APP_DEBUG` jest wyłączony
- [ ] SMTP skonfigurowany (albo świadomie nie planujesz wysyłać poczty)
- [ ] `/api/version` zwraca odpowiedź
- [ ] Skrypt kopii zapasowej jest podpięty
