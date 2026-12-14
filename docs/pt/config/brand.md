# config/brand.php

> Esta página é gerada por `code-scripts/docgen.php`; depois de alterar o código, basta gerá-la novamente — alterações manuais serão sobrescritas.
>
> Fonte: `config/brand.php`

Valores de fallback relacionados à marca: nome do site, endereço, e-mail de suporte, ícone, copyright do rodapé, links legais. O assistente de instalação e as "Configurações" do painel de administração gravam em `installed.php` e no banco de dados; os literais aqui são apenas valores iniciais. O que for alterado no painel de administração não sobrescreve estes valores.

18 itens no total.

## Itens de configuração

| Chave | Variável de ambiente | Padrão | Descrição |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Ícone do site: usado no cabeçalho, no favicon e no rodapé. Vazio = o ícone Nomen incluído. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Imagem de pré-visualização social (og:image). Muitas plataformas rejeitam SVG, por isso é separada do ícone do site. Padrão: a capa incluída de 1200x630; defina a sua própria imagem ou deixe vazio para omitir og:image. |
| `loading_logo` | — | false | Use o ícone do site como marca de carregamento na primeira renderização. Padrão false: use sempre a marca Nomen incluída, para que a animação de carregamento continue reconhecível após substituir o ícone do site. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Linha de copyright do rodapé, preenchida pelo proprietário do site. Vazio = oculto. Os links usam [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Páginas de políticas públicas e diretrizes para desenvolvedores; valores vazios ocultam os links correspondentes. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | matriz vazia | Políticas do site, até três. role é privacy / terms / other e decide como o item é usado na caixa de seleção de registro e nos links de políticas; label pode ficar vazio para privacy / terms (usam-se chaves de dicionário), mas é obrigatório para other; uma url vazia oculta o item. Uma vez usada a página de configurações do administrador, o banco de dados vence; estes são valores padrão. |
| `additional_terms` | — | matriz vazia | Termos adicionais: qualquer número de itens, exibidos como um grupo separado sem usar os três slots de políticas. Cada item: ['label' => ..., 'url' => ...] |
| `legal_links` | — | matriz vazia | Links legais nas páginas de autenticação (entrar / chave temporária), cada um ['label' => ..., 'url' => ...]. Os rótulos são exibidos como escritos; chaves de dicionário como 'Privacy Policy' são traduzidas. Vazio = recorrer a privacy_url / terms_url / developer_guidelines_url nessa ordem. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Nome da equipe de suporte usado nas páginas de entrada e recuperação; vazio = "Support team". |
| `footer_links` | — | matriz vazia | Links do rodapé, adicione conforme necessário: ['label' => 'Privacy', 'url' => '/privacy'] Quando o plugin Pages está ativado, Brand::footerLinks() também adiciona uma entrada de documentação. |
| `powered_by` | — | true | Atribuição no rodapé. Opcional: desativá-la não afeta nenhuma licença (NOTICE é apenas informativo). Quando ativado, ele aponta para /special/version; sem JS, o href leva diretamente à página da versão. |
