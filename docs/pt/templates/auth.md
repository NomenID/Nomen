# Modelo: páginas de início de sessão e registo

> Esta página é gerada por `code-scripts/docgen.php`; depois de alterar o código, basta regenerá-la; edições manuais serão sobrescritas.
>
> Fonte: os pontos de chamada de `Response::view()` no código e `docs-internal/docmeta/templates.json`

### login

Página de início de sessão. Cinco métodos alternam numa única página: palavra-passe, código de verificação por e-mail, chave temporária, verificação biométrica e início de sessão por terceiros; quais são mostrados, decide o interruptor «Método de início de sessão» do administrador.

- Ficheiro: `templates/login.php`
- Variáveis: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Nota: a ilha `LoginApp` é montada e assume a página inteira; sem JavaScript, apenas é mostrada uma mensagem em inglês, sem um formulário de início de sessão em HTML puro.

### register

Página de registo. Quando o registo por palavra-passe está desativado, resta apenas o botão de início de sessão por terceiros; esta decisão está na propriedade `passwordRegistration` de `RegisterApp`.

- Ficheiro: `templates/register.php`
- Variáveis: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Página de aviso «vá ao seu e-mail e clique no link de ativação» após concluir o registo.

- Ficheiro: `templates/register-verify.php`
- Variáveis: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Página de destino do link de ativação. Os três resultados — sucesso, falha ou já ativado — usam esta mesma página e distinguem-se através de variáveis.

- Ficheiro: `templates/activate.php`
- Variáveis: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Página de introdução para a verificação em duas etapas. Após passar no controlo de início de sessão, o processo pára aqui; só com o TOTP ou o código de recuperação corretos é que uma sessão é realmente criada.

- Ficheiro: `templates/2fa-verify.php`
- Variáveis: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Página de confirmação de autorização OAuth. Lista o nome da aplicação, os scopes pedidos e a conta atualmente iniciada; com `prompt=none` ou se a autorização já tiver sido concedida, esta página não é renderizada.

- Ficheiro: `templates/authorize.php`
- Variáveis: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Nota: sem JavaScript, apenas é mostrada uma mensagem em inglês e o formulário de autorização não é renderizado.

### fast-pass

Página de chave temporária (Fast Pass). Gera credenciais de utilização única para situações em que escrever a palavra-passe é pouco prático.

- Ficheiro: `templates/fast-pass.php`
- Variáveis: `error`, `success`, `redirect_to`
- Nota: a ilha `FastPassApp` é montada; sem JavaScript, apenas é mostrada uma mensagem em inglês, sem um formulário em HTML puro.
