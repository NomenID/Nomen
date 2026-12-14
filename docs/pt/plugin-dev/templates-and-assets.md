<h1>Modelos e recursos</h1>

O HTML de um plugin só tem duas saídas: um arquivo PHP em `templates/`, ou montar strings diretamente na função de tratamento. **Não monte HTML com mais de vinte linhas**: coloque-o em um modelo, e o skin também poderá sobrescrevê-lo.

## Modelos

```
plugins/example/
├── templates/
│   ├── status.php        corpo do painel
│   └── list.php          página de listagem
├── layouts/
│   └── wide.php          layout próprio do plugin (opcional)
└── assets/
    └── example.css
```

Renderização:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // aplica o layout padrão do site
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // aplica o layout próprio do plugin
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // só o fragmento, sem layout
```

Depois de `@` vem o slug do plugin. As variáveis disponíveis no modelo são as chaves do array do segundo parâmetro (passado por `extract()`), então:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

O comentário `@var` no início do arquivo é para pessoas, não é obrigatório, mas os editores de PHP o usam para autocompletar; vale a pena escrevê-lo.

**Todo o resultado deve ser escapado.** O modelo é PHP puro, sem camada de escape automático; `<?= $row['title'] ?>` é XSS.

### O skin pode sobrescrever

Ordem de busca (`Skins::template()`):

1. Skin atual `skins/<skin>/templates/@example/list.php`
1. Skin padrão `skins/<skin>/templates/@example/list.php`
1. O próprio plugin `plugins/example/templates/list.php`

O layout próprio do plugin funciona do mesmo jeito; o skin o coloca em `skins/<skin>/layouts/@example/wide.php`. Então o plugin cuida do conteúdo e o skin da aparência; quando o administrador troca de skin, as páginas do plugin mudam junto.

### Não copie fragmentos comuns

Para fragmentos que já existem no site, use os fornecidos pelo núcleo em vez de copiar uma versão para dentro do plugin:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // seletor de idioma
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // gaveta móvel
```

`Skins::template()` devolve um caminho; faça `require` e as variáveis vêm do escopo atual. O skin também pode sobrescrever esses fragmentos.

## Recursos estáticos

Coloque-os em `plugins/example/assets/`; são servidos por `/plugin-assets/<slug>/<caminho>`, já registrado pelo núcleo.

Prefira declará-los no manifest; o layout os emite automaticamente e você pode especificar dependências e em quais páginas carregar:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` é um curinga de caminhos; vazio significa todo o site. Veja [campos do manifest](manifest.md#assets) para os detalhes.

Se precisar decidir o que carregar com base em valores em tempo de execução, registre em `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

Os dois modos são combinados e deduplicados; os declarados no manifest vêm primeiro.

Obter o endereço de um recurso (para quando você escreve `<img>` à mão no modelo):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` gera `/plugin-assets/example/icon.svg?v=<primeiros 8 caracteres do hash do conteúdo>` — mudou o arquivo, mudou o endereço; sem `?v=` manual.

### O que pode ser servido

| Tipo | Extensão |
| --- | --- |
| Estilos | css |
| Scripts | js |
| Imagens | svg png jpg jpeg gif webp ico |
| Fontes | woff woff2 ttf |
| Dados | json |

Qualquer outro tipo é sempre 404. `.php`, `.sql`, `.env` e afins nunca serão enviados, e o caminho não pode sair de `assets/`.

A resposta do recurso traz `Cache-Control: public, max-age=604800` (7 dias). **Quando você muda o arquivo mas o número de versão não muda**, CDN e navegador podem continuar pegando o antigo; o número de versão mtime de `assetUrl()` resolve isso — se escrever o endereço à mão, acrescente `?v=<8 caracteres aleatórios>`.

### CSS com as variáveis do site

O estilo do plugin deve acompanhar o tema claro/escuro do site; não fixe cores:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

O segundo parâmetro de `var()` é o valor de fallback, usado quando o skin não define essa variável. Veja [recursos estáticos dos skins](../skin-dev/assets.nomen) para a tabela completa de variáveis. A cor da marca é só um acento, não cubra blocos inteiros.

## Adicionar recursos a outros componentes

Há um caso em que o plugin não emite uma página, mas adiciona uma capacidade a algum componente do núcleo. A convenção é **objeto global + detecção de capacidade**; se o núcleo não conseguir, ele degrada:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // o núcleo usa estes dois campos para desenhar <svg>
    }
};
```

Lado do núcleo:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // usa a capacidade fornecida pelo plugin
} else {
    // degrada: mostra texto para o usuário digitar manualmente
}
```

O exemplo existente é o plugin `totp-qr`: ele desenha no navegador o código QR da verificação em duas etapas; o segredo não sai do site; sem esse plugin, a página de configurações só mostra o texto do segredo. Ao escrever plugins assim, lembre: **o núcleo deve funcionar mesmo sem saber da sua existência**; não deixe a tela branca só porque o plugin falta.

## Lista de verificação

- [ ] Cada `<?=` no modelo tem `htmlspecialchars()`
- [ ] `@<slug>` coincide com o nome do diretório
- [ ] Todos os recursos registrados via `Plugins::style()` / `script()`; nenhum `<link>` escrito à mão nos modelos
- [ ] Cores usam variáveis CSS; claro e escuro ambos testados
- [ ] Aberto no celular (as páginas de listagem de plugins são as que mais transbordam na horizontal)
