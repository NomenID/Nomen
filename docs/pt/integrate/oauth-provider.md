<h1>Integrar fornecedores de identidade externos</h1>

Além dos GitHub / Google / Microsoft / CaelLabID incorporados, pode ligar qualquer fornecedor OAuth2 padrão. A configuração é alterada na secção de administração "Métodos de início de sessão", não no código.

## Criar na secção de administração

Secção de administração → "Métodos de início de sessão" → Novo fornecedor. Campos:

| Campo | Descrição |
| --- | --- |
| slug | Usado no URL. `/auth/<slug>/redirect` |
| Nome | Texto no botão; escreva a frase original em inglês (passa por `t()`) |
| Tipo | Atualmente apenas `oauth2` |
| URL de autorização | Para onde o navegador é redirecionado |
| URL do token | Onde o token é trocado |
| URL de dados do utilizador | Onde o perfil é obtido |
| URL da lista de e-mails | Opcional; usado para obter vários e-mails |
| scopes | Separados por espaços, por ex. `read:user user:email` |
| Mapeamento de campos | Qual chave do JSON deles é o ID único / e-mail / nome de exibição / avatar |
| Método de autenticação do token | `post` (padrão) ou `basic` |

**O URL de callback tem um formato fixo dentro do site**; é apresentado em tempo real na página de administração, com um botão de copiar:

```
https://o-seu-site/auth/<slug>/callback
```

Introduza-o na secção de administração da aplicação da outra parte. Tem de coincidir **byte a byte**, incluindo http/https e a barra no final.

## Predefinições

Os URL e o mapeamento de campos dos quatro fornecedores estão predefinidos em `config/identity-providers.php` e são preenchidos ao criar um novo na secção de administração. Editar este ficheiro só afeta os valores iniciais **ao criar**; o que já foi criado na secção de administração segue a base de dados.

| Predefinição | Notas sobre o mapeamento de campos |
| --- | --- |
| GitHub | `subject_field: id`; o e-mail tem de ser obtido à parte através de `emails_url` |
| Google | Tem `email_verified` |
| Microsoft | Usa `sub` como ID, não `id` |
| CaelLabID | `avatar` é um caminho relativo dentro do site; é preciso acrescentar um prefixo |

## O que o mapeamento de campos significa na prática

O JSON que devolvem tem este aspeto (exemplo):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

O mapeamento preenche-se assim:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- O `subject_field` é o **ID único** e tem de ser estável, sem mudar. Usar o e-mail como ID é um erro — os e-mails mudam.
- Deixar o `email_verified_field` vazio significa **confiar no e-mail devolvido por eles**. Se tiverem uma marca de verificação (por exemplo, `email_verified: true`), preencha-o — caso contrário, um e-mail não verificado também pode ser fundido automaticamente numa conta existente, o que abre uma porta à usurpação de identidade.
- Quando um campo é um **caminho com pontos**, é lido de forma aninhada (como `user.email`); veja as dicas na página de administração.

## Só são fundidos e-mails verificados

Quando o e-mail do fornecedor está **verificado** e coincide com o e-mail verificado de uma conta no site, é fundido nessa conta; caso contrário, é criada uma nova.

Esta regra decide se o e-mail pode ser usado como identidade entre sites:

- Verificado → é a mesma pessoa, fundir.
- Não verificado → pode ter sido registado por outra pessoa; criar conta separada, não fundir.

## Desassociação e conflitos

Os utilizadores podem desassociar uma identidade de terceiros em "Definições". Depois de desassociar, a conta continua a existir; apenas já não é possível iniciar sessão por essa via.

Uma conta pode ser associada a vários fornecedores. Se duas identidades apontarem para o mesmo e-mail, mas uma delas nunca foi verificada, cada uma recebe a sua própria conta — é o comportamento esperado.

## Armadilhas com fornecedores personalizados

- **PKCE**: se o fornecedor exigir PKCE (`S256`), assinale a opção ao criar na secção de administração; o Nomen gera e verifica o verifier por si próprio.
- **Método de autenticação do token**: o GitHub usa `post`; alguns serviços só aceitam `Authorization: Basic`. Se for preenchido mal, o sintoma é `invalid_client`.
- **Separador de scopes**: a grande maioria usa espaços. Alguns serviços querem vírgulas; nesses casos é preciso uma implementação personalizada.
- **O URL de dados do utilizador precisa de token**: o Nomen envia automaticamente `Authorization: Bearer <token>`.
- **O que é devolvido não é JSON**: alguns serviços devolvem um formato de formulário ou exigem um cabeçalho `Accept` específico; nesses casos é preciso escrever um adaptador à parte.

## Resolução de problemas

Quando o fluxo de início de sessão fica bloqueado, veja primeiro em que domínio o navegador parou:

| Onde para | Significado |
| --- | --- |
| O domínio deles | Assunto do lado deles: a conta não iniciou sessão, a aplicação não está autorizada ou o URL de callback não foi registado |
| O `/auth/<slug>/callback` do seu site com 500 | Erro no mapeamento de campos ou na troca de token; consulte o registo de erros |
| De volta ao `/login` do seu site, sem iniciar sessão com sucesso | O `state` no callback não coincide, ou a lógica de criação de utilizador rejeitou (o e-mail foi bloqueado por uma política) |

O registo conterá o código de estado e o corpo de erro devolvidos por eles; **não inclui tokens**.

## Lista de verificação

- [ ] O URL de callback foi introduzido byte a byte na secção de administração deles
- [ ] O `subject_field` usa um campo estável
- [ ] O `email_verified_field` foi preenchido (se eles o fornecerem)
- [ ] Os scopes pedem o e-mail (caso contrário não o vai obter)
- [ ] Este fornecedor está ativado na secção de administração
- [ ] Iniciou sessão uma vez com uma conta nova através deles; confirmou que tanto a criação de conta como o início de sessão funcionam
