<h1>Sobrescrita de modelos</h1>

A maneira de um skin mudar o visual é **colocar um arquivo com o mesmo nome**. Quando o núcleo renderiza `login`, ele procura primeiro no diretório do skin; se encontrar, usa o seu; senão, usa o do núcleo.

## Ordem de busca

`Response::view('login', $data)`:

1. `skins/<skin>/templates/login.php` do skin atual
1. `skins/<default>/templates/login.php` do skin padrão
1. `templates/login.php` do núcleo

Os modelos de plugins (`@<slug>/<name>`) têm mais um nível:

1. Skin atual `skins/<skin>/templates/@example/list.php`
1. Skin padrão `skins/<default>/templates/@example/list.php`
1. Próprio do plugin `plugins/example/templates/list.php`

Por isso **os modelos de plugins também podem ganhar uma aparência unificada pelo skin** — esta é a chave para plugins e skins serem mantidos separadamente.

## O que sobrescrever

| O que mudar | Sobrescrita | Observação |
| --- | --- | --- |
| Layout da página de login | `templates/login.php` | Os nomes dos campos do formulário e o `action` não podem ser alterados; se mudar, o login quebra |
| Página de registro | `templates/register.php` | Igual acima |
| Página inicial | `templates/home.php` | Se for só o layout, é mais fácil alterar o título e os botões em "Início" no painel de administração |
| Casca das páginas especiais | `templates/special.php` | A página de versões e a página de licença usam todas este arquivo |
| As quatro páginas de recuperação de conta | `templates/recovery*.php` | As quatro formam um grupo; mudou uma, mude todas |

Quais variáveis cada modelo pode usar, veja [Referência de modelos](../templates/index.nomen) — esse documento é gerado a partir de todos os pontos de chamada de `Response::view()`, mais confiável do que uma lista escrita à mão.

## As variáveis são fornecidas pelo chamador

As variáveis de um modelo vêm do array em `Response::view('login', [...])`; um skin não pode pedir uma extra do nada. Para dar uma variável extra a um modelo, só dá para mudar o código do núcleo — por isso **ao sobrescrever um modelo, use as variáveis originais**, não adicione as suas.

Um exemplo real (as variáveis de `templates/login.php`):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Ao mudar o visual, preserve todas essas variáveis e mexa apenas na estrutura HTML e nas classes.

## Casca da página e hierarquia do conteúdo

Os layouts (`layouts/`) cuidam da casca; os modelos (`templates/`) cuidam do conteúdo. São duas coisas separadas:

- Só mudar cabeçalho/rodapé → mexa no layout
- Só mudar o interior de uma página → mexa no modelo
- Mudar cores → mexa nas variáveis CSS (veja [Recursos estáticos](assets.nomen))

Copiar todo o HTML da página para o modelo e deixar o layout só com `$content` também funciona, mas aí, quando o núcleo atualizar o layout (por exemplo, adicionar um novo meta), você fica para trás. **Se dá para mudar só o layout, não copie o modelo.**

## Os três modos da página inicial

A página inicial não tem um modelo fixo; depende de como "Início" está configurado no painel de administração:

| Modo | Renderização |
| --- | --- |
| Padrão | `templates/home.php` |
| Página de Pages especificada | `templates/home-page.php` (conteúdo vem do conteúdo da página) |
| `config/home-*.php` | `templates/home-custom.php` (casca; conteúdo é retornado por esse arquivo) |

Sobrescrever `home.php` só afeta o primeiro modo. Se o administrador do site mudar o modo, sua sobrescrita deixa de valer — isso é comportamento esperado, não um bug.

## Fragmentos próprios do skin

Um skin pode ter seus próprios `partials/`, `require`ados diretamente no layout:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Fragmentos que você não pretende sobrescrever podem ser escritos assim sem problema**; se você também quer que este fragmento possa ser substituído por outro skin no lugar do "skin atual" (por exemplo, se você fez uma família de skins), coloque-o em `templates/` e obtenha-o com `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Os dois fragmentos públicos do núcleo (`_lang_picker`, `_mobile_menu`) usam exatamente esse jeito; skins podem sobrescrevê-los e plugins podem reutilizá-los.

## Não altere arquivos do núcleo

`templates/` e `public/css/` são do núcleo; se o skin mudá-los, a próxima atualização sobrescreve. Coloque todas as mudanças no diretório do skin:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Lista de verificação

- [ ] Nenhuma variável do modelo sobrescrito está faltando
- [ ] `method` / `action` / nomes dos campos / campo CSRF do formulário não foram alterados
- [ ] Os três modos da página inicial foram alternados uma vez cada e conferidos
- [ ] Voltou ao skin padrão e o site continua funcionando (prova que a sobrescrita não polui o núcleo)
