<h1>Modelo de dados</h1>

São 30 tabelas, com `users` no centro. Não há **restrições de chave estrangeira** entre as tabelas; as referências são mantidas na camada de aplicação — assim, excluir usuários, migrar o banco ou carregar dados de teste nunca esbarra em restrições. O preço é que linhas órfãs precisam ser limpas manualmente.

## Contas

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

Há também a tabela `group_rules` para permissões: as autorizações de sobreposição gravadas na página «Permissões» do admin (grupo × capacidade = permitir / negar), vinculadas a `user_groups` pelo nome do grupo, não a um usuário específico.

Alguns pontos que costumam pegar:

- `users.email` é um**campo antigo**; os dados reais de múltiplos e-mails estão em `user_emails`. Para saber se existe um e-mail verificado, é preciso olhar os dois lados.
- `users.unid` é um ULID de 26 caracteres e **o único exposto publicamente**; `users.id` continua sendo a chave primária autoincrementada — plugins e hooks sempre veem um int.
- `email_verified` diz respeito apenas ao e-mail principal. Quando uma conta de criança não tem e-mail próprio, a confirmação passa pelo responsável (`FamilyHelper::guardianConfirmed()`).
- Dispositivos são «registrados quando vistos», não uma whitelist: `trusted_at` só influencia a decisão de política da verificação em duas etapas.

## Identidades de terceiros e sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` é a chave do OIDC: **`sub` é gerado por aplicativo** — o mesmo usuário recebe subs diferentes em aplicativos diferentes, então os aplicativos não conseguem cruzar contas pelo sub. Não envie `users.id` para as partes integradas.

Uma identidade de terceiros com e-mail verificado é mesclada automaticamente à conta com esse mesmo e-mail; sem verificação ou sem e-mail informado, é criada uma conta nova.

## Plataforma aberta

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

As tabelas de tokens **não guardam texto puro**. O texto puro só é devolvido ao aplicativo uma vez, na emissão; perdê-lo depois só deixa a opção de reautorizar.

## Família e recuperação

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` guarda um token de recuperação de uso único (hash) e o caminho dos comprovantes. Depois que a solicitação é aprovada, é enviado um link de uso único válido por 7 dias; usá-lo o invalida.

## Operação do site

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` e `plugin_migrations` **podem ser perdidos**: limpar o cache não afeta o funcionamento, e se o registro de migração sumir, o próximo `plugins migrate` roda tudo de novo (por isso os scripts de migração precisam ser reexecutáveis, ou você deve confirmar que eles ainda não rodaram).

## O que precisa de backup

| Tabela | O que acontece se perder |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Todas as contas somem |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | A verificação em duas etapas e a biometria dos usuários deixam de funcionar; resta apenas o processo de recuperação |
| `oauth_clients` | Todas as partes integradas perdem o acesso na hora |
| `site_settings` | As configurações do admin voltam aos padrões de `config/` |
| `activity_logs` / `notifications` | O histórico se perde, mas o funcionamento não é afetado |

Perder `cache_items` / `plugin_migrations` é praticamente imperceptível.

## A escolha do UNID

A chave primária continua sendo um int autoincrementado: mudá-la mexeria em todas as tabelas relacionadas, nos contratos de plugins e nos parâmetros de hooks — destrutivo demais. Por isso existe uma coluna extra, `unid`:

- Na `schema.sql` de uma instalação nova, a coluna é `NOT NULL` e gerada explicitamente pelo código de inserção (`Unid::generate()`).
- Sites existentes ganham a coluna**nullable** via migração na atualização; `Unid::backfill()` em `php bin/nomen upgrade` preenche em lotes (500 linhas por lote).
- URLs, logs e CSV no admin usam UNID; plugins continuam recebendo int.

Quais tabelas têm `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. As demais não expõem identificadores publicamente, então não ganham a coluna.

## Dois bancos de dados

`database/schema.sql` (MySQL/MariaDB) e `database/schema.sqlite.sql` (SQLite) são **mantidos em paralelo**; os scripts de migração também vêm em pares (`*.mysql.sql` / `*.sqlite.sql`).

Ao escrever SQL, repare nas diferenças entre os dois:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | não há |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + validação na camada de aplicação |

Ao mudar a estrutura de uma tabela, **as duas versões precisam ser alteradas**; rode ambas localmente antes de entregar. O CI só roda SQLite (`tests/run.php`); erros de sintaxe do MySQL você precisa verificar localmente.

## Consultas

Plugins usam `Database::getInstance()` para obter um PDO e consultar suas próprias tabelas, seguindo o driver do site:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Três regras:

- **Sempre use prepared statements**; nunca concatene entrada do usuário em SQL.
- Não consulte o banco dentro de um loop (daquele tipo que consulta de novo antes de terminar a anterior); ou busque tudo de uma vez com `IN (...)`, ou use cache.
- Para paginar tabelas grandes, use `WHERE id < :last ORDER BY id DESC LIMIT n`, não `LIMIT offset, n` — fica cada vez mais lento conforme avança.
