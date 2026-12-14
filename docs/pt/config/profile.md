# config/profile.php

> Esta página é gerada por `code-scripts/docgen.php`; gere novamente depois de alterar o código — edições manuais são sobrescritas.
>
> Fonte: `config/profile.php`

Âmbito de edição dos campos do perfil: se os utilizadores normais podem alterar o próprio género / data de nascimento. Os administradores não são limitados; numa família, os pais gerem estes dois campos para os filhos.

2 itens no total.

## editable

| Chave | Variável de ambiente | Valor padrão | Descrição |
|---|---|---|---|---|
| `editable.gender` | — | true | Se os utilizadores normais podem alterar o próprio género. Os administradores estão isentos; os pais gerem os filhos numa família. |
| `editable.birth_date` | — | true | Se os utilizadores normais podem alterar a própria data de nascimento. Os administradores estão isentos; os pais gerem os filhos numa família. |
