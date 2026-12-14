# config/email-policy.php

> Questa pagina è generata da `code-scripts/docgen.php`; dopo una modifica al codice rigenerala e basta — le modifiche manuali vengono sovrascritte.
>
> Fonte: `config/email-policy.php`

Blacklist dei domini email. La registrazione e il cambio email vengono bloccati qui; tutte le richieste bloccate ricevono lo stesso testo, senza distinguere il motivo per dominio — distinguerli equivarrebbe a dire all'altra parte che le manca un solo dominio.

11 elementi in totale.

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## Altro

| Chiave | Variabile d'ambiente | Valore predefinito | Descrizione |
|---|---|---|---|
| `blocked_domains` | — | array vuoto | Add extra blocked domains here; the message stays the same. |
