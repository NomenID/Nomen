<h1>Image de marque et apparence</h1>

Le nom du site, le logo, le copyright, les liens légaux, le pied de page et la page d'accueil proviennent tous de deux endroits : les valeurs par défaut dans `config/brand.php` et les valeurs réelles dans « Paramètres » de l'administration. **Ne codez pas ces éléments en dur dans les mises en page et les modèles** — sinon, changer le nom du site oblige à modifier une pile de fichiers.

## Toutes les clés de brand.php

| Clé | Variable d'environnement | Description |
| --- | --- | --- |
| `name` | `BRAND_NAME` | nom du site ; utilisé pour les titres, l'en-tête, le pied de page et le préfixe d'objet des e-mails |
| `base_url` | `APP_URL` | adresse absolue (`https://example.com`, sans barre oblique finale) |
| `support_email` | `SUPPORT_EMAIL` | e-mail d'assistance public, affiché sur les pages |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | destinataire des notifications de tickets d'administration, distinct de l'adresse ci-dessus |
| `session_name` | `SESSION_NAME` | le nom du cookie de session |
| `logo` | `BRAND_LOGO` | logo du site ; utilisé par l'en-tête / le favicon / le pied de page ; vide → icône fournie avec le paquet |
| `copyright` | `BRAND_COPYRIGHT` | ligne de copyright du pied de page ; vide → masquée |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | leur propre variable d'environnement | pages de politiques ; vides → masquées |
| `policies` | — | au plus trois politiques ; `role` prend `privacy` / `terms` / `other` |
| `additional_terms` | — | conditions supplémentaires, sans limite, affichées comme un groupe distinct |
| `legal_links` | — | la liste des liens vers les mentions légales sur les pages d'authentification |
| `support_name` | `BRAND_SUPPORT_NAME` | nom de l'équipe d'assistance ; vide → écrit « équipe d'assistance » |
| `footer_links` | — | tableau des liens du pied de page |
| `powered_by` | — | dans le pied de page `Powered by Nomen` ; `false` le désactive |

## La ligne de copyright peut contenir un lien

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[文字](链接)` est rendu en un `<a>` ; le reste est échappé. Seule cette syntaxe est prise en charge — n'y mettez pas de HTML.

## Les trois sortes de liens légaux

| Clé | Où il apparaît | Nombre |
| --- | --- | --- |
| `policies` | la case à cocher de l'inscription, le pied de page | au plus 3, `role` décide de l'usage |
| `additional_terms` | son propre groupe | sans limite |
| `legal_links` | en bas des pages de connexion / de clés temporaires | sans limite ; vide → repli sur le trio de `privacy_url` |

Lorsque le `label` d'une entrée de `policies` est vide, `privacy` / `terms` utilisent des clés du dictionnaire (qui sont traduites), et `other` doit écrire son propre label.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Ce qui a été modifié dans l'administration fait foi** ; `brand.php` ne contient que des valeurs par défaut.

## Logo

Deux façons :

1. Le téléverser dans « Paramètres » de l'administration (135×135, 2 Mo max., atterrit dans `public/assets/develops/`).
1. Donner directement une adresse : `BRAND_LOGO=/assets/brand/icon.svg`.

Lorsque le serveur manque de GD ou que le répertoire n'est pas inscriptible, le téléversement se dégrade en « saisir un lien ». **Le favicon utilise ce même fichier**, mieux vaut donc un SVG ou PNG carré.

## Les trois modes de page d'accueil

Choisi dans « Page d'accueil » de l'administration :

| Mode | Rendu | Quand l'utiliser |
| --- | --- | --- |
| Par défaut | `templates/home.php` | la plupart des sites |
| Une page Pages | `templates/home-page.php` | quand la page d'accueil est un document |
| Modèle personnalisé | `templates/home-custom.php` + `config/home-*.php` | pour une mise en page entièrement personnalisée |

Exemple de modèle personnalisé (`config/home-example.php`) :

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一段话说明这是干什么的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

Dans le tableau renvoyé par le fichier de modèle, `sections` est un tableau de fragments HTML. **Ce HTML n'est pas échappé**, n'écrivez donc que des chaînes que vous contrôlez.

## Titre / sous-titre / boutons de la page d'accueil

Ces éléments de la page d'accueil par défaut sont lus depuis l'administration ; vides, ils retombent sur les valeurs par défaut du dictionnaire :

| Paramètre | Quand il est vide |
| --- | --- |
| Titre | le nom du site |
| Sous-titre | « Une galaxie de comptes gratuits » (traduit selon la langue) |
| Bouton principal | « Télécharger », pointant vers `/w/download` |
| Bouton secondaire | « Démo », pointant vers `/login` |

La rangée de liens en bas (documentation / infos de version / GitHub) peut être masquée individuellement, et des liens personnalisés peuvent être ajoutés.

## Pied de page

Tout passe par `Footer::render()` : il cherche d'abord `config/footer.php`, sinon il utilise le `partials/footer.php` du skin actuel.

```bash
cp config/footer.example.php config/footer.php
```

Le fragment peut utiliser `$brand` / `$links` / `$layout`. Les plugins ajoutent des liens avec `footer.links` et modifient le HTML final avec `footer.html`.

`config/footer.php` **n'est pas dans git** (il contient des choses propres au site) et n'est pas écrasé lors des mises à jour.

## Autres usages de la marque

Les valeurs de `Brand` sont également utilisées pour :

- le préfixe d'objet des e-mails (`EmailTemplate::subjectPrefix()`)
- l'émetteur TOTP (le nom affiché dans les applications d'authentification)
- le nom RP WebAuthn (le nom affiché dans l'invite biométrique)
- le préfixe du titre des notifications internes au site

Après un changement de nom du site, tout cela suit automatiquement ; pas besoin de tout modifier un par un.

## Pièges

- **`base_url` avec une barre oblique finale** : les liens assemblés deviennent `//login`, et les rappels OAuth ne correspondent plus non plus.
- **Nom du site modifié dans l'administration mais les e-mails affichent encore l'ancien nom** : le préfixe d'objet lit la même configuration de marque — vérifiez `app.name` dans `installed.php`.
- **Du HTML dans la ligne de copyright** : seul `[文字](链接)` est pris en charge ; des éléments comme `<br>` s'affichent littéralement comme du texte.
- **Après la désactivation de `powered_by`** : le pied de page n'a plus d'entrée vers la page de version, donc le HTML brut ne contient aucun lien vers `/special/version`.

## Liste de contrôle

- [ ] Nom du site, `base_url` et e-mail d'assistance sont tous remplis
- [ ] Le logo est carré et le favicon s'affiche correctement
- [ ] Tous les liens légaux ouvrent de vraies pages
- [ ] Chacun des trois modes de page d'accueil a été essayé une fois
- [ ] La ligne de copyright et les liens du pied de page sont corrects
- [ ] Ouvert sur un téléphone
