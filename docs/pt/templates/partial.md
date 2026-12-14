# Modelos: fragmentos comuns

> Esta página é gerada por `code-scripts/docgen.php`; gere novamente após alterar o código. Edições manuais serão sobrescritas.
>
> Fonte: os pontos de chamada de `Response::view()` no código e `docs-internal/docmeta/templates.json`

### _email_list

Fragmento da lista de e-mails da conta. Renderizado nos detalhes do usuário no painel de administração, mostra o status de verificação de cada e-mail e o marcador do e-mail principal.

- Arquivo: `templates/_email_list.php`
- Variáveis: `emails`, `maxEmails`, `recoveryMode`
- Nota: renderizado com `Response::viewPartial` em uma string incorporada no JSON; não é exibido como página separada.

### _lang_picker

Seletor de idioma. Sem JS, é um conjunto de links comuns que apontam para `/special/lang`; com JS, o script os transforma em um menu suspenso.

- Arquivo: `templates/_lang_picker.php`
- Variáveis: nenhuma (incluído diretamente com `include`, ou passado por inteiro pelo renderizador via `$props` ou similar)
- Nota: incluído pelo layout do skin com `require`; as variáveis vêm do escopo do layout.

### _mobile_menu

Menu gaveta para dispositivos móveis. A entrada de idioma tem apenas um caminho: `/special/lang`; a página inicial não carrega o parâmetro `rt`.

- Arquivo: `templates/_mobile_menu.php`
- Variáveis: nenhuma (incluído diretamente com `include`, ou passado por inteiro pelo renderizador via `$props` ou similar)
- Nota: renderizado pelo layout do skin com `viewPartial`.

### _site_sky

Fundo de céu estrelado. O skin padrão o usa como camada inferior da página; skins sem céu estrelado não incluem este arquivo.

- Arquivo: `templates/_site_sky.php`
- Variáveis: nenhuma (incluído diretamente com `include`, ou passado por inteiro pelo renderizador via `$props` ou similar)
- Nota: incluído pelo layout do skin com `require`; ele próprio não recebe variáveis.

