# config/activity.php

> Esta página é gerada por `code-scripts/docgen.php`; gere novamente depois de alterar o código — edições manuais são sobrescritas.
>
> Fonte: `config/activity.php`

Acompanhamento da última atividade e lista online: limitação de escrita, o interruptor do cartão «Utilizadores online» no painel de administração e a janela de determinação de online (segundos). A tabela `user_activity` guarda apenas a última hora de atividade e o IP; não modifica o carimbo de data/hora dos perfis dos utilizadores.

3 itens no total.

## Itens de configuração

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Segundos entre escritas de última atividade para utilizadores autenticados. 0 = cada pedido; padrão 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Mostrar o cartão «Utilizadores online» no painel de administração. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Segundos dentro dos quais um batimento conta como online; padrão 900 = 15 minutos. |
