# Hook: home page

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice; le modifiche manuali verranno sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata di `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Argomenti | Quando |
|---|---|---|---|
| `homepage.links` | filter | links | il gruppo di link in fondo alla home page; se una voce aggiunta porta `by` (il nome visualizzato del plugin), l'editor «Home page» nell'amministrazione la contrassegna come «gestita da X» |
| `homepage.sections` | filter | sections, home | i blocchi di contenuto predefiniti della home page; i plugin restituiscono un array di frammenti HTML |

## Punti di attivazione

### homepage.links

- Tipo: filter
- Argomenti: links
- Quando: il gruppo di link in fondo alla home page; se una voce aggiunta porta `by` (il nome visualizzato del plugin), l'editor «Home page» nell'amministrazione la contrassegna come «gestita da X»
- Punti di attivazione:
  - `src/Homepage.php` (filter)

### homepage.sections

- Tipo: filter
- Argomenti: sections, home
- Quando: i blocchi di contenuto predefiniti della home page; i plugin restituiscono un array di frammenti HTML
- Punti di attivazione:
  - `templates/home.php` (filter)
