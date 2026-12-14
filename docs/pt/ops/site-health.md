<h1>Saúde do site</h1>

A página «Saúde do site» do administrador (`/admin/site-health`) reúne numa única lista de verificação: PHP, extensões, base de dados, migrações, permissões de diretórios, tarefas agendadas, e-mail, endereço do site, cache, atualizações automáticas, suporte Nomen, Opcache, disco, hash de palavras-passe e dependências de plugins. O item Versão do PHP verifica também o PHP2Shell (CVE-2026-109618 / CVE-2026-109619); se estiver afetado, mostra um aviso a recomendar a atualização ou o encerramento do site, com links de referência. «Hash de palavras-passe» calcula efetivamente um hash e verifica-o, contando também quantas contas ainda usam o algoritmo antigo; se o servidor não tiver Argon2 ou rebaixar automaticamente para bcrypt por falta de memória, mostra um aviso. Cada resultado enquadra-se num de três níveis:

| Estado | Significado |
| --- | --- |
| `critical` | Já afeta a utilização; tratar primeiro |
| `recommended` | Não impede o funcionamento, mas é recomendado alterar |
| `good` | Normal |

Pode clicar em «Verificar novamente» em qualquer altura; a página de visão geral também mostra um cartão de resumo. Cada verificação está recolhida por predefinição; ao expandi-la, vê a descrição completa, os links de referência e «Ignorar este item».

## Ignorar verificações

As verificações ignoradas não contam para o estado geral nem aparecem na lista agrupada; ficam apenas em «Verificações ignoradas» no fundo da página e podem ser repostas em qualquer altura. As regras de ignorar são guardadas em `health.ignored` de `site_settings` (uma matriz JSON). Quando um plugin é desativado, as suas verificações deixam de poder ser executadas, mas permanecem na lista de ignoradas para serem facilmente repostas.

Ignorar apenas detém o aviso; não muda mais nada. Em verificações como a versão do PHP ou as migrações da base de dados, o problema em si continua depois de ignorado.

## Plugins a adicionar verificações

Adicionam-se através do filtro `admin.site_health.tests`, com o formato:

```php
Hooks::add('admin.site_health.tests', function (array $tests): array {
    $tests[] = [
        'id'          => 'myplugin.queue',
        'label'       => t('Queue worker'),
        'status'      => 'recommended',
        'description' => t('The queue is not running.'),
        'value'       => '0 jobs',
        'links'       => [                      // 可选：最多 6 条，只收 http(s)
            ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
        ],
    ];

    return $tests;
});
```

`id` só pode começar por uma letra minúscula e conter `a-z0-9._-`, no máximo 64 caracteres; se `status` não for um dos três níveis, é tratado como `good`. `label` / `description` fornecem diretamente o texto final; o próprio plugin os traduz. `links` são mostrados no item expandido.

## Cartões da página de visão geral

Os cartões «Saúde do site», «Redis», «Plugins», «Notícias» e «Atividade» da página de visão geral podem ser movidos para cima e para baixo; a ordem é guardada por administrador, em `users.dashboard_order`; as estatísticas numéricas no topo permanecem fixas. Os plugins podem adicionar entradas ao cartão de notícias:

```php
Hooks::add('admin.dashboard.news', function (array $items): array {
    $items[] = [
        'id'       => 'myplugin-1',
        'title'    => 'My plugin 2.0 is out',
        'date'     => '2026-11-19',
        'url'      => 'https://example.com/plugin',
        'priority' => 'normal',
        'summary'  => 'New queue worker and faster imports.',
    ];

    return $items;
});
```
