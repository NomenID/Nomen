<h1>GeoIP: ustalanie lokalizacji na podstawie IP</h1>

Strona rejestracji wstępnie wypełnia kraj na podstawie IP, a dziennik aktywności pokazuje lokalizację logowania. Używana jest baza GeoLite2 firmy MaxMind; **zarówno bazę, jak i zależność PHP trzeba zainstalować samodzielnie** — nie wchodzą one do pakietu wydania.

## Instalacja

Jest dołączany do pakietu i domyślnie włączony, ale **bez zależności nic nie robi**:

- `class_exists(\GeoIp2\Database\Reader::class)` ma wartość false → pokazuje tylko „baza nie zainstalowana", bez błędu.
- Plik mmdb nie istnieje → jak wyżej.

Zatem „zainstalowano, ale nic się nie dzieje" to normalne zachowanie, a nie usterka.

## Instalacja zależności

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **Nie instaluj 2.x**: w 2.x, gdy `names` ma wartość null, rzucany jest `TypeError` i skrypt kończy się fatal.
- Z krajowym mirror będzie znacznie szybciej: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Serwisy bez composera**: pobierz trzy pakiety `geoip2/geoip2`, `maxmind-db/reader` i `maxmind/web-service-common` z GitHub i umieść je ręcznie w `vendor/`, albo po prostu nie instaluj tej wtyczki — nie jest wymagana.

Następnie pobierz bazę (wymagane konto MaxMind; GeoLite2 jest darmowe):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Umieść ją w `data/`** (to domyślna lokalizacja), nie w `public/` — to płatne dane, nie powinny być publicznie do pobrania.

## Sprawdzanie stanu

Administratorzy odwiedzają `/special/geoip`: lista pokazuje, czy biblioteka PHP jest obecna, ścieżkę mmdb, rozmiar pliku, wersję bazy i datę praw autorskich.

## Co dokładnie zmienia

| Zachowanie | Opis |
| --- | --- |
| Wstępne wypełnienie kraju przy rejestracji | Dotyczy tylko serwisów z opcjonalną funkcją `country` (`features.country`) |
| Wyświetlanie lokalizacji w dzienniku aktywności | Dodaje kolumnę kraj / miasto do rekordów logowania |
| Nie blokuje logowania | Nieudane wyszukiwanie po prostu daje pustkę; zepsuta baza nikogo nie zablokuje |

**Nie zmienia pola kraju na koncie** — użytkownicy nadal mogą je zmienić ręcznie; wstępne wypełnienie to tylko wygoda.

## Pułapki

- **Regularnie aktualizuj bazę**. GeoLite2 aktualizuje się co tydzień; jeśli ją zaniedbasz, lokalizacja na poziomie miasta zacznie się rozjeżdżać po pół roku. Ustaw cron pobierający ją co miesiąc.
- **Gdy IP przechodzi przez CDN, wszystkie adresy należą do CDN**. Jeśli przed serwisem stoi Cloudflare, trzeba ustawić `real_ip_header CF-Connecting-IP`, w przeciwnym razie wszyscy odwiedzający będą wyświetlani jako lokalizacja centrum danych Cloudflare.
- **IPv6**: mmdb je obsługuje, ale kolumna `ip_address` w tabeli dziennika to `varchar(45)` — nie zmieniaj jej na 15.
- **Prywatność**: lokalizacja na podstawie IP jest w niektórych jurysdykcjach uznawana za dane osobowe; wspomnij o tym w polityce prywatności.

## Lista kontrolna

- [ ] Uruchomiono `composer require geoip2/geoip2:^3.4`
- [ ] `data/GeoLite2-City.mmdb` istnieje i nie ma 0 bajtów
- [ ] `/special/geoip` pokazuje „Gotowe"
- [ ] CDN przekazuje prawdziwe IP
- [ ] Istnieje sposób regularnej aktualizacji bazy
