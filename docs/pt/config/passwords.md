# config/passwords.php

> Esta página é gerada por `code-scripts/docgen.php`; após mudar o código, basta gerá-la de novo — edições manuais serão sobrescritas.
>
> Fonte: `config/passwords.php`

Hash de senhas. Por padrão, Argon2id é escolhido automaticamente conforme a capacidade do host; quando o PHP não tem Argon2 ou `memory_limit` não comporta, bcrypt é usado automaticamente. A mudança afeta apenas os hashes novos escritos depois; os hashes existentes são reescritos automaticamente no próximo login do usuário conforme `upgrade`.

3 itens no total.

## Itens de configuração

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | array vazio | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
