<h1>Migrações e comandos</h1>

Se um plugin precisa guardar dados, crie **as próprias tabelas dele**. A estrutura de tabelas do núcleo não é uma API de plugin: ela muda conforme a versão e os plugins não podem mexer nela.

## Arquivos de migração

```
plugins/example/database/migrations/
├── 20261113_create_bookmarks.mysql.sql
└── 20261113_create_bookmarks.sqlite.sql
```

Regra de nomenclatura: `<data>_<o que foi feito>.sql`; quando for preciso distinguir bancos de dados, use os sufixos `.mysql.sql` / `.sqlite.sql`.

| Sufixo | Quando é executado |
| --- | --- |
| `.mysql.sql` | MySQL / MariaDB (`mariadb` tratado como `mysql`) |
| `.sqlite.sql` | SQLite |
| `.sql` | Executado nos dois (o SQL precisa ser escrito de uma forma que ambos reconheçam) |

São executados em **ordem alfabética do nome do arquivo**, então o prefixo de data precisa ter formato de largura fixa, como `YYYYMMDD` — não escreva `2026-1-3`.

Execução:

```bash
php bin/nomen plugins migrate            # 所有已启用的插件
php bin/nomen plugins migrate example    # 只跑这一个
```

Os arquivos já executados ficam registrados na tabela `plugin_migrations` (chave primária `plugin` + `filename`). Arquivos de migração já publicados **não devem ser alterados** — eles não são executados de novo. Alterar não tem efeito nenhum nos sites que já os executaram; só faz a estrutura de tabelas dos sites novos ficar diferente da dos antigos. Para mudar, adicione um arquivo novo.

## Atenção ao escrever migrações

```sql
-- MySQL
CREATE TABLE `bookmarks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `unid` char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int unsigned NOT NULL,
  `url` varchar(2048) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_unid` (`unid`),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

```sql
-- SQLite
CREATE TABLE bookmarks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  unid TEXT NOT NULL UNIQUE,
  user_id INTEGER NOT NULL,
  url TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX idx_bookmarks_user ON bookmarks (user_id);
```

Algumas experiências:

- Sem prefixo nos nomes de tabelas (o núcleo também usa nomes nus).
- Para expor um número para fora, adicione `unid` gerado com `\Nomen\Src\Unid::generate()`; não exponha o id autoincrementado aos usuários.
- `user_id` pode referenciar `users.id` do núcleo (referência, não modificação), mas **não adicione constraints de chave estrangeira**: o núcleo não quer ser bloqueado por plugins ao excluir usuários, então o plugin limpa por conta própria depois que um usuário é excluído, ou deixa linhas órfãs.
- Tempo sempre como `datetime`, não `timestamp` (problemas de fuso horário e do ano 2038 no MySQL).
- Índices são criados conforme as queries; os como `user_id` são quase sempre necessários.

## Comandos

Plugins podem registrar comandos CLI para completar dados, reconstruir índices ou executar reparos pontuais:

```php
public static function boot(): void
{
    Plugins::command('example:prune', [Commands::class, 'prune'], '删掉三天前的书签');
}
```

```php
final class Commands
{
    public static function prune(): int
    {
        $db = \Nomen\Src\Database::getInstance();
        $stmt = $db->prepare('DELETE FROM bookmarks WHERE created_at < :cut');
        $stmt->execute([':cut' => gmdate('Y-m-d H:i:s', time() - 3 * 86400)]);

        return $stmt->rowCount();       // 返回整数会打印「完成（N）」
    }
}
```

Convenção do valor de retorno:

| Retorno | Saída |
| --- | --- |
| String | Impresso como está |
| Inteiro | `完成（N）` |
| `null` | Não imprime nada |

```bash
php bin/nomen plugins list              # 插件 + 命令一起列出来
php bin/nomen plugins example:prune
```

Nomes de comando seguem o costume `<slug>:<ação>`. O tratamento de parâmetros fica por sua conta: `$argv` contém o comando inteiro; uma escrita como `php bin/nomen plugins example:sync --dry-run` exige que você mesmo analise `$GLOBALS['argv']` na função de tratamento.

## Diferença em relação às migrações do núcleo

|  | Núcleo | Plugin |
| --- | --- | --- |
| Diretório | `database/migrations/` | `plugins/<slug>/database/migrations/` |
| Comando | `php bin/nomen upgrade` | `php bin/nomen plugins migrate` |
| Tabela de registro | Versão registrada em `app_meta` | `plugin_migrations` |
| Responsável | Mantenedores do núcleo | Autor do plugin |

`upgrade` também faz outras coisas — registrar o número de versão, preencher dados (por exemplo, completar números UNID) — e o plugin não precisa se preocupar com isso.

## Backup

Antes de migrar, faça backup do banco de dados; é óbvio, mas vale escrever no README do plugin:

```bash
mysqldump --single-transaction -u<用户> -p <库名> > /tmp/nomen-$(date +%Y%m%d).sql
```

**Não coloque o backup na web root**; arquivos `.sql` podem ser baixados diretamente.

## Checklist

- [ ] Tanto `.mysql.sql` quanto `.sqlite.sql` escritos, e ambos executados localmente
- [ ] O nome do arquivo começa com `YYYYMMDD_`
- [ ] Nenhum ALTER em tabelas do núcleo
- [ ] Nenhuma chave estrangeira apontando para tabelas do núcleo
- [ ] O comando, ao terminar, dá uma saída compreensível (um número ou uma frase)
