<h1>Contas e login</h1>

Tudo o que envolve uma conta, do registro ao cancelamento: as entradas e as estruturas de dados. Tudo o que quem opera o site precisa saber está aqui.

## Processo de registro

```
填表 → 存 pending_registrations → 发激活邮件 → 点链接 → 建 users 行 → 自动登录
```

- O formulário passa primeiro pela política de e-mail (`config/email-policy.php`); domínios reservados e TLDs reservados são rejeitados diretamente.
- A idade de consentimento é determinada por `config/consent-age.php`; contas abaixo do limite precisam de um responsável legal.
- Uma conta permanece em `pending_registrations` no máximo pelo prazo de expiração de `pending_registrations`; expirado, é limpa automaticamente.
- **O link de ativação contém um token de uso único**; a conta só é criada após a verificação.

A página de ativação é `/activate`; reenviar é `POST /activate/send`.

## Métodos de login

Há cinco métodos principais; a página "Métodos de login" do painel de administração ativa ou desativa cada um, e eles ficam em `login.method_*` de `site_settings`:

| Método | Entrada | Dependência |
| --- | --- | --- |
| Senha | `POST /login` | Nenhuma |
| Código de e-mail | `POST /login/send-code` → `/login/code` | SMTP + e-mail verificado |
| Chave temporária | `GET /fast-pass`, `POST /login/temp-key` | O usuário gera primeiro na própria página de configurações |
| Biometria | `/biometric/auth/options` → `verify` | Navegador com suporte a WebAuthn e usuário com credenciais registradas |
| Terceiros | `/auth/<slug>/redirect` | Um provedor criado no painel de administração |

Plugins também podem registrar novos métodos de login (o hook `login.methods`, por exemplo, o login por código enviado pela API do api-code). Os métodos de plugin aparecem em "Mais opções de login" na página de login e, como os métodos principais, podem ser definidos como padrão; um plugin com a entrada não configurada não é registrado, então não sobra uma opção que não responde ao clique.

**Método de login padrão**: definível na página "Métodos de login" do painel de administração (`login.default` em `site_settings`), e a página de login o recomenda primeiro. Quando o valor deixa de valer (método desativado, provedor desativado, plugin desativado), há um fallback automático na ordem "métodos principais ativados → métodos de plugin".

**Pelo menos um método precisa ficar disponível**: se você desativar até não sobrar nenhum, o salvamento retorna 422. Para um login de terceiros contar como "disponível", é preciso haver pelo menos um provedor habilitado.

Métodos desativados: não aparecem na página e a API os rejeita diretamente — não há como contornar.

## Sessões

| Cenário | Validade |
| --- | --- |
| Visitante não logado | 2 horas (`session_lifetime`) |
| Login normal | 30 dias, renovados a cada visita (`login_ttl`) |
| A partir do login | No máximo 90 dias (`login_max_ttl`) |
| Com "este é um dispositivo público" marcado | Cookie de sessão do navegador; expira ao fechar o navegador |

**Não existe a opção "lembrar de mim"** (desde a 1.4.1). O padrão já é uma sessão de longa duração; só há rebaixamento em dispositivos públicos — assim, todos os métodos de login se comportam da mesma forma.

`last_login_at` só é gravado nas entradas de login bem-sucedido (`AuthController::touchLogin()`); o "nunca fez login" exibido no painel de administração significa que nunca foi gravado.

## Página de configurações

`/settings` redireciona para `/settings/profile`; são quatro subpáginas no total, acessíveis após o login:

| Subpágina | O que contém |
| --- | --- |
| `/settings/profile` | Perfil, avatar, informações da conta, família |
| `/settings/security` | E-mail, senha, redefinição por código, verificação em duas etapas, TOTP, códigos de recuperação, biometria |
| `/settings/access` | Vínculos de login de terceiros, dispositivos ativos, chaves temporárias, todos os dispositivos |
| `/settings/prefs` | Idioma, aparência, notificações |

