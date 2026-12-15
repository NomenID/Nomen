# Hooks: E-mail e notificações

> Esta página é gerada por `code-scripts/docgen.php`; gere-a novamente depois de alterar o código — as edições manuais serão sobrescritas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada `Hooks::filter` / `Hooks::emit` no código

## Hooks deste grupo

| Hook | Tipo | Argumentos | Quando |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` depois de `email.sending` e antes da verificação do sinalizador de supressão e da entrega; `to` é o endereço atual do destinatário; retornar uma string não vazia redireciona a entrega (por exemplo, no ambiente de testes, tudo para uma única caixa de correio) |
| `email.sending` | filter | payload (to / subject / body), embedded | antes da entrega SMTP real; a matriz retornada a substitui |
| `email.sent` | run | to, subject, ok, error | depois que a entrega SMTP termina (dispara em caso de sucesso ou falha); SMTP não configurado / vendor ausente também conta como `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` antes de traduzir o texto e montar o HTML; `opts` contém title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, e `locale` é o idioma do destinatário. Retornar um array substitui os dados do modelo |
| `notification.created` | run | userId, category, title, body, notificationId | depois que a notificação interna do site é armazenada, antes de o e-mail ser enviado |
| `notification.recipient` | filter | to, userId, context | Depois que a notificação do sistema vai enviar o e-mail e o endereço do destinatário foi resolvido (incluindo contas de menores redirecionadas para o e-mail do responsável); `context` tem category / title / email. Retornar uma string não vazia substitui o endereço do destinatário |

## Pontos de chamada

### email.recipients

- Tipo: filter
- Argumentos: to, subject
- Quando: `Email::sendDetailed()` depois de `email.sending` e antes da verificação do sinalizador de supressão e da entrega; `to` é o endereço atual do destinatário; retornar uma string não vazia redireciona a entrega (por exemplo, no ambiente de testes, tudo para uma única caixa de correio)
- Pontos de chamada:
  - `src/Email.php` (filter)

### email.sending

- Tipo: filter
- Argumentos: payload (to / subject / body), embedded
- Quando: antes da entrega SMTP real; a matriz retornada a substitui
- Pontos de chamada:
  - `src/Email.php` (filter)

### email.sent

- Tipo: run
- Argumentos: to, subject, ok, error
- Quando: depois que a entrega SMTP termina (dispara em caso de sucesso ou falha); SMTP não configurado / vendor ausente também conta como `ok=false`
- Pontos de chamada:
  - `src/Email.php` (run)

### email.template.data

- Tipo: filter
- Argumentos: opts, locale
- Quando: `EmailTemplate::render()` antes de traduzir o texto e montar o HTML; `opts` contém title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, e `locale` é o idioma do destinatário. Retornar um array substitui os dados do modelo
- Pontos de chamada:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Tipo: run
- Argumentos: userId, category, title, body, notificationId
- Quando: depois que a notificação interna do site é armazenada, antes de o e-mail ser enviado
- Pontos de chamada:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Tipo: filter
- Argumentos: to, userId, context
- Quando: Depois que a notificação do sistema vai enviar o e-mail e o endereço do destinatário foi resolvido (incluindo contas de menores redirecionadas para o e-mail do responsável); `context` tem category / title / email. Retornar uma string não vazia substitui o endereço do destinatário
- Pontos de chamada:
  - `src/NotificationHelper.php` (filter)
