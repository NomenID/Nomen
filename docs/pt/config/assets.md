# config/assets.php

> Esta página é gerada por `code-scripts/docgen.php`; gere novamente depois de alterar o código — edições manuais são sobrescritas.
>
> Fonte: `config/assets.php`

Prefixos de URL para recursos enviados (avatares, ícones de aplicativos, ícones de login, anexos de recuperação de conta). Retorna caminhos relativos ao site /assets/... por padrão; com um domínio externo configurado, apenas os links gerados pelo Nomen mudam — os arquivos continuam em public/assets/ neste site, e o administrador deve sincronizá-los ou colocá-los atrás de um proxy naquele domínio. Os tipos em `buckets` guardam os novos envios num subdiretório hash de dois caracteres (atualmente avatars); os arquivos existentes ficam onde estão.

3 itens no total.

## Itens de configuração

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `base_url` | — | '' | URL base para todos os tipos de upload, mantendo o caminho /assets/<type>/. Exemplo: https://static.example.com -> https://static.example.com/assets/avatars/a.png Vazio = URLs relativas neste site. |
| `types` | — | array vazio | Prefixos de URL por tipo; substitui /assets/<type>/ para aquele tipo. Exemplo: 'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | Tipos de envio armazenados em subdiretórios hash de dois caracteres (atualmente avatars). Exemplo: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png Vazio = diretórios planos /assets/<type>/; os arquivos existentes não são movidos. |
