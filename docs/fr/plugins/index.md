<h1>Plugins officiels</h1>

Six sont fournis avec le paquet de version : `pages`, `open-platform`, `geoip`, `totp-qr`, `search` et `api-code`. Les deux autres (`quick-central-login` et `site-notice`) ne sont pas dans le paquet ; installez-les vous-même si besoin.

Chaque plugin est **son propre dépôt, Apache-2.0**, avec son propre rythme de versions indépendant du noyau. L'activation fonctionne de la même façon pour tous : mettez le dossier dans `plugins/` et ajoutez le nom à `enabled` dans `config/plugins.php`.

| Plugin | Activé par défaut | Rôle | Exigences supplémentaires |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Oui | Documentation sur site : écrire des pages Markdown dans le site | Aucune |
| [open-platform](open-platform.nomen) | Oui | Portail développeurs : laisser d'autres créer des applications OAuth en libre-service | Aucune |
| [geoip](geoip.nomen) | Oui | Rechercher le pays / le lieu par IP | **Vous devez installer geoip2 et le mmdb vous-même** |
| [totp-qr](totp-qr.nomen) | Oui | Dessiner le QR code de vérification en deux étapes dans le navigateur | Aucune |
| [search](search.nomen) | **Non** | Recherche dans le site | Moteur externe facultatif |
| [api-code](../api-code.nomen) | **Non** | Liaison d'identifiant + connexion par code via un point de terminaison HTTP | Un point de terminaison HTTP capable d'envoyer des codes |
| [quick-central-login](quick-central-login.nomen) | Pas dans le paquet | Connexion sans consentement pour les applications propriétaires | Noyau ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Pas dans le paquet | Barre d'avis sur la page de connexion | Noyau ≥ 1.5.0 |

## Installer un plugin absent du paquet

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Puis ajoutez-le à `enabled` et lancez :

```bash
php bin/nomen plugins list      # confirmez qu'il est « activé », pas « activé mais chargement échoué »
```

## Trois étapes générales de dépannage

1. `php bin/nomen plugins list` — s'est-il chargé, et quelle condition l'a sauté (version / extension PHP).
1. Regardez `error_log` ; un échec de chargement de plugin écrit une ligne avec la raison.
1. Regardez les pages du plugin : les chemins `mounts` et les slugs `specialPages` de son manifeste.

La raison de saut la plus courante est que `requires.Nomen` n'est pas satisfait. Si un plugin « ne répond plus » soudainement après une mise à niveau du noyau, vérifiez ce point d'abord.
