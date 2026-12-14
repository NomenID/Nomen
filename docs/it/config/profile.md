# config/profile.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali vengono sovrascritte.
>
> Sorgente: `config/profile.php`

Ambito di modifica dei campi del profilo: se gli utenti normali possono cambiare da soli genere / data di nascita. Gli amministratori non sono limitati; in una famiglia, i genitori gestiscono questi due campi per i figli.

2 elementi in totale.

## editable

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|---|
| `editable.gender` | — | true | Se gli utenti normali possono cambiare il proprio genere. Gli amministratori ne sono esenti; i genitori gestiscono i figli in una famiglia. |
| `editable.birth_date` | — | true | Se gli utenti normali possono cambiare la propria data di nascita. Gli amministratori ne sono esenti; i genitori gestiscono i figli in una famiglia. |
