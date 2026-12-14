<h1>Verificação em duas etapas</h1>

Dois níveis: a política do site (admin) e a política do usuário (página de configurações).**Ambas se aplicam, e a mais rigorosa vence**.

## Política do site

Admin → "Configurações" → "Verificação em duas etapas no login", armazenada em `security.login_2fa` em `site_settings`:

| Valor | Comportamento |
| --- | --- |
| `off` (padrão) | Sem etapa de segundo fator |
| `new_device` | Um segundo fator é exigido apenas quando o dispositivo atual não é confiável |
| `every_login` | Exigido em todo login |

**Confirme antes de ativar**: o site tem SMTP configurado, usuários já têm TOTP configurado, ou já vincularam uma conta de terceiros. Caso contrário, o usuário pode não ter nenhum segundo fator utilizável — nesse caso, o sistema o deixa passar (veja "Degradação" abaixo), o que não adianta nada.

## Política do usuário

A página de configurações oferece "Somente novos dispositivos" ou "Verificar em todo login" (`POST /settings/two-factor/policy`).

Ao escolher "Verificar em todo login", a conta deve ter pelo menos um segundo fator utilizável; caso contrário, o **backend se recusa a salvar** — para evitar ficar trancado para fora.

Quando a política do site é `off`, a política do usuário não tem efeito.

## Segundos fatores

Em Admin → "Métodos de login" → "Métodos de verificação em duas etapas", é possível desativar uma categoria em todo o site; tudo fica ativado por padrão. Um fator só aparece quando a conta realmente o possui. Os códigos de recuperação não são afetados pelos interruptores e continuam sempre sendo o fallback.

Um tipo já usado como primeiro fator não aparece novamente (quem entra com senha não recebe pedido de senha na segunda etapa; quem entra com GitHub nunca mais vê GitHub).

| Fator | Condição | Onde fica |
| --- | --- | --- |
| Código de e-mail | SMTP disponível + a conta tem e-mail verificado | Nenhum (códigos temporários passam pela sessão) |
| Aplicativo autenticador (TOTP) | Ativado pelo usuário na página de configurações | `user_totp_secrets` |
| Códigos de recuperação | Gerados e com códigos ainda não utilizados | `user_recovery_codes` |
| Senha | Disponível apenas quando o primeiro fator não é a senha | `users.password_hash` |
| Conta de terceiros | Provedor ativado + conta vinculada + não desativado no admin | `user_identities` |

### Conta de terceiros como segundo fator

Depois de escolher esta opção, o usuário vai para a autorização do provedor; ao voltar, apenas identidades **já vinculadas à conta atual** são aceitas; nenhuma conta é criada e nada é vinculado automaticamente. A própria força de segurança do provedor determina a força desta etapa.

### Degradação: permitir quando não há nenhum fator utilizável

Isto é **uma decisão de design**, não um bug: se o site tem `every_login` ativado, mas o usuário não tem TOTP, nem e-mail, nem códigos de recuperação, nem conta de terceiros vinculada, bloquear à força seria trancar a pessoa para fora. Por isso, nesse caso, simplesmente se permite a passagem.

O custo: **ativar a verificação em duas etapas em nível de site não significa que todos estão protegidos**. Para proteção real, use TOTP ou force a verificação de e-mail.

## Configurando TOTP

Página de configurações → "Verificação em duas etapas" → "Aplicativo autenticador":

1. O servidor gera um segredo e um link `otpauth://` (`/2fa/totp/setup`).
1. A página mostra um código QR (desenhado no navegador quando o plugin `totp-qr` está instalado) e o segredo para entrada manual.
1. O usuário insere um código de 6 dígitos; depois que `/2fa/totp/verify` o valida e define `verified = 1`, o TOTP é oficialmente ativado.
1. Desativar (`/2fa/totp/disable`) também exige confirmação de identidade.

Apenas um registro é mantido por conta. O segredo fica em `user_totp_secrets`; **excluir essa linha equivale a desativar a verificação em duas etapas**.

## Códigos de recuperação

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 por vez, cada um com 12 dígitos, **mostrados apenas uma vez**.
- Gerar um novo lote apaga o antigo.
- Cada código só pode ser usado uma vez; após o uso, `used_at` é gravado.
- Gerar e excluir exigem inserir a senha; no modo de recuperação da conta isso é ignorado (a senha antiga é justamente o problema).

Os códigos de recuperação são **apenas um segundo fator para o login**, não recuperação da conta. Quando uma conta está totalmente inacessível, use [Recuperação da conta](recovery.nomen).

## Sessões pendentes

Quando o primeiro fator passa e um segundo fator é exigido, uma sessão `2fa_pending` é gravada, válida por `two_factor_pending_ttl` (padrão de 600 segundos). O tempo esgotado ou a troca de navegador exigem novo login.

A sessão também carrega um instantâneo da conta: clicar em "não é possível verificar" na página de verificação em duas etapas o leva para o fluxo de recurso, e o usuário não precisa preencher nome de usuário e e-mail de novo.

## A cadeia completa do login

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Armadilhas

- **O site tem `every_login` ativado, mas ninguém configurou TOTP**: é como se estivesse desativado.
- **O admin desativou uma categoria e a conta não tem outro fator utilizável**: vale a degradação descrita acima.
- **SMTP caiu e o caminho do código de e-mail foi cortado**: restam ao usuário apenas TOTP, códigos de recuperação ou uma conta de terceiros vinculada.
- **Os códigos de recuperação são mostrados apenas uma vez**: se o usuário não os guardar, só resta gerar de novo, e gerar de novo exige login — um bloqueio total.
- **`two_factor_pending_ttl` curto demais**: se o usuário demorar um pouco para digitar o código, o tempo esgota e o sintoma é "o código estava certo, mas volta para a página de login".

## Lista de verificação

- [ ] Antes de ativar a política do site, confirme que o SMTP funciona ou que algum usuário configurou TOTP
- [ ] Pelo menos uma conta de administrador configurou TOTP e salvou os códigos de recuperação
- [ ] A página `/2fa/verify` exibe o código QR corretamente
- [ ] Salve os códigos de recuperação logo após a geração (mostrados apenas uma vez)
- [ ] Desativar a verificação em duas etapas exige confirmação de identidade
