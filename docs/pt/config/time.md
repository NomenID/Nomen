# config/time.php

> Esta página é gerada por `code-scripts/docgen.php`; gere-a novamente depois de alterar o código — as edições manuais serão sobrescritas.
>
> Fonte: `config/time.php`

Hora e fuso horário: o fuso do site (nome IANA ou offset fixo), se os usuários podem escolher o próprio fuso horário, o fuso de origem usado para converter dados antigos em UTC e um callback `resolver` para regras especiais. O banco de dados sempre armazena UTC.

4 itens no total.

## Itens de configuração

| Chave | Variável de ambiente | Padrão | Descrição |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Durante uma atualização, os dados antigos são convertidos para UTC uma única vez usando este fuso. Defina-o antes de atualizar um site existente para o fuso que os dados antigos realmente usavam; instalações novas não exigem atenção. Vazio = usar `timezone` primeiro; se ainda for o UTC padrão, o fuso padrão anterior ao início do PHP é usado como reserva. Quando o fuso do servidor MySQL e o do PHP diferirem, isso deve ser escrito explicitamente. Antes da conversão, o banco de dados é submetido a backup automaticamente e um marcador é registrado em `app_meta`; é executado apenas uma vez. |
| `resolver` | — | null | Regras de fuso horário personalizadas: recebe o momento UTC atual e retorna um `DateTimeZone` ou um nome de fuso / string de offset. Adequado para lógica baseada em datas históricas ou DST incomum; ao retornar null / um valor inválido, recai em `timezone`. |

