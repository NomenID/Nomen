<h1>Layouts</h1>

O layout é a casca da página: `<html>`, head, cabeçalho, rodapé, scripts. O template principal cuida só do conteúdo; `Response::view()` renderiza o conteúdo como uma string que vai para `$content`; em seguida, `require` carrega o layout.

Os três layouts têm responsabilidades diferentes e também são escritos de forma diferente:

| Layout | Características |
| --- | --- |
| `default` | Saída PHP completa: navegação do cabeçalho, rodapé, gaveta móvel e scripts ficam aqui |
| `app` | Só os pontos de montagem e os recursos; a casca da interface é renderizada pelos componentes frontend |
| `admin-app` | O mesmo, para o painel administrativo |

## Layout default

A estrutura esqueleto da versão esqueleto (`layouts/default.php`):

```php
<?php $brand = \Nomen\Src\Brand::all(); ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="...">
    <title>...</title>
    <link rel="stylesheet" href="/css/style.css?v=k2f9xw6t">
    <?php foreach (\Nomen\Src\Plugins::styles() as $href): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($href) ?>">
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
</head>
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>

    <header>... 导航 ...</header>

    <main><?= $content ?></main>

    <?php \Nomen\Src\Footer::render('default'); ?>

    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <script src="/js/app.js?v=kbjnj594"></script>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
    <?= \Nomen\Src\Csrf::field() ?>
</body>
</html>
```

### Quatro linhas que não podem faltar

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` é responsável pelo meta de generator / versão / skin / idioma do núcleo, além do conteúdo de head dos plugins. Sem ele, essas tags somem.
- `body.start` / `body.end` são os pontos onde os plugins adicionam scripts e camadas sobrepostas.
- O terceiro argumento é o nome do layout (`default` / `app` / `admin`); os plugins usam isso para distinguir "isto eu só adiciono no layout app".

`Csrf::field()` emite um campo oculto CSRF global; os scripts frontend pegam o token dele. **Não pule.**

### Quais variáveis existem

| Variável | Descrição |
| --- | --- |
| `$content` | Conteúdo da página, precisa ser emitido |
| `$title` | Título da página, pode não estar definido |
| `$extraCss` | Array de URLs de estilos extras, pode não existir |
| `$extraJs` | URLs de scripts extras, podem não existir |

A montagem de `$title` é igual à do núcleo:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navegação

Os itens de navegação vêm de `Nav::items($userId)`; o núcleo e os plugins adicionam a eles, então não fixe tudo no layout:

```php
<?php
$navUserId = \Nomen\Src\Session::get('user_id');
$navUserId = $navUserId ? (int)$navUserId : null;
$navItems = \Nomen\Src\Nav::items($navUserId);
?>
<?php foreach ($navItems as $item): ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endforeach; ?>
```

Cada item tem `key` / `href` / `label` / `icon`. `key` é usado para tratamento especial (por exemplo, a contagem de não lidos em `notifications`).

### Rodapé

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

Ele procura primeiro `config/footer.php` (editado pelo dono do site); se não houver, usa `partials/footer.php` da skin atual. Por isso **a skin precisa trazer um `partials/footer.php`**; caso contrário, o rodapé fica vazio quando o dono não configurou nada.

Variáveis disponíveis no fragmento: `$brand`, `$links`, `$layout`.

### Idioma e RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

Idiomas RTL precisam carregar o estilo espelhado:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

O seletor de idioma só aparece quando a troca é permitida:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Gaveta móvel

`_mobile_menu` é um fragmento do núcleo que a skin pode sobrescrever. Uso:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

Se você não quiser a gaveta, é só não emitir o fragmento; o núcleo não depende dela em nenhum outro lugar.

### Troca de tema

`toggleTheme()` está no `app.js` do núcleo; basta adicionar um botão no layout:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Evite o flash na primeira tela: defina `data-theme` com um script inline antes do CSS (o esqueleto e as skins oficiais têm esse trecho; é só copiar).

## Layouts app / admin-app

Estes dois emitem apenas o esqueleto do documento e os recursos; a interface é renderizada pelo frontend:

```php
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'app') ?>
    <?= $content ?>
    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <?= \Nomen\Src\ViteAssets::entry('src/entries/app.js') ?>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'app') ?>
</body>
```

- `ViteAssets::entry()` encontra o nome de arquivo com hash correto nos artefatos do build; não escreva `/assets/dist/app-xxxx.js` na mão.
- No painel administrativo, troque por `src/entries/admin.js` e adicione `admin.css` ao head.
- Nestas duas páginas **não** emita cabeçalho e rodapé PHP; os componentes Vue desenham tudo; a navegação duplicada empilha duas camadas.
- Adicione `<meta name="robots" content="noindex">`; páginas após o login não devem ser indexadas.

## Lista de verificação

- [ ] Os três layouts estão presentes
- [ ] Os três hooks `layout.*` são chamados com o terceiro argumento correto
- [ ] `$content` é emitido
- [ ] `Csrf::field()` está antes de `</body>`
- [ ] `Footer::render()` é chamado e `partials/footer.php` existe
- [ ] `Plugins::styles()` / `scripts()` são percorridos e emitidos (os recursos dos plugins dependem disso)
- [ ] Os estilos RTL estão conectados
- [ ] A navegação no celular não vira uma bagunça amassada
