<h1>Páginas de administração</h1>

A interface de administração é um aplicativo Vue de página única; as páginas das extensões continuam sendo **HTML retornado pelo servidor**: o frontend busca `{title, description, tabs, body}` em `/api/admin/plugin/<slug>` e insere `body` no painel. Então a extensão não precisa entender de Vue; basta produzir HTML.

## Registro

Escreva no manifesto:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

Ou escreva código em `boot` (equivalente):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| Campo | Descrição |
| --- | --- |
| `title` | Nome da página, escrito como a frase original em inglês; na renderização passa por `t()` |
| `description` | A linha de descrição abaixo do nome da página; também passa por `t()` |
| `handler` | Retorna uma string HTML |
| `menu` | String = texto do menu; `false` = não entra no menu, só pode ser acessado diretamente em `/admin/<slug>` |
| `ability` | Opcional. Capacidade exigida para ver a página e chamar a API de dados (ex.: `bookmarks.manage`); se omitida, exige apenas `admin.access`. Menus, `/api/admin/plugin/<slug>` e controladores são bloqueados por ela |
| `group` | Nome do grupo da barra lateral; se não for informado, fica nivelado junto com as páginas do núcleo |
| `order` | Quanto menor, mais à frente; as páginas do núcleo usam 10–30 |

O slug só pode usar `a-z`, `0-9` e hífen; se estiver errado, ficará um registro no log e a página não será registrada. Ao registrar a própria rota do endpoint POST enviado pelo formulário, inclua também o mesmo middleware de capacidade — não restrinja só a API da página.

## Abas

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

Quando há `tabs`, `handler` não é mais usado. O frontend troca de aba alterando `?tab=<id>` e buscando o JSON de novo, então o handler de cada aba precisa renderizar de forma independente.

## Formulários

Adicione `data-admin-ajax` ao formulário; o envio é assumido pela interface: ela faz POST para a `action` do formulário e, em caso de sucesso, o painel é atualizado automaticamente.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- Para mostrar primeiro um diálogo de confirmação: `data-admin-confirm="Delete this bookmark?"` (o texto é escapado, então escreva o texto direto).
- Para voltar a uma página de administração depois do processamento: inclua `<input type="hidden" name="_return" value="admin">` no formulário; avalie você mesmo no controlador.
- **CSRF é obrigatório**: `Csrf::field()` gera um campo oculto; na função de processamento use `Csrf::verify()`.
- Links que apontam para `/admin/...` são assumidos pela SPA; em links externos adicione `target="_blank"`.

## Estilos

A administração já vem com um conjunto de classes; use direto, não copie outro:

| Classe | Uso |
| --- | --- |
| `a-card` | Contêiner de cartão branco |
| `a-table` | Tabela |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | Botões |
| `a-input` / `a-select` / `a-textarea` | Controles de formulário |
| `a-field` | Envoltório de rótulo + controle |
| `a-tabs` | Barra de abas |
| `a-empty` | Estado vazio |

Precisa de CSS / JS extra:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

Ambos são emitidos apenas no layout de administração. Os caminhos são relativos à raiz do site, não ao diretório da extensão.

## Modificar páginas do núcleo na administração

Cada lista na administração abre um `filter`; as extensões podem adicionar dados (sem remover a semântica dos campos do núcleo):

| Gancho | Recebe | Adiciona |
| --- | --- | --- |
| `admin.menu.items` | Itens do menu lateral | Itens de menu personalizados (os que não entram no registro `pages`) |
| `admin.dashboard.stats` | Números das estatísticas da página de visão geral | Descontar contas especiais conforme os critérios do site |
| `admin.dashboard.cards` | Cartões de estatísticas da visão geral | Cartões de contagem próprios da extensão |
| `admin.dashboard.online` | Usuários online | Filtrar a lista de online |
| `admin.dashboard.recent_logs` | Atividade recente | Filtrar os logs recentes |
| `admin.dashboard.site` | Bloco de informações do site na visão geral | Complementos como status de execução, versão |
| `admin.dashboard.news` | Cartão de notícias da visão geral | Avisos / novidades próprios da extensão |
| `admin.dashboard.data` | Todo o pacote da visão geral | Última salvaguarda: alterar campos ou paginação |
| `admin.site_health.tests` | Lista de testes de saúde do site | Verificações de saúde próprias da extensão |
| `admin.users.query` | Consulta da lista de usuários | Acrescentar `where` / `from` / `order` |
| `admin.users.filters` | Opções de filtro da lista de usuários | Acrescentar opções de filtro |
| `admin.users.sorts` | Opções de ordenação da lista de usuários | Acrescentar modos de ordenação |
| `admin.users.rows` | Linhas da lista de usuários | Uma coluna de dados por usuário |
| `admin.users.data` | Todo o pacote da lista de usuários | Última salvaguarda: alterar campos ou paginação |
| `admin.user.detail` | Payload de detalhes do usuário | Adicionar um bloco à página de detalhes |
| `admin.apps.list` / `admin.apps.detail` | Lista / detalhes de aplicativos | Igual acima |
| `admin.logs.rows` | Linhas do log de atividade | Igual acima |
| `admin.settings.data` | Dados da página de configurações | Adicionar uma seção à página de configurações |
| `admin.settings.saved` | Valores de configurações salvos | Persistir ou limpar o cache conforme o caso |
| `admin.plugin.page.body` | HTML da página de administração da extensão | Adicionar coisas às páginas de outras extensões (pouco usado) |

### Consulta da lista de usuários

`admin.users.query` recebe `select`, `from`, `where`, `params`, `order`, `limit`, `offset` e `search` / `filter` / `sort` / `page` e retorna a mesma estrutura. `where` é um array de fragmentos SQL e `params` são placeholders nomeados; `from` e `order` são inseridos no SQL como estão, a extensão garante a segurança por conta própria. Para filtrar por tabela relacionada, use `EXISTS`, não faça JOIN um-para-muitos, senão o total da paginação vai duplicar. Acrescente as opções de filtro em `admin.users.filters` e, na consulta, adicione o `where` correspondente com base em `filter`.

### Formato dos testes de saúde do site

Cada item acrescentado a `admin.site_health.tests`:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` são traduzidos pela própria extensão; o núcleo só classifica e exibe.

Os itens de notícias da visão geral (`admin.dashboard.news`) usam `{id, title, date, url, priority, summary}`; `priority` usa `security` / `critical` / `normal` / `feature`, o que só afeta a cor do selo.

Ao adicionar campos a `admin.users.rows`, atenção: **não coloque valores sensíveis**; as listas da administração são exportadas para CSV.

## Um exemplo completo

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

O endereço de `save` não é uma página `/admin/...`, mas uma rota POST comum, registrada em `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

O destino POST de um formulário de administração pode ser qualquer endereço; `data-admin-ajax` só exige que um JSON seja retornado.
