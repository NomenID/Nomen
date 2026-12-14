# config/email-policy.php

> Diese Seite wird von `code-scripts/docgen.php` erzeugt; nach einer Code-Änderung einfach neu erzeugen — manuelle Änderungen werden überschrieben.
>
> Quelle: `config/email-policy.php`

Blacklist für E-Mail-Domains. Registrierung und E-Mail-Änderungen werden hier blockiert; blockierte Anfragen erhalten immer denselben Text, ohne nach Domain unterschiedliche Gründe — sie getrennt zu nennen, hieße dem Gegenüber zu verraten, dass ihm nur noch eine Domain fehlt.

Insgesamt 11 Einträge.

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

## Sonstiges

| Schlüssel | Umgebungsvariable | Standardwert | Beschreibung |
|---|---|---|---|
| `blocked_domains` | — | leeres Array | Add extra blocked domains here; the message stays the same. |
