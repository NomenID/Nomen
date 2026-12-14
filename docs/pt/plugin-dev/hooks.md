<h1>Ganchos</h1>

Ganchos são pontos de extensão que o núcleo abre propositalmente, de dois tipos: `run` é «aconteceu algo, só aviso», e `filter` é «esse valor você ainda pode mudar».

**Validação de senha, verificação em duas etapas e revisão de recuperação — decidir «pode passar ou não» — continuam sendo do núcleo**; o plugin não pode dispensar a verificação pelo usuário. Quando precisar decidir se «este login deve ser barrado antes» com base em IP, dispositivo e nível de risco, use `auth.login.pre` / `auth.register.pre`: eles só podem liberar, recusar ou pedir uma verificação humana extra; não recebem a senha e não conseguem contornar o segundo fator.

## Dois tipos de semântica

|  | O que o callback recebe | O que o callback retorna | Quem é afetado |
| --- | --- | --- | --- |
| `run` | Parâmetros do evento | `null` / `true` segue, `false` interrompe | Só os callbacks seguintes |
| `filter` | Valor atual + parâmetros de contexto | `null` não altera, outros valores substituem | O resultado que o núcleo recebe |

O callback de `run` **só pode retornar `null`, `true` ou `false`**. Devolver outro valor, como array ou string, lança `UnexpectedValueException` e a requisição inteira cai em 500 — é a armadilha mais comum; escrever `return $this->log(...)` já é errado.

Eventos de `run` podem ser interrompidos por padrão (o primeiro callback que retorna `false` para todos os seguintes). Em eventos declarados como `abortable: false`, retornar `false` lança `RuntimeException` na hora.

## Registrar no manifesto

Três formas de escrever; a prioridade padrão é 10 e quanto menor o número, antes ele roda:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

Também dá para fazer no código (dentro de `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

O que o manifesto consegue expressar não precisa de código: registro em código é mais difícil de achar, e na depuração você tem que consultar dois lugares.

## Remover e substituir callbacks de outros

Plugins não precisam alterar o código uns dos outros: quem carrega por último pode remover o que o outro registrou:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` retorna se realmente removeu. Nomes antigos registrados por alias (`Hooks::alias()`) contam juntos; não precisa remover nos dois lugares.

Substituir o comportamento do núcleo é pendurar sua própria implementação em `Hooks::EARLY` e depois remover o callback do núcleo com `remove()`. A origem dos callbacks do núcleo aparece marcada como `core`, e `php bin/nomen hooks` mostra quem está em cada evento.

Constantes de prioridade: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10) e `Hooks::LATE` (20). Números também funcionam.

## Contexto dentro do callback

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: quantas vezes disparou nesta requisição, incluindo a vez que foi interrompida.
- `Hooks::doing($event)`: se estamos dentro da pilha de callbacks deste evento (útil em disparos aninhados).
- `Hooks::current()`: nome do evento em execução; fora de um callback retorna `null`.

## all: um gancho que vê todos os eventos

Para depuração, rastreamento e estatísticas, não é preciso registrar em cada evento:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Ele é chamado antes de cada evento disparar, recebendo o nome do evento e o array de parâmetros. **O valor de retorno é sempre ignorado**, e ele também não pode interromper — para mudar valores, registre no evento específico. `all` em si não re-dispara `all`; não há recursão.

## Como escrever um filter

O primeiro parâmetro é o valor atual; os demais são o contexto:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

Retornar `null` significa não alterar. Para «deixar os outros mudarem primeiro e eu fechar por último», escreva um `priority` maior.

**O valor de retorno do `filter` é usado tal qual**; por isso, ao inserir strings em ganchos como `meta.tags` e `layout.head`, o input do usuário nelas precisa ser escapado por você: `htmlspecialchars()`.

## Alguns mais usados

