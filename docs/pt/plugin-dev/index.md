<h1>Criar um plugin</h1>

Um plugin é um diretório `plugins/<slug>/` que contém um `plugin.json`. Instalar um plugin não exige alterar o código do núcleo: basta colocá-lo em `plugins/` e ativá-lo com `php bin/nomen plugins enable <slug>` (o comando grava o nome do diretório no campo `enabled` de `config/plugins.php`).

Este artigo parte do repositório esqueleto e o transforma, passo a passo, em um plugin funcional. Os artigos seguintes tratam do manifesto, dos hooks, das páginas, da administração, dos templates, dos slots de front-end, das migrações, da API e do suporte multilíngue.

## 1. Obter o esqueleto

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Ou simplesmente copie o diretório. O esqueleto já vem com uma página especial, um hook e uma folha de estilo:

```
example/
├── plugin.json            清单
├── src/Plugin.php         boot + 钩子处理函数
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Ative-o:

```bash
php bin/nomen plugins enable example
```

Este passo executa as migrações do próprio plugin, chama os callbacks `install` / `enable` do manifesto e depois grava `config/plugins.php`. Você também pode editar diretamente o array `enabled` desse arquivo — o efeito é o mesmo, só que os callbacks são ignorados.

Acesse `/special/example` para ver a pequena tabela que acompanha o esqueleto; a página de login ganha uma linha de aviso no topo.

```bash
php bin/nomen plugins list
```

Lista todos os plugins e seus três estados: `ativado` / `não ativado` / `ativado, mas falhou ao carregar`. Acima da linha com falha normalmente há também uma linha com o motivo, por exemplo `exige Nomen >=1.5.0, atual 1.3.10`.

## 2. O que acontece quando chega uma requisição

1. `public/index.php` chama `Plugins::boot()`.
1. Lê `enabled` de `config/plugins.php`, ordena pela `requires.plugins` e então lê cada `plugins/<slug>/plugin.json`.
1. Valida `requires` (versão do Nomen, extensões do PHP, plugins dos quais depende). Se algo não for atendido, o plugin é ignorado, uma linha vai para `error_log` e nada aparece na página.
1. Registra o prefixo PSR-4 de `autoload`, conecta `hooks`, `provides`, `permissions`, `settings`, páginas, pontos de montagem, `assets` e `schedule` e, por fim, chama `boot`.
1. As rotas do núcleo são registradas depois das rotas dos plugins, então um plugin não consegue sobrescrever entradas como `/login` ou `/oauth/*`.

`boot` roda apenas uma vez e serve para registrar rotas, páginas de administração e comandos CLI. **Não** consulte o banco, envie e-mails ou escreva logs dentro de `boot` — ele roda a cada requisição.

## 3. Primeira alteração: trocar o slug

O slug do esqueleto é `example`; trocá-lo pelo seu próprio (por exemplo, `bookmarks`) exige mexer em quatro lugares:

| Local | O que mudar |
| --- | --- |
| O nome do diretório | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, o prefixo de `autoload` e os nomes de classe em `boot` e nos hooks |
| `src/Plugin.php` | a linha `namespace Nomen\Plugin\Bookmarks;` |
| O registro de `Assets` | `Plugins::style('bookmarks', 'bookmarks.css')`, junto com o nome do arquivo de recursos |

O prefixo de namespace convencional é `Nomen\Plugin\<slug com a primeira letra maiúscula>`, com o diretório `src/`. Os nomes de classe e de arquivo precisam bater, senão o PSR-4 não os encontra.

## 4. Alterar esta página

`renderStatus()` de `src/Plugin.php` retorna uma string HTML e o núcleo a coloca dentro da casca da página especial:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<template>', $dados)` renderiza `templates/status.php` e retorna o resultado como string. Os dados são passados num array associativo e usados diretamente como variáveis no template (depois de um `extract()`).

Toda saída em templates precisa ser escapada — é um requisito obrigatório:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Mudar textos significa mudar o dicionário

As chaves de `t()` são **frases-fonte em inglês**, não identificadores curtos. `t('Bookmarks')` é exibido tal como está num site em inglês; num site em chinês, ele procura a tradução de `"Bookmarks"` em `i18n/zh-hans.json`; se não houver, cai de volta para a frase em inglês.

Então, adicionar um novo texto exige duas coisas: escrever `t('English sentence.')` no código e depois adicionar a frase em `i18n/en.json` (chave = valor) e em `i18n/zh-hans.json` (chave = tradução em chinês). Os demais idiomas, quando faltar, apenas caem de volta para o inglês, sem erro.

## 6. Depuração

- **Tela branca / 500**: veja o log de erros do PHP (`/www/wwwlogs/<domínio>.error.log`; localmente, observe a saída de `php -S`). Um plugin que falha ao carregar nem sempre é um erro fatal; `plugins list` o sinaliza.
- **Alterações não têm efeito**: com o opcache ativo e a verificação de timestamps desativada, é preciso recarregar o PHP-FPM; arquivos PHP puros normalmente passam a valer depois de salvar e atualizar.
- **Rota 404**: `Plugins::route()` só funciona dentro de `boot`; mesmo com um ponto de montagem declarado em `plugin.json`, você ainda registra as rotas por conta própria.
- **Hooks não rodam**: primeiro confirme que o plugin está `ativado` com `php bin/nomen plugins list`; depois confira se os nomes de classe e método em `hooks` do manifesto estão corretos.

## 7. O que não fazer

- **Não faça ALTER em tabelas do núcleo.** A estrutura das tabelas do núcleo não é uma API de plugin e muda entre atualizações. Para guardar dados, use tabelas próprias do plugin (veja [Migrações e comandos](migrations.nomen)).
- **Não enfie `vendor/` no diretório do plugin.** Instale as dependências na raiz do projeto; o plugin apenas usa o autoload.
- **Não escreva segredos, tokens ou senhas no `ActivityLog` nem no corpo de notificações.** A administração e as exportações CSV os levarão para fora.
- **Plugins rodam PHP com privilégios totais**, equivalentes aos do código do site. Só instale plugins em que você confia.

## O que vem a seguir

| Quero ver | Ir para |
| --- | --- |
| Cada campo de `plugin.json` | [Campos do manifesto](manifest.nomen) |
| Escrever descrições, registrar sintaxe | [NomenCode](../nomencode.nomen) |
| Engatar hooks e mudar o comportamento | [Hooks](hooks.nomen) |
| Adicionar páginas, rotas e pontos de entrada públicos | [Páginas e rotas](pages-and-routes.nomen) |
| Adicionar páginas de administração | [Páginas de administração](admin-pages.nomen) |
| Anexar UI às páginas de front-end | [Slots de front-end](ui-slots.nomen) |
| Templates e recursos estáticos | [Templates e recursos](templates-and-assets.nomen) |
| Criar tabelas, rodar migrações, registrar comandos | [Migrações e comandos](migrations.nomen) |
| Ativar, desativar, desinstalar, atualizar | [Ciclo de vida](lifecycle.nomen) |
| Adicionar módulos a `/nomen-api` | [API do site](api.nomen) |
| Suporte multilíngue | [Multilíngue](i18n.nomen) |
| Polling de status móvel | [Status móvel e confirmação no telefone](mobile-status.nomen) |
| Publicar uma versão | [Lançamento](release.nomen) |
