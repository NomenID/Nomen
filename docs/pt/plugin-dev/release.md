<h1>Publicando plugins</h1>

O número de versão do plugin, o README, a licença e o processo de lançamento são duas coisas independentes do núcleo. Uma atualização do núcleo não deveria forçar o plugin a atualizar junto, e o plugin também não deveria presumir que sempre é lançado em sincronia com o núcleo.

## Número de versão

`major.minor.patch`, escrito em `version` no `plugin.json`:

| Parte | Quando alterar |
| --- | --- |
| `patch` | Apenas correção de bugs, mudanças de texto ou troca de licença |
| `minor` | Adicionou capacidades (novos ganchos, novas páginas, novos comandos) |
| `major` | Mudanças incompatíveis: chaves de configuração removidas, estrutura de tabela alterada, exige uma versão mais nova do núcleo |

`requires.Nomen` acompanha: se você usa uma interface que só existe no núcleo novo, suba o limite mínimo. **Um limite mínimo mais baixo não faz mal**; colocá-lo alto demais significa deixar de fora sites antigos que ainda funcionam.

## Antes de publicar

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

O item 4 é fácil de esquecer: por mais correto que o `.mysql.sql` esteja escrito, a versão SQLite pode ter uma diferença de sintaxe; se você não testar localmente, terá de esperar o usuário relatar.

## O que incluir no pacote

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

O primeiro parágrafo do `LICENSE` é a declaração do próprio autor; depois de uma linha em branco, vem o texto completo da licença; `license` no `plugin.json` recebe o identificador SPDX, e os dois devem coincidir. O cabeçalho dos arquivos-fonte segue o mesmo padrão (o hábito deste repositório é de sete linhas: copyright, licença, referência ao LICENSE, Source, Project).

## O que o README deve deixar claro

- O que o plugin faz e onde é instalado (`enabled` em `config/plugins.php`)
- Quais endereços ficam abertos: páginas especiais, pontos de montagem, páginas de administração, rotas
- Se cria tabelas e quais migrações foram executadas
- Quais comandos registra
- Quais extensões PHP são necessárias e a exigência de versão do núcleo
- A licença

**Não deixe o próximo mantenedor adivinhar.** Este é o único item do contrato de plugin que não pode ser verificado automaticamente, mas que mais impacta a manutenção de longo prazo.

## Publicação

```bash
git tag v1.2.0
git push origin main --tags
```

No GitHub Release, escreva o que mudou nesta versão (mudanças que o usuário consegue sentir, não títulos de commits) e anexe o zip ou o pacote de código-fonte. Um plugin normalmente não precisa de um site de download separado: `git clone` já é a forma de instalar.

## Distribuição junto com o pacote do núcleo

Se o plugin vai ser lançado junto com o pacote de release do núcleo (atualmente são seis: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), você precisa fazer três coisas:

1. Adicionar o slug a `$bundledPlugins` em `code-scripts/build-dist.php` do repositório do núcleo;
1. A lista padrão de `enabled` em `config/plugins.php` decide se o plugin é habilitado por padrão após a instalação—**tenha cuidado**, habilitar por padrão significa que cada site novo ganha mais uma superfície de ataque e uma carga de manutenção; `search` é o exemplo de plugin que acompanha o pacote mas fica desabilitado por padrão;
1. Adicionar uma linha à tabela oficial de plugins em `docs/plugins/index.md`.

O script de empacotamento clona esses plugins para `plugins/` antes de empacotar; se faltar um, ele já encerra com erro.

## Distribuição sem acompanhar o pacote

O plugin ainda pode ser publicado apenas no próprio repositório; o usuário clona para `plugins/<slug>` e habilita. Assim o pacote do núcleo não cresce por causa de plugins. O `quick-central-login` oficial é exatamente esse caso.

## Não perca os dados do usuário na atualização

- Migrações só adicionam; arquivos já publicados não são alterados.
- Ao renomear uma chave de configuração, leia também a chave antiga (`Plugins::config()` mescla o arquivo sobre os valores padrão, então enquanto a chave antiga existir ela pode ser lida), e remova-a apenas na próxima versão major.
- Desinstalar um plugin**não é o mesmo que** excluir a tabela. É bom que os dados continuem no banco depois que o usuário apaga o diretório; se for realmente necessário limpar, forneça um comando `example:uninstall` para o usuário decidir.
