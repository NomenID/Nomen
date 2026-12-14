<h1>Skins</h1>

Um skin decide a aparência do site; não toca em roteamento nem em dados. Um skin é um diretório `skins/<slug>/` mais um `skin.json`.

## Ativar e escolher

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: o que visitantes sem login veem; a variável de ambiente `DEFAULT_SKIN` tem prioridade.
- `enabled`: o que os usuários podem escolher na página de configurações. Omitir a chave inteira significa sem restrição.
- Quando `default` aponta para um skin inexistente, cai automaticamente no primeiro skin utilizável da lista.
- A escolha do usuário vence: configurações da conta → cookie `nomen_skin` → padrão do site.

## Os três layouts devem existir

| Layout | Usado para |
| --- | --- |
| `default` | Todas as páginas renderizadas diretamente |
| `app` | A área do aplicativo após o login (casca Vue) |
| `admin-app` | A área de administração (casca Vue) |

**O núcleo não tem fallback de layout**: um layout ausente cai apenas no layout homônimo do skin padrão; se este skin for o próprio padrão, essa página retorna 500 diretamente.

## Skins oficiais

| Skin | Posicionamento | Instalação |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Padrão: fundo de céu estrelado, páginas de autenticação em estilo cartão | Acompanha o pacote |
| [nomen-ssr](skins/nomen-ssr.nomen) | Leve: sem mapa de estrelas, texto primeiro, coluna estreita | Instalação manual |

Desde 2026-11-25, `nomen-ssr` não é mais distribuído com o pacote de versão; se precisar, clone manualmente para `skins/nomen-ssr/`.

Ambos usam o `public/css/style.css` do núcleo; os skins não trazem folha de estilos própria — as cores são alteradas por variáveis CSS.

## Escrever o seu

Comece pelo esqueleto: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Tópico | Documentação |
| --- | --- |
| Diretório, instalação, primeiras mudanças | [Escrever um skin](skin-dev/index.nomen) |
| Responsabilidades dos layouts e chamadas necessárias | [Layouts](skin-dev/layouts.nomen) |
| Ordem de busca ao sobrescrever templates | [Sobrescritas de templates](skin-dev/templates.nomen) |
| Variáveis CSS, claro/escuro, RTL, `?v=` | [Recursos estáticos](skin-dev/assets.nomen) |
| Regras de publicação e ativação | [Publicar um skin](skin-dev/release.nomen) |
