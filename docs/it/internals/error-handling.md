<h1>Gestione degli errori</h1>

C'è un solo principio: **il passaggio che segnala l'errore non deve a sua volta esplodere**. Per questo la pagina di errore non legge il pacchetto di lingua, non legge la skin e non interroga il database — se una di queste tre cose si rompe, vedi comunque una frase leggibile invece di uno schermo bianco.

## La pagina di errore

`src/ErrorPage.php` gestisce tutte le uscite:

| Ingresso | Innesco |
| --- | --- |
| `Response::error($code, $message)` | Il controller segnala un errore di propria iniziativa |
| `set_exception_handler` | Eccezione non catturata |
| `register_shutdown_function` | Errore fatale vero (memoria esaurita, errore di parsing) |

Prima butta via tutto l'HTML a metà renderizzazione rimasto nel buffer e poi renderizza, quindi non vedrai mai «pagina renderizzata a metà + blocco di testo rosso sotto».

`Response::error()` supporta questi codici: `400` `403` `404` `405` `429` `500` `503`. Basta chiamarlo direttamente dai plugin:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Accesso non autorizzato: sempre 404, mai 403**: un 403 equivale a confermare «questo record esiste», e può essere usato per sondare.

## Il numero del 500

Da 500 in su viene generato un numero esadecimale di 8 cifre, scritto sia nel log degli errori sia sulla pagina:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Fatti riportare questo numero dall'utente; `grep 3f9a1c7e` individua quell'episodio. I 4xx non generano numeri (sono rifiuti normali, non guasti).

## APP\_DEBUG

Con `APP_DEBUG=1` in `.env`, la pagina 500 include il tipo di eccezione, il messaggio, la riga del file e lo stack trace; disattivato, mostra solo il numero.

**Mai attivarlo in produzione.** Espone i percorsi dei file e la struttura interna. Comodo per il debug locale; controlla una volta prima della consegna:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## I log

Tutto passa da `error_log()` nel log degli errori di PHP-FPM (su BaoTa: `/www/wwwlogs/<dominio>.error.log`). Con prefisso tra parentesi quadre per facilitare il grep:

| Prefisso | Provenienza |
| --- | --- |
| `[nomen]` | Errori del core |
| `[Plugins]` | Caricamento plugin, registrazione hook |
| `[SECURITY]` | Problemi di configurazione come pepper non impostato |
| `[Session]` / `[redis]` | Fallback del backend di sessione |

Per il debug nei plugin scrivi allo stesso modo:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Non scrivere dati utente nei log**: niente email, niente privacy oltre l'IP, niente token e niente hash di password. I log vengono visti dagli operatori, vengono salvati e vengono diffusi.

## Codici di errore comuni

| Codice | Quando usarlo |
| --- | --- |
| 400 | Parametri non validi (non è un CSRF mancante — quello segue la semantica 419/403 che decidi tu) |
| 403 | Sappiamo chiaramente chi richiede, ma non ha il permesso |
| 404 | La risorsa non esiste, o non vuoi far sapere se esiste |
| 405 | Metodo errato (un endpoint GET chiamato con POST) |
| 429 | Rate limit (l'intestazione di risposta porta `Retry-After`) |
| 500 | Problema di codice / configurazione |
| 503 | Manutenzione, dipendenza non disponibile |

## Schermo bianco / pagina troncata

| Sintomo | Cosa guardare per primo |
| --- | --- |
| Bianco puro, nessuna uscita | L'errore fatale di PHP è stato intercettato dallo shutdown, ma nel log dovrebbe esserci un `[nomen] [xxxx]` |
| Pagina a metà e poi si interrompe | Nel template un `require` carica un file inesistente, oppure `exit` è uscito in anticipo |
| 500 ma nessun `[nomen]` nel log | Può essere un errore a livello nginx / php-fpm (502, connessione rifiutata), non PHP |
| I caratteri cinesi diventano punti interrogativi | La connessione al database non è impostata su utf8mb4, oppure il file stesso non è UTF-8 |

`php -l` controlla solo la sintassi; gli errori a runtime (chiamare un metodo inesistente, tipi incompatibili) si trovano nei log. PHP 8 è severo sui tipi, quindi ripieghi come `$x ?? ''` devono esserci dove servono.

## Personalizzare la pagina di errore

Lo stile e i testi di `ErrorPage` sono integrati e **non passano dalla skin** (vengono mostrati anche se la skin è rotta). Per cambiarli puoi solo modificare `src/ErrorPage.php` — sconsigliato in un progetto rilasciato pubblicamente, perché gli aggiornamenti lo sovrascrivono. Se vuoi davvero un branding, modifica le stringhe statiche che ci sono; non collegare un database.

## Checklist

- [ ] `APP_DEBUG` disattivato in produzione
- [ ] Le nuove chiamate `Response::error()` usano un codice adatto (non tutto 500)
- [ ] L'accesso non autorizzato restituisce 404
- [ ] Il numero del 500 è ricercabile nel log
- [ ] Nessuna password, token o chiave privata nei log
