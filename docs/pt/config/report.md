# config/report.php

> Esta página é gerada por `code-scripts/docgen.php`; regenere-a após alterar o código — alterações manuais são sobrescritas.
>
> Fonte: `config/report.php`

Relatório de saída. Uma vez após a conclusão da instalação e uma vez após cada atualização, o nome de host do site, a versão do Nomen e o tipo de evento (`install` / `upgrade`) são relatados; endereços localhost, privados e reservados não são enviados. `enabled` está ativo quando omitido e desativado quando `false`; um `endpoint` vazio também o desativa.

1 item no total.

## Itens de configuração

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | O endereço que recebe os relatórios. Vazio ou endereço inválido = não enviado; o padrão é `/official-api/install` do site oficial. |
