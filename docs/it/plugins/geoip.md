<h1>GeoIP: individuare la provenienza da un IP</h1>

La pagina di registrazione precompila il paese in base all'IP e il registro attività mostra la posizione di accesso. Usa il database GeoLite2 di MaxMind; **il database e la dipendenza PHP vanno installati da te** — non sono inclusi nel pacchetto di rilascio.

## Installazione

È incluso nel pacchetto ed è abilitato per impostazione predefinita, ma **senza la dipendenza gira a vuoto**:

- `class_exists(\GeoIp2\Database\Reader::class)` è false → mostra solo «database non installato», senza errori.
- Il file mmdb non esiste → come sopra.

Quindi «installato ma non succede nulla» è un comportamento normale, non un guasto.

## Installare la dipendenza

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **Non installare la 2.x**: con la 2.x, quando `names` è null, lancia un `TypeError` e va in fatal direttamente.
- Con un mirror locale va molto più veloce: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Siti senza composer**: scarica i tre pacchetti `geoip2/geoip2`, `maxmind-db/reader` e `maxmind/web-service-common` da GitHub e mettili a mano in `vendor/`, oppure non installare proprio questo plugin — non è indispensabile.

Poi scarica il database (serve un account MaxMind; GeoLite2 è gratuito):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Mettilo in `data/`** (è la posizione predefinita), non in `public/` — sono dati a pagamento, non dovrebbero essere scaricabili pubblicamente.

## Controllare lo stato

Gli amministratori visitano `/special/geoip`: elenca se la libreria PHP è presente, il percorso del mmdb, la dimensione del file, la versione del database e la data del copyright.

## Cosa cambia concretamente

| Comportamento | Descrizione |
| --- | --- |
| Precompilare il paese alla registrazione | Interessa solo i siti con la funzionalità opzionale `country` (`features.country`) |
| Mostrare la posizione nel registro attività | Aggiunge una colonna paese / città alle registrazioni di accesso |
| Non blocca l'accesso | Una ricerca fallita resta vuota; un database rotto non blocca fuori nessuno |

**Non modifica il campo paese dell'account** — gli utenti possono ancora cambiarlo a mano; la precompilazione è solo comodità.

## Insidie

- **Tieni il database aggiornato**. GeoLite2 si aggiorna ogni settimana; se lo trascuri, la localizzazione a livello di città deriva dopo sei mesi. Scrivi un cron che lo scarichi ogni mese.
- **Se l'IP passa da una CDN, tutti gli indirizzi sono della CDN**. Se davanti c'è Cloudflare, devi impostare `real_ip_header CF-Connecting-IP`, altrimenti tutti i visitatori appariranno nella posizione del datacenter di Cloudflare.
- **IPv6**: il mmdb lo supporta, ma la colonna `ip_address` della tabella dei log è `varchar(45)` — non cambiarla in 15.
- **Privacy**: la geolocalizzazione per IP è considerata dato personale in alcune giurisdizioni; menzionalo nella politica sulla privacy.

## Lista di controllo

- [ ] `composer require geoip2/geoip2:^3.4` eseguito
- [ ] `data/GeoLite2-City.mmdb` esiste e non è 0 byte
- [ ] `/special/geoip` mostra «Pronto»
- [ ] La CDN passa l'IP reale
- [ ] C'è un modo per aggiornare regolarmente il database
