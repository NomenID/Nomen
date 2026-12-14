<h1>Família e tutela</h1>

Pensado para contas de menores: um grupo familiar, vários tutores e as contas tuteladas. **Desativado por padrão**; para usar, ative `guardians` em `app.features` em `config/installed.php` (ou `FEATURE_GUARDIANS=1`).

## O que aparece depois de ativado

| Capacidade | Descrição |
| --- | --- |
| Verificação da idade de consentimento | no registo, decide-se pelo país se a conta é de um menor (`config/consent-age.php`) |
| Consentimento dos responsáveis | uma conta de menor tem ou um e-mail verificado, ou a confirmação de um responsável (`consent_at`) |
| E-mail do responsável | o endereço de um responsável pode receber os e-mails de confirmação pela criança |
| Página da família | `/family`: gerir membros, convites e o fim de relações |

A tabela de idades é por país; países não listados usam `default` (16). Os valores são uma decisão de produto; a base legal está escrita em `config/consent-age-sources.php`.

## Dados

```
family_groups    grupos familiares (têm um unid)
family_members   membros: quem é tutor de quem, estado do convite, se a relação foi encerrada
```

Uma conta de menor pertence a um grupo familiar; um tutor pode estar em vários grupos. **Encerrar uma relação não é apagar uma linha** — marca-se um momento, ficando um rasto de auditoria.

## Páginas e endpoints

| Caminho | Função |
| --- | --- |
| `/family` | página da família: lista de membros, convites pendentes |
| `POST /family/invite-parent` | convidar um responsável |
| `POST /family/accept` | aceitar o convite |
| `POST /family/guardian/add` | adicionar um tutor |
| `POST /family/child/create` | criar uma conta de criança |
| `POST /family/child/profile` | o responsável altera o sexo / a data de nascimento da criança |
| `POST /family/claim`, `/claim/send` | reivindicação (vincular a conta da criança à família atual) |
| `POST /family/leave` | sair do grupo familiar |
| `POST /family/release` | encerrar a relação de tutela |
| `POST /family/child/reset`, `/reset/send` | repor a senha da criança |
| `GET /family/child/status` | estado da conta da criança |

## Relação com a barreira de verificação

Após entrar, a “barreira de verificação de e-mail” deixa passar dois casos:

1. `users.email_verified = 1` (o e-mail próprio da conta está verificado);
1. `FamilyHelper::guardianConfirmed($userId)` é verdadeiro (um responsável confirmou).

Uma conta de criança pode, portanto, não ter e-mail nenhum e mesmo assim chegar ao uso normal pelo caminho do responsável. **Isto também significa que contas confirmadas por um responsável passam à frente da verificação de e-mail** — é intencional, senão os menores não conseguiriam usar o serviço.

## Verificar relações de tutela em plugins

Não escreva SQL próprio:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` tem também `childMembership()`, `guardianConfirmed()` e `createUnclaimedGroup()`.

## Armadilhas

- **O interruptor da funcionalidade só decide se está ligada ou desligada, não muda o resultado da avaliação**: depois de ligada, a idade de consentimento continua a ser calculada segundo `consent-age.php`; ligar a funcionalidade não afrouxa nada.
- **Uma conta de criança “sem e-mail” é um estado normal**: não assuma em plugins que toda conta tem e-mail.
- **E-mail do responsável e conta do responsável não são a mesma coisa**: um responsável pode não ter conta, ser apenas um endereço para receber correspondência.
- **O fim da tutela entra em vigor imediatamente**: depois disso, a conta de criança volta ao estado “tem de verificar o e-mail por si” e pode ser enviada para a página de ativação.
- **A tabela de idades de consentimento precisa de manutenção**: acompanhe as alterações da lei e, depois de mudar, reinicie (o PHP volta a ler os ficheiros de configuração).

## Lista de verificação

- [ ] `features.guardians` está ativado
- [ ] `consent-age.php` tem as idades dos países-alvo
- [ ] Os responsáveis conseguem receber e-mails de convite (SMTP funciona)
- [ ] Uma conta de criança pode ser confirmada por um responsável e depois usada normalmente
- [ ] O comportamento após o fim da tutela corresponde ao esperado
