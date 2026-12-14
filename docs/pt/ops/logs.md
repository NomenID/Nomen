<h1>Logs e monitoramento</h1>

Quando algo dá errado, o que vale mais são os logs. Os logs do Nomen têm três camadas: nginx, PHP-FPM e aplicação.

## Onde ficam

| Log | Localização (painel BT) | Conteúdo |
| --- | --- | --- |
| acesso nginx | `/www/wwwlogs/<域名>.log` | Por requisição: IP, UA, código de status, tempo |
| erro nginx | `/www/wwwlogs/<域名>.error.log` | Timeouts de upstream, crashes de PHP |
| PHP-FPM | Igual (`error_log` aponta para ele) | `[nomen]` / `[Plugins]` / `[SECURITY]` |
| Aplicação | Igual | Saída de `error_log()` |

Sem o painel BT: veja `error_log` no `php.ini` e as diretivas `access_log` / `error_log` do nginx.

## Convenções de prefixo

| Prefixo | Origem | Vale agir? |
| --- | --- | --- |
| `[nomen]` | Erros do núcleo; 500 trazem um código de 8 caracteres | Sim |
| `[Plugins]` | Falhas ao carregar plugins / registrar hooks | Sim |
| `[SECURITY]` | Coisas como pepper não configurado | **Deve** |
| `[Session]` / `[redis]` / `[cache]` | Fallbacks de backend | Às vezes |
| `[GeoIP]` | Biblioteca ausente / falhas de análise | Ignorar |

```bash
grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]' <域名>.error.log | tail -30
```

## Como investigar um erro do usuário

O usuário te dá um código de 8 caracteres (o exibido na página):

```bash
grep '3f9a1c7e' <域名>.error.log
```

Códigos só existem para erros acima de 500; 4xx não gera um (isso é uma rejeição normal).

Sem código? Dê um momento no tempo mais o endereço da página:

```bash
grep 'GET /admin/users' <域名>.log | tail -20
grep '07:5[0-9]' <域名>.error.log | tail -20
```

## O que o log de acesso mostra

```bash
# 今天 5xx 的请求
awk '$9 >= 500' <域名>.log | tail -20

# 请求最多的 IP
awk '{print $1}' <域名>.log | sort | uniq -c | sort -rn | head

# 最慢的请求（$request_time 是最后一列，格式看你的 log_format）
awk '{print $NF, $7}' <域名>.log | sort -rn | head
```

**Atenção ao log\_format do nginx**: o formato padrão não tem tempo; adicione `$request_time` você mesmo no vhost.

## O que não esperar dos logs

- **O log de erros do PHP pode estar desligado**: com `display_errors=Off` e `log_errors=Off` nada é gravado. Verifique com `php -i | grep log_errors`.
- **Logs de CLI e FPM não são o mesmo lugar**: erros de `php bin/nomen` vão para stderr, não para os logs do nginx.
- **`error_log()` escreve no error\_log do PHP**, não num arquivo da própria aplicação. Para separá-los, use `error_log($msg, 3, '/path')`.

## Monitoramento

Se sondas externas bastam, não instale um monte de agentes. No mínimo:

1. **Sonda HTTP**: acerte um endereço que realmente renderiza PHP (`/special/version`), uma vez por minuto, alerta após 3 falhas seguidas.
1. **Disco**: alerta acima de 85%.
1. **Certificados**: alerta 14 dias antes do vencimento.
1. **Backups**: alerta quando um arquivo fica mais de 26 horas sem atualização.

Se você mesmo hospeda Uptime Kuma, os dados de heartbeat ficam no MySQL (não no SQLite). Para consultar o último status:

```sql
SELECT m.name, CONVERT_TZ(h.time,'+00:00','+08:00') AS t,
       CASE h.status WHEN 1 THEN 'UP' WHEN 0 THEN 'DOWN' ELSE h.status END AS st,
       h.ping, h.msg
FROM uptimekuma.heartbeat h
JOIN uptimekuma.monitor m ON m.id = h.monitor_id
WHERE h.id IN (SELECT MAX(id) FROM uptimekuma.heartbeat GROUP BY monitor_id);
```

Quando cair, veja primeiro a **linha do tempo** (a que horas, quais sites, por quê) — mais confiável do que amostrar você mesmo repetidamente.

## Retenção e privacidade

- Logs de acesso contêm IPs e UAs — são dados pessoais; escreva o período de retenção na política de privacidade.
- **Não registre tokens, senhas ou códigos de e-mail**. Depois de depurar, lembre de remover a linha do `error_log`.
- Logs compactados retidos por 14 dias bastam para achar problemas recentes; para tendências de longo prazo, olhe o monitoramento, não os logs.

## Lista de verificação

- [ ] `log_errors` está ligado e erros têm onde cair
- [ ] Rotação de logs configurada e `logrotate -d` testado em modo simulação
- [ ] Códigos 500 são encontráveis nos logs
- [ ] Existe sonda HTTP e ela atinge uma página dinâmica
- [ ] Não há valores sensíveis nos logs
