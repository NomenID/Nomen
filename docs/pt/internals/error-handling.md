<h1>Tratamento de erros</h1>

Há apenas um princípio: **o próprio passo de reportar o erro não pode falhar**. Por isso a página de erro não lê o pacote de idiomas, não lê a skin e não consulta o banco de dados — se qualquer uma dessas três coisas quebrar, você ainda vê uma frase legível, em vez de uma tela branca.

## Página de erro

`src/ErrorPage.php` é responsável por todas as saídas:

| Entrada | Gatilho |
| --- | --- |
| `Response::error($code, $message)` | O controlador reporta o erro diretamente |
| `set_exception_handler` | Exceção não capturada |
| `register_shutdown_function` | Erro fatal de verdade (memória esgotada, erro de parsing) |

Ele primeiro descarta todo o HTML pela metade que está no buffer e só então renderiza, então não acontece "página renderizada pela metade + texto vermelho embaixo".

`Response::error()` suporta os códigos: `400` `403` `404` `405` `429` `500` `503`. Basta chamá-lo direto no plugin:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Excesso de permissão é sempre 404, nunca 403**: 403 equivale a confirmar que "este registro existe", o que pode ser usado para sondagem.

## Número para 500

Erros 500 ou superiores geram um número hexadecimal de 8 dígitos, gravado ao mesmo tempo no log de erros e na página:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Peça ao usuário para te informar esse número; `grep 3f9a1c7e` localiza aquele caso. 4xx não gera número (é uma recusa normal, não uma falha).

## APP\_DEBUG

Quando `APP_DEBUG=1` está no `.env`, a página 500 mostra o tipo da exceção, a mensagem, o número da linha no arquivo e a pilha de chamadas; desligado, mostra apenas o número.

**Nunca ligue isso em produção.** Ele expõe caminhos de arquivo e estrutura interna. Localmente é conveniente deixar ligado para depurar, mas verifique antes de entregar:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Log

Tudo passa por `error_log()` e vai para o log de erros do PHP-FPM (com 宝塔 é `/www/wwwlogs/<域名>.error.log`). Com prefixo entre colchetes, fácil de grep:

| Prefixo | Origem |
| --- | --- |
| `[nomen]` | Erro do núcleo |
| `[Plugins]` | Carregamento de plugins, registro de hooks |
| `[SECURITY]` | Problemas de configuração como pepper não definido |
| `[Session]` / `[redis]` | Fallback do backend de sessão |

Debug dentro de plugin também escreva nesse formato:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Não grave dados do usuário no log**: e-mail, privacidade além do IP, tokens e hashes de senha — nada disso. Logs são vistos pela operação, são copiados em backup e podem vazar para o público.

## Códigos de erro comuns

| Código | Quando usar |
| --- | --- |
| 400 | Parâmetros inválidos (não é falta de CSRF; para isso defina você mesmo a semântica de 419/403) |
| 403 | Sabe-se claramente quem é a pessoa, mas sem permissão |
| 404 | O recurso não existe, ou você não quer que saibam se existe |
| 405 | Método errado (interface GET chamada com POST) |
| 429 | Limitação de requisições (cabeçalho de resposta com `Retry-After`) |
| 500 | Problema de código/configuração |
| 503 | Em manutenção, dependência indisponível |

## Tela branca / página pela metade

| Sintoma | O que ver primeiro |
| --- | --- |
| Totalmente branco, nenhuma saída | Erro fatal do PHP capturado pelo shutdown, mas deve haver `[nomen] [xxxx]` no log |
| Página pela metade + cortada depois | A template `require` um arquivo inexistente, ou `exit` encerra antes da hora |
| 500 mas sem `[nomen]` no log | Pode ser erro na camada nginx / php-fpm (502, conexão recusada), não PHP |
| Caracteres virando pontos de interrogação | A conexão com o banco não tem utf8mb4, ou o arquivo em si não é UTF-8 |

`php -l` só verifica sintaxe; erros em tempo de execução (chamar método inexistente, tipo incompatível) dependem do log. O PHP 8 é estrito com tipos, então um fallback como `$x ?? ''` precisa existir onde for necessário.

## Personalização da página de erro

O estilo e os textos de `ErrorPage` são embutidos e **não passam pela skin** (aparecem mesmo que a skin quebre). Para mudar, só editando `src/ErrorPage.php` — não é recomendado em projetos publicados, porque atualizações sobrescrevem. Se quiser mesmo personalizar a marca, altere as strings estáticas ali; não conecte banco de dados.

## Lista de verificação

- [ ] `APP_DEBUG` desligado em produção
- [ ] Novos `Response::error()` usam código adequado (não tudo 500)
- [ ] Excesso de permissão retorna 404
- [ ] O número do 500 pode ser encontrado no log
- [ ] Sem senhas, tokens ou chaves privadas no log
