<h1>NomenCode 3.7</h1>

A implementação em PHP do NomenCode é distribuída com o núcleo (core) e não pode ser instalada separadamente; o analisador C é um daemon ou executável opcional. O núcleo só entende as formas nativas `{}` / `::`; a compatibilidade com Markdown é tratada pelo plugin Pages, e o HTML pode ser escrito diretamente depois de passar pelo filtro de lista branca. A 2.0 adicionou a expansão de modelos e as tabelas nativas; a 3.0 adicionou HTML seguro. A análise é feita por PHP por padrão, e os administradores do site também podem instalar o daemon ou executável do NomenCode para mudar para o analisador C mais rápido. 3.7: links não resolvidos mantêm o destino como href com o marcador `?nc-redlink=1`, `@redirect` tem 301 como padrão e tags e funções desconhecidas emitem um aviso; as camadas da linguagem estão em <a href="https://nomenid.org/w/nomencode/profiles" rel="noopener nofollow">Profiles</a> e as diferenças completas em <a href="https://nomenid.org/w/nomencode/language" rel="noopener nofollow">Language versions</a>.

## Em linha

| Sintaxe | Resultado |
| --- | --- |
| `{b}negrito{/b}` | **negrito** |
| `{i}itálico{/i}` | *itálico* |
| `{u}sublinhado{/u}` | <u>sublinhado</u> |
| `{s}tachado{/s}` | ~~tachado~~ |
| `{sub}2{/sub}` / `{sup}2{/sup}` | subscrito / sobrescrito |
| `{mark}destacado{/mark}` | <mark>destacado</mark> |
| `{small}texto pequeno{/small}` | <small>texto pequeno</small> |
| `{link:/w/start\|Início}` | [Início](/w/start) |
| `{url:https://example.com\|Site}` | [Site](https://example.com) |
| `{img:https://example.com/a.png\|Ilustração}` | ![Ilustração](https://example.com/a.png) |
| `{br}` | Quebra de linha |

- As tags podem ser aninhadas: `{b}negrito com {i}itálico{/i}{/b}`. - As `{...}` não registradas são exibidas como estão; não geram erro e não são executadas. - Para exibir um `{b}` literal, coloque uma barra invertida antes das chaves para escapá-las; o conteúdo dentro dos blocos `::code` não é analisado. - Os destinos de links suportam `plugin:slug`, `/caminho`, `#âncora` e `?consulta`; outros destinos são resolvidos pelo hook `nomencode.link`, e os não resolvidos são exibidos como links vermelhos.

## Blocos

As construções nativas em nível de bloco começam todas com `::`:

```text
:: 二级标题
::: 三级标题

::* 无序项
::** 嵌套项
::# 有序项

::> 引用

::---
```

- O nível de aninhamento da lista depende do número de `*` / `#`. - Um bloco de código é escrito em três partes: `::code php`, o conteúdo e `::end`; as tags NomenCode dentro do conteúdo não são analisadas.

## Tabelas

Uma tabela é envolvida por `::table` e `::end`, com linhas separadas por `|`. A primeira linha é o cabeçalho; a segunda linha pode ser uma linha de alinhamento: `:---` alinha à esquerda, `---:` alinha à direita, `:---:` centraliza. As linhas de alinhamento não são exibidas na página.

| Chave | Descrição |
| :--- | ---: |
| `engine` | Implementação do analisador |
| `html` | Se o HTML é permitido (`::html` e tags nuas) |

- Um `{link:...|...}` dentro de uma célula, ou um `|` dentro de uma tag de código, não divide a coluna. - Para uma barra vertical literal, escape-a com uma barra invertida na frente; o analisador de tabela a restaura como barra vertical. - As linhas de tabela devem ser escritas dentro de um bloco `::table`; uma linha que começa com `|` fora desse bloco continua sendo um parágrafo comum.

## HTML seguro

O HTML pode ser escrito diretamente no conteúdo; antes da saída ele passa pela lista branca. Uma tag em nível de bloco em sua própria linha conta como um bloco HTML:

```text
<div class="infobox" style="border:1px solid #ccc;padding:8px">
<b>Infobox</b>
</div>
```

As tags em linha são incorporadas ao texto como de costume; o mesmo vale para o conteúdo dos modelos:

```text
温度 <b>26°C</b>，适合出门。
```

Você também pode envolver uma estrutura explicitamente com `::html` e `::end`, o que é adequado quando há linhas em branco dentro ou quando você quer ser explícito:

<pre><code>&lt;div class=&quot;infobox&quot; style=&quot;border:1px solid #ccc;padding:8px&quot;&gt;
&lt;h3&gt;Infobox&lt;/h3&gt;
&lt;p&gt;常用结构标签和属性保留。&lt;/p&gt;
&lt;/div&gt;</code></pre>

- As tags preservadas incluem parágrafos, cabeçalhos, listas, tabelas, `div`, `span`, `a`, `img`, `figure`, `details`, `summary`, `blockquote`, `code`, `pre`, `kbd` e `time`. - `script`, `style`, `iframe`, `object`, controles de formulário, SVG e MathML são descartados; atributos de evento (como `onclick`) e endereços `javascript:` / `data:` também não são preservados. - Os estilos em linha só permitem propriedades como cor, borda, espaçamento, largura/altura e alinhamento; valores com `url()` ou `expression` são descartados. - Um bloco HTML nu vai até uma linha em branco; `pre` até `</pre>` e comentários até `-->`. Seu conteúdo é entregue à lista branca como está e não é mais analisado como Markdown ou NomenCode. - Um site pode desativar o HTML definindo `html` como `false` em `config/nomencode.php`; quando desativado, `::html` e tags nuas são exibidos como código. - A lista completa de tags, atributos, valores e exemplos está em [a documentação de HTML do NomenCode](https://nomenid.org/w/nomencode/html). - O analisador C de linha de comando aplica o mesmo filtro de lista branca; adicione `--allow-html` ao processar arquivos locais que você mesmo escreveu para gerar o conteúdo de `::html` como está. Quando o Nomen usa o motor C, conteúdos com HTML ainda são filtrados pelo PHP, mantendo a saída consistente com as páginas Pages.

## Diretivas

As linhas de controle ainda são parte nativa do NomenCode:

```text
@redirect|target=/w/start
```

`@redirect` é uma diretiva integrada do núcleo. Escrita em sua própria linha, ela decide como este endereço é servido sem deixar rastro no conteúdo. O destino pode ser escrito como `target=` ou como primeiro argumento posicional; o código de status aceita estas formas:

```text
@redirect|target=/w/old|code=301
@redirect|target=/w/old|status=302
@redirect|target=/w/old|permanent
@redirect|target=/w/old|temporary
@redirect|/w/old|301
```

Quando nenhum código de status é escrito, `redirect_status` de `config/nomencode.php` é usado, com padrão 301. As páginas Pages usam `NomenCode::redirect()` para obter o destino e o status normalizados; um destino inválido é tratado como se não estivesse escrito, e `way=temporary` de páginas anteriores ainda é reconhecido.

Diretivas que podem ser confundidas com texto devem trazer `@`. Diretivas sem ambiguidade podem ser registradas com a escrita nua ativada:

```php
NomenCode::registerDirective('notice', ['bare' => true]);
```

A escrita nua só se aplica a nomes registrados explicitamente; diretivas como `redirect` mantêm o `@`.

## Modelos

Os modelos são chamados com chaves duplas; os argumentos são separados por `|` e podem ser escritos como `键=值` ou argumentos posicionais:

```text
{{Notice|type=warning|正文}}
```

No conteúdo do modelo, `{{{name}}}` lê o argumento da chamada, e `{{{name|默认值}}}` usa o valor padrão quando nenhum é passado:

```text
:: {{{title}}}

{{{body|还没有正文。}}}
```

- O conteúdo do modelo é fornecido pelo hook `nomencode.template`; o próprio núcleo não lê arquivos nem executa nada. - O plugin Pages trata páginas publicadas sob `templates/` como modelos: `{{Notice}}` lê a página `templates/notice`. - Os modelos podem chamar outros modelos; a profundidade é 1–32 (padrão 16), a entrada e a saída são limitadas a 1 MiB, são permitidas no máximo 512 expansões e o orçamento total de expansão é 4 MiB; além disso, o texto original é mantido e uma entrada de log é escrita. - Os argumentos do modelo são avaliados durante a expansão; diretivas como `@redirect` escritas em um modelo também são primeiro geradas e depois analisadas. - `{{{name}}}` só tem significado dentro do conteúdo de um modelo; no conteúdo comum, permanece literal.

## Usar uma página inteira no Pages

As páginas podem ser escritas em Markdown ou NomenCode, e o Pages detecta o formato pelo conteúdo. `@nomencode` sozinho em uma linha é uma declaração e renderiza a página inteira com NomenCode; os cabeçalhos recebem âncoras automaticamente e o índice à direita acompanha. Sem declaração, decide o primeiro recurso de Markdown ou NomenCode no conteúdo. Os modelos ainda são tirados de `templates/`.

## Analisador

A análise usa PHP por padrão e funciona logo após a instalação. **Recomenda-se instalar também um analisador C**: com a mesma sintaxe, a análise e a renderização são muito mais rápidas, principalmente em sites de documentação onde páginas inteiras são NomenCode; quando C não está disponível ou dá erro, o núcleo volta ao PHP para essa chamada, sem afetar a saída da página.

A forma mais rápida é manter `nomencode daemon` residente: com o processo vivo e a configuração já lida, uma renderização é apenas uma ida e volta local. Entregue-o a um gerenciador de serviços como o systemd e faça o Nomen se conectar a um socket Unix:

```php
return [
    'engine' => 'c',
    'socket' => '/run/nomencode/render.sock',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

Sem daemon, você também pode iniciar um subprocesso `nomencode` a cada vez:

```php
return [
    'engine' => 'c',
    'binary' => '/usr/local/bin/nomencode',
    'templates' => true,
    'html' => true,
    'timeout' => 1.5,
];
```

No Windows, ou quando o daemon roda em outra máquina, use `endpoint` com `host:port`; `socket` tem prioridade. Quando `engine` é `auto`, ter qualquer um de `socket` / `endpoint` / `binary` ativa C.

- A página de versões mostra a implementação atual: a edição PHP informa a versão do idioma, ex. `3.7 (PHP Edition)`; a edição C lê a versão diretamente do daemon ou binário, ex. `3.7 (C Edition)`, acompanhando mudanças, e o resultado é armazenado em cache por um dia. - Se o daemon não puder ser conectado, ou retornar status 1 (um erro de análise no conteúdo), essa chamada muda para `binary`; se isso também falhar, volta para PHP. - Em hosts como painéis BaoTa que restringem `open_basedir` ao diretório do site, adicione o diretório que contém o socket ou o diretório do binário à lista permitida; caso contrário, o núcleo não vê os arquivos e trata tudo como PHP. - O processo C é usado apenas para análise e renderização; modelos, resolução de links e cache continuam sendo responsabilidade do PHP. - Quando um plugin registra tags ou funções, o Nomen usa automaticamente PHP, porque o processo C não pode executar callbacks PHP. - HTML nu e blocos `::html` são sempre tratados pelo PHP, garantindo a aplicação do filtro de lista branca. - Tanto o daemon quanto os subprocessos rodam com `--safe`: nenhuma configuração do site é lida, nenhum modelo de arquivo é expandido e nenhum Module é executado. - O núcleo não fornece Modules. Sites que precisam de Modules usam eles mesmos a linha de comando do NomenCode e escrevem `"modules_enabled": true` em sua configuração, ou adicionam `--allow-modules` em tempo de execução; os Modules não iniciam quando nenhum dos dois está presente.

## Extensões de plugin

### Declaração no manifest

Um plugin pode se registrar diretamente em `plugin.json` sem alterar o núcleo:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

Uma vez que o plugin é ativado e seu autoloader é conectado, o núcleo os registra. Callbacks de tags são `($inner, $context)` e callbacks de funções são `($args, $context)`; uma função sem argumentos pode ser escrita como `{references}` ou `{references:}`. As descrições dos campos estão em [os campos do manifest](/w/local-docs/plugin-dev/manifest#nomencode).

### Um exemplo de Cite

```php
final class Refs
{
    /** @var array<string, array<int, string>> */
    private static array $items = [];

    public static function tag(string $inner, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        self::$items[$page][] = $inner;

        return ['html' => '<sup class="cite">' . count(self::$items[$page]) . '</sup>'];
    }

    public static function list(array $args, array $context): array
    {
        $page = (string)($context['page'] ?? 'default');
        $html = '<ol class="cite-list">';
        foreach (self::$items[$page] ?? [] as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
        }

        return ['html' => $html . '</ol>'];
    }
}
```

Escreva `{ref}来源一{/ref}` no conteúdo e `{references}` no final. Tags com estado devem retornar `0` de `nomencode.render.cache.ttl`, ou colocar a página / a requisição em `context` e na chave de cache; caso contrário, a segunda renderização acerta diretamente o cache e a lista de referências nunca é atualizada.

### Registro de tags

```php
NomenCode::registerTag('badge', static function (string $inner, array $context): array {
    return ['html' => '<span class="badge">' . htmlspecialchars($inner, ENT_QUOTES, 'UTF-8') . '</span>'];
});
```

Uso: `{badge}新{/badge}`.

- Retornar uma string: é gerada após o escape como texto simples. - Retornar `['html' => '...']`: é gerada como está; o plugin é responsável pelo escape. - Nomes de tags só podem conter letras minúsculas, dígitos e hífens.

### Registro de funções

```php
NomenCode::registerFunction('upper', static function (array $args, array $context): string {
    return strtoupper($args[0] ?? '');
});
```

Uso: `{upper:abc}`. Os argumentos são divididos por `|` e o espaço em branco ao redor é removido.

### Hooks

| Hook | Finalidade |
| --- | --- |
| `nomencode.link` | Resolve um destino de link interno em uma URL; retornar `null` significa que não foi resolvido |
| `nomencode.template` | Fornece o conteúdo do modelo; os argumentos são o nome do modelo e o contexto, retornar `null` significa que o modelo não existe |
| `nomencode.template.signature` | Versão do conteúdo do modelo; quando muda, caches antigos de análise / renderização são invalidados |
| `nomencode.tags` | Adiciona à tabela de tags, retornando `name => callable` |
| `nomencode.functions` | Adiciona à tabela de funções, retornando `name => callable` |
| `nomencode.render` | Modifica o resultado antes de todo o HTML ser gerado |
| `nomencode.render.cache.ttl` / `.key` | Cache de renderização; retornar `0` o desativa, e a chave deve incluir o contexto que afeta a saída |
| `nomencode.link.cache.ttl` / `.key` | Cache de resolução de links, mesmas regras acima |
| `nomencode.parse` | Reescreve o resultado da análise da diretiva depois que ele é produzido |
| `nomencode.directives` | Adiciona à tabela de diretivas `@` |

## Segurança

- A saída de tags, funções e links nativos é escapada por padrão; apenas quando um plugin retorna explicitamente `['html' => ...]` ela é gerada como está. - Links externos só permitem `http` / `https` / `mailto` e endereços relativos ao site; `javascript:` e `data:` nunca se tornam links. - `{...}` não registrados e tags HTML são tratados como texto; o HTML só entra através de `::html` e passa pela lista branca.

## Cache

- Os resultados da análise de diretivas e da expansão de modelos são armazenados em cache por hash do conteúdo, uma hora por padrão; a versão do modelo entra na chave de cache. - Os resultados da renderização e a resolução de links são armazenados em cache separadamente, uma hora por padrão; o contexto entra na chave de cache. - Se suas tags retornam conteúdo diferente por usuário / requisição, retorne `0` de `nomencode.render.cache.ttl`, ou adicione seu próprio contexto a `nomencode.render.cache.key`.
