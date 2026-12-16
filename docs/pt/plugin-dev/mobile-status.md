<h1>Status móvel e confirmação no telefone</h1>

O status que os clientes móveis consultam (por exemplo, solicitações de login aguardando confirmação) vem de um único endpoint, `GET /api/mobile/status`. Os plugins adicionam suas próprias seções pelo hook `mobile.status`. O núcleo define apenas o envelope e não depende de nenhum plugin.

## Endpoints

| Endpoint | Finalidade |
| --- | --- |
| `GET /api/mobile/status` | Agregar o status móvel; os plugins retornam seções |
| `POST /api/mobile/device-token` | O servidor de um app troca seu token de acesso OAuth por um token de dispositivo de longa duração |

`/api/mobile/status` aceita dois tipos de autenticação:

- `Authorization: Bearer <access token>`: um token de acesso OAuth ou token de dispositivo com o scope `mobile.status`.
- Sessão de navegador da mesma origem: usada por uma página de confirmação; verificada apenas quando não há token Bearer.

O parâmetro de consulta `access_token` não é aceito. Sem token, a resposta é 401; um token sem `mobile.status` retorna 403 com `missing_scope: ["mobile.status"]` para o cliente autorizar de novo. As respostas trazem `Cache-Control: no-store` e têm limite de taxa por token/sessão; acima do limite retorna 429 com `poll_after`.

## Resposta

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` está em segundos. O valor de nível superior é a sugestão em ociosidade (15 por padrão); uma seção pode pedir um valor menor quando tem trabalho (por exemplo 1–2 enquanto há solicitações pendentes), e os clientes usam o menor valor presente. Os plugins omitem sua seção quando não há nada a informar; sem listeners de `mobile.status`, a resposta ainda traz `ok` e `sections` vazio. Se um callback lançar exceção, só falta a seção dele. Se a resposta inteira passar de 64 KB, seções são descartadas do fim e `truncated: true` é adicionado.

## Scopes

A tabela de scopes do núcleo contém `mobile.status` (risco médio). Os plugins registram seus próprios scopes via `oauth.scopes`; uma seção que lê dados sensíveis deve verificar `context.scopes` para o próprio scope, não só o scope base `mobile.status` — senão um token emitido antes de instalar o plugin veria automaticamente os novos dados.

## O hook mobile.status

No `Hooks::filter` comum, uma exceção em um callback abortaria a cadeia inteira; a agregação de status isola cada callback. É equivalente a `Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` contém `user_id`, `scopes` (os scopes concedidos ao token; todos os scopes na autenticação por sessão), `via` (`token` / `session`), `client_id`, `user_agent` e `ip`. Regras:

- Somente leitura, sem efeitos colaterais, serializável em JSON; a chave da seção é o slug do plugin.
- Não coloque escritas no endpoint de status (aprovar/cancelar continuam usando os endpoints POST do próprio plugin).
- A resposta de status nunca é armazenada em cache entre requisições.

## Tokens de dispositivo

Um app móvel normalmente não consegue chamar o site ID diretamente após o login. O servidor dele pode trocar seu próprio token de acesso por um token de dispositivo mais duradouro com scopes específicos:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Retorna `token` (usado da mesma forma em `Authorization: Bearer`), `token_type`, `expires_in` e `scope`. Se `scope` for omitido, todos os scopes do token pai são usados; os scopes solicitados precisam já pertencer ao token pai, e os que faltam retornam 403 + `missing_scope`. A validade é controlada por `device_token_ttl` em `config/app.php` (30 dias por padrão); tokens de dispositivo ficam na mesma tabela que tokens de acesso normais e podem ser revogados da mesma forma.

## Disciplina de polling

- Faça polling só em primeiro plano; pare quando a página estiver oculta ou o app for para segundo plano, e verifique uma vez ao voltar.
- Em ociosidade, use o `poll_after` de nível superior (15 segundos por padrão). Enquanto houver solicitações pendentes, use o valor da seção (normalmente 1–2 segundos).
- Em 429, recue conforme `poll_after` / `Retry-After`; recue também em falhas.
- Não há push. Um telefone sem a página nem o app abertos não recebe nada; mantenha o login por QR ou outra alternativa na página de login do computador.

## Implementação de referência

O plugin `device-login` incluído é um exemplo completo: no computador, `/device-login/start` recebe a conta e mostra um código de dois dígitos; no telefone, `/device-login/confirm` ou um app consulta com um token com os scopes `mobile.status` + `device-login` e aprova ou cancela via `POST /device-login/approve` / `deny`.
