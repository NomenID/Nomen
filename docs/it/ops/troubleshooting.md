<h1>Risoluzione dei problemi</h1>

Cerca in base al sintomo. Ogni voce indica «cosa controllare per primo» e «come confermarlo»: non riavviare subito.

## Sito non accessibile

Per prima cosa distingui tra **livello di rete** e **livello applicativo**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Risultato | Giudizio |
| --- | --- |
| TCP non funziona da nessuna parte | È un problema della macchina o della rete, non di Nomen |
| TCP funziona, HTTP non risponde | Il livello applicativo è bloccato: PHP-FPM saturo, database non raggiungibile |
| HTTP risponde ma con 5xx | Controlla il log degli errori, vedi «500» più sotto |

**TCP funziona ma l'autenticazione SSH si blocca**: la macchina potrebbe essere satura (la CPU non arriva, nemmeno sshd riesce a rispondere). Non ritentare subito: controlla ogni uno o due minuti e nel frattempo prepara l'accesso dal pannello / dalla console.

## 500

1. Sulla pagina compare un codice di 8 cifre (`[3f9a1c7e]`): cercalo con `grep`.
1. Nel log ci saranno il tipo di eccezione, il file e il numero di riga.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Cause comuni:

| Cosa vedi nel log | Causa |
| --- | --- |
| `SQLSTATE` | Database non raggiungibile / database inesistente / permessi |
| `Class "..." not found` | Il prefisso autoload del plugin non corrisponde al namespace |
| `Undefined variable` / chiamata di metodo su `null` | Mancano variabili del template (succede facilissimo quando una skin fa override) |
| `Allowed memory size exhausted` | Memoria insufficiente: controlla se qualche query ne sta caricando troppa |

Per attivare temporaneamente l'errore dettagliato: `APP_DEBUG=1` nel file `.env`, e **riportalo subito a 0 dopo la verifica**.

## 404

| Sintomo | Causa |
| --- | --- |
| Si apre solo la home, tutto il resto è 404 | Manca `try_files` in nginx |
| Gli indirizzi di directory (`/w/`) sono 404 | A `try_files` manca `$uri/` |
| Le pagine del plugin sono 404 | Plugin non abilitato, oppure rotte non registrate (`plugins list` per lo stato) |
| `/special/*` è 404 | Slug sbagliato, oppure plugin non caricato |
| La pagina ha contenuto ma lo stato è 404 | Le regole sui file sensibili del pannello la bloccano in base all'estensione: guarda le regole di blocco di nginx |
| Il sito è vivo ma il test dice 404 | Testato con `curl -I` (HEAD): le rotte registrano solo GET, quindi HEAD è sempre 404. Per la verifica usa `curl -s -o /dev/null -w '%{http_code}'`; `-I` va bene solo per gli header di cache delle risorse statiche |

## Stili / script del plugin scomparsi

Sintomo: la pagina si apre, ma CSS e JS del plugin non vengono caricati (icone fuori posto, interazioni rotte).

Causa: nel vhost c'è un blocco regex come `location ~ .*\.(js|css)?$` che va a cercare `/plugin-assets/xxx.css` sul disco prima che ci arrivi PHP, e non trovandolo risponde 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

`^~` (corrispondenza per prefisso) ha priorità sulle regex. Dopo averlo aggiunto, `nginx -t` e poi `reload`.

## 302 continui verso /activate

L'account non ha nessuna email verificata.

- Registrato da te: vai a prendere l'email di attivazione, oppure reinviala.
- Email cambiata ma non verificata: quella riga in `user_emails` ha `verified = 0`.
- Account di un minore: vale anche il consenso del genitore (`consent_at`): controlla `family_members`.

## 302 continui verso /recovery/secure

L'account è in «modalità di recupero» (la correzione di sicurezza non è stata completata).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

Si sblocca quando la procedura di recupero è completata (`status = completed`). Se resta bloccato, controlla se il token è stato consumato senza portare a termine la procedura.

## Impossibile accedere

| Sintomo | Causa |
| --- | --- |
| La password è giusta ma dice errore | Il pepper è cambiato (database e `installed.php` non sono in coppia) |
| La password è giusta ma rimbalza sulla pagina di login | Cookie cancellati, `session_name` cambiato, cross-domain |
| Il codice a due fattori è giusto ma rimbalza di nuovo | `two_factor_pending_ttl` troppo breve, oppure lo storage di sessione non è scrivibile |
| L'amministratore non entra nel pannello | `users.role` non è `admin`; `php bin/nomen user:promote <nome-utente>` |
| Tutti e cinque i metodi sono disattivati | `php bin/nomen auth:reset` |

## Non arrivano le email

1. Controlla se `smtp.host` è vuoto (vuoto = non invia email, e **la pagina mostra comunque «invio riuscito»**).
1. Cerca `SMTP` nel log degli errori.
1. Prova separatamente da riga di comando: `swaks ...` (vedi [SMTP](../integrate/smtp.nomen)).
1. Controlla la cartella spam del destinatario: verifica SPF / DKIM / DMARC.

## Hai modificato i contenuti ma la pagina è ancora vecchia

Controlla in quest'ordine:

1. **Livello PHP**: opcache attivo con verifica dei timestamp disattivata → fai reload di PHP-FPM.
1. **Cache**: `data/cache/` oppure Redis (pagina delle versioni 60 secondi, controllo aggiornamenti 30 minuti).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>` per vedere `cf-cache-status`. `HIT` significa cache: aggiungi un `?v=1` inutile per aggirarla e verificare.
1. **Browser**: ricarica forzata (Ctrl+F5).

Se modifici le risorse statiche (CSS/JS) devi cambiare `?v=`, altrimenti né il browser né la CDN verranno a prendere i nuovi file.

## Upload non riuscito

| Sintomo | Causa |
| --- | --- |
| Dice «riuscito» ma il file non è cambiato | `public/assets/...` non è scrivibile (il proprietario non è `www`) |
| 413 | `client_max_body_size` di nginx troppo piccolo |
| Fallisce solo l'avatar | Mancano GD / fileinfo; l'upload degrada automaticamente a «inserisci un link» |
| Fallisce l'upload dei documenti di supporto | Limite: 1MB per immagine, massimo 5 |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Improvvisamente molto lento

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Metrica | Normale | Critico |
| --- | --- | --- |
| `full avg300` di `pressure/memory` | \< 5 | \> 10 |
| `full avg300` di `pressure/io` | \< 10 | \> 20 |
| `si` / `so` dello swap | 0 | Diverso da 0 in continuazione |

**Non giudicare la memoria dalla colonna used di `free` né dal totale RSS**: le pagine condivise vengono conteggiate più volte. Per l'occupazione reale somma i `Pss` di `/proc/*/smaps_rollup`.

## Disco pieno

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Prima classifica, poi elimina: spazzatura usa-e-getta (log vecchi, backup vecchi), cache che cresce (log, file temporanei), dati veri. **Non fare la verifica completa su file da GB**: sui dischi lenti è molto lenta.

La rotazione dei log non configurata è la causa più comune del «disco che si riempie piano piano».

## Ordine di base del troubleshooting

1. **Solo lettura**: log, codici di stato, `df`/`free`/`uptime`.
1. **Conferma**: riesci a riprodurlo? capita a tutti?
1. **Modifica minima**: prova prima il reload, poi considera il riavvio.
1. **Piano di rollback**: prima di agire, pensa a come tornare indietro.

«Secondo me sta per cadere» non è un motivo per agire da soli — per fermare un servizio, cambiare configurazione o spostare dati, spiega prima cosa cambi, perché e come si torna indietro.
