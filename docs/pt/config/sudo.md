# config/sudo.php

> Esta página é gerada por `code-scripts/docgen.php`; após mudar o código, basta gerá-la de novo — edições manuais serão sobrescritas.
>
> Fonte: `config/sudo.php`

Modo sudo: validade da sessão em inatividade, limite de tentativas de verificação e quantas vezes o aviso clássico é exibido. O terminal web re-verifica por um link de verificação (TOTP ou senha); a CLI continua aceitando a senha.

4 itens no total.

## Itens de configuração

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `ttl` | — | 900 | Após quanto tempo de inatividade a sessão sudo expira (segundos), padrão 900 = 15 minutos. Cada comando sudo empurra a janela para frente; a interface não mostra contagem regressiva. |
| `max_attempts` | — | 5 | Tentativas de senha / código com falha permitidas dentro de `window` segundos, padrão 5. |
| `window` | — | 600 | Janela de limite (segundos), padrão 600. |
| `lecture` | — | until_success | Quantas vezes o aviso clássico de sudo é exibido: `until_success` mostra a cada vez antes da primeira verificação bem-sucedida (padrão), `once` apenas na primeira vez que cada conta executa sudo, `always` toda vez, `off` nunca. |
