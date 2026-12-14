<h1>Login por código da API</h1>

O login por código da API é um plugin que vem no pacote (`plugins/api-code/`), **não ativado por padrão**. Ele registra uma nova forma de login: o usuário vincula um identificador (número de celular, e-mail ou qualquer coisa que sua API consiga entregar); no login, o site envia o código de verificação pelo endpoint HTTP que você configurou, e digitar o código é o login. Gateways de SMS, serviços de envio via API e webhooks próprios podem ser usados.

## Ativar

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Quando o plugin está instalado, mas sem endpoint de envio configurado, essa forma **não aparece** na página de login — ela só ocupa uma página `/api-code`. A configuração fica em `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Chave | Descrição |
| --- | --- |
| `url` | **Obrigatório**. A forma só aparece na página de login quando não está vazio; esvaziar desativa |
| `method` | `POST` (padrão) ou `GET`. No modo GET, coloque `{{identifier}}` / `{{code}}` na URL você mesmo; os valores são codificados para URL |
| `headers` | Enviados como estão; a chave vai aqui — não a envie para o repositório |
| `body` | Modelo do corpo do POST; `{{identifier}}` e `{{code}}` são substituídos como estão; o Content-Type é declarado por você em headers |
| `timeout` | Segundos, 1–15, padrão 5 |
| `label` | Nome exibido na página de login; por padrão, usa o "Código de verificação da API" do dicionário |
| `base_path` | Endereço da página do plugin, padrão `/api-code`; também pode ser alterado em "ponto de acesso" no painel administrativo |

Uma resposta 2xx conta como envio bem-sucedido; o plugin não analisa o corpo da resposta do gateway. **APIs de provedores de nuvem com assinatura de solicitação** (como SMS da Alibaba Cloud e da Tencent Cloud, com assinatura HMAC) não se encaixam neste modelo genérico — coloque um serviço de encaminhamento seu na frente delas.

## Vincular

Depois de entrar, o usuário acessa `/api-code`: adicionar identificador → receber o código e confirmar → vinculação concluída. A própria vinculação também exige passar por um código de verificação, então só identificadores que realmente conseguem ser entregues são vinculados. Cada conta vincula no máximo 5; o primeiro vira automaticamente o identificador principal; o identificador principal pode ser trocado e, ao ser removido, o mais antigo restante assume automaticamente.

Um identificador é único globalmente e aponta para apenas uma conta; no login não existe ambiguidade de "escolher conta".

## Entrar

A opção "Código de verificação da API" (ou o nome que você configurou) aparece na página de login; ao entrar: digite o identificador → receba o código → digite o código → login. O fluxo é o mesmo do login por código de e-mail: quem precisa de verificação em duas etapas passa por ela; contas não ativadas vão para a página de ativação mesmo assim.

## Comportamento de segurança

- O código de verificação é armazenado apenas como hash, vale por 10 minutos e é invalidado após 5 tentativas erradas; reenviar substitui o código antigo.
- Limite de envio: 1 por 60 segundos para o mesmo identificador e 10 por hora por IP (depende do Redis; quando o Redis está indisponível, libera, alinhado com o critério do núcleo).
- A página de login não distingue "se o identificador existe ou não"; identificadores não vinculados também recebem a mesma mensagem "enviado", evitando enumeração de contas.
- Falhas de envio só vão para o log; a interface não expõe o estado do gateway.

## License

Apache-2.0, veja o [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) no repositório do plugin.
