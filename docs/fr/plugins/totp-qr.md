<h1>TOTP QR : dessiner le code QR localement</h1>

Le code QR de la page de configuration de la vérification en deux étapes est dessiné par ce plugin **dans le navigateur**. S'il n'est pas installé, la page de configuration n'affiche que le texte de la clé et l'utilisateur la saisit manuellement.

Pourquoi un plugin séparé : avant, l'adresse `otpauth://` était intégrée dans l'URL d'un service QR tiers, c'est-à-dire que la clé de vérification était envoyée à l'autre partie. Maintenant, la clé ne sort pas du site.

## Installer

Fourni avec le paquet et activé par défaut ; **aucune configuration nécessaire**, ni création de table.

## Comment il fonctionne

Le plugin fournit un objet global :

```js
window.NomenQr = {
    render: function (uri) { return { size: 200, path: 'M...' }; }
};
```

La page de configuration du cœur (composant Vue `TotpSection`) dessine un `<svg>` quand elle reçoit `{size, path}` ; sinon elle se dégrade en « impossible de charger le code QR, veuillez saisir la clé manuellement ». Donc :

- Plugin désactivé → dégradation de la fonction, pas d'erreur.
- Échec du chargement du plugin → idem.
- Vous voulez changer l'implémentation (par ex. une bibliothèque QR en WebAssembly) → il suffit de garder cette interface.

Il n'est enregistré pour être chargé que sur les deux pages `/settings` et `/recovery/secure` ; nulle part ailleurs.

## Notes d'implémentation

L'encodeur est intégré (`assets/qr.js`) : mode octet, niveau de correction M, versions 1–10, sélection automatique du masque. Aucune dépendance externe, aucune requête réseau, et il ne lit rien en dehors de `window`.

## Pièges

- **Ne chargez pas `qr.js` manuellement sur d'autres pages** : il enregistre un objet global ; le charger plusieurs fois n'a aucun sens.
- **N'écrivez pas la clé dans `console.log`** : l'erreur la plus facile à commettre en déboguant le QR ; la console du navigateur peut être capturée en capture d'écran et lue par des plugins.
- **Thème sombre** : le code QR doit être scanné sur fond blanc ; le cœur gère déjà la couleur de fond ; quand vous modifiez les styles, ne foncez pas le fond.
- **La longueur de la clé détermine la version** : les clés très longues (\>32 octets) utilisent des versions supérieures ; `qr.js` prend en charge jusqu'à la version 10 ; au-delà, impossible à dessiner.

## Liste de contrôle

- [ ] Un code QR apparaît dans `/settings`
- [ ] Le scanner avec le téléphone l'ajoute à l'application d'authentification
- [ ] Après désactivation du plugin, la page ne génère pas d'erreur (dégradation vers la saisie manuelle)
- [ ] La clé n'est pas imprimée dans la console depuis la page
