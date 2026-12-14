<h1>Política de segurança</h1>

Esta página trata de «quais configurações de fábrica são relacionadas à segurança — não mexa nelas». As questões de implantação (nginx, permissões, backups) estão em [proxy reverso](integrate/reverse-proxy.nomen) e [backup e restauração](integrate/backup-restore.nomen).

## Hash de senhas

O algoritmo e os parâmetros estão em `config/passwords.php`, com o padrão `auto`: se o host tem Argon2id e `memory_limit` comporta (o PHP precisa de 64 MiB por padrão), usa Argon2id; caso contrário, cai automaticamente para bcrypt.

- Em hosts com pouca memória não é preciso trocar direto para bcrypt: reduzir o Argon2id aos parâmetros mínimos da OWASP `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1` é mais vantajoso. Note que isso só afeta hashes novos; ao validar hashes Argon2id existentes, a memória ainda é alocada conforme o `memory_cost` deles.
- Um PHP compilado sem Argon2 cai para bcrypt e aparece uma entrada `[SECURITY] 密码哈希配置已降级` no log; a saúde do site marca isso como `recommended`.
- No caminho bcrypt, o pepper passa por um pré-hash HMAC-SHA-384 e não esbarra no truncamento de 72 bytes do bcrypt.
- Trocar o algoritmo / os parâmetros** não impede usuários antigos de entrar**: a validação segue o algoritmo do próprio hash armazenado.
- Hashes antigos são regravados automaticamente em um login bem-sucedido (`upgrade => 'on_login'`); hashes históricos sem pepper também seguem esse caminho. Se mudar para `off`, fica só esperando o usuário trocar a senha.
- **Não chame `password_hash` diretamente nos controladores**; use sempre `Nomen\Src\Password`, senão haverá hashes que escapam na troca de algoritmo.

## Pepper

O pepper é anexado ao texto em claro (Argon2id) ou usado como chave HMAC (bcrypt) e não é armazenado no banco.

- Fica em `APP_PEPPER` no `.env` (ou `pepper` no `installed.php`).
- **Nunca mude depois que houver usuários**: se mudar, nenhuma senha valida e não há como reverter.
- Se não estiver configurado, a inicialização escreve `[SECURITY] APP_PEPPER 未配置` no log.

## CSRF

Todos os formulários POST levam um token, gerado por `Csrf::field()` e validado por `Csrf::verify()`.

- As funções de POST dos próprios plugins precisam chamar `Csrf::verify()`; a camada de rotas não faz isso.
- Os módulos de escrita da API do site também precisam validar por conta própria (o núcleo só cuida da permissão de leitura).
- Quando os formulários do painel usam `data-admin-ajax`, o token é assumido pela camada externa, mas** o formulário ainda precisa ter `Csrf::field()`**.

## Proteção de login

| Configuração | Padrão | Efeito |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Exige CAPTCHA só quando as tentativas de login de um IP por minuto ultrapassam esse valor |
| `login_ip_hard_limit` | 20 | Limite rígido por IP a cada minuto; acima dele, recusa direta |
| `login_failed_method_ttl` | 900 | Por quanto tempo fica o aviso «este método não funcionou agora há pouco» |
| `two_factor_pending_ttl` | 600 | Validade da sessão pendente de verificação em duas etapas |

A limitação é calculada por **IP**. Com um CDN à frente, é preciso repassar o IP real; senão, um escritório inteiro divide o mesmo balde de limite.

## Limitação de API

| Endpoint | Limite |
| --- | --- |
| `POST /oauth/token` | 30 por minuto / IP |
| `GET /api/userinfo` | 60 por minuto / IP |
| `GET /api/token-info` | 30 por minuto / IP |
| `GET /api/version` | 60 por minuto / IP |
| `GET /auth/<slug>/redirect` | 120 por minuto / IP |

Acima do limite, responde 429 com `Retry-After`.

## Sessões

| Item | Valor |
| --- | --- |
| Visitante não autenticado | `session_lifetime` (2 horas) |
| Expiração deslizante após login | `login_ttl` (30 dias, renovada a cada visita) |
| Limite rígido após login | `login_max_ttl` (90 dias, contados a partir do momento do login) |
| Dispositivo público | cookie de sessão do navegador; expira ao fechar o navegador |

O `gc_maxlifetime` do PHP é elevado para 90 dias (o PHP só permite configurar globalmente), então os dados de sessões anônimas no servidor também ficam 90 dias.

## Tokens

- Tokens access / refresh** só são armazenados com hash**; o texto em claro só volta na emissão.
- Código de autorização: 10 minutos; access: 1 hora; refresh: 180 dias.
- Ao usar um refresh, o antigo é invalidado na hora (rotação).
- `sub` é gerado por aplicação; não dá para cruzar contas entre aplicações.

## Cabeçalhos de resposta

Definidos globalmente em `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

O HSTS é adicionado de forma unificada pelo nginx, sem repetir no código. **Não aperte a CSP a ponto de proibir scripts inline** — o layout tem scripts inline contra cintilação, senão a tela fica branca.

## Uploads

- Avatar: 135×135, limite de 2 MB, salvos em `public/assets/avatars/`.
- Materiais de comprovação ficam em `public/assets/recovery/`, 1 MB por arquivo, no máximo 5.
- Os recursos estáticos de plugins só servem tipos da lista de permissão (css/js/imagens/fontes/json); o caminho não pode sair de `assets/`.
- **O diretório de uploads não pode executar PHP**: os arquivos `.php` sob `public/assets/*` devem ser recusados pelo nginx.

## Interruptor de depuração

`APP_DEBUG` no `.env`: quando ligado, as páginas 500 mostram o tipo da exceção, a linha do arquivo e o stack trace.

**Em produção, mantenha sempre desligado.** Antes de entregar, confira:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugins e skins

Plugins rodam PHP com todas as permissões e os templates de skin também são `require` direto. **Instalar uma extensão de terceiros equivale a entregar a ela as permissões sobre o código do site**; instale só o que você confia. Os principais invariantes do núcleo (senhas, proteção em duas etapas, revisão de recuperação)** não viram hooks que permitem alterar o resultado**.

## Política de senhas

Não há regras obrigatórias de complexidade (comprimento, tipos de caractere) — esse tipo de regra rende pouco na prática e ainda gera senhas como `Password1!`. O que realmente funciona:

- Argon2id (bcrypt quando o host não suporta) + pepper;
- Limitação de login + CAPTCHA;
- Verificação em duas etapas opcional;
- O fluxo de recuperação de conta passa por revisão humana.

Para adicionar suas próprias regras, inclua a validação em `handleRegister`; os hashes passam sempre por `Nomen\Src\Password`, sem chamar `password_hash` diretamente nos controladores.

## Lista de verificação

- [ ] `APP_PEPPER` é aleatório, tem backup e nunca foi alterado
- [ ] `APP_DEBUG` desligado em produção
- [ ] O CDN repassa o IP real (só assim a limitação faz sentido)
- [ ] O diretório de uploads não executa PHP
- [ ] Plugins / skins instalados são todos confiáveis
- [ ] Verificação em duas etapas ativada conforme a necessidade e SMTP disponível
- [ ] Arquivos de backup fora do web root
