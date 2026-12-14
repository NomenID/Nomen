<h1>Linha de comando</h1>

`php bin/nomen` é o único ponto de entrada. Todos os comandos são executados no diretório raiz do site e precisam conseguir ler `config/installed.php`.

```bash
php bin/nomen help
```

## Todos os comandos

| Comando | Função |
| --- | --- |
| `install` | Instalação por linha de comando (interativa) |
| `upgrade` | Executa as migrações do núcleo, preenche UNID, atualiza o registro de versão |
| `migrate` | Executa apenas as migrações do núcleo (sem atualizar o número da versão) |
| `deploy <包.zip> [--dry-run]` | Implantação manual: instala um pacote local, mesmas regras da atualização automática |
| `deploy:exclude` | Imprime os parâmetros de exclusão do rsync (regras de `src/PackageRules.php`) |
| `update check\\|run\\|status\\|reset` | Atualização automática: verificar, instalar, ver status, limpar registros de falha |
| `doctor` | Verificação: banco de dados, permissões de diretório, pepper, extensões, diretórios de skin/plugin |
| `plugins list` | Lista os três estados dos plugins e os comandos registrados por eles |
| `plugins migrate [slug]` | Executa as migrações dos plugins |
| `plugins <命令>` | Executa comandos registrados por plugins (ex.: `pages:import`) |
| `schedule run` | Executa as tarefas agendadas com vencimento neste minuto (crontab chama a cada minuto) |
| `schedule list` | Lista tarefas, horário da última/próxima execução e o crontab a adicionar |
| `user:passwd <用户>` | Altera a senha |
| `user:promote <用户>` | Define como administrador |
| `user:demote <用户>` | Remove o administrador |
| `group:assign <用户> <组>` | Adiciona o usuário a grupos de permissão (vários grupos permitidos; capacidades são a união) |
| `group:remove <用户> <组>` | Remove do grupo |
| `group:list` | Lista grupos, número de membros e capacidades expandidas |
| `perms:list` | Lista todas as capacidades registradas (incluindo as registradas por plugins) |
| `auth:reset` | Restaura os cinco métodos de login para habilitados (salvaguarda quando tudo está desligado) |
| `backup [目录]` | Faz backup do banco de dados |
| `restore <文件> [--yes]` | Restaura o banco de dados |

## Cenários comuns

### Verificação primeiro após a instalação

```bash
php bin/nomen doctor
```

Ele relata: se o banco de dados está acessível, permissões de diretório, se o pepper é o valor padrão, o algoritmo de hash de senha (incluindo rebaixamento automático), extensões opcionais e se os diretórios de skin e plugin são legíveis. **Execute-o depois de trocar de máquina, depois de uma atualização e antes que coisas estranhas aconteçam.**

### Administrador se tranca para fora

```bash
# 密码忘了但有 SSH
php bin/nomen user:passwd yunyun

# 权限没了
php bin/nomen user:promote yunyun

# 五种登录方式全被关掉了
php bin/nomen auth:reset
```

`user:passwd` pede para inserir a nova senha, sem eco (não exibe).

### Atualização

```bash
php bin/nomen upgrade
php bin/nomen plugins migrate
```

`upgrade` é idempotente: migrações já executadas não são executadas novamente; UNID só preenche as vazias.

### Implantação manual (instalar um pacote local)

```bash
php bin/nomen deploy /tmp/nomen-1.9.0.zip --dry-run   # 先看：覆盖哪些、跳过哪些、删哪些
php bin/nomen deploy /tmp/nomen-1.9.0.zip             # 确认后执行，自动跑迁移
```

Usa o mesmo `UpdatePackage` da atualização automática: a mesma regra de "quais arquivos não podem ser tocados" (`src/PackageRules.php`), o mesmo ensaio e o mesmo backup de arquivos. A lista de "pulados" impressa por `--dry-run` são coisas próprias do site (`config/`, `vendor/`, diretório de upload…).

Opções: `--yes` dispensa a confirmação (para scripts), `--sha256=<值>` verifica a origem, `--no-backup` / `--no-migrate` pulam as etapas correspondentes (não recomendado).

Se precisar mesmo usar rsync, não copie os parâmetros de exclusão à mão:

```bash
php bin/nomen deploy:exclude
```

Ele imprime uma linha pronta de parâmetros rsync; as regras têm a mesma origem da lógica de instalação de pacotes. O núcleo é uma única regra: excluir todo o `config/`, permitir apenas `config/app.php`.

### Comandos de plugin

```bash
php bin/nomen plugins list                       # 先看有哪些
php bin/nomen plugins pages:sync
php bin/nomen plugins pages:import docs --prefix=local-docs --update
php bin/nomen plugins search:reindex --fresh
```

### Tarefas agendadas

```bash
php bin/nomen schedule list
php bin/nomen schedule run
```

No servidor, o crontab chama `schedule run` a cada minuto. Depois de configurar, use `schedule list` para ver o horário do heartbeat; se não rodar, verifique conforme a linha que ele imprime. Detalhes em[Tarefas agendadas](ops/schedule.nomen).

### Backup

```bash
php bin/nomen backup /tmp
php bin/nomen restore /tmp/nomen-20261113-101500.sql --yes
```

Só lida com o banco de dados. Os arquivos (`config/installed.php`, `.env`, `data/`, diretório de upload) precisam de backup separado; veja [Backup e restauração](integrate/backup-restore.nomen).

## Códigos de saída

| Código | Significado |
| --- | --- |
| 0 | Sucesso |
| 1 | Falha (veja o stderr) |

Antes de encadear com `&&` em scripts, confirme que o comando anterior realmente retorna 0 — `doctor` também retorna 1 quando encontra problemas.

## Em CI / contêineres

```bash
php bin/nomen upgrade --yes     # 非交互
php bin/nomen doctor || exit 1
```

`install` é interativo; em contêineres, é mais prático usar variáveis de ambiente + o `installed.php` escrito pelo instalador.

## Armadilhas

- **Executado no diretório errado**: `bin/nomen` procura a configuração com base em `dirname(__DIR__)`; `php /path/bin/nomen` de outro lugar também funciona, mas garanta que `config/` esteja ao lado.
- **Sem backup antes do `upgrade`**: ele altera a estrutura das tabelas; em caso de problema, só o backup ajuda.
- **`restore` sobrescreve sem confirmação**: por padrão, pergunta; `--yes` pula. Tenha cuidado extra ao usar `--yes` em scripts.
- **CLI e FPM não usam o mesmo PHP**: extensões e versões podem ser diferentes. Compare com `which php` e a versão do FPM no painel.

## Lista de verificação

- [ ] Rodou `doctor` após a instalação
- [ ] Fez backup antes da atualização
- [ ] Verificou os códigos de saída nos scripts
- [ ] Consegue entrar após `user:passwd`
