<h1>Quick Central Login : première partie sans confirmation</h1>

Les demandes d'autorisation des applications de première partie (`developer_id = 1`) émettent le code directement, sans afficher de page de confirmation ; l'URL de rappel porte une marque `spicallogin`, sur laquelle la partie intégratrice affiche « Connexion rapide réussie ».

**Non distribué avec le paquet de version** ; clonez-le vous-même si besoin. Ce plugin est essentiellement une implémentation du « login central de CaelLabID » ; l'installer sur d'autres sites n'a aucun sens.

## Installation

```bash
git clone https://github.com/NomenID/plugin-quick-central-login plugins/quick-central-login
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr', 'quick-central-login'],
```

Nécessite le cœur **≥ 1.10.2** (`oauth.authorize.quick` existe depuis 1.3.2 ; le `oauth.authorize.quick.settings` utilisé par le plugin depuis 1.1.0 existe depuis 1.10.2).

## Ce qu'il fait

1. Se branche sur `oauth.authorize.quick` : détermine si la demande vient d'une application de première partie et si l'utilisateur n'a pas désactivé la connexion rapide.
1. Si oui, renvoie une chaîne de marque et le cœur saute la liste de permissions une par une :
  - L'application **a déjà été autorisée** : le code est émis directement et le rappel porte `spicallogin=<标记>` ;
  - **Pas encore autorisée** : une page intermédiaire s'affiche (animation de coche + soumission automatique), l'utilisateur revient directement après l'avoir vue, et le rappel **ne porte pas** `spicallogin`.
1. Se branche sur `oauth.authorize.quick.settings` : indique à la page intermédiaire que l'entrée pour « désactiver la connexion rapide » est `/special/quick-login`.
1. Fournit à l'utilisateur une page d'interrupteur sur `/special/quick-login`.

La préférence de l'utilisateur est stockée dans la table propre du plugin `quick_login_prefs` ; **aucun enregistrement = activé** (activé par défaut).

## Ce que voit l'utilisateur

- Activé et application déjà autorisée : se connecter depuis l'application de première partie vous ramène directement, sans flash de page.
- Activé, première utilisation : vous voyez d'abord la page intermédiaire à coche, qui vous ramène à l'application automatiquement après 1,2 seconde.
- Désactivé : la page de confirmation s'affiche normalement.
- L'utilisateur peut le modifier sur `/special/quick-login` ; la page intermédiaire a aussi une entrée.

## Ce que la partie intégratrice doit faire

Quand le rappel porte `spicallogin`, affichez un message « Connexion rapide réussie » — car sur ce chemin **une page d'autorisation n'a peut-être jamais été rendue** ; l'utilisateur revient sans s'en apercevoir et, sans le message, il croirait que rien ne s'est produit.

```php
$quick = isset($_GET['spicallogin']);
```

**Vérifiez seulement la présence du paramètre, ne comparez jamais sa valeur** : la valeur est une marque de produit (`caellab-launch-plan-sister-project-quick-login`) qui change et diffère d'une instance à l'autre.

## Pièges

- **`developer_id = 1` est le contrôle de première partie codé en dur**. Si l'application du site n'est pas id 1, corrigez son `developer_id` d'abord dans le panneau d'administration, sinon elle passera toujours par le flux de confirmation.
- **Le cœur a supprimé la connexion rapide intégrée** (depuis 1.3.2). Les anciennes versions du cœur intégraient cette capacité ; ne les activez pas en même temps que le plugin.
- **Passer par la page de confirmation est la valeur sûre par défaut**. N'installez pas ce plugin sur tous les sites juste pour rendre le flux « plus fluide » — il suppose que « cette application appartient à ce site même ».
- **Après que l'utilisateur l'a désactivé**, `quick_login_prefs` contiendra une ligne `0` ; supprimer cette ligne équivaut à le réactiver.

## Liste de contrôle

- [ ] Cœur ≥ 1.3.2
- [ ] Le `developer_id` de l'application de première partie est 1
- [ ] `/special/quick-login` s'ouvre et l'interrupteur se sauvegarde
- [ ] Connexion depuis l'application de première partie : pas de page de confirmation, le rappel porte `spicallogin`
- [ ] Après désactivation, la page de confirmation s'affiche de nouveau
