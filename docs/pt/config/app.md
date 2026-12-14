# config/app.php

> Esta página é gerada por `code-scripts/docgen.php`; depois de alterar o código, basta gerá-la novamente — alterações manuais serão sobrescritas.
>
> Fonte: `config/app.php`

Configuração principal do framework: número da versão, parâmetros de segurança, duração das sessões, limites de taxa, interruptores de recursos opcionais e conexões com o banco de dados e o Redis. A maioria das chaves pode ser sobrescrita por `.env` ou pelo `config/installed.php` gerado pelo instalador; o «valor padrão» da tabela é o valor reserva usado quando nenhum dos dois está definido.

59 itens no total.

## Basics

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `name` | — | ← brand.name | Obtido de `name` em `config/brand.php` |
| `version` | — | 1.17.3 | Número da versão; o único lugar em todo o repositório. Altere aqui no lançamento; o script de empacotamento obtém daqui o nome do pacote |
| `base_url` | — | ← brand.base_url | Obtido de `base_url` em `config/brand.php` |

## Security

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | AVISO: o pepper faz parte de cada hash de senha. Depois de entrar em produção, nunca deve mudar; mudá-lo torna todas as senhas existentes não verificáveis, sem possibilidade de reversão. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Atualmente sem uso; mantida para uso futuro. |
| `csrf_enabled` | — | true | Se o token CSRF é verificado. Normalmente não desative; se desativar, nenhum formulário terá proteção entre sites |

## Session

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Duração do cookie para visitantes sem login: 2 horas |
| `session_name` | — | ← brand.session_name | Obtido de `session_name` em `config/brand.php` |
| `login_ttl` | — | 2592000 | Duração padrão após o login: entrar novamente após 30 dias de inatividade; cada visita a estende. |
| `login_max_ttl` | — | 7776000 | Limite máximo rígido a partir do momento do login: 90 dias, depois é necessário um novo login. |
| `login_captcha_threshold` | — | 5 | Proteção de login: tentativas de login por IP por minuto acima das quais um captcha é exigido |
| `login_ip_hard_limit` | — | 20 | Limite rígido de tentativas de login por IP por minuto; acima disso, rejeitar |
| `two_factor_pending_ttl` | — | 600 | Duração de uma sessão de segundo fator pendente (segundos) |
| `login_failed_method_ttl` | — | 900 | Por quanto tempo a página de login lembra que «este método já foi tentado» (segundos); depois, a dica é removida para que voltar no dia seguinte não confunda. |
| `support_email` | — | ← brand.support_email | Endereço de contato público mostrado aos usuários; não use aqui uma caixa de correio pessoal de administração. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Destinatário dos avisos de administração «novo ticket»: a caixa de correio do próprio administrador, separada de support_email. Os avisos são agrupados conforme admin_notify_window abaixo; não um e-mail por ticket. |
| `recovery_ctx_ttl` | — | 7200 | Duração do contexto da conta para recuperação de conta na página de recurso (segundos) |
| `recovery_submit_limit` | — | 5 | Recursos enviados por IP |
| `recovery_submit_window` | — | 3600 | Janela para o limite acima (segundos) |
| `recovery_token_ttl` | — | 604800 | Duração do link de login de recuperação (segundos) |
| `recovery_attach_max_bytes` | — | 1048576 | Limite de comprovação por imagem (1 MB; arquivos maiores são rejeitados) |
| `recovery_attach_max_count` | — | 5 | Máximo de imagens por recurso |
| `recovery_attach_tmp_ttl` | — | 7200 | Por quanto tempo as imagens preparadas e não enviadas são mantidas (segundos) |
| `recovery_upload_limit` | — | 40 | Envios por IP por hora |
| `recovery_upload_window` | — | 3600 | Janela de estatísticas do limite de envios acima (segundos) |
| `admin_notify_window` | — | 86400 | Janela de limitação dos avisos de administração «novo ticket» (segundos). Uma janela é compartilhada em todo o site: o primeiro ticket de uma janela envia imediatamente um e-mail resumo; tickets posteriores na mesma janela são guardados sem e-mail e incluídos na janela seguinte. 86400 = no máximo um e-mail por dia (o padrão solicitado); reduza para avisos mais rápidos. |

