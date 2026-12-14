<h1>Tarefas agendadas</h1>

Uma linha de crontab no servidor chama o núcleo a cada minuto; o que de fato é executado é decidido pelo intervalo que cada tarefa declara para si mesma.

## Configuração

Adicione uma linha ao crontab, substituindo o caminho pela raiz do site:

```bash
* * * * * php /www/wwwroot/example.org/bin/nomen schedule run >/dev/null 2>&1
```

Painel BT: Tarefas agendadas → Script Shell → uma vez por minuto, comando `php /www/wwwroot/.../bin/nomen schedule run`. A versão do PHP escolhida no painel deve ser a mesma do site; quando o comando `php` não estiver no PATH, escreva o caminho completo (`/www/server/php/83/bin/php`).

Após configurar, aguarde um minuto — no painel administrativo, "Configurações → Tarefas agendadas", o horário do heartbeat aparece; se não tiver rodado, mostra quando foi o último heartbeat.

## O que acontece sem configurar

O site continua funcionando normalmente. Sem cron, as tarefas não rodam no horário: o sitemap do Pages volta a ser calculado sob demanda, e as tarefas registradas por plugins exigem que o administrador do site clique em "Executar agora" no painel administrativo. Os recursos não desaparecem sem cron — apenas ficam desatualizados.

## De onde vêm as tarefas

- Núcleo: `core.tick`, uma vez por minuto, não faz nada por si só — seu `last_run_at` é o sinal de saúde do cron.
- Núcleo: `update.check` é chamado a cada hora, mas se ele verifica de fato é decidido por `config/autoupdate.php` (`interval` / `check_at`) em [Atualização automática](auto-update.nomen); com o interruptor administrativo desligado, ele só verifica, não instala.
- Plugins: registram um hook `schedule.tasks`; veja [Referência de hooks](../hooks/index.nomen).

Os ids das tarefas contêm pontos (`pages.sitemap`); para o mesmo id, vale o primeiro registrado, e tarefas do núcleo não podem ser deslocadas por plugins.

## Ver o status / executar manualmente

```bash
php bin/nomen schedule list
```

Ele lista o intervalo de cada tarefa, o último / próximo horário de execução, o número de falhas e a linha de crontab a adicionar. O painel administrativo "Configurações → Tarefas agendadas" mostra os mesmos dados; "Executar agora" apenas coloca a tarefa na fila para o próximo heartbeat — não a executa dentro da requisição web.

## Comportamento

- Antes de rodar, ele ocupa uma linha de bloqueio em `scheduled_tasks`, mantida por no máximo 10 minutos; se dois processos iniciarem no mesmo minuto, apenas um é executado.
- Um `schedule run` roda por no máximo 45 segundos; as tarefas restantes esperam o próximo minuto (`NOMEN_SCHEDULE_BUDGET` é ajustável).
- Uma tarefa com falha apenas registra `last_error` e o número de falhas — ela não é desativada automaticamente nem faz o site exibir erro.
- Tarefas perdidas não são compensadas: após um dia de inatividade, uma tarefa roda uma vez e depois volta a cronometrar pelo próprio intervalo.
- `daily_at` é calculado no fuso horário do PHP (`date_default_timezone_get()`), não em UTC.

## A tabela

`scheduled_tasks`, criada por `php bin/nomen upgrade`. As colunas de tempo são timestamps Unix. Para pausar temporariamente uma tarefa, coloque o `next_run_at` dela bem longe no futuro (digamos, um ano) — o heartbeat só preenche linhas ausentes, não altera esse valor; excluir a linha inteira faz o próximo heartbeat recriá-la, tratada como "vencida agora".

## Relação com a fila de e-mail

As novas tentativas de e-mails de notificação ainda passam pelo processo residente `scripts/mail-drain.php` (veja a seção "E-mail" da [documentação de instalação](../install.nomen)), não por este agendador.