### `auth.notice` / `homepage.sections`: injetar conteúdo na página

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` fica abaixo do topo das páginas de login e registro, valendo nas duas renderizações (PHP e Vue) — é o lugar mais simples para «pendurar um aviso». `homepage.sections` é um array: retorne um array de fragmentos de HTML e eles são anexados ao corpo padrão da página inicial.

### `nav.items`: adicionar links à navegação

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

O layout PHP e o shell Vue compartilham esse resultado: adicione uma vez e aparece nos dois. `href` precisa ser um endereço interno do site ou um endereço absoluto completo.

### `user.registered` / `user.login.succeeded`: registrar o seu

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Um callback de `run` **sem valor de retorno** equivale a retornar `null`; não escreva expressões além de `return true;`.

### `meta.tags`: adicionar meta tags

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Os que começam com `og:` são emitidos como `property`; os demais, como `name`. Os valores passam por uma etapa de escaping.

### `oauth.authorize.quick`: pular a página de confirmação

É um gancho de decisão de produto; o primeiro parâmetro que recebe é `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

A string retornada é enviada ao integrador como o parâmetro `spicallogin`; portanto, não coloque informações do usuário nela. A lógica de decisão precisa ser escrita com clareza por você; retornar `null` por padrão é o mais seguro.

Aplicativos já autorizados são redirecionados direto (o usuário já clicou em aceitar antes); os ainda não autorizados mostram primeiro uma página intermediária (animação de marcação) e depois enviam automaticamente. A página intermediária não carrega `spicallogin`, para o integrador não exibir uma notificação de novo.

### `oauth.authorize.quick.settings`: entrada de configurações na página intermediária

A página intermediária tem a frase «dá para desligar o login rápido nas configurações a qualquer momento»; este gancho decide para onde o link aponta:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Só dispara quando `oauth.authorize.quick` aprovou o login rápido e a página intermediária precisa ser renderizada. O núcleo não fixa o endereço da página de configurações de nenhum plugin.

### `oauth.scopes`: o plugin adiciona o próprio scope

Retorne a tabela completa de «scope =\> descrição na página de autorização». O núcleo já traz `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; o plugin só adiciona as próprias entradas — a página de autorização, o registro de aplicativos e o documento de descoberta OIDC leem tudo junto:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

O scope só define «se dá para obter»; os dados precisam ser adicionados por você em `userinfo.claims` (`/api/userinfo`) ou `oidc.claims` (id\_token). Do lado do aplicativo, o scope também precisa ser marcado no registro; caso contrário, ele é descartado na requisição de autorização.

## Controle de risco de login / registro: `auth.login.pre` / `auth.register.pre`

Estes são os ganchos de «barra antes»; eles retornam um array:

| Chave | Descrição |
| --- | --- |
| `decision` | `allow` (liberar), `block` (recusar), `challenge` (exigir verificação humana), `degraded` (serviço dependente indisponível) |
| `message` | Texto pronto exibido ao usuário; se vazio, o núcleo usa a mensagem padrão embutida |
| `payload` | Só entra na resposta de falha AJAX, para o front-end tratar por conta própria (por exemplo, disparar prova de trabalho) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` cobre senha, código por e-mail e login de terceiros; `auth.register.pre` cobre a página de registro do núcleo e a primeira criação de conta via terceiros. O `context` traz `identifier`, `accounts` (apenas `id` / `username` / `email`), `ip` e `user_agent`, **sem a senha**. Retornar `challenge` faz a próxima tentativa deste cliente exigir um captcha de imagem.

Quando o próprio serviço de risco estiver indisponível, escolha explicitamente uma estratégia: retornar `allow` (liberar) ou `degraded` (recusar e avisar que o serviço está indisponível). Não deixe exceções vazarem para fora do gancho — isso derrubaria o login de todo mundo em 500.

Para registrar contagens de falha e reportar resultados de risco, use `auth.login.failed` (`message, userId, context`). Para login bem-sucedido, use `user.login.succeeded`; para registro bem-sucedido, `user.registered`.

