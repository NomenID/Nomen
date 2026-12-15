<h1>Páginas e rotas</h1>

Um plugin pode expor endereços ao mundo de três maneiras, cada uma com um propósito diferente:

| Forma | Endereço | Ideal para |
| --- | --- | --- |
| Página especial | `/special/<slug>` | páginas de status, páginas explicativas, páginas de verificação para administradores |
| Ponto de montagem + rotas | você define, o padrão é `/example` | a entrada principal do plugin; o administrador do site pode mudar o caminho |
| Somente rotas | caminho fixo | endpoints internos, saída de assets, URLs de callback |

## Página especial

Basta registrá-la no manifesto; não é preciso escrever rotas:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

Um slug pode conter barras: `"pages/allpages"` significa `/special/pages/allpages`. Um prefixo próprio do plugin não é obrigatório.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- O handler retorna uma **string HTML**; o núcleo a coloca dentro da casca `templates/special.php` (título e breadcrumbs ficam por conta da casca).
- `access` é `public`, `auth`, `admin` ou `can:bookmarks.manage` (para várias, escreva `can:a|b`). `auth` sem login faz 302 para a página de login com o endereço de retorno; `admin` também barra não administradores; `can:` exige estar logado e possuir a capacidade correspondente.
- `styles` é uma lista de URLs de folhas de estilo extras que aparecem no head da página; sirva os arquivos de folhas de estilo você mesmo, via rotas ou pontos de montagem.
- `title` é escrito como frase original em inglês, passando por `t()` na renderização.

A beleza da página especial é não haver nada para cuidar: o endereço é fixo, nada ocupa a navegação e a casca combina com a skin do site. **Use uma página especial sempre que puder, em vez de construir rotas próprias.**

## Pontos de montagem + rotas

Um ponto de montagem declara "qual endereço público este plugin ocupa"; o administrador do site o vê e edita na página 'Pontos de montagem' do painel:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` refere-se a uma chave em `config/plugins/<slug>.json`. Quando o administrador do site muda o caminho, ele é gravado nesse arquivo e o plugin o relê:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` retorna `null` quando o plugin não está instalado; para uso no seu próprio site, basta cair no valor padrão.

As rotas são registradas em `boot`, com o caminho vindo de `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Parâmetros de caminho

`{name}` corresponde a um segmento (sem `/`); `{path:.*}` corresponde a vários. Os argumentos são passados ao handler pelo **nome**:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

O nome deve corresponder exatamente ao que está dentro de `{}`. Escrever `$name` quando a rota diz `{slug}` gera um erro de argumento.

Duas formas:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### Middleware

O terceiro parâmetro é o array de middleware:

| Nome | Efeito |
| --- | --- |
| `auth` | Visitantes não logados recebem um 302 para `/login` com um link de retorno |
| `admin` | Além de `auth`, também exige um administrador; caso contrário, 403 |
| `can:<capacidade>` | Exige que o usuário atual possua a capacidade; caso contrário, 403; para várias, escreva `can:a\|b`, bastando qualquer uma |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

Handlers POST precisam verificar o CSRF eles mesmos (`Csrf::verify()`); a camada de rotas não faz isso.

## Os dois portões globais

Os dois portões — e-mail não verificado e "modo de recuperação" — rodam antes das rotas:

- Contas com e-mail não verificado recebem um 302 para `/activate`. Páginas de plugins não estão na lista de permissões, **então não planeje servir páginas a usuários não verificados**.
- Quando o modo de recuperação está ativo, páginas comuns são bloqueadas, mas os endpoints POST do seu plugin continuam acessíveis. Decida você mesmo onde o bloqueio é realmente necessário:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Ordem das rotas

As rotas de plugins são registradas **antes** das rotas do núcleo, então um caminho exato com o mesmo nome é sobrescrito pelo núcleo. Portanto:

- Um plugin não consegue sobrescrever um endereço (isso é proposital);
- Uma rota curinga muito ampla (como `/{path:.*}`) interceptaria todos os endereços do núcleo — não faça isso.

## Assets estáticos

Dois tipos:

1. O diretório `assets/` + `/plugin-assets/<slug>/<path>`; o núcleo já o registrou, você só declara os estilos:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Registre você mesmo uma rota para servir arquivos (quando forem necessárias verificações de permissão, ou quando os arquivos não estiverem sob `assets/`). O `/plugin-assets/` do núcleo só serve tipos da lista de permissões (css, js, imagens, fontes, json); os caminhos não podem sair de `assets/`.

Detalhes em [Modelos e assets](templates-and-assets.nomen).

## Um exemplo completo

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` usa o layout padrão do site; para enviar um layout junto com o plugin, escreva `'@<slug>/<布局名>'` — as skins ainda podem sobrescrevê-lo.
