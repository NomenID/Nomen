<h1>O caminho percorrido por uma requisição</h1>

Do momento em que o visitante clica no link até o navegador receber o HTML, há umas dez etapas fixas no meio. Ao investigar "por que isso não tem efeito aqui" ou "por que fui jogado para outra página", conferir nesta ordem é mais rápido do que espalhar `var_dump` por toda parte.

## Etapas

| # | Onde | O que faz |
| --- | --- | --- |
| 1 | nginx | Arquivos estáticos são enviados direto; `try_files` entrega as demais requisições a `public/index.php` |
| 2 | `public/index.php` | Verifica se está instalado; se não, 302 para `/nomen-install/` |
| 3 | Idem | Carrega `src/I18n.php`; o `t()` global é definido aqui |
| 4 | Idem | Emite cabeçalhos de resposta de segurança (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Lê cookies, restaura a sessão e decide se deve renová-la com base em `login_ttl` / `login_max_ttl` |
| 6 | `I18n::init()` | Define o idioma: `?lang` \> preferência da conta \> cookie \> navegador \> padrão do site |
| 7 | `Plugins::boot()` | Lê `config/plugins.php`, valida `requires`, registra autoload / hooks / páginas especiais / páginas de admin / pontos de montagem e depois chama o `boot` de cada plugin |
| 8 | `Nav::add()` do núcleo, etc. | Registra a navegação do núcleo e os menus de admin |
| 9 | Os dois portões | E-mail não verificado → `/activate`; modo de recuperação → `/recovery/secure` |
| 10 | `new Router()` | Rotas de plugins são carregadas primeiro, rotas do núcleo depois (núcleo de mesmo nome sobrescreve); rotas de páginas de admin de plugins vêm antes do núcleo |
| 11 | `Router::dispatch()` | Correspondência exata → correspondência com parâmetros → se nada corresponder, 404 |
| 12 | Controlador | Consulta o banco, valida CSRF, prepara os dados |
| 13 | `Response::view()` | `Skins::template()` encontra o template → renderiza em `$content` → `Skins::layoutFile()` encontra o layout → saída |
| 14 | `Url::filterHtml()` | Reescreve links internos no modo sem reescrita de URL e então entrega ao navegador |

## Os dois portões (passo 9)

Estes dois blocos são executados **antes** do roteamento, então as páginas de plugins também estão sob seu alcance.

**Portão de verificação de e-mail**: uma conta logada que ainda não verificou nenhum endereço de recebimento é sempre redirecionada com 302 para `/activate`, exceto as páginas do próprio fluxo de ativação. A lista de permissões é `/activate*`, `/logout`, `/settings/emails/verify*`.

Duas exceções não são bloqueadas:

- `/nomen-api*`: a API do site decide as permissões por conta própria via token; se for jogada para a página de ativação, o acesso programático não funciona.
- `/.well-known/openid-configuration` e `/oidc/*`: o documento de discovery e as chaves públicas do OIDC precisam ser acessíveis anonimamente.

**Portão do modo de recuperação**: quando uma conta entra no fluxo de reparo de segurança, todos os **GETs do tipo página** são puxados de volta para `/recovery/secure`; só passam `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`. POST / AJAX não são bloqueados — a própria ação de reparo é um POST; bloqueá-los inutilizaria a interface.

Para verificar esses dois estados você mesmo, dentro do plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Ordem das rotas

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

As rotas de plugins são registradas primeiro, mas o núcleo, registrado depois, as sobrescreve com **caminhos exatos de mesmo nome**. Logo:

- um plugin não consegue sobrescrever entradas do núcleo como `/login`, `/oauth/*` — isso é proposital;
- por outro lado, um plugin pode interceptar muitos endereços com uma única rota curinga bem ampla — não faça isso.

## Renderização

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: skin atual → skin padrão → `templates/` do núcleo.
1. Após `extract($data)`, o template é `require`ado e armazenado em buffer como `$content`.
1. `Skins::layoutFile('default')`: skin atual → **skin padrão** (não há fallback do núcleo, então a skin precisa vir com três layouts).
1. O layout é armazenado em buffer e emitido; o trecho inteiro passa por `Url::filterHtml()` — só altera links internos no modo sem reescrita de URL.

`Response::viewPartial()` passa só pelo primeiro e segundo passos, sem aplicar layout, e devolve a string diretamente. Use isso quando o plugin monta fragmentos para si mesmo.

## Em qual passo estão os hooks

| Hook | Momento |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | No controlador, antes/depois da mudança de sessão |
| `nav.items` | Quando o layout chama `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | Durante a renderização do layout (chamados pela skin) |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | Renderização da página inicial |
| `admin.*` | Antes de `/api/admin/*` devolver dados |
| `meta.tags` | Depois que os meta no head são montados |

A lista completa está em [referência de hooks](../hooks/index.nomen).

## Ordem para investigar problemas

Quando algo der errado, primeiro localize em qual passo está:

| Sintoma | Provavelmente em qual passo |
| --- | --- |
| Sempre 302 para `/activate` | Passo 9, portão de e-mail |
| Sempre 302 para `/recovery/secure` | Passo 9, modo de recuperação |
| 404 mas o endereço está certo | Passo 11 não corresponde (rota de plugin não registrada? reescrita de URL não configurada?) |
| 500 e a página só tem texto puro | Fallback do `ErrorPage`; veja o log de erros |
| Estilos não carregam | Passo 1 (nginx bloqueia `/plugin-assets/`) ou passo 13 (recurso não registrado) |
| Todos os links internos viram `?page=` | O modo sem reescrita de URL está ativo; é normal |
