<h1>nomen-2026 (tema padrão)</h1>

Fundo de céu estrelado + páginas de autenticação em estilo cartão. É o tema padrão; um site recém-instalado já vem com ele.

## Índice

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Recursos

- **Fundo de céu estrelado**: `require Skins::template('_site_sky')` inclui o parcial do núcleo e o coloca na camada inferior da página. Se não quiser, sobrescreva `_site_sky` com um arquivo vazio — este também é o exemplo de que "um tema pode sobrescrever parciais compartilhados".
- **Claro/escuro**: `data-theme` fica na tag `<html>`, com dois conjuntos de variáveis em `style.css`. Um script inline na primeira tela evita o flash.
- **Páginas de autenticação em estilo cartão**: login / registro / verificação em duas etapas são cartões centralizados; os estilos vêm do CSS do núcleo e o tema cuida apenas do layout.
- **Menu lateral móvel**: o parcial `_mobile_menu`, com selo de notificações após o login.

## O que o usuário vê

- Início: título + subtítulo + dois botões + blocos de conteúdo (os blocos vêm do hook `homepage.sections`).
- Cabeçalho: logotipo, navegação (`Nav::items()`), seletor de idioma (quando a troca é permitida), alternador de tema, ícone de notificações.
- Rodapé: linha de direitos autorais (suporta `[texto](link)`), links de políticas, `Powered by Nomen`.

## Sugestões de personalização

| O que mudar | Onde |
| --- | --- |
| Cores | Sobrescreva as variáveis CSS nos dois pontos `:root` e `[data-theme="light"]` |
| Textos / botões do início | Admin "Início", sem tocar no tema |
| Remover o céu estrelado | Sobrescreva o template `_site_sky` |
| Rodapé | Copie `config/footer.example.php` para `config/footer.php` |
| Itens de navegação do cabeçalho | O hook `nav.items`, não altere o layout |

## Armadilhas

- **Não confunda `landing.php` com `home.php`**: o primeiro é o template de página de destino deste tema; o segundo, a página inicial padrão do núcleo. Quando o admin coloca o início no "modo padrão", usa-se `home.php`.
- **Não adicione cabeçalho PHP a `app.php` / `admin-app.php`**: os componentes Vue desenham sua própria navegação; se adicionar, empilha duas camadas.
- **Depois de mudar o CSS, lembre-se de mudar `?v=`**: o número de versão de `style.css` está fixo no layout; se você mudar o arquivo sem mudar a versão, o navegador e o CDN ainda servem a versão antiga.

## Código-fonte

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