`auth.page` (`page, context`) dispara antes da renderização das páginas de login, registro e chave temporária; serve para gravar cookies de dispositivo e pré-definir o estado do desafio. Ele roda apenas quando essas páginas são realmente renderizadas, não em toda requisição.

## Interceptação de senha / recuperação: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Esses três ganchos usam o mesmo formato de decisão do controle de risco de login, mas **sem `challenge`** — os fluxos de senha e recuperação não têm entrada de verificação humana. `decision` só pode ser `allow` (liberar), `block` (interromper esta operação) ou `degraded` (serviço dependente indisponível); `message` é o texto pronto, e `payload` entra apenas na resposta de falha AJAX.

`user.password.change.pre` dispara antes de a senha ser gravada com o novo hash e cobre quatro entradas, distinguidas por `context.source`: `settings` (troca de senha na página de configurações), `recovery` (troca de senha no fluxo de recuperação), `email_code` (redefinição por código de e-mail), `admin` (redefinição por administrador, que ainda fornece `admin_id` / `admin_username`). `context.new_password` é a **nova senha em texto claro**, útil para comparar com senhas fracas / bancos de vazamento; o próprio plugin deve cuidar para não gravá-la em logs. As validações de comprimento, confirmação de senha e senha antiga já rodaram antes disso; o plugin intercepta os casos de «validação passou, mas a política não permite».

`recovery.submit.pre` dispara antes de a solicitação de recuperação ser gravada e de as notificações serem enviadas; o `context` traz `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` e `user_agent`. Se barrado, o usuário volta à página da solicitação com o que já preencheu preservado, e nenhum ticket é gerado.

`recovery.review.pre` dispara antes de o administrador aprovar / recusar / reenviar o link de recuperação; `context.action` é `approve` / `reject` / `resend`, e ainda são fornecidos `request` (a linha do ticket), `user` (a linha da conta), `admin_id`, `admin_username` e `note`. Serve para políticas do site como «tickets de alto risco exigem revisão em dupla».

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## Verificação humana: `auth.human_check`

Se o site quiser substituir o captcha aritmético do núcleo por soluções como PoW ou desafios de terceiros, use este filter:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: se esta tentativa precisa de captcha; com `false`, a página não mostra o campo de entrada.
- `verified`: o plugin já concluiu a verificação humana; com `true`, o núcleo não valida mais o captcha.
- `context.page` é `login` / `register`, e `context.stage` é `render` (renderizar a página) / `verify` (no envio).
- O padrão é o comportamento original do núcleo: no login, decide pela frequência de IP; no registro, sempre exige. Retornar algo que não seja array, ou lançar exceção, é tratado como o padrão.

## SEO e cabeçalhos de resposta

### `meta.robots`: controlar o noindex

Retorne um array de diretivas. O layout do painel administrativo já vem com `noindex, nofollow` por padrão; nas demais páginas, você pode decidir pelo caminho:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

As diretivas são montadas em `<meta name="robots" content="noindex, nofollow">`; um array vazio significa que a tag não é emitida. `meta.tags` também consegue alterar `robots`, mas `meta.robots` é mais explícito — prefira-o quando a decisão for por caminho.

### `http.headers`: cabeçalhos de resposta como CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` pode ser `view` / `json` / `redirect`. Um array de valores é enviado como vários cabeçalhos com o mesmo nome; quebras de linha no nome e no valor do cabeçalho são removidas.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): antes da saída do HTML completo da página; serve para injetar scripts de analytics e ajustar links de forma uniforme.
- `robots.txt` (`body`): retorne o corpo completo; dá para acrescentar `Disallow`.
- `sitemap.xml` (`xml`): retorne o XML completo.

## Ciclo de vida da requisição

Esses ganchos não dependem de funcionalidade específica — são as emendas do **próprio request**:

