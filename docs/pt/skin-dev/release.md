<h1>Publicando uma skin</h1>

Uma skin é um projeto independente: seu próprio repositório, seu próprio número de versão, sua própria licença, sem relação com o ritmo de lançamentos do núcleo.

## Números de versão

`major.minor.patch`, escrito em `version` no `skin.json`:

| Dígito | Quando aumentar |
| --- | --- |
| `patch` | Mudanças de cor, correções de layout, mudanças de texto |
| `minor` | Adicionar coisas: novas sobrescritas de templates, novas opções de configuração, novos partials |
| `major` | A estrutura do layout mudou, ou um layout suportado por um núcleo antigo deixou de ser suportado |

## O manifesto

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` contém a **frase original em inglês**; na renderização ela passa por `t()`, e as traduções ficam em `i18n/<idioma>.json`.
- `license` é um identificador SPDX, consistente com o texto completo do `LICENSE` no diretório.
- `slug` é apenas o nome do diretório; não precisa entrar no manifesto.

## Regras de ativação

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` é a skin padrão do site; a variável de ambiente `DEFAULT_SKIN` tem prioridade.
- `enabled` é a lista de skins permitidas; a página de configurações do usuário só lista essas. Omitir a chave inteira significa sem restrições.
- Quando **`default` aponta para uma skin que não existe, ele cai automaticamente para a primeira utilizável na lista**, então o site não fica em branco.
- A escolha do próprio usuário tem prioridade: configurações da conta → cookie → padrão do site. Por isso, quando o administrador do site troca a skin padrão, usuários antigos continuam vendo a que escolheram.

## Instalação

Baixe o zip do Release, extraia para `skins/` do site, confirme que `skins/example/skin.json` existe; depois escreva `example` em `enabled`.

CSS / JS ficam no `assets/` próprio da skin; o núcleo os serve a partir de `/skin-assets/example/`, sem precisar copiar para `public/`. Gere os endereços no layout com `Skins::assetUrl($self, 'file.css')`.

## Antes de lançar

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Depois, clique manualmente por esta lista de verificação:

- [ ] Página inicial (uma vez para cada um dos três modos)
- [ ] `/login` `/register` (os formulários conseguem enviar)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` depois de entrar (layout `app`)
- [ ] `/admin` (layout `admin-app`)
- [ ] Claro e escuro — ver cada um uma vez
- [ ] Ver RTL uma vez em árabe
- [ ] Ver uma vez na largura de celular

## Commit e publicação

```bash
git tag v1.0.0
git push origin main --tags
```

Escreva a descrição do Release em termos das **mudanças visíveis** ("a página de login virou duas colunas que se empilham em telas estreitas"), não títulos de commit. A skin não precisa de um site de download separado; `git clone` é a forma de instalação.

## Distribuição junto com o pacote do núcleo

Entre as skins oficiais, apenas `nomen-2026` atualmente acompanha o pacote de lançamento (`nomen-ssr` passou para instalação manual em 2026-11-25). Para uma skin de terceiros entrar no pacote, é preciso mudar `$bundledSkins` em `code-scripts/build-dist.php` do núcleo e aceitar que "todo site novo virá com ela". Em geral, não recomendado — skin é uma escolha de aparência; deixar o dono do site clonar é mais adequado.

## Revisar depois de uma atualização do núcleo

Quando o núcleo adiciona novas variáveis de layout, hooks ou templates, a skin pode precisar acompanhar. Depois de atualizar, percorra a lista de verificação manual acima, com atenção para:

- Se as meta tags no cabeçalho da página ainda estão lá (o hook `layout.head` foi alterado?)
- Se as páginas de plugin ainda renderizam corretamente (a cadeia de busca de templates de plugins mudou?)
- Se a área administrativa ainda abre (caminhos de assets no layout `admin-app`)

**Uma skin quebrada costuma parecer assustadora** (erro 500 no site inteiro ou todos os estilos sumindo), então as skins oficiais precisam ser testadas junto com uma atualização do núcleo.
