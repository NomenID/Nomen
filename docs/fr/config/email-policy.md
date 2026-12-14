# config/email-policy.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `config/email-policy.php`

Liste noire de domaines d'e-mail. L'inscription et le changement d'e-mail sont bloqués ici ; toutes les demandes bloquées reçoivent le même texte, sans distinguer la raison par domaine — distinguer reviendrait à dire à l'autre qu'il ne lui manque qu'un domaine.

11 éléments au total.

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

## Divers

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `blocked_domains` | — | tableau vide | Add extra blocked domains here; the message stays the same. |
