<h1>Statut mobile et confirmation sur téléphone</h1>

Le statut que les clients mobiles interrogent (par exemple les demandes de connexion en attente de confirmation) provient d'un seul point de terminaison, `GET /api/mobile/status`. Les plugins ajoutent leurs propres sections via le hook `mobile.status`. Le cœur définit seulement l'enveloppe et ne dépend d'aucun plugin.

## Points de terminaison

| Point de terminaison | Rôle |
| --- | --- |
| `GET /api/mobile/status` | Agréger le statut mobile ; les plugins renvoient des sections |
| `POST /api/mobile/device-token` | Le serveur d'une app échange son jeton d'accès OAuth contre un jeton d'appareil de longue durée |

`/api/mobile/status` accepte deux types d'authentification :

- `Authorization: Bearer <access token>` : un jeton d'accès OAuth ou un jeton d'appareil portant le scope `mobile.status`.
- Session de navigateur de même origine : utilisée par une page de confirmation ; vérifiée uniquement en l'absence de jeton Bearer.

Le paramètre de requête `access_token` n'est pas accepté. Un jeton manquant renvoie 401 ; un jeton sans `mobile.status` renvoie 403 avec `missing_scope: ["mobile.status"]` pour que le client puisse se réautoriser. Les réponses portent `Cache-Control: no-store` et sont limitées en débit par jeton/session ; au-delà de la limite, 429 avec `poll_after`.

## Réponse

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` est exprimé en secondes. La valeur de premier niveau est la suggestion au repos (15 par défaut) ; une section peut demander une valeur plus petite lorsqu'elle a du travail (par exemple 1–2 tant que des demandes sont en attente), et les clients prennent la plus petite valeur présente. Les plugins omettent leur section quand il n'y a rien à signaler ; sans listener `mobile.status`, la réponse contient toujours `ok` et un `sections` vide. Si un callback lève une exception, seule sa propre section manque. Si la réponse entière dépasse 64 Ko, les sections sont supprimées à partir de la fin et `truncated: true` est ajouté.

## Scopes

La table des scopes du cœur contient `mobile.status` (risque moyen). Les plugins enregistrent leurs propres scopes via `oauth.scopes` ; une section qui lit des données sensibles doit vérifier `context.scopes` pour son propre scope, pas seulement le scope de base `mobile.status` — sinon un jeton émis avant l'installation du plugin verrait automatiquement les nouvelles données.

## Le hook mobile.status

Avec le `Hooks::filter` habituel, une exception dans un callback interromprait toute la chaîne ; l'agrégation de statut isole chaque callback. C'est équivalent à `Hooks::filterIsolated('mobile.status', [], $context)` :

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` contient `user_id`, `scopes` (les scopes accordés au jeton ; tous les scopes pour une authentification par session), `via` (`token` / `session`), `client_id`, `user_agent` et `ip`. Règles :

- Lecture seule, sans effet de bord, sérialisable en JSON ; la clé de la section est le slug du plugin.
- Ne mettez pas d'écritures dans le point de terminaison de statut (approuver/annuler passent toujours par les points de terminaison POST du plugin).
- La réponse de statut n'est jamais mise en cache entre les requêtes.

## Jetons d'appareil

Une app mobile ne peut généralement pas appeler directement le site ID après la connexion. Son serveur peut échanger son propre jeton d'accès contre un jeton d'appareil de plus longue durée portant des scopes précis :

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Renvoie `token` (utilisé de la même façon dans `Authorization: Bearer`), `token_type`, `expires_in` et `scope`. Si `scope` est omis, tous les scopes du jeton parent sont repris ; les scopes demandés doivent déjà appartenir au jeton parent, et ceux qui manquent renvoient 403 + `missing_scope`. La durée de vie est contrôlée par `device_token_ttl` dans `config/app.php` (30 jours par défaut) ; les jetons d'appareil vivent dans la même table que les jetons d'accès normaux et peuvent être révoqués de la même façon.

## Discipline d'interrogation

- N'interrogez qu'au premier plan ; arrêtez quand la page est masquée ou quand l'app passe en arrière-plan, et vérifiez une fois au retour.
- Au repos, utilisez le `poll_after` de premier niveau (15 secondes par défaut). Tant que des demandes sont en attente, utilisez la valeur de la section (généralement 1–2 secondes).
- En cas de 429, reculez selon `poll_after` / `Retry-After` ; reculez aussi en cas d'échec.
- Il n'y a pas de push. Un téléphone avec ni la page ni l'app ouverte ne reçoit rien ; gardez la connexion par QR code ou un autre repli sur la page de connexion de l'ordinateur.

## Implémentation de référence

Le plugin `device-login` fourni est un exemple complet : sur l'ordinateur, `/device-login/start` prend le compte et affiche un code à deux chiffres ; sur le téléphone, `/device-login/confirm` ou une app interroge avec un jeton portant les scopes `mobile.status` + `device-login` et approuve ou annule via `POST /device-login/approve` / `deny`.
