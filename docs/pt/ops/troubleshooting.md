<h1>Solução de problemas</h1>

Procure pelo sintoma. Cada item diz «o que ver primeiro» e «como confirmar» — não reinicie logo de cara.

## O site não abre

Primeiro distinga se é a **camada de rede** ou a **camada de aplicação**.

```bash
# 1. TCP 通不通（HTTP 端口和 SSH 端口各试一个）
nc -zv example.com 443
nc -zv example.com 22

# 2. HTTP 有没有响应（用 GET，不要用 HEAD）
curl -s -o /dev/null -w '%{http_code}\n' https://example.com/
```

| Resultado | Avaliação |
| --- | --- |
| TCP não funciona em nenhum | É problema da máquina ou da rede, não do Nomen |
| TCP funciona, HTTP não responde | A camada de aplicação está entupida: PHP-FPM no limite, banco inacessível |
| HTTP responde, mas 5xx | Veja os logs de erro, veja «500» abaixo |

**TCP funciona, mas a autenticação SSH trava**: a máquina pode estar sobrecarregada (a CPU não é obtida, nem o sshd responde). Não tente de novo; confira a cada um ou dois minutos e prepare o acesso pelo painel / console.

## 500

1. Há um código de 8 dígitos na página (`[3f9a1c7e]`), `grep` nele.
1. Nos logs aparecem o tipo de exceção, o arquivo e o número da linha.

```bash
grep '3f9a1c7e' /www/wwwlogs/example.com.error.log
```

Causas comuns:

| O que aparece no log | Causa |
| --- | --- |
| `SQLSTATE` | Banco inacessível / banco não existe / permissões |
| `Class "..." not found` | O prefixo de autoload do plugin não bate com o namespace |
| `Undefined variable` / chamada de método em `null` | Falta uma variável de template (mais fácil acontecer em override de skin) |
| `Allowed memory size exhausted` | Memória insuficiente; veja se alguma query está puxando demais |

Ligue temporariamente os erros detalhados: `APP_DEBUG=1` no `.env`, e **volte para 0 imediatamente depois de verificar**.

## 404

| Sintoma | Causa |
| --- | --- |
| Só a página inicial abre, todo o resto 404 | Falta `try_files` no nginx |
| Endereço de diretório (`/w/`) dá 404 | Falta `$uri/` no `try_files` |
| Página de plugin dá 404 | Plugin não ativado, ou rota não registrada (status via `plugins list`) |
| `/special/*` dá 404 | Slug errado, ou plugin não carregado |
| Página tem conteúdo, mas status 404 | A regra de arquivos sensíveis do painel bloqueia pela extensão; veja as regras de bloqueio do nginx |
| Teste acusa 404 com o site vivo | Testou com `curl -I` (HEAD): a rota só registra GET, HEAD sempre 404. Para verificar use `curl -s -o /dev/null -w '%{http_code}'`; `-I` só para os cabeçalhos de cache de arquivos estáticos |

## CSS / scripts do plugin sumiram todos

Sintoma: a página abre, mas o CSS e o JS do plugin não carregam (ícones desalinhados, interação morta).

