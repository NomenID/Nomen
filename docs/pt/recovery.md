<h1>Recuperação de conta</h1>

O último caminho depois de perder senha, e-mail e verificação em duas etapas. **É um processo de revisão manual, não um reset automático**——isso é de propósito, pois o reset automático é uma porta aberta para engenharia social.

## Fluxo

```
Usuário envia recurso  →  Ticket pending  →  Administrador revisa
                                 ├─ Rejeitar → rejected (o usuário só vê uma resposta padrão, o motivo não é revelado)
                                 └─ Aprovar → approved, envia link de recuperação de uso único (7 dias)
                                             ↓
                                       Usuário clica no link → correção de segurança obrigatória
                                             ↓
                                      completed (nova senha + nova verificação em duas etapas)
```

## Lado do usuário

Entrada: `/recovery`.

1. Preencha as informações da conta (nome de usuário, e-mail provável, data de nascimento/sexo informados no cadastro, etc.).
1. Deixe um contato.
1. Envie materiais de comprovação (opcional, no máximo 5 arquivos, 1 MB cada).
1. Enviar.

Após o envio, vá para `/recovery/sent`; **é exibida a mesma mensagem, existindo o ticket ou não**——para evitar que isso seja usado para sondar contas.

Interfaces relacionadas:

| Caminho | Função |
| --- | --- |
| `POST /recovery` | Enviar recurso |
| `POST /recovery/upload` | Enviar materiais de comprovação (armazenados temporariamente) |
| `GET /recovery/ticket` | Consultar o status do próprio ticket |
| `GET /recovery/secure` | Página de correção de segurança acessada pelo link de uso único |
| `POST /recovery/secure/finish` | Enviar nova senha / nova verificação em duas etapas e encerrar o modo de recuperação |

## Lado do administrador

A página "Recuperação" no painel administrativo lista os tickets; você pode ver:

- As informações preenchidas pelo usuário e **o resultado da comparação com o banco de dados** (se data de nascimento/sexo batem, `birth_date_match` / `gender_match`).
- Os materiais de comprovação enviados.
- Quais fatores ainda estão disponíveis para essa conta (se há senha, e-mail verificado, TOTP) — a base para julgar a confiabilidade.

As ações de revisão são feitas via `POST /admin/recovery/{unid}/{approve,reject}` etc.; o ticket é localizado pelo UNID, sem expor o id autoincremental.

Após a aprovação, o sistema envia um e-mail com um link de uso único; o link contém o hash do token e **deixa de valer após um uso**.

## Modo de recuperação

Quando o usuário abre o link, a conta entra em "modo de recuperação":

- Todas as **páginas GET**, exceto as necessárias para a correção, são redirecionadas com 302 para `/recovery/secure`.
- POST / AJAX não é bloqueado (a própria ação de correção é um POST).
- Lista de permissão: `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout`, `/captcha`.

Para verificar esse estado em um plugin:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // Esta conta está em correção obrigatória. A própria API do plugin deve recusar?
}
```

Quando a correção termina, o status vira `completed` e o modo de recuperação é liberado.

## Dados

`account_recovery_requests`:

| Campo | Descrição |
| --- | --- |
| `unid` | Número externo, usado na URL do painel |
| `status` | `pending` / `approved` / `rejected` / `completed` |
| `birth_date_match` / `gender_match` | Resultado da comparação entre o que o usuário informou e o banco de dados |
| `recovery_token_hash` | Hash do token do link de uso único |
| `recovery_token_expires_at` | 7 dias |
| `recovery_token_used_at` | Hora em que foi usado |
| `admin_note` / `reviewed_by` / `reviewed_at` | Registro da revisão |

Os arquivos de comprovação ficam em `public/assets/recovery/`; **só administradores têm acesso**, não coloque em diretório público.

## Limite de frequência

| Item | Padrão |
| --- | --- |
| Envio de recurso por IP | 5 vezes / hora |
| Upload por IP | 40 vezes / hora |
| Limpeza de imagens temporárias | Excluir se não houver envio em 2 horas |
| Link de uso único | 7 dias |

Tudo está nas chaves `recovery_*` em `config/app.php`.

## Armadilhas

- **O diretório de comprovações deve ser gravável, mas não executável**: `public/assets/recovery/` não aceita `.php`.
- **Não coloque detalhes do ticket no e-mail**: e-mails podem ser reencaminhados. Envie apenas o link.
- **Link de uso único pré-buscado pelo cliente de e-mail**: alguns e-mails corporativos pré-buscam o link, consumindo o token. Mitigação: o link vai primeiro para uma página de confirmação, e o token só é consumido de fato quando o botão é clicado.
- **A revisão do administrador exige duas pessoas**: revisão por uma pessoa só tem alto risco de engenharia social; em sites pequenos é assim mesmo, mas é preciso conhecer esse trade-off.
- **Sessões antigas não são limpas após a recuperação**: o usuário pode estar logado em outro navegador; limpe as outras sessões ao finalizar o processo de recuperação.

## Lista de verificação

- [ ] A página de recurso consegue enviar e os materiais de comprovação conseguem ser carregados
- [ ] O ticket aparece no painel e o resultado da comparação é exibido corretamente
- [ ] Após a aprovação o e-mail chega e o link funciona uma única vez
- [ ] No modo de recuperação, páginas comuns realmente são bloqueadas
- [ ] O modo de recuperação é liberado após a correção
- [ ] O diretório de comprovações não é público
