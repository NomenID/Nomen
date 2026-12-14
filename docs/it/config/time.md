# config/time.php

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali verranno sovrascritte.
>
> Fonte: `config/time.php`

Ora e fuso orario: il fuso del sito (nome IANA o offset fisso), se gli utenti possono scegliere il proprio fuso orario, il fuso di origine usato per convertire i vecchi dati in UTC e un callback `resolver` per regole speciali. Il database memorizza sempre UTC.

4 elementi in totale.

## Elementi di configurazione

| Chiave | Variabile d'ambiente | Default | Descrizione |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Durante un aggiornamento, i vecchi dati vengono convertiti in UTC una sola volta usando questo fuso. Impostalo prima di aggiornare un sito esistente sul fuso effettivamente usato dai vecchi dati; le nuove installazioni non richiedono attenzione. Vuoto = usa prima `timezone`; se è ancora l'UTC predefinito, si usa come ripiego il fuso predefinito prima dell'avvio di PHP. Quando il fuso del server MySQL e PHP differiscono, va scritto esplicitamente. Prima della conversione il database viene sottoposto automaticamente a backup e in `app_meta` viene registrato un segnaposto; viene eseguita una sola volta. |
| `resolver` | — | null | Regole di fuso orario personalizzate: prende l'istante UTC corrente e restituisce un `DateTimeZone` o un nome di fuso / stringa di offset. Adatto a logica basata su date storiche o DST insolite; quando restituisce null / un valore non valido, ricade su `timezone`. |

