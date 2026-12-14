# config/sudo.php

> Questa pagina è generata da `code-scripts/docgen.php`; dopo una modifica al codice rigenerala e basta — le modifiche manuali vengono sovrascritte.
>
> Fonte: `config/sudo.php`

Modalità sudo: validità della sessione in inattività, limitazione dei tentativi di verifica e quante volte viene mostrato l'avviso classico. Il terminale web ri-verifica tramite un link di verifica (TOTP o password); la CLI continua ad accettare la password.

4 elementi in totale.

## Elementi di configurazione

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `ttl` | — | 900 | Dopo quanto tempo di inattività la sessione sudo scade (secondi), predefinito 900 = 15 minuti. Ogni comando sudo spinge la finestra in avanti; l'interfaccia non mostra un conto alla rovescia. |
| `max_attempts` | — | 5 | Tentativi falliti di password / codice consentiti entro `window` secondi, predefinito 5. |
| `window` | — | 600 | Finestra di limitazione (secondi), predefinito 600. |
| `lecture` | — | until_success | Quante volte viene mostrato l'avviso classico di sudo: `until_success` lo mostra ogni volta prima della prima verifica riuscita (predefinito), `once` solo la prima volta che ogni account esegue sudo, `always` ogni volta, `off` mai. |
