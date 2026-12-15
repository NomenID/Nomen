<h1>Campos do manifesto</h1>

`plugin.json` é JSON estrito (sem comentários `//` — uma única linha errada e o plugin inteiro não carrega). No mínimo você precisa de `name`, `version` e pelo menos um de `autoload` / `boot`; adicione o resto conforme necessário.

O manifesto do esqueleto:

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Visão geral dos campos

| Campo | Tipo | Descrição |
| --- | --- | --- |
| `name` | String | Nome de exibição, listado em `/special/version` |
| `version` | String | A versão própria do plugin, sem relação com a versão do núcleo |
| `description` | String | **Escreva como frase-fonte em inglês**; ao renderizar passa por `t()`; as traduções ficam em `i18n/<idioma>.json` |
| `license` | String | Identificador SPDX, por exemplo `Apache-2.0`, `GPL-3.0-only` |
| `author` | Array | Nome(s) do autor, um ou mais |
| `homepage` | String | URL da página de apresentação do plugin, com link a partir de `/special/version` |
| `requires.Nomen` | String | Restrição de versão como `>=1.2.0`, `>=1.5`; se não for atendida, o plugin inteiro é ignorado |
| `requires.php` | Array | Extensões PHP necessárias; faltar uma já ignora, ex. `["curl", "fileinfo"]` |
| `autoload` | Objeto | PSR-4: prefixo de namespace → diretório, relativo à raiz do plugin |
| `boot` | Array | `[classe, método]`, chamado uma vez após todos os registros |
| `hooks` | Objeto | Nome do evento → callback, ver [Hooks](hooks.nomen) |
| `nomenCode` | Objeto | Registrar tags / funções / diretivas NomenCode no manifesto |
| `provides` | Objeto | Hooks que você mesmo disparará → descrição; devem começar pelo slug do plugin mais um ponto; ver [Seus próprios hooks](hooks.md#seus-proprios-hooks) |
| `specialPages` | Objeto | Páginas `/special/<slug>` |
| `adminPages` | Objeto | Páginas `/admin/<slug>` |
| `mounts` | Objeto | Declarações de pontos de montagem públicos; a página «Pontos de montagem de plugins» da administração mostra e edita os caminhos |
| `requires.plugins` | Objeto | Outros plugins dos quais você depende, determinando a ordem de carregamento; faltando, não carrega |
| `requires.message` | String | Explicar os pré-requisitos em NomenCode; sem isso, a administração lista o status automaticamente a partir das dependências |
| `permissions` | Objeto | Declarar habilidades (abilities) e concessões padrão |
| `settings` | Objeto | Declarar campos de configuração; o núcleo valida e armazena |
| `assets` | Objeto | Declarar estilos / scripts com dependências e condições de página |
| `schedule` | Objeto | Declarar tarefas agendadas |
| `lifecycle` | Objeto | Callbacks de habilitar / desabilitar / atualizar / desinstalar |

## Os dois tipos de requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

A comparação de versões usa o `version_compare` do PHP; formas como `>=`, `<` e `^` são todas reconhecidas. Em números de versão quick-build (`1.5.0+qb.20261112`) a parte após `+` é removida antes da comparação, então desenvolver contra uma versão qb não exige mudar restrições.

**Um requisito não atendido não gera uma página de erro** — apenas uma linha em `error_log`, e `php bin/nomen plugins list` mostra `não habilitado` ou `habilitado, mas falha ao carregar`. Se você se pergunta por que um plugin não reage, comece aqui.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

O prefixo deve terminar em `\\` (uma barra invertida escapada no JSON). A classe `Nomen\Plugin\Example\Hooks` corresponde a `src/Hooks.php`. O nome do arquivo e o nome da classe devem coincidir exatamente, incluindo maiúsculas/minúsculas — o Linux é sensível a maiúsculas, e testes em minúsculas no Windows enganam.

Um plugin pode registrar vários prefixos, ou escrever um que não precise de nenhum diretório `src/` (funções hook puras escritas dentro de `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Ordem de registro: `autoload` → `hooks` → `provides` (só registro) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Então `boot` pode usar diretamente tudo o que já foi registrado, mas o código dentro dos hooks não pode presumir que `boot` já rodou (ele roda por último).

`boot` é adequado para: registrar rotas (`Plugins::route()`), registrar páginas de administração (`Admin::page()`), registrar comandos (`Plugins::command()`) e registrar drivers de cache (`Cache::registerDriver()`).

Não é adequado para: consultas ao banco, envio de e-mail, escrita de logs. `boot` roda em cada requisição.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- O endereço é `/special/<slug>`; o slug é a chave aqui.
- `title` é escrito como frase-fonte em inglês e passa por `t()` ao renderizar.
- `access` pode ser `public`, `auth`, `admin` ou `can:bookmarks.manage` (para «qualquer uma», escreva `can:a|b`). `admin` exige estar logado e ser administrador; `can:` exige estar logado e possuir a capacidade; caso contrário, 302 para a página de login ou 403.
- `handler` retorna uma string HTML; o núcleo a coloca dentro do invólucro da página especial (`templates/special.php`).

Detalhes em [Páginas e rotas](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` como string é o texto do menu; como `false`, a página fica fora do menu (acessível apenas diretamente em `/admin/<slug>`).
- `ability` é a capacidade exigida para ver a página e chamar a API de dados; se omitida, exige apenas `admin.access`. Menus, API da página e controladores são bloqueados por ela.
- `group` é o nome do grupo da barra lateral; sem ele, a página fica plana ao lado das páginas do núcleo.
- Quanto menor o `order`, mais à frente aparece.

Detalhes em [Páginas de administração](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

Um ponto de montagem é uma **declaração de um ponto de entrada público**, não uma rota. Sua função: a página «Pontos de montagem de plugins» da administração lista qual endereço o plugin ocupa e o proprietário do site pode mudar o caminho; a mudança é gravada de volta em `config/plugins/<slug>.json` e o plugin o relê com `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

As rotas reais ainda são registradas em `boot` com `Plugins::route()`, tomando o caminho de `mountUrl()` — não o fixe no código.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- Na inicialização, a ordem é classificada segundo esta tabela; plugins dos quais você depende carregam primeiro.
- Uma dependência não instalada, não habilitada ou sem a versão atendida significa: **este plugin não carrega de jeito nenhum**; o motivo aparece em `error_log` e em `plugins list`.
- As restrições se escrevem como `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; string vazia significa qualquer versão.
- Integrações que «funcionam se estiver presente e rodam bem sem ele» não pertencem aqui; decida com `class_exists` / hooks.

## requires.message

Opcional, um pedaço de NomenCode explicando por que esses plugins são necessários. A página `/special/plugins` da administração o renderiza como texto descritivo; sem ele: com dependências, rótulos de status são listados (habilitado / não instalado / versão muito antiga / falha ao carregar), e sem dependências aparece «Sem requisitos de plugins».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` é escrito como frase-fonte em inglês e passa por `t()` antes de renderizar; para traduzir, copie a frase inteira (incluindo a sintaxe `{}`) para o `i18n/<idioma>.json` próprio do plugin. A sintaxe está em [NomenCode](../nomencode.nomen).

## nomenCode

Um plugin pode registrar sua própria sintaxe NomenCode sem tocar no núcleo. Depois de instalado, habilitado e com o autoload conectado, o núcleo o registra a partir desta tabela:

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

- `tags`: `{ref}...{/ref}`, callback `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, callback `($args, $context)`.
- `directives`: `@cite|...`, valores iguais às opções de `NomenCode::registerDirective()`; para uso nu, escreva `"bare": true`.
- Um callback que retorna uma string é escapado como texto simples; retornar `['html' => ...]` o emite tal qual.
- Você também pode chamar `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` diretamente em `boot`; mesmo efeito. A sintaxe está em [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- Nomes de habilidade usam letras minúsculas, dígitos e pontos; um prefixo de plugin (`bookmarks.`) é recomendado para não colidirem com o núcleo ou outros plugins.
- `label` / `description` são chaves de dicionário, passam por `t()` ao renderizar.
- `defaults` só preenche as lacunas onde ninguém decidiu: as regras escritas na administração e `config/permissions.php` as superam. Uma atualização do plugin que mude os valores padrão não reverterá silenciosamente as escolhas do proprietário.
- A avaliação continua reconhecendo apenas capacidades: no middleware da rota escreva `['can:bookmarks.manage']`, ou no código `Gate::can('bookmarks.manage')`. Para qualquer capacidade, use `Gate::canAny()` / `Gate::userCanAny()` ou o middleware `can:a|b`.
- A verificação de propriedade é registrada em `boot` via `Permissions::register('bookmarks.edit', [...], $checker)`, ou usando diretamente `Permissions::owns()`.
- O gancho de filtro `gate.groups` pode adicionar ou remover grupos do usuário conforme fontes externas; `permissions.changed` é disparado após alterações em regras, papéis, grupos personalizados e vínculo de membros, para limpar caches ou sincronizar sistemas externos. Ambos são usados apenas no código de plugins do servidor.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Chave | Descrição |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Usado quando nenhum valor foi armazenado; um valor inválido cai para o padrão do tipo e é registrado |
| `label` / `description` | Chaves de dicionário |
| `required` | Recusa salvar quando enviado vazio |
| `secret` | Não é reexibido nas exportações da administração; apenas uma máscara aparece |
| `min` / `max` | Faixa para campos numéricos |
| `max_length` | Comprimento de truncamento para strings |
| `pattern` | A regex que a string deve atender, ex. `/^[a-z0-9-]+$/` |
| `options` | Valores candidatos para `enum` |

Os valores vivem em `config/plugins/<slug>.settings.json`, não no diretório do plugin, então atualizar o plugin não os sobrescreve. Leitura e escrita:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

A linha de comando também pode alterá-los:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- Os caminhos são relativos ao diretório `assets/` do plugin; `styles` só aceita `.css` e `scripts` só `.js`.
- `deps` garante a ordem apontando para outro arquivo do mesmo tipo; um erro de digitação só é registrado, o recurso não se perde.
- `when` é um curinga de caminho, `*` casa com qualquer caractere; sem ele, carrega no site inteiro. `/admin*` casa com `/admin` e com `/admin/users`.
- Quanto menor o `priority`, mais cedo é emitido; a comparação só ocorre entre recursos sem relação de dependência.
- Você também pode continuar registrando dinamicamente em `boot` com `Plugins::style()` / `Plugins::script()`; ambos se fundem e deduplicam.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- Ids de tarefa sem ponto ganham automaticamente um prefixo `<slug>.`; `every` está em segundos, mínimo 30.
- `daily_at` usa o `HH:MM` do fuso horário do site; escolha ou isso ou `every`.
- As tarefas aparecem na lista de tarefas da página de configurações da administração e também são executadas por `php bin/nomen schedule run`.
- Para mais controle (registro dinâmico, tarefas condicionais), o hook `schedule.tasks` continua disponível.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Só rodam a partir de `php bin/nomen plugins enable/disable/upgrade/uninstall`; requisições normais não as tocam.
- Ordem: migrações → `install` (só na primeira vez) → `enable`. `enable` recebe um argumento dizendo se é a primeira instalação.
- `upgrade($from, $to)` só é chamado quando a versão do manifesto muda; o `$purge` de `uninstall($purge)` significa que o proprietário do site pediu para limpar a configuração do site.
- Uma exceção em um callback aborta a habilitação / desabilitação; a lista `enabled` não é gravada.
- Detalhes e reversão em [Ciclo de vida](lifecycle.nomen).

## Erros comuns

| Sintoma | Causa |
| --- | --- |
| A lista de plugins mostra `habilitado, mas falha ao carregar` e o log diz «não invocável» | Um nome de classe ou método em `hooks` está errado, ou o prefixo de `autoload` não corresponde ao `namespace` |
| Alterações não têm efeito | Os arquivos existem mas não foram adicionados a `enabled`; ou o opcache não foi atualizado |
| `plugin.json` declara `specialPages` e mesmo assim 404 | Se as maiúsculas da chave estão certas, veja se `handler` é invocável; slugs de páginas especiais casam em minúsculas |
| A descrição ainda está em inglês no site chinês | `i18n/zh-hans.json` não tem esta entrada; a chave de `description` é a própria frase-fonte em inglês |

Ao ler configuração / variáveis de ambiente, para chaves onde 0 é um valor legítimo (como um limite superior de um interruptor) **não use `?:` como fallback** — em PHP, `"0"` é falsy, então um 0 definido pelo usuário volta silenciosamente ao valor padrão sem que nenhum erro apareça. Use `??` para arrays e uma verificação explícita de vazio para variáveis de ambiente:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
