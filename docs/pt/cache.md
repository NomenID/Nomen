<h1>Cache</h1>

O cache é uma camada de aceleração, não um armazenamento de dados. **Se o cache cair, a página não deve apresentar erro — apenas fica mais lenta.**

## Quatro backends

No painel "Configurações" → "Cache":

| Valor | Descrição |
| --- | --- |
| `auto` (padrão) | Redis se disponível; caso contrário, arquivos |
| `redis` | Força o Redis; se indisponível, volta para arquivos |
| `file` | Arquivos, em `data/cache/` |
| `db` | Tabela do banco `cache_items` |

O número do banco do Redis vem de `redis.db` em `config/app.php`; `REDIS_DB` em `.env` pode sobrescrevê-lo. Quando vários programas rodam no mesmo Redis, **atribua um banco diferente a cada site**: com o mesmo número de banco, o prefixo na chave só evita a exclusão acidental, mas não impede que operações como `SCAN` e `DBSIZE` enxerguem as chaves umas das outras.

Plugins podem registrar seu próprio driver:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

O driver implementa `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; em caso de não encontrado, retorna `null`). Para suportar a limpeza em um clique no painel, implemente também `flush()` de `Nomen\Src\Cache\Flushable` — **apague apenas as suas chaves**.

## Cadeia de fallback

```
backend selecionado → file → none
```

Cada fallback escreve uma entrada `[cache] ... indisponível` no log de erros. `none` não é um estado de erro: tudo funciona normalmente, só que a consulta é real a cada vez.

**Por que voltar para arquivos em vez de desistir**: o cache em arquivos não tem dependências externas e dificilmente falha. Se o Redis cair, o site não deve cair junto.

## O que está em cache agora

| Conteúdo | Chave | TTL |
| --- | --- | --- |
| Página de versão `/special/version` | `special:version:<locale>` | 60 segundos |
| Verificação da "última versão estável" | `update_check.latest` | 30 minutos |
| Lista de páginas do Pages | `pages:v<geração>:all:<public\\|drafts>` | 10 minutos |
| HTML do conteúdo do Pages + sumário | `pages:md:v<versão>:<hash do conteúdo>` | 7 dias |
| Resultados de busca (com o plugin search) | `search:<sha1>` | `cache_ttl`, 300 segundos por padrão |

A página de versão precisa ler os manifestos e arquivos de licença de plugins e skins; 60 segundos de cache bastam para evitar escaneamentos repetidos. **A chave inclui o locale**: antes ele faltava, e ao trocar o idioma a página inteira ficava em inglês (corrigido na 1.3.5).

O cache de conteúdo do Pages usa como chave o **hash do conteúdo**: mudar uma letra já gera uma chave nova, e os itens antigos expiram sozinhos.

## Como invalidar ao alterar conteúdo

Criar, editar, excluir, importar e mudar o menu de páginas no Pages chamam `Cache::bump('pages')`: o número da geração sobe em 1, e todas as chaves antigas `pages:v<geração>:*` deixam de ser acertadas imediatamente — não é preciso procurá-las uma a uma. O TTL é só uma rede de segurança.

Se um plugin quiser cachear um grupo de dados que se invalida inteiro a cada alteração, faça o mesmo:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// após alterar os dados
Cache::bump('bookmarks');
```

## Limpar o cache

No painel "Configurações" → "Cache" → "Limpar cache". Só são limpas as chaves sob o **prefixo deste site**:

- Arquivos: apague `data/cache/*.cache`
- Banco de dados: esvazie `cache_items`
- Redis: encontre via `SCAN` as chaves `nomen:cache:<hash do site>:*` e apague-as — **não é `FLUSHDB`**: o mesmo banco pode ter outros programas

Se o backend de um driver de plugin não implementar `Flushable`, o painel avisa que não é suportado — não finge que limpou.

O equivalente na linha de comando:

