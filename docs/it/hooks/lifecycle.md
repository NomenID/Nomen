# Hook: richieste e instradamento

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice: le modifiche manuali verranno sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata di `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Argomenti | Quando |
|---|---|---|---|
| `request.before` | run | method, path | prima della corrispondenza della rotta (il percorso di base è già stato rimosso, anche i modelli `?page=` sono stati normalizzati); restituire `false` significa che il plugin ha già emesso una risposta e la corrispondenza si ferma. Adatto a pagine di manutenzione, blocco IP, reindirizzamenti dell'intero sito |
| `route.not_found` | run | method, path | prima del 404 unificato quando nessuna rotta corrisponde; restituire `false` significa che il plugin lo ha gestito (permalink personalizzati, reindirizzamenti di vecchi indirizzi e simili) |

## Punti di chiamata

### request.before

- Tipo: run
- Argomenti: method, path
- Quando: prima della corrispondenza della rotta (il percorso di base è già stato rimosso, anche i modelli `?page=` sono stati normalizzati); restituire `false` significa che il plugin ha già emesso una risposta e la corrispondenza si ferma. Adatto a pagine di manutenzione, blocco IP, reindirizzamenti dell'intero sito
- Punti di chiamata:
  - `src/Router.php` (run)

### route.not_found

- Tipo: run
- Argomenti: method, path
- Quando: prima del 404 unificato quando nessuna rotta corrisponde; restituire `false` significa che il plugin lo ha gestito (permalink personalizzati, reindirizzamenti di vecchi indirizzi e simili)
- Punti di chiamata:
  - `src/Router.php` (run)
