# config/email-policy.php

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw na een wijziging in de code — handmatige aanpassingen worden overschreven.
>
> Bron: `config/email-policy.php`

Zwarte lijst voor e-maildomeinen. Registratie en e-mailwijzigingen worden hier geblokkeerd; alle geblokkeerde verzoeken krijgen dezelfde tekst, zonder per domein verschillende redenen — ze apart noemen zou de tegenpartij vertellen dat er nog maar één domein ontbreekt.

Totaal 11 items.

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

## Overig

| Sleutel | Omgevingsvariabele | Standaardwaarde | Beschrijving |
|---|---|---|---|
| `blocked_domains` | — | lege array | Add extra blocked domains here; the message stays the same. |