```bash
# cache em arquivos
rm -rf data/cache/*

# Redis: limpar só o prefixo deste site (número do banco em REDIS_DB no .env)
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<hash do site>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

Quando é preciso limpar:

- Depois de atualizar o programa, a página de versão ainda mostra o número antigo (esperar 60 segundos também resolve).
- Os manifestos de plugins / skins mudaram, mas a página de versão não mudou.
- O backend de cache mudou e o cache antigo em arquivos não é mais lido (pode apagar `data/cache/` manualmente).

## Capacidade e reutilização

O cache não deve derrubar o site por estar "cheio". Cada uma das três camadas tem seu próprio limite:

| Backend | Forma de reutilização |
| --- | --- |
| `file` | A cada gravação há 1/50 de chance de arrumação: primeiro remove arquivos expirados; acima de `file_max_mb` remove os mais antigos até 80% |
| `db` | Ao gravar, remove linhas expiradas; itens acima de 8 MB não são cacheados |
| `redis` | Cada item tem TTL e expira pelo próprio Redis; itens acima de 8 MB não são cacheados |

**A `maxmemory-policy` do Redis é um parâmetro de nível de instância — não olha prefixos nem bancos.** Se a instância estiver com `noeviction`, quando a memória encher todas as gravações falham (falha de escrita no cache é só um não-encontrado, mas falha de escrita na sessão significa ser deslogado). O prefixo garante que "ao limpar, apagamos só o nosso", mas não garante que "ao encher, só o nosso é descartado". Em uma instância compartilhada, defina a política como `volatile-lru` (descarta apenas chaves com TTL) ou suba uma instância Redis separada para este site.

## Itens de configuração

| Item | Local |
| --- | --- |
| Escolha do backend | `site_settings.cache.backend`, painel "Configurações" |
| Limite do cache em arquivos | `cache.file_max_mb` em `config/app.php` (padrão 64), ou variável de ambiente `CACHE_FILE_MAX_MB` |
| Conexão Redis | a seção `redis` em `config/app.php`, `REDIS_*` em `.env` |
| Diretório do cache em arquivos | `data/cache/` |

Se a conexão com o Redis falhar, a sessão também cai em fallback (`[Session] Redis indisponível, voltando ao armazenamento em arquivos`) — são duas decisões independentes.

## Uso em plugins

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Quatro regras:

- **A chave deve ter prefixo e dimensão suficientes** (`bookmarks:top` em vez de `top`). Vários plugins compartilham o mesmo espaço de cache.
- **Defina o TTL por "quanto tempo dá para aceitar dados antigos"**, não "quanto mais, melhor".
- **Não coloque em cache o que "precisa ser em tempo real"**: saldo, checagem de permissões e contadores de rate limit não devem passar pelo cache.
- **Quando um grupo de dados se invalida junto, use `generation` / `bump`**; não chame `forget` item a item ao salvar — esquecer um é dado velho para sempre.

## Armadilhas

- **Locale faltando na chave**: em sites multilíngues aparece "página inteira em inglês" — esse tipo de bug é difícil de reproduzir (só aparece ao trocar o idioma).
- **Misturar Redis e arquivos**: depois de trocar o backend, chaves antigas não são lidas; não conte com "ao voltar, ainda acerto".
- **Usar cache como armazenamento**: o que some após uma limpeza não deve ser fonte de dados.
- **Duas cópias do mesmo cache**: não cacheie os mesmos dados uma vez no núcleo e outra no plugin — a lógica de invalidação vai desalinhar mais cedo ou mais tarde.

## Lista de verificação

- [ ] Produção usa Redis ou `auto`
- [ ] Cada programa no mesmo Redis usa um banco diferente
- [ ] Em instância Redis compartilhada, a política não é `noeviction`
- [ ] Ao limpar o cache, limpa-se apenas o prefixo deste site
- [ ] Chaves escritas por plugins têm prefixo e TTL
- [ ] O diretório de cache tem monitoramento (o cache em arquivos tem limite, mas o próprio disco também precisa de olho)
