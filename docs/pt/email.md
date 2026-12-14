<h1>Email e notificações</h1>

O email tem dois usos: **relacionados à conta** (ativação, recuperação, código de verificação em duas etapas) e **cópias por email das notificações do site**. Quando o SMTP não está configurado, ambos são ignorados silenciosamente——a função não quebra, apenas o usuário não recebe.

Como configurar o SMTP e definir SPF/DKIM, veja [Email (SMTP)](integrate/smtp.nomen). Esta página trata do mecanismo interno de email e notificações do site.

## Modelos de email

| Email | Gatilho | Modelo |
| --- | --- | --- |
| Ativação | Após o registro | Embutido, botão aponta para `/activate` |
| Confirmação de troca de email | Usuário adiciona/altera o email | Embutido |
| Redefinição de senha | Solicitação do usuário | Embutido |
| Código de verificação em duas etapas | Login exige segundo fator e email é escolhido | Embutido (texto curto) |
| Chamado de recuperação aprovado | Aprovado pelo administrador | Embutido, botão aponta para link de uso único |
| Aviso de novo chamado ao administrador | Há nova reclamação | Embutido, resumo por janela |
| Email de notificação | Após a notificação do site ser registrada | Conforme o conteúdo da notificação |

Todos os emails passam por `EmailTemplate`: cabeçalho unificado (nome do site, logo), estilo dos botões, rodapé (marca + email de suporte). **Nome do site, logo e endereço vêm todos da configuração de marca**, não os fixe no modelo.

O prefixo do assunto é `EmailTemplate::subjectPrefix()`, no formato `[Nome do site] assunto`.

## O que o usuário pode controlar

| Configuração | Onde fica |
| --- | --- |
| Interruptor de categorias de notificação | `user_notification_settings` |
| Endereço de email | `user_emails` (o email principal define o endereço de recebimento) |

Sem registro significa usar o padrão (enviar). O usuário altera isso em `/settings/notifications`.

## Categorias de notificação

As notificações do site têm três categorias (`NotificationHelper::CATEGORY_LABELS`):

| Tipo | Descrição |
| --- | --- |
| Notificações importantes do sistema | Relacionadas à segurança, **não afetadas pelo interruptor do usuário** |
| Notificações gerais do sistema | Tipo anúncio do site |
| Interações do sistema | Alguém menciona você, algo seu é processado, etc. |

Notificações importantes não podem ser desativadas——desativá-las significa que o usuário perderá mensagens como「sua senha foi alterada」.

## Limitação de envio

| Cenário | Limitação |
| --- | --- |
| Reenvio do email de ativação | `email_verify_last_sent_at`, o mesmo endereço é enviado apenas uma vez em pouco tempo |
| Aviso de novo chamado ao administrador | `admin_notify_window` (padrão 86400 segundos = no máximo um por dia) |

Regra do aviso de chamados: quando o **primeiro** chamado entra na janela, um resumo é enviado imediatamente; os chamados seguintes na janela só são registrados, não enviados, e são enviados juntos quando a próxima janela abre.

## Endereços rejeitados

`config/email-policy.php` bloqueia domínios reservados e TLDs reservados (`example.com`, `.test`, `.invalid` etc.). Os bloqueados recebem **a mesma mensagem**, sem separar o motivo por domínio.

Adicionar domínios dos quais você não quer receber:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Investigando emails que não saem

1. Verifique se `smtp.host` em `.env` / `installed.php` está vazio.
1. Procure por `SMTP` ou `mail` no log de erros, veja o resultado da conexão e o código do erro.
1. Tente uma vez separadamente pela linha de comando com `swaks` (o comando está em [SMTP](integrate/smtp.nomen)).
1. O destinatário cai no spam? Verifique SPF / DKIM / DMARC.

**A página sempre mostra「Enviado」**, independentemente de ter sido enviado de fato——isso evita usar「se o envio foi bem-sucedido」para descobrir se o email existe. Por isso só dá para julgar pelos logs.

## Alterar modelos de email

Os modelos principais estão em `src/EmailTemplate.php` (estrutura) e no corpo dos emails dos controladores. Altere textos pelas chaves `t()`, não edite strings diretamente: emails também devem seguir o idioma.

```php
$subject = t('Your password was changed');
```

## Armadilhas

- **`from_email` não corresponde à conta SMTP**: rejeitado pelo destinatário.
- **Links relativos no email**: o usuário abre e vira `http://localhost/...`. Sempre monte links como endereços absolutos com `base_url`.
- **Anexos grandes**: não coloque documentos no email, envie apenas links.
- **Informações sensíveis no email de notificação**: emails podem ser encaminhados; no corpo da notificação escreva apenas「o que aconteceu」, sem detalhes.

## Lista de verificação

- [ ] SMTP configurado e um email recebido em um endereço real
- [ ] O prefixo do assunto mostra o nome do site, não o valor padrão
- [ ] Os links no email são endereços absolutos e abrem
- [ ] Notificações importantes não são desativadas pelo interruptor do usuário
- [ ] Domínios rejeitados adicionados conforme necessário
- [ ] Sem falha de autenticação SMTP no log de erros
