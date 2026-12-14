<h1>Upgrade- en release-checklist</h1>

Code klaar, pakket gebouwd — de stap waar het echt mis kan gaan is 'deployment'. Doorloop deze checklist in volgorde en je voorkomt de meeste incidenten.

## 1. Voor de release

- [ ] `git status` is clean, geen onbekende tijdelijke bestanden (`.tmp_*`, debugscripts)
- [ ] Het versienummer is op maar één plek gezet: `version` in `config/app.php`
- [ ] `php code-scripts/docgen.php --check` slaagt
- [ ] `php docs-internal/i18n/extract.php --check` slaagt
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` meldt geen syntaxfouten
- [ ] Als de frontend is veranderd, is er gebouwd (`npm run build`) en staan de outputs in `public/assets/dist/`
- [ ] Pakket maken: `php code-scripts/build-dist.php --priority=normal --min-supported=<minimaal ondersteunde versie>` (voeg `--skip-frontend` toe als de frontend niet is veranderd)
- [ ] `dist/release.json` is op `data/releases.json` van de officiële site geplaatst (de automatische-updatefeed leest dit)
- [ ] Het pakket bevat `vendor/` en `public/assets/dist/` (als ze ontbreken is het pakket veel kleiner, dat zie je in één oogopslag)
- [ ] Het pakket bevat `.nomen-package.json` (automatische updates gebruiken dit om het bestandsmanifest te verifiëren)
- [ ] De pakketgrootte ligt dicht bij de vorige versie (een te groot verschil betekent dat er iets ontbreekt)

## 2. Uploaden

### Voorkeur: laat het programma het zelf installeren (aanbevolen)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Het gaat door dezelfde `UpdatePackage` als automatische updates: dezelfde regels over 'welke bestanden je niet mag aanraken', dezelfde dry run, dezelfde backup en rollback. De 'overgeslagen'-lijst die `--dry-run` print, is precies de eigen spullen van de site (`config/`, `vendor/`, uploadmappen…); geen enkele byte wordt aangeraakt. Deze weg **hoeft geen uitsluitingslijst te worden gememoriseerd**.

Voeg `--sha256=<waarde>` toe om ook de herkomst van het pakket te verifiëren; zonder wordt de lokale berekende waarde gebruikt en is alleen de integriteit van het pakket gegarandeerd.

### Alternatief: rsync (alleen bij fijnmazige controle)

De enige valkuil van handmatige rsync is dat `--delete` zowel 'in het pakket en op de site maar een andere versie' als 'op de site maar niet in het pakket' op dezelfde manier afhandelt. **Schrijf de uitsluitingslijst niet met de hand over** — genereer hem met een opdracht:

```bash
php bin/nomen deploy:exclude
```

De output bevat één regel met direct bruikbare rsync-argumenten. De regels komen uit `src/PackageRules.php`, worden met automatische updates gedeeld, zodat ze niet kunnen divergeren. De kern is één regel: `config/` volledig uitsluiten, alleen `config/app.php` doorlaten (daarmee worden versienummer en nieuwe configuratiesleutels afgehandeld).

Welke weg je ook neemt, upload vooraf:

- [ ] Backup de live-site: database + bestanden, **backup in `/tmp`, niet in de web root**
- [ ] Als de site automatische updates aan heeft, controleer eerst of er in `data/updates/` geen update loopt (`update.lock` / `maintenance.json`), of zet de hoofdschakelaar er even uit, zodat handmatige deployment en automatische updates niet botsen
- [ ] Vergelijk de md5 van de live-bestanden om te bevestigen dat niemand anders aan het wijzigen is (parallelle wijzigingen komen vaak voor)

## 3. Uploadvolgorde

1. **Eerst assets, dan templates**. Upload alle CSS/JS en pas als laatste de templates die de nieuwe `?v=` refereren. Andersom krijg je 'template refereert de nieuwe versie, assets zijn nog oud', en krijgen bezoekers de oude bytes.
1. Bestanden die uit het pakket worden uitgepakt zijn 666; zet ze na het uploaden allemaal gelijk:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Verifieer na het uploaden md5 per bestand — vertrouw niet alleen op de exitcode van rsync.

## 4. Na de deployment

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` toont het nieuwe versienummer
- [ ] Home / aanmelden / documentatie / versiepagina geven allemaal 200
- [ ] Plugin-assets geven 200 (`/plugin-assets/<slug>/...`)
- [ ] Geen nieuwe `[nomen]` / `[Plugins]` in het foutenlogboek
- [ ] Meld je een keer aan (kom er echt in), niet alleen zien dat de pagina opent
- [ ] De admin-omgeving opent en de dashboardgegevens zien er goed uit

## 5. CDN

- [ ] De `?v=` van statische assets is gewijzigd en `cf-cache-status` is geen oude `HIT`
- [ ] HTML-pagina's zijn `DYNAMIC` (niet gecachet)
- [ ] Na het overschrijven van een bestand met dezelfde naam (bijv. `nomen-x.y.z.zip`) matcht de publieke sha256 met de origin; zo niet, laat de gebruiker die URL in het CF-paneel legen

## 6. Rollback

Denk er eerst over na voordat je iets aanraakt:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Migraties zijn misschien niet terug te draaien** (een kolom toevoegen kan, een kolom verwijderen niet). Dus destructieve migraties krijgen een eigen versie — release eerst een ronde 'alleen toevoegen, geen verwijderingen'.
- Na een rollback, voer `php bin/nomen upgrade` uit om het versierecord te herstellen, anders rapporteert `/api/version` het verkeerde nummer.

## 7. Release-opmerkingen

De changelog voor gebruikers is gegroepeerd op 'Toegevoegd / Verbeterd / Gecorrigeerd', elk item één simpele zin over **een verandering die de gebruiker kan voelen** — geen commit-titels, geen interne modulenamen.

Sluit af met de artefactfeiten: bestandsnaam, grootte, SHA-256, downloadadres.

## Vaak voorkomende incidenten en preventie

| Incident | Preventie |
| --- | --- |
| Site-private bestanden verwijderd (`config/home-*.php`, handmatig geïnstalleerde dependencies in `vendor/`) | Bekijk eerst met `php bin/nomen deploy --dry-run`; combineer `rsync --delete` niet met een handmatig overgeschreven lijst |
| Uploadmappen verwijderd door `--delete` | Als rsync echt moet: genereer de argumenten met `php bin/nomen deploy:exclude` en check eerst 'would delete' in `--dry-run` |
| `config/installed.php` / `config/plugins.php` overschreven | Deze twee staan in `PackageRules::PROTECTED_FILES`; pakketinstallaties raken ze nooit aan |
| Alle stijlen weg na deployment | Eerst assets, dan templates; controleer dat `/plugin-assets/` wordt doorgelaten |
| Een migratie mislukt halverwege | Backup eerst; schrijf migraties re-entrant |
| Enkel in je eigen browser nieuw te zien | Check de CDN en `?v=` |
| Migraties vergaten te draaien | `bin/nomen deploy` draait ze automatisch; bij handmatige uploads ze altijd toevoegen, dan curl het versienummer |
