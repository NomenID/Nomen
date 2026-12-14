# config/nomencode.php

> Esta página é gerada por `code-scripts/docgen.php`; basta regenerá-la após alterar o código; edições manuais serão sobrescritas.
>
> Fonte: `config/nomencode.php`

Configurações do analisador NomenCode: usar PHP ou um daemon residente / o executável C instalado localmente, expandir ou não os modelos de arquivos, o interruptor da lista de permissões de HTML e o valor padrão usado quando `@redirect` não especifica um código de status.

9 itens no total.

## Itens de configuração

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `engine` | — | php | Analisador: `php` usa a implementação incluída no núcleo (padrão), `c` usa o daemon residente ou o executável NomenCode indicado por `binary`, e `auto` usa C se alguma das duas estiver disponível. |
| `socket` | — | '' | Caminho do socket Unix de `nomencode daemon --socket`, por exemplo `/run/nomencode/render.sock`. Se definido, o processo residente é usado primeiro; uma única renderização custa apenas uma viagem de ida e volta local; se a conexão falhar, volta automaticamente para `binary` e PHP. |
| `endpoint` | — | '' | `host:port` do daemon, para Windows ou outra máquina; `socket` tem prioridade. |
| `binary` | — | '' | Caminho absoluto do analisador C; é usado para iniciar um subprocesso quando não há daemon. Deixar vazio equivale a não usar C. Em hosts BaoTa, este diretório deve ser adicionado a `open_basedir`. |
| `templates` | — | true | Se deve expandir `{{Name\|arg}}` por meio do hook `nomencode.template`. O núcleo não lê arquivos por conta própria; os modelos são fornecidos pelo Pages. |
| `template_depth` | — | 16 | Profundidade máxima de aninhamento dos modelos; se excedida, o texto original é mantido e um log é gravado. |
| `html` | — | true | Se deve permitir HTML bruto e blocos `::html`. Quando desativado, ambas as formas são exibidas como código e todo o conteúdo é escapado. |
| `timeout` | — | 1 | Quantos segundos uma única renderização C (daemon ou subprocesso) pode esperar no máximo; se excedido, aquela renderização volta para PHP. |
| `redirect_status` | — | 301 | Código de status usado quando `@redirect` não especifica `code=` / `status=` / `permanent` / `temporary`; pode ser apenas 301 ou 302. Pages usa 301 por padrão; escreva 302 para corresponder à versão C de linha de comando. |
