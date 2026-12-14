# Hooks: E-mail e notificações

> Esta página é gerada por `code-scripts/docgen.php`; gere-a novamente depois de alterar o código — as edições manuais serão sobrescritas.
>
> Fonte: `docs-internal/docmeta/hooks.json` e os pontos de chamada `Hooks::filter` / `Hooks::emit` no código

## Hooks deste grupo

| Hook | Tipo | Argumentos | Quando |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | antes da entrega SMTP real; a matriz retornada a substitui |
| `email.sent` | run | to, subject, ok, error | depois que a entrega SMTP termina (dispara em caso de sucesso ou falha); SMTP não configurado / vendor ausente também conta como `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | depois que a notificação interna do site é armazenada, antes de o e-mail ser enviado |

## Pontos de chamada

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

### notification.created

- Tipo: run
- Argumentos: userId, category, title, body, notificationId
- Quando: depois que a notificação interna do site é armazenada, antes de o e-mail ser enviado
- Pontos de chamada:
  - `src/NotificationHelper.php` (run)

