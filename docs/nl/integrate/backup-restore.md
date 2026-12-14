<h1>Back-up en terugzetten</h1>

Back-up bestaat uit twee delen: **de database** en **de bestanden**. Met maar één van beide kun je terugzetten, maar dan gaat er iets verloren — zonder database zijn alle accounts weg; zonder bestanden zijn avatars, bewijsmateriaal en de siteconfiguratie allemaal weg.

## Wat zit er in de database

Tabellen die verplicht geback-upt moeten worden: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Opnieuw op te bouwen: `cache_items` (cache) en `plugin_migrations` (migratieregistratie; als die verloren gaat, worden migraties opnieuw uitgevoerd).

## Wat zit er in de bestanden

| Pad | Wat gebeurt er als het verloren gaat |
| --- | --- |
| `config/installed.php` | Installatiegegevens, DB-referenties en de pepper zijn allemaal weg; de site is direct onbruikbaar |
| `.env` | Omgevingsoverschrijvingen zijn weg en er wordt teruggevallen op standaardwaarden (het kan eruitzien als "de configuratie is reset") |
| `data/` | OIDC-privésleutel, back-ups en cachebestanden; **de OIDC-privésleutel verliezen is hetzelfde als de sleutel verversen** — alle al uitgeven id\_tokens doorstaan de verificatie niet meer |
| `public/assets/avatars/` | Gebruikersavatars |
| `public/assets/recovery/` | Bewijsmateriaal voor terugzettickets |
| `public/assets/develops/` | Site-iconen en provider-iconen |
| `config/plugins/*.json` | Pluginconfiguratie (mountpoint-paden, enz.) |
| `config/skins.php` | Skinselectie |

`vendor/` en `public/assets/dist/` hoeven niet geback-upt te worden — ze zitten in het releasepakket.

## De CLI gebruiken

```bash
php bin/nomen backup                  # standaard: schrijft naar data/backups/
php bin/nomen backup /tmp/nomen-bak    # map opgeven
```

Er wordt alleen de database geëxporteerd: MySQL produceert een `.sql`-bestand en SQLite een `.sqlite`-bestand. Het bestand waarschuwt dat "het alle accounts en wachtwoord-hashes van de hele site bevat — zet het niet in de webmap".

Terugzetten:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <bestand> --yes      # vraagt geen bevestiging meer
```

Terugzetten**overschrijft bestaande gegevens**, dus zet eerst de site stil — of stop in elk geval het schrijven.

## Handmatige back-up (zekerder)

De CLI behandelt alleen de database; dit is de set die op de host meer gebruikt wordt:

```bash
# 1. de database
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<gebruiker> -p<pw> <databasenaam> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. de bestanden (uitzonderingen die niet geback-upt hoeven te worden)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` laat InnoDB een consistente snapshot exporteren zonder tabellen te vergrendelen — **haal het er niet af**.
- Back-upbestanden**moeten nooit in de web root staan** — een `.sql`-bestand kan direct worden gedownload.
- Controleer meteen na het exporteren de grootte: een `.sql`-bestand van een paar KB is in feite leeg (verkeerde referenties of databasenaam).

## SQLite-sites

`database/nomen.sqlite` is **een enkel bestand** — kopieer het gewoon, maar zorg dat er niet wordt geschreven:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Gebruik `.backup` in plaats van `cp` — een database die wordt beschreven met `cp` kopiëren kan een inconsistent resultaat opleveren.

## Restore-oefeningen

Een back-up zonder oefening is geen back-up. **Voer elk kwartaal één keer een oefening uit op een testomgeving**:

1. Maak een nieuwe lege database en importeer het `.sql`-bestand.
1. Wijs het `db`-gedeelte van `config/installed.php` daarheen (of kopieer de hele site).
1. Open de startpagina en bevestig dat hij werkt.
1. Log één keer in met een bekend account — **aan deze stap zie je of de pepper overeenkomt**. Bij een verkeerde pepper failt iedere wachtwoordverificatie.
1. Open `/special/version` en controleer of het versienummer overeenkomt met de dag van de back-up.

Stap 4 wordt het vaakst overgeslagen: de database is geback-upt maar de bestanden niet, of de pepper in `installed.php` is niet dezelfde als die voor de wachtwoord-hashes in de database — de site opent wel, maar niemand kan inloggen.

## De volgorde van terugzetten

```
1. Zet de site stil (of onderhoudsmodus)
2. Zet de bestanden terug (raak config/installed.php eerst niet aan, tenzij die ook uit de back-up wordt teruggezet)
3. Zet de database terug
4. Leeg de cache (data/cache/ of via het beheergedeelte)
5. php bin/nomen upgrade        # de back-up kan ouder zijn dan de code; voer de migraties uit
6. Start de site; controleer startpagina / login / versiepagina
```

Stap 5 is niet weg te laten: de back-up is van vorige week, de code van vandaag, en daartussen kunnen nieuwe migraties zitten. `upgrade` vult ze aan.

## Externe kopieën en bewaarbeleid

- Houd minstens drie kopieën aan: lokale, op een andere machine en in objectopslag.
- Bepaal het bewaarbeleid aan de hand van "hoe lang het in het slechtste geval duurt voordat je het merkt"; een gangbare opzet is 7 dagelijkse back-ups + 4 wekelijkse + 12 maandelijkse.
- **Back-ups moeten worden geëncrypt**. Ze bevatten alle accounts en wachtwoord-hashes van de site; wachtwoord-hashes zijn dan wel hashes, maar samen met de pepper lekken is een ramp.
- Zet een datum in de naam van het back-upbestand; overschrijf niet dezelfde kopie.

## Checklist

- [ ] De database en de bestanden zijn beide geback-upt
- [ ] `config/installed.php` en `.env` zitten in de back-up
- [ ] `data/` (inclusief de OIDC-privésleutel) zit in de back-up
- [ ] De uploadmappen zitten in de back-up
- [ ] De back-up staat niet in de web root
- [ ] Er is een restore-oefening gedaan en inloggen werkt
- [ ] De back-up heeft een externe kopie