## OAuth

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Duração do código de autorização: 10 minutos |
| `access_token_ttl` | — | 3600 | Duração do token de acesso: 1 hora |
| `refresh_token_ttl` | — | 15552000 | Duração do token de atualização: 180 dias |
| `token_hash_algorithm` | — | sha512 | Algoritmo de hash de tokens (mantém as linhas antigas de SHA-256 verificáveis) |

## features

Recursos opcionais: todos desativados por padrão, para que os sites ativem apenas o que precisam. guardians — supervisão familiar e de menores (consentimento dos pais, e-mail dos pais, página da família); country — pedir país / região no cadastro (com pré-preenchimento por IP). A etapa «Extensões» do instalador pode ativá-los; depois, edite a seção features em config/installed.php ou use as variáveis de ambiente.

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `features.guardians` | — | desativado (ative com FEATURE_* ou `installed.php`) | Supervisão familiar e de menores: consentimento dos pais, e-mail dos pais, página da família |
| `features.country` | — | desativado (ative com FEATURE_* ou `installed.php`) | Preencher país / região no cadastro (com pré-preenchimento por IP) |
| `features.botkeys` | — | desativado (ative com FEATURE_* ou `installed.php`) | — |

## Outros

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Idioma reserva quando o usuário está sem login e o idioma do navegador não corresponde a nada; a etapa «Site» do instalador o define. |
| `language_allow_switch` | — | true | Quando desativado, o site sempre usa o idioma padrão: o seletor de idioma, ?lang= e a preferência por conta deixam de funcionar. |

## Database

O driver é mysql / mariadb / sqlite; o SQLite usa path, relativo à raiz do projeto; os demais campos são ignorados.

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; ao escrever `sqlite`, apenas `path` é considerado |
| `db.host` | `DB_HOST` | 127.0.0.1 | Nome do host MySQL ou IP |
| `db.port` | `DB_PORT` | 3306 | Porta MySQL |
| `db.name` | `DB_NAME` | nomen | Nome do banco de dados |
| `db.user` | `DB_USER` | nomen | Conta do banco de dados. Cada banco com sua própria conta dedicada; não use root |
| `db.pass` | `DB_PASS` | '' | Senha do banco de dados |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Caminho do arquivo SQLite; caminhos relativos são calculados a partir da raiz do projeto |

## Redis

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Nome do host Redis ou IP |
| `redis.port` | `REDIS_PORT` | 6379 | Porta Redis |
| `redis.db` | `REDIS_DB` | 0 | Número do banco Redis; desloque quando a instância for compartilhada com outros programas |
| `redis.password` | `REDIS_PASSWORD` | '' | Senha do Redis; deixe vazio se não houver senha |

## Cache

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Limite do diretório de cache de arquivos; as entradas mais antigas são removidas primeiro. 0 = sem limite. |

## OAuth scopes

Escopos OAuth disponíveis

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `scopes.openid` | — | Perfil básico | Dá apenas `sub`, o identificador de identidade |
| `scopes.profile` | — | nome de usuário, nome de exibição, avatar | Nome de exibição e avatar |
| `scopes.email` | — | E-mail verificado | E-mail verificado |
| `scopes.gender` | — | Gênero | — |
| `scopes.birthdate` | — | Data de nascimento | — |
| `scopes.bot.keys` | — | Criar e gerenciar chaves de bot para você | — |

## scope_risks

Níveis de risco da página de autorização (low / medium / high). O que não está escrito usa os padrões do núcleo (veja OAuthClients): identidade baixo, contato e perfil médio, o que pode agir em nome do usuário alto. Escopos adicionados por plugins são high por padrão.

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Outros

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | O RP ID do WebAuthn; deve corresponder ao site na barra de endereços do navegador |
| `webauthn_rp_name` | — | ← brand.name | Nome do site exibido na janela do WebAuthn |
