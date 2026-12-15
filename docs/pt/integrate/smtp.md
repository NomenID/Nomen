<h1>E-mail (SMTP)</h1>

O site funciona bem sem SMTP configurado; ele só não envia e-mails: ativação de registro, recuperação de senha e e-mails de notificação são todos ignorados silenciosamente e nenhum erro aparece na página. **Então a primeira coisa a verificar quando "nenhum e-mail chega após o registro" é se o SMTP está configurado.**

## Configuração

`config/email.php` (ou as entradas `SMTP_*` em `.env`, ou a seção `smtp` que o instalador grava em `config/installed.php`):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Prioridade: `.env` → `installed.php` → os literais aqui. Um `host` vazio significa que nenhum e-mail é enviado.

Combinações comuns:

| Porta | encryption | Descrição |
| --- | --- | --- |
| 587 | `tls` | Porta padrão de submissão; texto puro primeiro, depois STARTTLS. **Preferida** |
| 465 | `ssl` | TLS desde o início; comum com provedores antigos |
| 25 | vazio | Entrega entre servidores; muitos provedores de nuvem bloqueiam a 25 de saída |

`from_email` deve corresponder ao domínio de `host`, caso contrário o outro lado o rejeita. `from_name` é o nome de exibição; quando vazio, o nome do site é usado.

## Os três registros DNS do domínio remetente

SMTP configurado só significa "pode ser enviado"; se chega à caixa de entrada depende destas três coisas:

| Registro | Finalidade |
| --- | --- |
| SPF | Declara quais servidores podem enviar e-mail em seu nome. `v=spf1 include:... ~all` |
| DKIM | Assina o e-mail para provar que não foi alterado. O provedor dá a você um registro TXT; basta adicioná-lo |
| DMARC | Diz ao outro lado o que fazer quando SPF/DKIM falharem. `v=DMARC1; p=none; rua=mailto:...` |

Comece com `p=none`, observe por um tempo e colete relatórios, depois aperte para `quarantine` / `reject`. **Se você pular o SPF e apenas enviar, o Gmail vai basicamente jogá-lo direto no spam.**

## Política de e-mail

`config/email-policy.php` bloqueia endereços obviamente inventados:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Os domínios reservados e TLDs reservados vêm de RFC 2606 / 6761 / 7686; e-mail para eles nunca pode ser entregue.
- `blocked_domains` é para o administrador do site adicionar domínios de que não gosta.
- Endereços bloqueados recebem todos **a mesma mensagem** (`EmailPolicy::REJECT_MESSAGE`); as razões não são divididas por domínio — dá-las separadamente é o mesmo que dizer a quem chamou "você está a um domínio de conseguir passar".

## Limitando e-mails de notificação

O alerta "novo ticket" do administrador é agrupado por `admin_notify_window`: quando o primeiro ticket de uma janela chega, um e-mail é enviado, o resto só vai para o banco de dados e é enviado junto na próxima janela. Padrão 86400 segundos (no máximo um por dia).

Os interruptores de notificação por categoria do lado do usuário ficam em `user_notification_settings`; nenhuma linha significa padrão (enviar).

## Teste

A maneira mais rápida é passar por "Esqueci a senha":

1. Digite um endereço de e-mail que **possa realmente receber e-mail**.
1. Verifique se a página reporta sucesso (enviado ou não, a página sempre reporta sucesso — para impedir sondagens sobre se um endereço existe).
1. Confira na caixa de entrada; se não chegar, verifique o log de erros.

O log contém resultados de conexão SMTP e códigos de erro. Comuns:

| Erro | Causa |
| --- | --- |
| `Connection refused` | host / porta errados, ou saída bloqueada |
| `Authentication failed` | Usuário ou senha errados, ou um "código de autorização" é exigido em vez da senha de login |
| `Sender address rejected` | O domínio de `from_email` não é um que esta conta SMTP possa usar |
| `Certificate verify failed` | Conectou com `ssl` a um serviço que não o suporta, ou o relógio do servidor está errado |

Verificação rápida na linha de comando (sem passar pelo Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## O que não fazer

- **Não coloque o e-mail de um usuário em `from_email`**. Ele é tratado como forjado e vai direto para o spam.
- **Não reenvie o mesmo e-mail repetidamente**. E-mail de ativação tem limitação (`email_verify_last_sent_at`); contorná-la é pedir por limites de taxa.
- **Não coloque dados privados além do token no corpo do e-mail**. E-mails são encaminhados e arquivados.
- **Não faça commit da senha SMTP no repositório**. `config/email.php` é um arquivo distribuído com o pacote; coloque a senha em `.env` ou `installed.php`.

## Lista de verificação

- [ ] `host` não está vazio
- [ ] Porta e encryption combinam (587+tls / 465+ssl)
- [ ] O domínio de `from_email` corresponde à conta SMTP
- [ ] SPF / DKIM / DMARC estão todos configurados
- [ ] Recebeu um e-mail real uma vez
- [ ] Nenhuma falha de autenticação no log de erros