| Gancho | Tipo | Parâmetros | Uso |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Antes da correspondência de rotas; retornar `false` significa que você já emitiu a resposta e não há mais correspondência |
| `route.not_found` | run | `method, path` | Antes do 404 unificado, quando nenhuma rota correspondeu; retornar `false` significa que você tratou |
| `api.request` | filter | `params` | Depois da mesclagem de parâmetros do `/nomen-api` e antes da validação; os parâmetros podem ser alterados |
| `api.response` | filter | `data` | Antes da codificação da resposta normal do `/nomen-api` |

`request.before` serve para página de manutenção, bloqueio por IP e redirecionamento do site inteiro; `route.not_found` serve para permalinks personalizados e redirecionamento de endereços antigos. Quando qualquer um dos dois retornar `false`, **você mesmo precisa enviar a resposta** (`Response::redirect()` / `Response::view()` / `echo` — qualquer um serve), caso contrário, o visitante verá um 200 em branco.

## Notificações de mudanças na conta

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) e `user.deleted` (`userId, username, email`) disparam depois que a ação correspondente termina com sucesso. `source` é `settings` / `recovery` / `email_code`; use-o quando precisar distinguir a origem da troca de senha. O gancho de avatar entrega o nome do arquivo, sem o prefixo `/assets/avatars/`. Esses ganchos rodam depois da escrita no banco; o de exclusão de conta roda antes da exclusão.

## Os ganchos do próprio plugin

O plugin também pode abrir ganchos próprios para outros plugins se conectarem. Primeiro, declare em `plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

Valor em string é só uma descrição; um objeto pode trazer `type` (`run` / `filter`), `args` e `since`.

Regras:

- O nome do gancho precisa começar com o slug do plugin seguido de ponto (`bookmarks.`); o núcleo registra um log para nomes fora do padrão e os ignora.
- A declaração é só o registro; o disparo real continua sendo `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- Também dá para registrar via código em `boot`, com o mesmo efeito:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Outros plugins assinam como um gancho normal, seja no manifesto `hooks` ou em `boot`.
- `php bin/nomen hooks` lista o catálogo de ganchos do núcleo (tipos, parâmetros), os ouvintes **em tempo de execução**, quais ganchos cada plugin declarou e quais estão deprecados; `php bin/nomen hooks bookmarks.saved` mostra o tipo, os parâmetros e os ouvintes de um único gancho. O catálogo do núcleo vem de `src/HookCatalog.php`; o docgen o gera a partir de `hooks.json`, e o CI verifica se está desatualizado.

### Renomear e deprecar: `Hooks::alias()`

Ao mudar o nome de um gancho, não apague o nome antigo direto — plugins antigos falhariam em silêncio. Adicione um alias:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Vale nos dois sentidos: ao disparar o nome novo, os ouvintes antigos rodam; ao disparar o nome antigo, os novos também rodam. O primeiro uso do nome antigo grava um aviso de deprecação no `error_log`. **Os parâmetros precisam continuar compatíveis** — o alias só troca o nome, não a ordem nem o significado dos parâmetros.

## Todos os ganchos

A lista completa, agrupada por domínio (tipos, parâmetros, momento, arquivo de disparo), está em [referência de ganchos](../hooks/index.nomen). Ela é gerada; quando um gancho é removido do código e a documentação não acompanha, o CI acusa erro.

## Depuração

Primeiro, confirme que o plugin carregou:

```bash
php bin/nomen plugins list
```

Depois veja se o gancho foi registrado. O jeito mais rápido é escrever temporariamente na primeira linha do seu callback:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` grava no log de erros do servidor e não aparece na página. Lembre-se de remover depois de depurar.

Se o gancho não surtir efeito em páginas renderizadas por Vue, primeiro distinga qual é o caminho de renderização: `auth.notice` passa pelos dois, `admin.*` afeta apenas os dados retornados por `/api/admin/*` — o cache da página ou o estado do front-end pode fazer parecer que não funcionou.
