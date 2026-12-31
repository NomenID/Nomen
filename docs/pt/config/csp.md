# config/csp.php

> Esta página é gerada por `code-scripts/docgen.php`; gere-a novamente após alterar o código — edições manuais são sobrescritas.
>
> Fonte: `config/csp.php`

Política de segurança de conteúdo: por padrão apenas relata (Content-Security-Policy-Report-Only); mude para enforce depois que o administrador do site revisar os logs de `/csp-report`. enforce bloqueia scripts inline e atributos `onclick` sem nonce em skins / plugins.

4 itens no total.

## Itens de configuração

| Chave | Variável de ambiente | Padrão | Descrição |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | URL do relatório de violação. Vazio = sem report-uri. |
| `script_src` | — | array vazio | Fontes extras acrescentadas a `script-src`, por exemplo `['https://verify.example.com']`. Vazio = só este site e scripts inline com o nonce da requisição. |
| `connect_src` | — | array vazio | Fontes extras acrescentadas a `connect-src`, por exemplo `['https://api.example.com']`. Vazio = só requisições da mesma origem. |
