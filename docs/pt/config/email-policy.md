# config/email-policy.php

> Esta página é gerada por `code-scripts/docgen.php`; após mudar o código, basta gerá-la de novo — edições manuais serão sobrescritas.
>
> Fonte: `config/email-policy.php`

Lista negra de domínios de e-mail. O cadastro e a troca de e-mail são bloqueados aqui; todas as solicitações bloqueadas recebem o mesmo texto, sem distinguir o motivo por domínio — distinguir equivaleria a dizer ao outro lado que falta apenas um domínio.

11 itens no total.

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

## Outros

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `blocked_domains` | — | array vazio | Add extra blocked domains here; the message stays the same. |
