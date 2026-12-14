<h1>Attività pianificate</h1>

Una riga di crontab sul server chiama il nucleo ogni minuto; ciò che effettivamente viene eseguito è deciso dall'intervallo che ogni attività dichiara per sé.

## Configurazione

Aggiungi una riga al crontab, sostituendo il percorso con la radice del sito:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

Pannello BT: Attività pianificate → Script Shell → una volta al minuto, comando `php /www/wwwroot/.../bin/nomen schedule run`. La versione di PHP scelta nel pannello deve corrispondere a quella del sito; quando il comando `php` non è nel PATH, scrivi il percorso completo (`/www/server/php/83/bin/php`).

Dopo la configurazione, attendi un minuto — nel pannello di amministrazione, «Impostazioni → Attività pianificate», si vede l'ora del battito; se non è partito, mostra quando è stato l'ultimo battito.

## Cosa succede senza configurazione

Il sito continua a funzionare normalmente. Senza cron le attività non partono in orario: la sitemap di Pages torna a essere calcolata su richiesta, e le attività registrate dai plugin richiedono che il proprietario del sito faccia clic su «Esegui ora» nel pannello di amministrazione. Le funzionalità non spariscono senza cron — diventano solo obsolete.

## Da dove arrivano le attività

- Nucleo: `core.tick`, una volta al minuto, non fa nulla di per sé — il suo `last_run_at` è il segnale di salute del cron.
- Nucleo: `update.check` viene chiamato ogni ora, ma se controlla davvero lo decide `config/autoupdate.php` (`interval` / `check_at`) in [Aggiornamento automatico](auto-update.nomen); con l'interruttore di amministrazione spento controlla soltanto, non installa.
- Plugin: registrano un hook `schedule.tasks`; vedi [Riferimento hook](../hooks/index.nomen).

Gli id delle attività contengono punti (`pages.sitemap`); per lo stesso id vale il primo registrato, e le attività del nucleo non possono essere scalzate dai plugin.

## Visualizzare lo stato / eseguire manualmente

```bash
php bin/nomen schedule list
```

Elenca l'intervallo di ogni attività, l'ultima / prossima ora di esecuzione, il numero di errori e la riga di crontab da aggiungere. Il pannello di amministrazione «Impostazioni → Attività pianificate» mostra gli stessi dati; «Esegui ora» mette solo l'attività in coda per il prossimo battito — non la esegue dentro la richiesta web.

## Comportamento

- Prima di eseguirsi, prende una riga di blocco in `scheduled_tasks`, tenuta per massimo 10 minuti; se due processi partono nello stesso minuto, solo uno viene eseguito.
- Un `schedule run` dura al massimo 45 secondi; le attività rimanenti aspettano il minuto successivo (`NOMEN_SCHEDULE_BUDGET` è modificabile).
- Un'attività fallita registra solo `last_error` e il numero di errori — non viene disattivata automaticamente e non fa comparire errori sul sito.
- Le attività saltate non vengono recuperate: dopo un giorno di fermo, un'attività viene eseguita una volta e poi si ricalcola secondo il proprio intervallo.
- `daily_at` è calcolato nel fuso orario di PHP (`date_default_timezone_get()`), non UTC.

## La tabella

`scheduled_tasks`, creata da `php bin/nomen upgrade`. Le colonne del tempo sono timestamp Unix. Per mettere in pausa temporaneamente un'attività, porta il suo `next_run_at` molto avanti nel futuro (diciamo un anno) — il battito riempie solo le righe mancanti, non modifica questo valore; eliminare l'intera riga fa sì che il prossimo battito la ricrei, trattata come «scaduta ora».

## Relazione con la coda delle email

I nuovi tentativi delle email di notifica passano ancora dal processo residente `scripts/mail-drain.php` (vedi la sezione «Email» di [documentazione di installazione](../install.nomen)), non da questo pianificatore.
