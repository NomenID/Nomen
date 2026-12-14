<h1>Commandoregel</h1>

`php bin/nomen` is het enige toegangspunt. Alle opdrachten worden uitgevoerd in de hoofdmap van de site en moeten `config/installed.php` kunnen lezen.

```bash
php bin/nomen help
```

## Alle opdrachten

| Opdracht | Functie |
| --- | --- |
| `install` | Installatie via de commandoregel (interactief) |
| `upgrade` | Kernmigraties uitvoeren, UNID aanvullen, versierecord bijwerken |
| `migrate` | Alleen kernmigraties uitvoeren (zonder het versienummer bij te werken) |
| `deploy <包.zip> [--dry-run]` | Handmatige deploy: een lokaal pakket installeren, dezelfde regels als automatische updates |
| `deploy:exclude` | De uitsluitingsparameters voor rsync weergeven (regels uit `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | Automatische updates: controleren, installeren, status bekijken, mislukkingsrecords wissen |
| `doctor` | Controle: database, maprechten, pepper, extensies, skin-/plug-inmappen |
| `plugins list` | De drie statussen van plug-ins en de door hen geregistreerde opdrachten weergeven |
| `plugins migrate [slug]` | De migraties van plug-ins uitvoeren |
| `plugins <命令>` | Door plug-ins geregistreerde opdrachten uitvoeren (bijv. `pages:import`) |
| `schedule run` | De geplande taken uitvoeren die deze minuut aan de beurt zijn (crontab roept dit elke minuut aan) |
| `schedule list` | Taken weergeven, vorige/volgende tijd, de toe te voegen crontab |
| `user:passwd <用户>` | Wachtwoord wijzigen |
| `user:promote <用户>` | Als beheerder instellen |
| `user:demote <用户>` | Beheerder intrekken |
| `group:assign <用户> <组>` | Gebruiker aan een of meer machtigingsgroepen toevoegen (rechten zijn de vereniging) |
| `group:remove <用户> <组>` | Uit de groep verwijderen |
| `group:list` | Groepen, ledenaantallen en uitgevouwen rechten weergeven |
| `perms:list` | Alle geregistreerde rechten weergeven (inclusief die van plug-ins) |
| `auth:reset` | Alle vijf inlogmethoden weer inschakelen (redmiddel als alles is uitgeschakeld) |
| `backup [目录]` | Database back-uppen |
| `restore <文件> [--yes]` | Database herstellen |

## Veelvoorkomende scenario's

### Eerst controleren na de installatie

```bash
php bin/nomen doctor
```

Het meldt: of de database bereikbaar is, de maprechten, of pepper de standaardwaarde is, het hash-algoritme voor wachtwoorden (inclusief automatische downgrade), optionele extensies en of de skin- en plug-inmappen leesbaar zijn. **Voer het uit na een machinewissel, na een upgrade en voordat er vreemde dingen gebeuren.**

### Beheerder sluit zichzelf buiten

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` vraagt om een nieuw wachtwoord in te voeren, zonder echo.

### Upgrade

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` is idempotent: reeds uitgevoerde migraties worden niet opnieuw uitgevoerd en UNID vult alleen lege waarden aan.

### Handmatige deploy (een lokaal pakket installeren)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

Het gebruikt dezelfde `UpdatePackage` als automatische updates: dezelfde regel over "welke bestanden niet aangeraakt mogen worden" (`src/PackageRules.php`), dezelfde preview en dezelfde bestandsback-up. De "overgeslagen"-lijst die `--dry-run` afdrukt, is eigen spul van de site (`config/`, `vendor/`, uploadmap…).

Opties: `--yes` slaat de bevestiging over (voor scripts), `--sha256=<值>` verifieert de herkomst, `--no-backup` / `--no-migrate` slaan de betreffende stappen over (niet aanbevolen).

Als rsync echt nodig is, kopieer de uitsluitingsparameters dan niet met de hand:

```bash
php bin/nomen deploy:exclude
```

Het drukt een kant-en-klare regel rsync-parameters af; de regels delen dezelfde oorsprong als de pakketinstallatielogica. De kern is één regel: heel `config/` uitsluiten en alleen `config/app.php` toestaan.

### Plug-inopdrachten

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Geplande taken

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

Op de server roept crontab elke minuut `schedule run` aan. Gebruik na het instellen `schedule list` om de heartbeat-tijd te bekijken; als het niet draait, controleer dan aan de hand van de afgedrukte regel. Details staan in[Geplande taken](ops/schedule.nomen).

### Back-up

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Het behandelt alleen de database. Bestanden (`config/installed.php`, `.env`, `data/`, uploadmap) moeten apart worden geback-upt; zie [Back-up en herstel](integrate/backup-restore.nomen).

## Afsluitcodes

| Code | Betekenis |
| --- | --- |
| 0 | Succes |
| 1 | Mislukt (zie stderr) |

Controleer in scripts voordat je met `&&` koppelt eerst of de vorige opdracht echt 0 retourneert — `doctor` retourneert ook 1 als het problemen vindt.

## In CI / containers

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` is interactief; in containers is het handiger om omgevingsvariabelen + de door de installer geschreven `installed.php` te gebruiken.

## Valkuilen

- **In de verkeerde map uitgevoerd**: `bin/nomen` zoekt de configuratie op basis van `dirname(__DIR__)`; `php /path/bin/nomen` vanaf een andere locatie werkt ook, maar zorg dat `config/` ernaast staat.
- **Geen back-up vóór `upgrade`**: het wijzigt de tabelstructuur; bij problemen kun je alleen op de back-up vertrouwen.
- **`restore` overschrijft zonder bevestiging**: standaard vraagt het; `--yes` slaat dat over. Wees extra voorzichtig met `--yes` in scripts.
- **CLI en FPM gebruiken niet dezelfde PHP**: extensies en versies kunnen verschillen. Vergelijk met `which php` en de FPM-versie in het paneel.

## Checklist

- [ ] `doctor` uitgevoerd na installatie
- [ ] Back-up gemaakt vóór de upgrade
- [ ] Afsluitcodes gecontroleerd in scripts
- [ ] Inloggen werkt na `user:passwd`
