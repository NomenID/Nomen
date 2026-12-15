<h1>GeoIP</h1>

Cerca paese e località in base all'IP, usato in due punti: precompilare il paese nella pagina di registrazione (richiede la funzione `country`) e mostrare la posizione di accesso nel registro attività.

**La dipendenza e il database non sono nel pacchetto di rilascio** — devi installarli tu. Senza di essi la funzione degrada silenziosamente; le pagine funzionano come al solito.

## Tre passaggi

```bash
composer require geoip2/geoip2:^3.4

curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

```

Il plugin è attivo in `enabled` per impostazione predefinita. Metti il mmdb in `data/`, **non in `public/`**.

## Comportamento di degradazione

| Situazione | Comportamento |
| --- | --- |
| Plugin non attivato | nessuna precompilazione; il registro mostra «posizione sconosciuta» |
| `geoip2` non installato | come sopra; `/special/geoip` mostra la libreria mancante |
| mmdb mancante / corrotto | come sopra; c'è `[GeoIP]` nel registro |
| Intranet / IP locale | «locale» o «posizione sconosciuta» |

**Registrazione e accesso non sono influenzati**; è solo una funzione di comodità in meno.

## Dettagli

Versioni delle dipendenze, aggiornamenti del mmdb, IP reali dietro un CDN, note sulla privacy: vedi [plugin ufficiale / GeoIP](plugins/geoip.nomen).
