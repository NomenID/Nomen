<h1>Site Notice : barre d&#39;information de la page de connexion</h1>

Accroche une barre d'information sous l'en-tête de la page de connexion et de la page d'inscription. Le site de démonstration officiel l'utilise pour dire que « les comptes de ce site appartiennent uniquement à ce site, pas à CaelLabID ».

**Non distribué avec le paquet de publication**. Le texte est écrit dans le code et est destiné au site de démonstration ; les autres sites doivent changer le texte ou en écrire un propre.

## Installer

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Nécessite un cœur **≥ 1.5.0**.

## Ce qu'il fait

Se branche sur `auth.notice` : émet un fragment HTML sous l'en-tête des pages de connexion / inscription. Si quelqu'un a déjà écrit un contenu, il n'est pas écrasé (la valeur d'origine est renvoyée).

Il enregistre aussi le hook `homepage.notice`, mais le **cœur n'émet pas cet événement pour l'instant**, donc il dort : l'information de la page d'accueil passe par une autre voie (l'option « Page d'accueil » de la zone d'administration) ; n'attendez pas de ce plugin qu'il affiche quelque chose sur la page d'accueil.

## Changer le texte

Le texte se trouve dans `src/Plugin.php`, sous la forme d'une clé `t()` :

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Pour le changer, il faut aussi changer les 25 entrées sous `i18n/` (la clé est exactement cette phrase en anglais). Après le changement, exécutez :

```bash
php docs-internal/i18n/extract.php --check
```

## Style

`assets/notice.css` : prend les couleurs des variables du site et suit aussi bien les thèmes clairs que sombres. Pour changer l'apparence, modifiez ce fichier ; pour des apparences différentes selon les pages, les classes passées sont `site-notice` et `site-notice--plain`.

## Pièges

- **Ne l'utilisez pas comme un vrai système d'annonces**. Il n'apparaît que sur les pages de connexion / inscription, n'a pas de bouton « fermer » et ne suit pas le « lu ». Pour les annonces, écrivez votre propre hook `auth.notice` ou utilisez l'option de la page d'accueil dans la zone d'administration.
- **Dès que le plugin est désactivé, l'information disparaît immédiatement**, sans vider le cache.
- **Le domaine dans le texte** (`id.caellab.com`) est codé en dur ; si le site change de domaine, il faut le changer.

## L'utiliser comme modèle

Pour écrire votre propre plugin d'information, ce plugin est le plus petit exemple complet : un hook + un CSS + 25 entrées, sans routes, sans tables. Le copier et changer le texte est plus rapide que de partir d'un squelette.