Causa: o vhost tem um bloco de regex como `location ~ .*\.(js|css)?$` que procura `/plugin-assets/xxx.css` no disco antes do PHP; se não acha, devolve 404.

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}
```

A correspondência de prefixo `^~` tem prioridade sobre regex. Depois de adicionar, `nginx -t` e então `reload`.

## Sempre 302 para /activate

A conta não tem nenhum e-mail verificado.

- Cadastro próprio: receba o e-mail de ativação, ou reenvie.
- E-mail trocado sem verificar: aquele registro em `user_emails` tem `verified = 0`.
- Conta de criança: a confirmação dos pais (`consent_at`) também vale como aprovada; verifique `family_members`.

## Sempre 302 para /recovery/secure

A conta está em «modo de recuperação» (a correção de segurança não foi concluída).

```sql
SELECT id, status, recovery_token_used_at FROM account_recovery_requests
WHERE user_id = <id> ORDER BY id DESC LIMIT 3;
```

É liberado quando o fluxo de recuperação termina (`status = completed`). Se travar, veja se o token foi usado mas o fluxo não foi concluído.

## Não consegue entrar

| Sintoma | Causa |
| --- | --- |
| Senha correta, mas avisa erro | O pepper mudou (banco e `installed.php` não são o mesmo par) |
| Senha correta, mas volta sempre para o login | Cookie limpo, `session_name` mudou, cross-domain |
| Código de verificação em duas etapas correto, mas volta | `two_factor_pending_ttl` curto demais, ou o armazenamento de sessão não é gravável |
| Administrador não entra no painel | `users.role` não é `admin`; `php bin/nomen user:promote <用户名>` |
| Todos os cinco métodos desligados | `php bin/nomen auth:reset` |

## Não recebe e-mails

1. `smtp.host` está vazio? (vazio = não envia nada, e **a página ainda mostra sucesso**).
1. Procure `SMTP` nos logs de erro.
1. Teste separado pela linha de comando: `swaks ...` (ver [SMTP](../integrate/smtp.nomen)).
1. Spam do destinatário: confira SPF / DKIM / DMARC.

## Conteúdo mudou, mas a página ainda é antiga

Percorra nesta ordem:

1. **Camada PHP**: opcache ligado e checagem de timestamp desligada → reload do PHP-FPM.
1. **Cache**: `data/cache/` ou Redis (página de versão 60 segundos, checagem de atualização 30 minutos).
1. **CDN**: `curl -skI -A 'Mozilla/5.0' <url>` e veja `cf-cache-status`. `HIT` é cache; acrescente um `?v=1` inútil para contornar e verificar.
1. **Navegador**: refresh forçado (Ctrl+F5).

Arquivos estáticos (CSS/JS) alterados precisam de outro `?v=`, senão nem o navegador nem o CDN vão buscar a versão nova.

## Upload falha

| Sintoma | Causa |
| --- | --- |
| Avisa sucesso, mas o arquivo não muda | `public/assets/...` não gravável (dono não é `www`) |
| 413 | `client_max_body_size` do nginx pequeno demais |
| Só o avatar falha | Falta GD / fileinfo; o upload degrada automaticamente para «preencher link» |
| Upload de documentos comprobatórios falha | Limite de 1 MB por imagem, no máximo 5 |

```bash
chown -R www:www public/assets
chmod -R 775 public/assets/avatars public/assets/recovery public/assets/develops
```

## Ficou lento de repente

```bash
uptime                 # 负载
free -m                # 内存
cat /proc/pressure/cpu /proc/pressure/io /proc/pressure/memory
ps --sort=-rss | head   # 谁在吃内存
```

| Métrica | Normal | Apertado |
| --- | --- | --- |
| `full avg300` de `pressure/memory` | \< 5 | \> 10 |
| `full avg300` de `pressure/io` | \< 10 | \> 20 |
| `si` / `so` do swap | 0 | constantemente ≠ 0 |

**Não avalie memória pelos totais de used ou RSS do `free`**: páginas compartilhadas são contadas duas vezes. Para o uso real, some o `Pss` de `/proc/*/smaps_rollup`.

## Disco cheio

```bash
df -h
du -xh / --max-depth=1 | sort -h | tail
```

Classifique antes de apagar: lixo único (logs antigos, backups antigos), caches que crescem (logs, arquivos temporários), dados de verdade. **Não rode verificação completa em arquivos de GB**; em disco lento demora muito.

Rotação de logs não configurada é a causa mais comum de «disco enchendo aos poucos».

## Ordem básica da investigação

1. **Somente leitura**: logs, códigos de status, `df`/`free`/`uptime`.
1. **Confirmar**: dá para reproduzir, todo mundo tem?
1. **Mudança mínima**: tente reload primeiro, reinício só depois.
1. **Plano de rollback**: antes de agir, pense em como voltar atrás.

«Acho que vai cair» não é motivo para agir por conta própria — para parar serviço, mudar configuração ou mover dados, primeiro diga o que vai mudar, por que e como reverter.