Os antigos `/settings#sec-xxx` são mapeados para as âncoras das subpáginas correspondentes; o retorno de um vínculo OAuth cai em `/settings/access#sec-identities`.

As APIs continuam as mesmas, organizadas por função:

| Função | Endereço |
| --- | --- |
| Perfil (nome de exibição, bio) | `POST /settings/profile` |
| Avatar | `POST /settings/avatar` |
| Senha | `POST /settings/password` (pode enviar um código no lugar da senha antiga) |
| Gestão de e-mail | `/settings/emails/{add,primary,remove,resend,verify}` |
| Dispositivos | `POST /settings/devices/revoke`, `revoke-all` |
| Biometria | `/settings/biometrics`, `/delete` |
| Chaves temporárias | `/settings/temp-keys`, `/generate`, `/delete` |
| Verificação em duas etapas | `/settings/two-factor/policy`, `/2fa/*` |
| Alternar notificações | `POST /settings/notifications` |
| Idioma | `POST /settings/locale` |
| Tema | `POST /settings/skin` |
| Vínculos de terceiros | `POST /settings/identities/unlink` |

## Vários e-mails

Uma conta pode ter vários e-mails, sendo um deles o principal:

- O e-mail principal define o endereço padrão de login e de notificações.
- `users.email` é o**campo antigo**; os dados reais ficam em `user_emails`.
- Trocar o e-mail principal exige verificar o novo endereço; a troca só acontece após a verificação.
- Alterar o e-mail é feito em duas etapas: `pending_email` guarda temporariamente o novo endereço e, após a verificação, ele é gravado em `user_emails`.

**Para saber se "há um e-mail verificado", é preciso olhar os dois lados**: `users.email_verified` só diz respeito ao e-mail principal; contas de crianças podem não ter nenhum.

## Dispositivos

Os dispositivos que já fizeram login ficam em `user_devices`: `device_id`, nome, IP, UA, primeira/última aparição e se são confiáveis.

- O usuário pode revogar um único dispositivo ou todos na página de configurações.
- `trusted_at` não vazio significa que o dispositivo já foi confiado — quando a política de verificação em duas etapas é `new_device`, dispositivos confiáveis não exigem o segundo fator.

## Cancelamento da conta

`POST /activate/delete-account`: exclui a conta e limpa as sessões. **Os dados associados são tratados por tabela**:

- E-mails, dispositivos, verificação em duas etapas, códigos de recuperação e chaves temporárias: excluídos juntos.
- Registro de atividade e notificações: mantidos (para auditoria), mas deixam de estar associados a uma pessoa específica.
- Vínculos de terceiros: excluídos.
- As tabelas do próprio plugin: o plugin as trata (o núcleo não sabe delas).

Sites que querem uma "limpeza completa" precisam ainda limpar as referências a `user_id` nas tabelas de plugins.

## Solução de problemas

| Sintoma | Causa |
| --- | --- |
| Depois do login, é levado imediatamente para `/activate` | Não há nenhum e-mail verificado |
| A senha está certa, mas o login falha | O pepper mudou (o banco e o `installed.php` não são do mesmo conjunto) |
| O código não chega | SMTP não configurado, ou o e-mail foi bloqueado pela política |
| O mesmo navegador aparece várias vezes na lista de dispositivos | `device_id` fica num cookie; limpar os cookies faz dele um novo dispositivo |
| O painel mostra "nunca fez login" | A conta nunca passou por `touchLogin()` (o caminho de entrar direto após o registro e o de clicar no link de ativação também gravam) |

## Lista de verificação

- [ ] Pelo menos um método de login ativado
- [ ] SMTP disponível (o código de e-mail e a ativação dependem dele)
- [ ] Contas com e-mail não verificado são barradas na página de ativação (não ficam disponíveis direto)
- [ ] Sessões de dispositivos públicos não ficam por muito tempo
- [ ] O cancelamento remove a verificação em duas etapas e os códigos de recuperação
