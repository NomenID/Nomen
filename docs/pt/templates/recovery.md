# Modelos: Páginas de recuperação de conta

> Esta página é gerada por `code-scripts/docgen.php`; gere-a novamente depois de alterar o código — as edições manuais serão sobrescritas.
>
> Fonte: pontos de chamada `Response::view()` no código e `docs-internal/docmeta/templates.json`

### recovery

O ponto de entrada para solicitações de recuperação. Preencha as informações da conta, os dados de contato e as comprovações; ao enviar, um ticket é gerado.

- Arquivo: `templates/recovery.php`
- Variáveis: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

A página de recuperação relacionada a grupos familiares. Usada no caminho do responsável, separada da solicitação normal.

- Arquivo: `templates/recovery-family.php`
- Variáveis: `username`, `maskedGuardian`, `error`

### recovery-secure

A página de configuração e exibição das credenciais de recuperação. Os códigos de recuperação e as novas vinculações de verificação em duas etapas são concluídos aqui; o código QR de `TotpSection` é desenhado localmente pelo plugin totp-qr.

- Arquivo: `templates/recovery-secure.php`
- Variáveis: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

A página de aviso após o envio bem-sucedido da solicitação. Não revela se um ticket existe, para evitar que seja usada para sondar contas.

- Arquivo: `templates/recovery-sent.php`
- Variáveis: `title`, `contact`

