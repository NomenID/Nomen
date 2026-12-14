<h1>Desempenho e capacidade</h1>

O custo de uma requisição concentra-se principalmente em quatro coisas: inicialização do PHP e carregamento do framework, consultas ao banco de dados, templates e hooks, e serviços externos (Redis / busca / SMTP). Otimize nesta ordem: o retorno vai do maior para o menor.

## Meça primeiro

```bash
# 单次请求耗时（排除网络）
curl -s -o /dev/null -w '%{time_total}\n' -H 'Host: example.com' http://127.0.0.1/login

# 数据库：哪些查询最慢
mysql -e "SELECT * FROM performance_schema.events_statements_summary_by_digest
          ORDER BY SUM_TIMER_WAIT DESC LIMIT 10\G"
```

Log de consultas lentas do banco de dados (MySQL):

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
```

## opcache

O PHP precisa analisar todos os arquivos a cada requisição. O opcache mantém o resultado da compilação na memória — **é o item de melhor custo-benefício**.

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=2
```

`validate_timestamps=1` significa que uma alteração de arquivo passa a valer em até 2 segundos; **não é preciso reload na implantação**. Desativá-lo (`=0`) melhora um pouco o desempenho, mas toda alteração de código exige reload do PHP-FPM — se esquecer, fica "mudei mas não refletiu".

```bash
php -i | grep opcache
```

## Redis

Sessões e cache podem ir para o Redis. Se o Redis cair, há retorno aos arquivos, mas as gravações concorrentes do cache em arquivo ficam esperando lock umas das outras; em alta concorrência a diferença é nítida.

```bash
redis-cli -n <REDIS_DB> info stats | grep -E 'keyspace_hits|keyspace_misses'
```

Se a taxa de acerto ficar abaixo de 80% por muito tempo, o design das chaves de cache está errado (TTL curto demais, chaves fragmentadas demais); adicionar cache não adianta.

Ao compartilhar uma instância Redis, defina `maxmemory-policy` como `volatile-lru`. Com `noeviction`, as gravações são recusadas quando a memória está cheia: cache que não grava é só um miss, **mas sessão que não grava significa logout**. Cada site usa um `REDIS_DB` diferente; não amontoe tudo na mesma base.

## Banco de dados

| Problema | Sintoma | Tratamento |
| --- | --- | --- |
| Faltando índices | Páginas de listagem ficam cada vez mais lentas ao avançar | Crie índices conforme `WHERE` / `ORDER BY` |
| `LIKE '%palavra%'` | Busca lenta (mecanismo padrão do plugin de busca) | Acima de dez mil páginas, troque por Meilisearch |
| `COUNT(*)` em tabelas grandes | Total de páginas lento | Guarde o total em cache ou mude para "tem mais" |
| Consultas N+1 | Centenas de consultas nas páginas de listagem | Traga tudo de uma vez com um único `IN (...)` |

Verifique se os índices estão realmente sendo usados:

```sql
EXPLAIN SELECT * FROM pages WHERE slug = 'start'\G
```

Se `type` for `ALL`, é varredura completa da tabela.

## Disco: leitura aleatória e leitura/gravação sequencial são coisas diferentes

Em dois discos da mesma máquina, a gravação sequencial pode ser rápida nos dois, **mas a leitura aleatória pode variar dezenas de vezes**:

| Cenário | Onde colocar |
| --- | --- |
| Logs, backups, arquivos mortos | Disco lento não tem problema (gravação sequencial) |
| Banco de dados, índices de busca | Precisa ser disco rápido (leitura aleatória intensa) |

Dados medidos: ao colocar o índice do Meilisearch em um disco lento, a mesma consulta foi de **60 ms para 9645 ms**; ao voltar para o disco rápido, retornou imediatamente a 46 ms.

Para medir a velocidade real de um disco (**`iflag=direct` é obrigatório**; sem ele, você lê apenas o page cache e os dois discos parecem rapidíssimos):

```bash
dd if=/dev/sdX of=/dev/null bs=1M count=200 iflag=direct
```

Não confie em `/sys/block/*/queue/rotational`: em máquinas virtuais esse valor costuma estar invertido.

## Memória

**Não julgue pelo `used` do `free` nem pela soma dos RSS do `ps`**: bibliotecas compartilhadas e opcache são contados repetidamente, inflando o número em duas a três vezes.

```bash
# 真实占用：每个进程的 Pss 累加
for f in /proc/*/smaps_rollup; do awk '/^Pss:/{s+=$2} END{print s}' "$f"; done \
  | awk '{t+=$1} END{print t/1024 " MB"}'

# 压力：看 avg300，不是看瞬时
cat /proc/pressure/memory
```

`full avg300` acima de 10 é que é pressão real. Se o uso de swap está alto mas `so` do `vmstat` é 0, são apenas páginas frias deixadas por um pico histórico; **não use `swapoff -a` para limpá-las** — quando a memória disponível não comportar essas páginas, ocorre OOM na hora.

## Concorrência

`pm.max_children` do PHP-FPM determina o limite de concorrência. Valor de experiência:

```
max_children ≈ 可用内存(MB) / 单进程实际占用(MB) - 余量
```

A ocupação real por processo é calculada por Pss (não RSS). Grande demais → memória esgotada; pequeno demais → requisições na fila (502 / 504).

## Artefatos do frontend

`public/assets/dist/` contém o JS/CSS já construído. O pacote de lançamento já o inclui; não é preciso construir no local.

- Alterou o código-fonte em `frontend/`, precisa de `npm run build`.
- Os recursos estáticos têm `?v=`; se alterou, troque o número da versão.
- Não exclua `dist/` do backup achando que "dá para reconstruir, então não precisa cuidar" — o servidor não tem node instalado e não dá para reconstruir.

## Referência de capacidade

| Escala | Recomendação |
| --- | --- |
| Centenas de usuários, milhares de páginas | Uma máquina 2C4G + SQLite ou MySQL, cache em arquivo basta |
| Dezenas de milhares de usuários, cem mil páginas | 4C8G + MySQL + Redis, busca no Meilisearch (disco rápido) |
| Acima disso | Banco de dados e busca em máquinas separadas, CDN na frente |

**Meça primeiro, depois aumente a capacidade**. Mais memória e um disco rápido costumam ser mais eficazes do que mudar a arquitetura, e "adotar microsserviços" nessa escala não traz retorno.
