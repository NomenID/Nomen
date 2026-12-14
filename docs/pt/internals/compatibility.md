<h1>Compatibilidade e atualizações</h1>

## Onde fica o número da versão

Só existe um lugar: `version` em `config/app.php`. `build-dist.php` tira de lá o nome do pacote, `/special/version` o exibe e `/api/version` o informa.

`/api/version` **informa apenas a versão que este site realmente executa** (o sufixo `+qb` do quickbuild também é devolvido tal qual); não existe mais a divisão em duas faixas “última versão oficial / versão deste site”.

Para saber se há versão nova, olhe a fonte de lançamentos: no site oficial, o plugin `official` fornece `/official-api/releases/latest` (lê `data/releases.json`); sites comuns não têm esse endpoint por padrão, só quando `feed` em `config/autoupdate.php` aponta para o endereço oficial. A fonte de lançamentos traz o endereço de download, o SHA-256, a prioridade e a versão mínima suportada.

## Processo de atualização

O caminho mais seguro é deixar o programa instalar por conta própria — ele conhece os arquivos privados do site, faz o backup sozinho e roda as migrações sozinho:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` e a atualização automática usam o mesmo `UpdatePackage`: as mesmas regras, a mesma prévia, o mesmo backup de arquivos. A lista “pulados” impressa por `--dry-run` é o que é próprio do site — nenhum byte dela é tocado.

`upgrade` faz quatro coisas: roda as migrações do núcleo, completa o UNID (em lotes de 500 linhas), atualiza o registro de versão e limpa os caches temporários. **Ele não** altera nada em `config/` nem mexe nos plugins.

Plugins são executados separadamente:

```bash
php bin/nomen plugins migrate
```

### Ao substituir arquivos manualmente

Não copie a lista de exclusões à mão — gere-a com um comando:

```bash
php bin/nomen deploy:exclude
```

Ele imprime uma linha pronta de argumentos rsync; as regras vêm da mesma fonte da lógica de instalação de pacotes.

## Arquivos se dividem em três categorias

Na instalação de um pacote, cada arquivo é tratado segundo uma de três categorias; as regras ficam escritas em um só lugar, em `src/PackageRules.php`:

| Categoria | Exemplo | Na instalação |
| --- | --- | --- |
| Privado do site | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, diretório de upload, `public/.user.ini` | Não sobrescrever, não excluir |
| Manter se existir | `vendor/`, `composer.json`, `composer.lock`, os demais arquivos em `config/` exceto `app.php`, `public/assets/brand/` | Completar o que falta, não mexer no que existe |
| Arquivos do programa | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`… | Sobrescrever; o que a nova versão não usa mais é excluído conforme a lista |

`config/app.php` é a única exceção: ele acompanha a nova versão — o número de versão e as novas chaves de configuração são entregues por meio dele.

Se o site tiver arquivos que o programa não conhece (template próprio da página inicial, dependências instaladas à mão), coloque-os em `protect` em `config/autoupdate.php`; também não serão tocados na instalação.

**Por que isso está escrito no código em vez de na documentação**: antes, o script de empacotamento, o comando de deploy e a documentação de operação tinham cada um sua lista de exclusões; adicionar um arquivo privado do site significava alterar três lugares. Se faltasse um, o arquivo era excluído no próximo deploy — não é que não estivesse registrado: estava registrado em três cópias, e depois elas divergiram.

## O que conta como quebra de compatibilidade

| Mudança | Quebra | Por quê |
| --- | --- | --- |
| Adicionar tabela / coluna (nullable) | Não | Dados antigos não precisam mudar |
| Adicionar hook / parâmetro (anexado ao final) | Não | Callbacks antigos ignoram os parâmetros extras |
| Mudar a ordem dos parâmetros do hook / remover hook | Sim | Callbacks de plugins recebem dados desalinhados |
| Mudar a estrutura de tabelas do núcleo (remover coluna, mudar tipo) | Sim | Um plugin pode ler aquela coluna |
| Mudar campos obrigatórios de `plugin.json` | Sim | Plugins antigos não carregam |
| Mudar nomes de variáveis de template | Sim | Templates sobrescritos por skins recebem undefined |
| Adicionar variável de template | Não (mas skins não a usam) | Templates antigos ignoram a variável nova |
| Mudar nomes de chaves em `config/` | Sim | A configuração de sites antigos falha e cai silenciosamente nos padrões |

Quebras de compatibilidade devem cair na posição `major`, e a documentação de atualização deve explicar claramente como migrar.

## Diferenças silenciosas ao atualizar sites antigos

Mais incômodo que um crash é “não dá erro, mas o comportamento mudou”:

- Uma chave nova ausente em `config/installed.php` usa seu valor padrão. Na maioria dos casos tudo bem, mas fique de olho em chaves como `pretty_urls`, em que **não escrever equivale a true**; essa é uma para prestar atenção.
- Um plugin cujo `requires.Nomen` não é satisfeito é **pulado silenciosamente**; apenas uma linha é registrada em `error_log`. Depois da atualização, rode sempre `php bin/nomen plugins list` e veja se há algum `未启用`.
- Uma skin sem o layout necessário volta para a skin padrão; parece “estilo estranho” em vez de erro.
- `data/build.json` é a marcação de versão quickbuild; pacotes oficiais não a trazem. Ao migrar de quickbuild para pacote oficial, é preciso excluí-la, senão a página de versão continua mostrando informações de build.

## Modo sem URLs amigáveis

`app.pretty_urls` em `config/installed.php`:

| Valor | Comportamento |
| --- | --- |
| `true` / não escrito | Caminhos normais (`/login`) |
| `false` | Modo query string (`index.php?page=login`) |

Em sites sem URLs amigáveis, o `Router` pega o caminho de `$_GET['page']`; `Response::redirect()` e os links internos nos templates são reescritos por `Url::filterHtml()`. **Plugins e skins não precisam mudar código por causa disso**, mas endereços absolutos escritos à mão devem passar por `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

Um `<a href="/example">` escrito à mão é alterado por `filterHtml()` no modo query string (só endereços sem arquivo real existente em `public/`), então normalmente não precisa se preocupar; mas endereços montados em JS não podem ser alterados — você mesmo deve chamar `window.Nomen.url()`.

## Ambiente de execução

| Item | Requisito |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (o CI roda as três) |
| Extensões | `openssl`, `pdo_mysql` ou `pdo_sqlite`; opcionais `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Sem `openssl`, o OIDC envia apenas OAuth comum (sem id\_token); sem `gd`, o upload de avatar vira fornecimento de link; sem `fileinfo`, o upload usa a extensão do arquivo; sem `redis`, sessão e cache voltam para arquivos / banco de dados.

**Essas degradações são todas silenciosas**; `php bin/nomen doctor` lista as capacidades do ambiente atual.

## Forma compatível de escrever migrações

Ao escrever uma migração, parta do princípio de que “a versão deste site pode ser bem antiga”:

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Mudanças irreversíveis (remover coluna, mudar tipo) devem ir numa versão própria; primeiro todo o código que lê a coluna deve parar de lê-la, para só então excluí-la.

## Lista de verificação

- [ ] Antes da atualização, backup do banco e dos arquivos; o backup não fica no web root
- [ ] `upgrade` e `plugins migrate` foram executados
- [ ] Em `plugins list` não há plugins pulados silenciosamente
- [ ] `/api/version` mostra o número novo
- [ ] A página de versão não tem `data/build.json` residual
- [ ] Em site sem URLs amigáveis, links internos conferidos por amostragem
