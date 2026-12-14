# config/brand.php

> Cette page est générée par `code-scripts/docgen.php` ; après une modification du code, il suffit de la régénérer — toute modification manuelle sera écrasée.
>
> Source : `config/brand.php`

Valeurs de repli liées à la marque : nom du site, adresse, e-mail d'assistance, icône, copyright du pied de page, liens juridiques. L'assistant d'installation et les "Paramètres" du panneau d'administration écrivent dans `installed.php` et la base de données ; les littéraux ici ne sont que des valeurs initiales. Ce qui est modifié dans le panneau d'administration n'écrase pas ces valeurs.

18 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Icône du site : utilisée dans l'en-tête, le favicon et le pied de page. Vide = l'icône Nomen fournie. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Image d'aperçu social (og:image). De nombreuses plateformes rejettent le SVG, elle est donc distincte de l'icône du site. Par défaut : la couverture fournie de 1200x630 ; définissez votre propre image, ou laissez vide pour omettre og:image. |
| `loading_logo` | — | false | Utiliser l'icône du site comme marque de chargement au premier affichage. Par défaut false : toujours utiliser la marque Nomen fournie, afin que l'animation de chargement reste reconnaissable après le remplacement de l'icône du site. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Ligne de copyright du pied de page, remplie par le propriétaire du site. Vide = masquée. Les liens utilisent [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Pages de politiques publiques et directives pour les développeurs ; les valeurs vides masquent les liens correspondants. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | tableau vide | Politiques du site, jusqu'à trois. role est privacy / terms / other et détermine comment l'élément est utilisé dans la case d'inscription et les liens de politiques ; label peut être vide pour privacy / terms (des clés de dictionnaire sont utilisées) mais est requis pour other ; une url vide masque l'élément. Une fois la page des paramètres d'administration utilisée, la base de données l'emporte ; ce sont des valeurs par défaut. |
| `additional_terms` | — | tableau vide | Conditions supplémentaires : un nombre quelconque d'éléments, rendus comme un groupe séparé sans utiliser les trois emplacements de politiques. Chaque élément : ['label' => ..., 'url' => ...] |
| `legal_links` | — | tableau vide | Liens juridiques sur les pages d'authentification (connexion / clé temporaire), chacun ['label' => ..., 'url' => ...]. Les libellés sont affichés tels qu'écrits ; les clés de dictionnaire comme 'Privacy Policy' sont traduites. Vide = recours à privacy_url / terms_url / developer_guidelines_url dans cet ordre. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Nom de l'équipe d'assistance utilisé sur les pages de connexion et de récupération ; vide = "Support team". |
| `footer_links` | — | tableau vide | Liens du pied de page, ajoutez-en selon vos besoins : ['label' => 'Privacy', 'url' => '/privacy'] Lorsque le plugin Pages est activé, Brand::footerLinks() ajoute aussi une entrée de documentation. |
| `powered_by` | — | true | Attribution dans le pied de page. Facultatif : le désactiver n'affecte aucune licence (NOTICE est informatif). Lorsqu'il est activé, il renvoie vers /special/version ; sans JS, le href pointe directement vers la page de version. |
