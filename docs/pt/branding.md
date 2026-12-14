<h1>Marca e aparência</h1>

Nome do site, logotipo, direitos autorais, links legais, rodapé e página inicial vêm de dois lugares: os valores padrão em `config/brand.php` e os valores reais no "Configurações" do painel administrativo. **Não codifique essas coisas diretamente nos layouts e templates** — caso contrário, trocar o nome do site significa editar uma pilha de arquivos.

## Todas as chaves do brand.php

| Chave | Variável de ambiente | Descrição |
| --- | --- | --- |
| `name` | `BRAND_NAME` | nome do site; usado no título, cabeçalho, rodapé e no prefixo do assunto do e-mail |
| `base_url` | `APP_URL` | endereço absoluto (`https://example.com`, sem barra no final) |
| `support_email` | `SUPPORT_EMAIL` | e-mail público de suporte, exibido nas páginas |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | destinatário das notificações de chamados dos administradores, separado do acima |
| `session_name` | `SESSION_NAME` | o nome do cookie de sessão |
| `logo` | `BRAND_LOGO` | logotipo do site, usado no cabeçalho / favicon / rodapé; vazio usa o ícone do pacote |
| `copyright` | `BRAND_COPYRIGHT` | linha de direitos autorais do rodapé; vazio não exibe |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | suas próprias variáveis de ambiente | páginas de política; vazio não exibe |
| `policies` | — | no máximo três políticas; `role` é `privacy` / `terms` / `other` |
| `additional_terms` | — | termos adicionais, sem limite, exibidos como um grupo próprio |
| `legal_links` | — | a lista de links de declaração legal nas páginas de autenticação |
| `support_name` | `BRAND_SUPPORT_NAME` | nome da equipe de suporte; vazio escreve "equipe de suporte" |
| `footer_links` | — | matriz de links do rodapé |
| `powered_by` | — | o `Powered by Nomen` no rodapé; `false` desativa |

## A linha de direitos autorais pode conter um link

```php
'copyright' => '© 2026 [CaelLab](https://www.caellab.com)',
```

`[texto](link)` é renderizado como um `<a>`; o restante é escapado. Apenas essa sintaxe é suportada — não coloque HTML.

## Os três tipos de links legais

| Chave | Onde aparece | Quantidade |
| --- | --- | --- |
| `policies` | a caixa de seleção da página de registro, o rodapé | no máximo 3, `role` decide a finalidade |
| `additional_terms` | um grupo próprio | sem limite |
| `legal_links` | parte inferior das páginas de entrada / chave temporária | sem limite; vazio volta para as três de `privacy_url` |

Quando o `label` de uma entrada de `policies` está vazio, `privacy` / `terms` usam chaves de dicionário (que são traduzidas), e `other` precisa escrever seu próprio label.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**O que foi alterado no painel administrativo prevalece**; `brand.php` apenas guarda os padrões.

## Logotipo

Duas maneiras:

1. Envie-o no "Configurações" do painel administrativo (135×135, limite de 2 MB, cai em `public/assets/develops/`).
1. Informe um endereço diretamente: `BRAND_LOGO=/assets/brand/icon.svg`.

Quando o servidor não tem GD ou o diretório não é gravável, o envio automaticamente vira "informar um link". **O favicon também usa esse mesmo arquivo**, então o ideal é que seja um SVG ou PNG quadrado.

## Os três modos da página inicial

Escolhido em "Página inicial" no painel administrativo:

| Modo | Renderiza | Quando usar |
| --- | --- | --- |
| Padrão | `templates/home.php` | a maioria dos sites |
| Uma página do Pages | `templates/home-page.php` | a página inicial é um documento |
| Template personalizado | `templates/home-custom.php` + `config/home-*.php` | layout totalmente personalizado |

Exemplo de um template personalizado (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => 'Uma frase explicando para que serve',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

No array que o arquivo de template retorna, `sections` é um array de fragmentos HTML. **Este HTML não é escapado**, então escreva apenas strings que você controla.

## Título / subtítulo / botões da página inicial

Esses itens na página inicial padrão são lidos do painel administrativo; quando vazios, voltam aos padrões do dicionário:

| Configuração | Quando vazio |
| --- | --- |
| Título | o nome do site |
| Subtítulo | "Uma galáxia de contas livres" (traduzido por idioma) |
| Botão principal | "Baixar", apontando para `/w/download` |
| Botão secundário | "Demo", apontando para `/login` |

A linha de links na parte inferior (documentação / informações de versão / GitHub) pode ser ocultada individualmente, e links personalizados podem ser adicionados.

## Rodapé

Tudo passa por `Footer::render()`: ele procura `config/footer.php` primeiro e, se não houver, usa o `partials/footer.php` do tema atual.

```bash
cp config/footer.example.php config/footer.php
```

O fragmento pode usar `$brand` / `$links` / `$layout`. Plugins adicionam links com `footer.links` e alteram o HTML final com `footer.html`.

`config/footer.php` **não fica no git** (guarda coisas específicas do site) e não é sobrescrito em atualizações.

## Outros lugares que usam a marca

Os valores de `Brand` também são usados por:

- o prefixo do assunto do e-mail (`EmailTemplate::subjectPrefix()`)
- o issuer do TOTP (o nome exibido nos aplicativos autenticadores)
- o nome do RP do WebAuthn (o nome no aviso biométrico)
- o prefixo do título das notificações do site

Depois de mudar o nome do site, tudo isso acompanha; não precisa editar um por um.

## Armadilhas

- **`base_url` com barra no final**: os links montados viram `//login`, e os callbacks do OAuth também deixam de bater.
- **Nome do site alterado no painel, mas os e-mails ainda mostram o nome antigo**: o prefixo do e-mail lê a mesma configuração de marca — verifique `app.name` em `installed.php`.
- **HTML na linha de direitos autorais**: apenas `[texto](link)` é suportado; coisas como `<br>` aparecem literalmente como texto.
- **Depois de desativar `powered_by`**: o rodapé deixa de ter a entrada da página de versão, então o HTML puro fica sem link para `/special/version`.

## Lista de verificação

- [ ] Nome do site, `base_url` e e-mail de suporte preenchidos
- [ ] O logotipo é quadrado e o favicon aparece corretamente
- [ ] Os links legais abrem páginas reais
- [ ] Cada um dos três modos da página inicial foi testado uma vez
- [ ] A linha de direitos autorais e os links do rodapé estão certos
- [ ] Aberto em um celular
