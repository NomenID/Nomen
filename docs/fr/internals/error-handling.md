<h1>Gestion des erreurs</h1>

Il n'y a qu'un seul principe : **le pas qui signale l'erreur ne doit pas lui-même exploser**. C'est pourquoi la page d'erreur ne lit pas le pack de langue, pas le skin, et ne consulte pas la base de données — si l'un de ces trois éléments casse, vous voyez encore une phrase compréhensible au lieu d'un écran blanc.

## La page d'erreur

`src/ErrorPage.php` gère toutes les issues :

| Entrée | Déclencheur |
| --- | --- |
| `Response::error($code, $message)` | Le contrôleur signale lui-même une erreur |
| `set_exception_handler` | Exception non interceptée |
| `register_shutdown_function` | Vraie erreur fatale (mémoire épuisée, erreur d'analyse) |

Il jette d'abord tout le HTML à moitié rendu qui traîne dans le tampon, puis il rend — donc pas de « page rendue à moitié + bloc de texte rouge dessous ».

`Response::error()` accepte ces codes : `400` `403` `404` `405` `429` `500` `503`. Il suffit de l'appeler directement depuis les plugins :

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Accès non autorisé : toujours 404, jamais 403** : un 403 revient à confirmer « cette entrée existe », ce qui peut servir à sonder.

## Le numéro du 500

À partir de 500, un numéro hexadécimal de 8 chiffres est généré et écrit à la fois dans le journal d'erreurs et sur la page :

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Faites-vous rapporter ce numéro par l'utilisateur ; `grep 3f9a1c7e` localise cet incident. Les 4xx ne génèrent pas de numéro (ce sont des refus normaux, pas des pannes).

## APP\_DEBUG

Avec `APP_DEBUG=1` dans `.env`, la page 500 inclut le type d'exception, le message, la ligne du fichier et la trace d'appel ; désactivé, seul le numéro s'affiche.

**Ne jamais l'activer en production.** Cela expose les chemins de fichiers et la structure interne. Pratique pour le débogage local ; vérifiez une fois avant la livraison :

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Journalisation

Tout passe par `error_log()` vers le journal d'erreurs de PHP-FPM (sous BaoTa : `/www/wwwlogs/<domaine>.error.log`). Avec un préfixe entre crochets pour faciliter le grep :

| Préfixe | Source |
| --- | --- |
| `[nomen]` | Erreurs du cœur |
| `[Plugins]` | Chargement des plugins, enregistrement des hooks |
| `[SECURITY]` | Problèmes de configuration comme pepper non défini |
| `[Session]` / `[redis]` | Repli du backend de session |

Pour déboguer dans les plugins, écrivez de la même façon :

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**N'écrivez pas de données utilisateur dans les journaux** : ni e-mails, ni données privées au-delà de l'IP, ni jetons, ni hachages de mots de passe. Les journaux sont vus par les opérateurs, sauvegardés et diffusés.

## Codes d'erreur courants

| Code | Quand l'utiliser |
| --- | --- |
| 400 | Paramètres invalides (pas un CSRF manquant — cela suit la sémantique 419/403 que vous décidez) |
| 403 | On sait clairement qui demande, mais il n'a pas la permission |
| 404 | La ressource n'existe pas, ou on ne veut pas révéler si elle existe |
| 405 | Mauvaise méthode (un endpoint GET appelé en POST) |
| 429 | Limite de débit (l'en-tête de réponse porte `Retry-After`) |
| 500 | Problème de code / de configuration |
| 503 | Maintenance, dépendance indisponible |

## Écran blanc / page tronquée

| Symptôme | Quoi vérifier d'abord |
| --- | --- |
| Blanc pur, aucune sortie | L'erreur fatale PHP a été attrapée par le shutdown, mais le journal devrait contenir un `[nomen] [xxxx]` |
| Page à moitié rendue puis coupée | Le modèle a fait `require` d'un fichier inexistant, ou `exit` est sorti prématurément |
| 500 mais pas de `[nomen]` dans le journal | Possiblement une erreur au niveau nginx / php-fpm (502, connexion refusée), pas PHP |
| Les caractères chinois deviennent des points d'interrogation | La connexion à la base n'est pas réglée sur utf8mb4, ou le fichier lui-même n'est pas en UTF-8 |

`php -l` ne vérifie que la syntaxe ; les erreurs d'exécution (appel d'une méthode inexistante, types incompatibles) se trouvent dans les journaux. PHP 8 est strict sur les types, donc les replis comme `$x ?? ''` doivent exister là où il le faut.

## Personnaliser la page d'erreur

Le style et les textes de `ErrorPage` sont intégrés et **ne passent pas par le skin** (ils s'affichent même si le skin est cassé). Pour les changer, il faut éditer `src/ErrorPage.php` — déconseillé dans un projet publié publiquement, car les mises à niveau l'écrasent. Pour une vraie personnalisation, modifiez les chaînes statiques qui s'y trouvent ; ne branchez pas de base de données.

## Liste de contrôle

- [ ] `APP_DEBUG` désactivé en production
- [ ] Les nouveaux appels `Response::error()` utilisent un code approprié (pas tout en 500)
- [ ] L'accès non autorisé renvoie 404
- [ ] Le numéro du 500 est trouvable dans le journal
- [ ] Pas de mots de passe, jetons ou clés privées dans les journaux
