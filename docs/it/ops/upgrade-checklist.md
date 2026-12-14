<h1>Checklist di aggiornamento e rilascio</h1>

Il codice è pronto, il pacchetto è costruito — il passo in cui le cose vanno davvero storte è la 'distribuzione'. Segui questa checklist in ordine e bloccherà la maggior parte degli incidenti.

## 1. Prima del rilascio

- [ ] `git status` pulito, nessun file temporaneo sconosciuto (`.tmp_*`, script di debug)
- [ ] Il numero di versione è cambiato in un solo punto: `version` in `config/app.php`
- [ ] `php code-scripts/docgen.php --check` passa
- [ ] `php docs-internal/i18n/extract.php --check` passa
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` non segnala errori di sintassi
- [ ] Se il frontend è cambiato, è stato compilato (`npm run build`) e l'output è in `public/assets/dist/`
- [ ] Impacchettamento: `php code-scripts/build-dist.php --priority=normal --min-supported=<versione minima supportata>` (aggiungi `--skip-frontend` se il frontend non è cambiato)
- [ ] `dist/release.json` è stato messo in `data/releases.json` sul sito ufficiale (il feed di aggiornamento automatico lo legge)
- [ ] Il pacchetto contiene `vendor/` e `public/assets/dist/` (se mancano, il pacchetto è molto più piccolo, si vede subito)
- [ ] Il pacchetto contiene `.nomen-package.json` (l'aggiornamento automatico lo usa per verificare il manifest dei file)
- [ ] La dimensione del pacchetto è simile alla versione precedente (una differenza troppo grande significa che manca qualcosa)

## 2. Caricamento

### Preferito: lascia che sia il programma a installare (consigliato)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

Passa dallo stesso `UpdatePackage` degli aggiornamenti automatici: le stesse regole su 'quali file non vanno toccati', lo stesso dry run, lo stesso backup e rollback. L'elenco 'saltati' stampato da `--dry-run` è esattamente la roba della stessa installazione (`config/`, `vendor/`, directory di upload…), non viene toccato un solo byte. Questa strada **non richiede di tenere a mente una lista di esclusioni**.

Aggiungi `--sha256=<valore>` per verificare anche la provenienza del pacchetto; senza, viene usato il valore calcolato in locale e si garantisce solo l'integrità.

### Alternativa: rsync (solo per controllo fine)

L'unica trappola con rsync manuale è che `--delete` tratta allo stesso modo 'nel pacchetto e sul sito ma con versione diversa' e 'sul sito ma non nel pacchetto'. **Non ricopiare a mano la lista delle esclusioni** — generala con un comando:

```bash
php bin/nomen deploy:exclude
```

L'output contiene una riga di argomenti rsync pronti all'uso. Le regole vengono da `src/PackageRules.php`, condivise con gli aggiornamenti automatici, quindi non possono divergere. Il nocciolo è uno solo: escludi `config/` per intero, lasciando passare solo `config/app.php` (è così che vengono consegnati numero di versione e nuove chiavi di configurazione).

Qualunque strada scegli, prima di caricare:

- [ ] Fai il backup del sito live: database + file, **backup in `/tmp`, non nella web root**
- [ ] Se il sito ha l'aggiornamento automatico attivo, verifica prima che in `data/updates/` non ci sia un aggiornamento in corso (`update.lock` / `maintenance.json`), oppure spegni temporaneamente l'interruttore generale, così distribuzione manuale e aggiornamento automatico non si scontrano
- [ ] Confronta gli md5 dei file live per confermare che nessun altro stia modificando (le modifiche parallele sono comuni)

## 3. Ordine di caricamento

1. **Prima gli asset, poi i template**. Carica tutti i CSS/JS e solo alla fine i template che referenziano il nuovo `?v=`. Al contrario si ottiene 'il template referenzia la nuova versione, gli asset sono ancora vecchi', e i visitatori ricevono i vecchi byte.
1. I file estratti dal pacchetto sono 666; dopo il caricamento, uniformali:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. Dopo il caricamento, verifica l'md5 file per file — non fidarti solo del codice di uscita di rsync.

## 4. Dopo la distribuzione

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

- [ ] `/api/version` mostra il nuovo numero di versione
- [ ] Home / accesso / documenti / pagina versione rispondono tutti 200
- [ ] Gli asset dei plugin rispondono 200 (`/plugin-assets/<slug>/...`)
- [ ] Nessun nuovo `[nomen]` / `[Plugins]` nel log degli errori
- [ ] Accedi una volta (entra davvero), non solo vedere la pagina aprirsi
- [ ] L'area admin si apre e i dati della dashboard sembrano giusti

## 5. CDN

- [ ] Il `?v=` degli asset statici è cambiato e `cf-cache-status` non è un vecchio `HIT`
- [ ] Le pagine HTML sono `DYNAMIC` (non in cache)
- [ ] Dopo aver sovrascritto un file con lo stesso nome (es. `nomen-x.y.z.zip`), lo sha256 pubblico combacia con l'origine; se non combacia, fai pulire quell'URL nel pannello CF dall'utente

## 6. Rollback

Pensaci prima di toccare qualsiasi cosa:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Le migrazioni potrebbero non essere ripristinabili** (aggiungere una colonna si sopporta, eliminarla no). Quindi le migrazioni distruttive vanno in una versione a parte — pubblica prima un giro 'solo aggiunte, nessuna eliminazione'.
- Dopo il rollback, esegui `php bin/nomen upgrade` per riallineare il record della versione, altrimenti `/api/version` riporterà un numero errato.

## 7. Note di rilascio

Il changelog per gli utenti è raggruppato per 'Aggiunto / Migliorato / Corretto', ogni voce una frase semplice che spiega **un cambiamento che l'utente può sentire** — niente titoli di commit, niente nomi di moduli interni.

Chiudi con i fatti dell'artefatto: nome file, dimensione, SHA-256, indirizzo di download.

## Incidenti comuni e prevenzione

| Incidente | Prevenzione |
| --- | --- |
| File privati del sito eliminati (`config/home-*.php`, dipendenze installate a mano in `vendor/`) | Prima guarda con `php bin/nomen deploy --dry-run`; non abbinare `rsync --delete` a una lista ricopiata a mano |
| Directory di upload eliminate da `--delete` | Se proprio devi usare rsync: genera gli argomenti con `php bin/nomen deploy:exclude` e controlla prima il 'would delete' in `--dry-run` |
| `config/installed.php` / `config/plugins.php` sovrascritti | Questi due sono in `PackageRules::PROTECTED_FILES`; l'installazione del pacchetto non li tocca mai |
| Dopo la distribuzione tutti gli stili spariti | Prima gli asset, poi i template; controlla che `/plugin-assets/` sia lasciato passare |
| Una migrazione fallisce a metà | Prima il backup; scrivi migrazioni rientranti |
| Sembra nuovo solo nel tuo browser | Controlla CDN e `?v=` |
| Dimenticato di eseguire le migrazioni | `bin/nomen deploy` le esegue automaticamente; per gli upload manuali aggiungile sempre, poi fai curl al numero di versione |
