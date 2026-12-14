<h1>Backup e restauração</h1>

O backup tem duas partes: **o banco de dados** e **os arquivos**. Dá para restaurar com apenas um deles, mas algo se perde — sem o banco de dados todas as contas somem; sem os arquivos, avatares, materiais de comprovação e a configuração do site somem.

## O que há no banco de dados

Tabelas que devem ser copiadas: `users` / `user_emails` / `user_identities` / `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` / `oauth_clients` / `site_settings`.

Podem ser recriadas: `cache_items` (cache) e `plugin_migrations` (registro de migrações; se sumir, as migrações serão executadas de novo).

## O que há nos arquivos

| Caminho | O que acontece se for perdido |
| --- | --- |
| `config/installed.php` | As informações de instalação, as credenciais do DB e o pepper se perdem; o site fica inutilizável de imediato |
| `.env` | As substituições de ambiente somem e os valores voltam aos padrões (pode parecer que "a configuração foi redefinida") |
| `data/` | A chave privada OIDC, os backups e os arquivos de cache; **perder a chave privada OIDC equivale a trocar a chave** — todos os id\_tokens já emitidos falham na verificação |
| `public/assets/avatars/` | Avatares dos usuários |
| `public/assets/recovery/` | Materiais de comprovação dos tickets de recuperação |
| `public/assets/develops/` | Ícones do site e ícones dos provedores |
| `config/plugins/*.json` | Configuração dos plugins (caminhos de ponto de montagem, etc.) |
| `config/skins.php` | Seleção de skin |

`vendor/` e `public/assets/dist/` não precisam de backup — já vêm no pacote de lançamento.

## Usando a CLI

```bash
php bin/nomen backup                  # padrão: grava em data/backups/
php bin/nomen backup /tmp/nomen-bak    # especificar um diretório
```

Só o banco de dados é exportado: o MySQL gera um arquivo `.sql` e o SQLite um `.sqlite`. O arquivo avisará que "ele contém todas as contas e hashes de senha do site — não o coloque no diretório web".

Restauração:

```bash
php bin/nomen restore /tmp/nomen-bak/nomen-20261113-101500.sql
php bin/nomen restore <arquivo> --yes      # não pergunta mais confirmação
```

A restauração**sobrescreve os dados existentes**, então pare o site primeiro — ou pelo menos pare as escritas.

## Backup manual (mais seguro)

A CLI só lida com o banco de dados; no host o mais comum é este conjunto:

```bash
# 1. o banco de dados
mysqldump --single-transaction --quick --default-character-set=utf8mb4 \
  -u<usuário> -p<pw> <nome do banco> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz

# 2. os arquivos (excluindo o que não precisa de backup)
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz \
  -C /www/wwwroot/nomenid \
  --exclude='./vendor' --exclude='./public/assets/dist' --exclude='./data/cache' \
  .
```

- `--single-transaction` faz o InnoDB exportar um snapshot consistente sem bloquear tabelas — **não o remova**.
- Os arquivos de backup**nunca devem ser colocados na web root** — um arquivo `.sql` pode ser baixado diretamente.
- Confira o tamanho logo após exportar: um `.sql` de alguns KB está praticamente vazio (credenciais ou nome do banco errados).

## Sites com SQLite

`database/nomen.sqlite` é**um único arquivo** — basta copiá-lo, mas garanta que não há escrita em andamento:

```bash
sqlite3 database/nomen.sqlite ".backup /tmp/nomen-$(date +%Y%m%d).sqlite"
```

Use `.backup` em vez de `cp` — copiar com `cp` um banco que está sendo gravado pode gerar um resultado inconsistente.

## Ensaios de restauração

Backup sem ensaio é o mesmo que não ter backup. **Faça um em um ambiente de teste a cada trimestre**:

1. Crie um banco de dados vazio novo e importe o arquivo `.sql`.
1. Aponte a seção `db` de `config/installed.php` para ele (ou copie o site inteiro).
1. Abra a página inicial e confirme que ela abre.
1. Entre uma vez com uma conta conhecida — **este passo revela se o pepper está correto**. Com o pepper errado, toda senha falha na verificação.
1. Abra `/special/version` e veja se o número da versão bate com o dia do backup.

O passo 4 é o mais ignorado: o banco foi copiado, os arquivos não, ou o pepper em `installed.php` não é o mesmo usado nos hashes de senha do banco — o site abre, mas ninguém consegue entrar.

## A ordem da restauração

```
1. Pare o site (ou modo de manutenção)
2. Restaure os arquivos (não mexa em config/installed.php primeiro, a menos que ele também venha do backup)
3. Restaure o banco de dados
4. Limpe o cache (data/cache/ ou pelo painel administrativo)
5. php bin/nomen upgrade        # o backup pode ser mais antigo que o código; execute as migrações
6. Suba o site; verifique a página inicial / login / página de versão
```

O passo 5 não pode ser pulado: o backup é da semana passada, o código é de hoje, e pode haver migrações novas no meio. `upgrade` completa.

## Cópias externas e retenção

- Mantenha pelo menos três cópias: local, em outra máquina e em armazenamento de objetos.
- Defina a política de retenção por "quanto tempo levaria, no pior caso, para perceber"; o comum é 7 backups diários + 4 semanais + 12 mensais.
- **Os backups devem ser criptografados**. Eles contêm todas as contas e hashes de senha do site; os hashes de senha são hashes, mas vazarem junto com o pepper é um desastre.
- Ponha uma data no nome do arquivo de backup; não sobrescreva a mesma cópia.

## Lista de verificação

- [ ] Banco de dados e arquivos foram ambos copiados
- [ ] `config/installed.php` e `.env` estão no backup
- [ ] `data/` (incluindo a chave privada OIDC) está no backup
- [ ] Os diretórios de upload estão no backup
- [ ] O backup não está na web root
- [ ] O ensaio de restauração foi feito e o login funciona
- [ ] O backup tem uma cópia externa
