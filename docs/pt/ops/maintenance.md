<h1>Manutenção diária</h1>

Listado por frequência. Cada item pode ser confirmado com um único comando, sem depender da memória.

## Diariamente (ou quando um alerta disparar)

```bash
# 站点活着
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/

# 错误日志有没有新的
tail -50 /www/wwwlogs/example.com.error.log | grep -E '\[nomen\]|\[Plugins\]|\[SECURITY\]'

# 磁盘
df -h /
```

## Semanalmente

```bash
# 备份有没有真的生成（不是看脚本退出码，是看文件大小）
ls -lh /backup/nomen-*.sql.gz | tail -3

# 数据库大小
mysql -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024) AS mb
          FROM information_schema.tables WHERE table_schema='<库>' GROUP BY 1;"

# 日志目录
du -sh /www/wwwlogs/
```

O critério de um backup é «poder ser restaurado», não «o arquivo existir». Faça um exercício de restauração pelo menos uma vez por mês (veja [Backup e restauração](../integrate/backup-restore.nomen)).

## Mensalmente

| Item | Como verificar |
| --- | --- |
| Validade do certificado | `echo \\| openssl s_client -connect example.com:443 2>/dev/null \\| openssl x509 -noout -dates` |
| Atualização da base GeoIP | Baixe o mmdb de novo (o GeoLite2 é atualizado semanalmente; sem atualizar, a localização de cidades fica imprecisa) |
| Crescimento do log de atividades | `SELECT COUNT(*) FROM activity_logs;` se estiver grande demais, arquive por período |
| Segurança das dependências | `composer audit` (se houver composer) |
| Consultas lentas | Veja se apareceu algo novo no `slow_query_log` |

## Trimestralmente

- **Exercício de restauração**: restaure um backup em um ambiente de teste; só passa se você conseguir entrar.
- **Revisão de permissões**: `SELECT id, unid, username, role FROM users WHERE role='admin';` revogue o que deve ser revogado.
- **Limpeza de tokens**: os `oauth_access_tokens` / `oauth_refresh_tokens` expirados podem ser excluídos.
- **Atualização de plugins**: `php bin/nomen plugins list` para ver se algum foi ignorado por requisitos de versão.

## Rotação de logs

Sem rotação, os logs vão encher o disco mais cedo ou mais tarde.

```
/www/wwwlogs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    missingok
    notifempty
    create 640 www www
}
```

Cubra tanto os logs de erro do PHP-FPM quanto os logs do nginx. **Depois de alterar, execute `logrotate -d` em modo simulação uma vez** para confirmar que os arquivos foram correspondidos.

## O que o monitoramento deve acompanhar

| Métrica | Normal | Limite de alerta |
| --- | --- | --- |
| Código de status HTTP | 2xx/3xx | 5xx aparecendo em sequência |
| Tempo de resposta | \< 500ms | \> 2s por 1 minuto contínuo |
| Pressão de memória `full avg300` | \< 5 | \> 10 |
| Pressão de E/S `full avg300` | \< 10 | \> 20 |
| Uso de disco | \< 80% | \> 90% |
| Conexões com o banco de dados | estável | perto do limite |

Para sondas externas, o recomendado é mirar um endereço que **realmente renderize PHP** (por exemplo, `/special/version`), que reflete melhor o estado real do que a página inicial estática.

## Atualização do programa

```bash
git fetch && git log --oneline HEAD..origin/main   # 先看改了什么
# 备份 → 替换文件 → php bin/nomen upgrade → plugins migrate → 验证
```

O procedimento completo e as exclusões estão em [Instalação / atualização](../install.nomen) e [Compatibilidade e atualização](../internals/compatibility.nomen).

## Questões sazonais

- Antes do início das aulas / de um evento, verifique a capacidade; não deixe para expandir no próprio dia do evento.
- Anote as datas de expiração do domínio e do certificado no calendário.
- Antes de passar a manutenção adiante (inclusive para a sua própria memória daqui a três meses), escreva «qual máquina, qual diretório, onde estão os backups».
