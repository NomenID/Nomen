<h1>API do site</h1>

`/nomen-api` é uma interface somente leitura para programas externos buscarem dados; os parâmetros seguem a convenção do MediaWiki: `action=query` mais `meta` / `list` / `titles`. O núcleo traz os módulos de informações do site e versão; os módulos de páginas são registrados pelo próprio plugin Pages — outros plugins também podem anexar seus módulos em `boot` do mesmo jeito.

## Registro

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

Os quatro métodos de registro têm a mesma assinatura: `(name, callback, access, description, parameters)`. `parameters` associa um nome de parâmetro a uma descrição em inglês e aparece como está em `action=help`; escreva descrições e mensagens de erro em inglês — a saída da API não é traduzida. O acesso tem três valores:

| Valor | Quem pode ler |
| --- | --- |
| `public` | Qualquer pessoa anônima pode ler |
| `admin` | Sessão de administrador, ou `Authorization: Bearer` com token OAuth de administrador |
| Nome da capacidade, ex. `users.manage` | A conta ligada à sessão ou ao token possui essa capacidade (registre antes com `Permissions::register()`) |

**Nome de permissão errado gera 500 direto**, não será tratado como public. Isso é proposital: erros na verificação de permissões precisam ser ruidosos.

Os nomes de capacidade são registrados no `boot()` do plugin; a página «Permissões» no painel administrativo ganha uma coluna, e quem decide para qual grupo vai é o administrador do site:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## Os quatro tipos de módulo

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

O array retornado vira diretamente o corpo da resposta.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

O array retornado é incorporado ao `query`. A chave `continue` é elevada ao nível superior (como no MediaWiki), e o cliente a usa para paginar.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

O núcleo monta o `query.pages` na ordem de `titles`; o que não estiver no retorno é marcado como `missing`. **A ordem é garantida pelo núcleo**, você só precisa entregar o array.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Entra na mesma camada do `query`, adequado para «pequenas estatísticas em nível de site».

## Parâmetros

`$params` contém os parâmetros de texto brutos mesclados (`$_GET` + `$_POST`); analise e limite você mesmo `limit`, `offset` etc. **Não presuma que chaves não enviadas existam** — dê um valor padrão a todas. Só um callback `prop` recebe o array `titles` separado (por `|`).

Coloque um limite superior no `limit` você mesmo. Não deixe uma única requisição puxar a tabela inteira—a API é pública e será varrida.

## Erros

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Saída uniforme:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` chama `exit` diretamente, então não precisa mais `return`.

## Operações de escrita

O núcleo só cuida da permissão de **leitura**. Para oferecer uma interface de escrita, valide você mesmo:

- Sessão + CSRF: `Api::requireAdmin()` cuida da permissão; o CSRF você verifica com `Csrf::verify()`
- Token Bearer: desenhe o seu, não reutilize tokens alheios de `oauth_access_tokens`

Colocar uma interface de escrita em `/nomen-api` pede cautela: o interruptor geral dele foi desenhado para «dados somente leitura», e quando o administrador o desliga, sua interface de escrita desaparece junto. Para operações de escrita, geralmente é mais claro abrir uma rota comum separada.

## Interruptor geral

Em «Configurações» do painel administrativo há `api.nomen_api`, ligado por padrão. Desligado, todo o `/nomen-api` responde 404, inclusive os módulos que você registrou.

`action=help` lista cada módulo instalado com descrição, acesso e documentação dos parâmetros — **escreva a descrição (quarto argumento) e a documentação dos parâmetros (quinto argumento) em inglês**; descrições e mensagens de erro não passam por `t()`.

## Experimente

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Sem o modo de URLs amigáveis no ambiente local, o caminho é `/index.php?page=nomen-api&action=...` (veja [modo sem URLs amigáveis](../config.nomen)).

## Lista de verificação

- [ ] Todo módulo tem descrição, compreensível em `action=help`
- [ ] `limit` tem limite superior
- [ ] `titles` não quebra ao receber 200 de uma vez (consultas em lotes)
- [ ] Módulos públicos não expõem privacidade de usuários (e-mail, IP, id interno—não vaze)
