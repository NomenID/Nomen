<h1>Hooks</h1>

Les hooks sont des points d'extension que le cœur ouvre de sa propre initiative, en deux types : `run` signifie « quelque chose s'est produit, on vous en informe », `filter` signifie « vous pouvez encore modifier cette valeur ».

**La validation du mot de passe, l'authentification à deux facteurs et l'examen des demandes de récupération — la question de savoir si l'on « passe » ou non — restent décidés par le cœur** : un plugin ne peut pas faire passer un utilisateur sans vérification. Quand il faut décider, selon l'adresse IP, l'appareil ou le niveau de risque, « faut-il d'abord bloquer cette connexion ? », utilisez `auth.login.pre` / `auth.register.pre` : ils ne peuvent qu'autoriser, refuser ou exiger une vérification humaine supplémentaire ; ils n'ont pas accès au mot de passe et ne peuvent pas contourner le second facteur.

## Deux sémantiques

|  | Le callback reçoit | Le callback renvoie | Qui est affecté |
| --- | --- | --- | --- |
| `run` | Les arguments de l'événement | `null` / `true` : on continue, `false` : interruption | N'affecte que les callbacks suivants |
| `filter` | La valeur actuelle + les paramètres de contexte | `null` : pas de changement, toute autre valeur remplace | Le résultat reçu par le cœur |

Un callback `run` **ne peut renvoyer que `null`, `true` ou `false`**. Renvoyer une autre valeur — un tableau, une chaîne, etc. — lève une `UnexpectedValueException` et toute la requête répond 500 : c'est le piège le plus courant, une écriture comme `return $this->log(...)` est une erreur.

Les événements `run` peuvent être interrompus par défaut (le premier callback qui renvoie `false` stoppe tous les callbacks suivants). Dans un événement déclaré `abortable: false`, renvoyer `false` lève directement une `RuntimeException`.

## Déclaration dans le manifeste

Trois façons de l'écrire ; la priorité par défaut est 10, plus le nombre est petit, plus le callback s'exécute tôt :

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

On peut aussi le déclarer dans le code (dans `boot`) :

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

Ce qui peut s'exprimer dans le manifeste n'a pas besoin de code : un enregistrement fait dans le code est plus difficile à repérer — pour le diagnostiquer, il faut chercher à deux endroits.

## Retirer ou remplacer les callbacks d'un autre plugin

Les plugins n'ont pas besoin de modifier le code des autres : celui qui est chargé le plus tard peut retirer ce que l'autre a branché :

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` renvoie si le retrait a vraiment abouti. Les anciens noms enregistrés par un alias (`Hooks::alias()`) sont pris en compte aussi : pas besoin de les retirer aux deux endroits.

Remplacer un comportement du cœur consiste à brancher sa propre implémentation sur `Hooks::EARLY`, puis à retirer le callback du cœur avec `remove()`. L'origine des callbacks du cœur est marquée `core` ; `php bin/nomen hooks` montre qui est branché sur chaque événement.

Constantes de priorité : `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Les nombres bruts fonctionnent aussi.

## Déterminer le contexte dans un callback

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)` : le nombre de déclenchements dans la requête en cours, y compris celui qui a été interrompu.
- `Hooks::doing($event)` : indique si l'on est actuellement dans la pile de callbacks de cet événement (utile en cas de déclenchement imbriqué).
- `Hooks::current()` : le nom de l'événement en cours d'exécution ; hors d'un callback, renvoie `null`.

## all : un hook qui observe tous les événements

Pour déboguer, suivre des événements ou collecter des statistiques, inutile d'en brancher un sur chaque événement :

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

Il est appelé avant chaque déclenchement d'événement et reçoit le nom de l'événement ainsi que le tableau d'arguments. **La valeur de retour est toujours ignorée** ; il ne peut pas non plus interrompre — pour modifier une valeur, branchez-vous sur l'événement précis. `all` lui-même ne déclenche pas à nouveau `all` : pas de récursion.

## Écrire un filter

Le premier argument est la valeur actuelle, les arguments suivants sont le contexte :

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

Renvoyer `null` signifie « ne rien modifier ». Pour « laisser les autres modifier d'abord, puis clore moi-même », mettez un `priority` plus grand.

**La valeur de retour d'un `filter` est utilisée telle quelle** : quand vous injectez des chaînes dans des hooks comme `meta.tags` ou `layout.head`, les entrées utilisateur qu'elles contiennent doivent être échappées par vos soins, avec `htmlspecialchars()`.

## Quelques hooks courants

### `auth.notice` / `homepage.sections` : injecter du contenu dans les pages

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` s'applique sous l'en-tête des pages de connexion et d'inscription, sur les deux chemins de rendu, PHP et Vue : c'est l'endroit le plus simple pour « afficher une annonce ». `homepage.sections` est un tableau : renvoyez un tableau de fragments HTML, ils seront ajoutés au corps de la page d'accueil par défaut.

### `nav.items` : ajouter des liens à la navigation

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

La mise en page PHP et l'enveloppe Vue partagent ce résultat : ajoutez-le une fois et il apparaît des deux côtés. `href` doit être une adresse interne du site ou une adresse absolue complète.

### `user.registered` / `user.login.succeeded` : journaliser de votre côté

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

Un callback `run` **sans valeur de retour** équivaut à renvoyer `null` ; n'écrivez aucune autre expression que `return true;`.

### `meta.tags` : ajouter des balises meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Les clés commençant par `og:` sont émises avec `property`, les autres avec `name`. Les valeurs sont échappées une fois.

### `oauth.authorize.quick` : sauter la page de confirmation

C'est un hook de stratégie produit ; le premier argument qu'il reçoit est `null` :

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

La chaîne renvoyée est envoyée à la partie intégratrice comme paramètre `spicallogin` : n'y mettez donc aucune information utilisateur. La logique de décision doit être écrite clairement par vos soins ; renvoyer `null` par défaut est le plus sûr.

Les applications déjà autorisées sont redirigées directement (l'utilisateur a déjà cliqué sur « accepter ») ; celles qui ne sont pas encore autorisées affichent d'abord une page intermédiaire (animation de coche) puis soumettent automatiquement. La page intermédiaire ne porte pas `spicallogin`, pour éviter que la partie intégratrice affiche encore une invite.

### `oauth.authorize.quick.settings` : l'entrée des paramètres de la page intermédiaire

La page intermédiaire affiche la mention « vous pouvez désactiver la connexion rapide à tout moment dans les paramètres » ; ce hook décide où pointe le lien :

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

Il n'est déclenché que lorsque `oauth.authorize.quick` a accordé la connexion rapide et qu'une page intermédiaire doit être rendue. Le cœur ne fige l'adresse d'aucune page de paramètres de plugin.

### `oauth.scopes` : le plugin ajoute ses propres scopes

Renvoyez la table complète « scope =\> description affichée sur la page d'autorisation ». Le cœur intègre `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` ; le plugin ajoute simplement ses propres entrées. La page d'autorisation, l'enregistrement des applications et le document de découverte OIDC les lisent tous ensemble :

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

Le scope ne régit que « peut-on y accéder » ; les données doivent être ajoutées par vos soins dans `userinfo.claims` (`/api/userinfo`) ou `oidc.claims` (id\_token). Côté application, ce scope doit aussi être coché lors de l'enregistrement, sinon il sera écarté dans la requête d'autorisation.

## Contrôle des risques de connexion / inscription : `auth.login.pre` / `auth.register.pre`

Ce sont des hooks « qui bloquent d'abord » ; ils renvoient un tableau :

| Clé | Description |
| --- | --- |
| `decision` | `allow` (autoriser), `block` (refuser), `challenge` (exiger une vérification humaine), `degraded` (le service dépendant est indisponible) |
| `message` | Le texte final affiché à l'utilisateur ; s'il est vide, le cœur utilise son texte de repli intégré |
| `payload` | Uniquement fusionné dans la réponse d'échec AJAX, pour que le front-end le traite lui-même (par exemple déclencher une preuve de travail) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` couvre le mot de passe, le code de vérification par e-mail et la connexion via un tiers ; `auth.register.pre` couvre la page d'inscription du cœur et la première création de compte via un tiers. `context` fournit `identifier`, `accounts` (seulement `id` / `username` / `email`), `ip` et `user_agent`, **pas de mot de passe**. Renvoyer `challenge` fera exiger un CAPTCHA d'image à la tentative suivante de ce client.

Quand le service de contrôle des risques est lui-même indisponible, choisissez explicitement une stratégie : renvoyer `allow` (autoriser) ou `degraded` (refuser en indiquant que le service est indisponible). Ne laissez pas une exception s'échapper hors du hook : elle mettrait la connexion de tout le monde en erreur 500.

Pour enregistrer le nombre de tentatives échouées et rapporter les résultats du contrôle des risques, utilisez `auth.login.failed` (`message, userId, context`). Pour une connexion réussie, utilisez `user.login.succeeded` ; pour une inscription réussie, `user.registered`.

`auth.page` (`page, context`) est déclenché avant le rendu des pages de connexion, d'inscription et de clé temporaire ; il convient pour poser un cookie d'appareil ou préinitialiser l'état du défi. Il ne s'exécute que lorsque ces pages sont réellement rendues, pas à chaque requête.

## Intercepter le flux du mot de passe / de la récupération : `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

Ces trois hooks utilisent la même forme de décision que le contrôle des risques de connexion, mais **sans `challenge`** : le flux du mot de passe et celui de la récupération n'ont pas d'entrée de vérification humaine. `decision` ne peut être que `allow` (autoriser), `block` (stopper cette opération) ou `degraded` (le service dépendant est indisponible) ; `message` est le texte final, et `payload` n'est fusionné que dans la réponse d'échec AJAX.

`user.password.change.pre` est déclenché avant l'écriture du nouveau hash du mot de passe ; il couvre quatre points d'entrée, à distinguer via `context.source` : `settings` (changement de mot de passe depuis la page des paramètres), `recovery` (changement de mot de passe dans le flux de récupération), `email_code` (réinitialisation par code de vérification par e-mail), `admin` (réinitialisation par un administrateur, qui fournit en plus `admin_id` / `admin_username`). `context.new_password` est le **nouveau mot de passe en clair**, adapté à la comparaison avec les mots de passe faibles ou les bases de fuites ; le plugin doit veiller à ne pas l'écrire dans les journaux. Les vérifications du cœur — longueur, confirmation et ancien mot de passe — sont toutes terminées avant ; le plugin n'intercepte que le cas « la validation est passée, mais la stratégie ne le permet pas ».

`recovery.submit.pre` est déclenché avant l'écriture de la demande de récupération en base et l'envoi des notifications ; `context` contient `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` et `user_agent`. S'il bloque, on revient à la page de demande en conservant le contenu déjà rempli, et aucun ticket n'est créé.

`recovery.review.pre` est déclenché avant que l'administrateur approuve, rejette ou renvoie le lien de récupération ; `context.action` vaut `approve` / `reject` / `resend`, et il fournit aussi `request` (la ligne du ticket), `user` (la ligne du compte), `admin_id`, `admin_username` et `note`. Il convient aux stratégies de site comme « les tickets à haut risque doivent être revus par deux personnes ».

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## Vérification humaine : `auth.human_check`

Si le site veut remplacer le CAPTCHA arithmétique du cœur par une preuve de travail (PoW), un défi tiers ou une solution de ce genre, utilisez ce filter :

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required` : faut-il un CAPTCHA cette fois ; à `false`, la page n'affiche pas de champ de saisie.
- `verified` : le plugin a déjà effectué la vérification humaine ; à `true`, le cœur ne valide plus le CAPTCHA.
- `context.page` vaut `login` / `register`, et `context.stage` vaut `render` (rendu de la page) / `verify` (à la soumission).
- La valeur par défaut est le comportement d'origine du cœur : pour la connexion, décision selon la fréquence par adresse IP ; pour l'inscription, toujours exigé. Toute valeur qui n'est pas un tableau, ou toute exception, est traitée comme la valeur par défaut.

## SEO et en-têtes de réponse

### `meta.robots` : contrôler le noindex

Renvoyez un tableau de directives. La mise en page de l'administration est déjà `noindex, nofollow` par défaut ; pour les autres pages, décidez selon le chemin :

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

Les directives sont assemblées en `<meta name="robots" content="noindex, nofollow">` ; un tableau vide signifie que cette balise n'est pas émise. `meta.tags` peut aussi modifier `robots`, mais `meta.robots` est plus explicite : préférez-le lorsque la décision se fait selon le chemin.

### `http.headers` : les en-têtes de réponse comme CSP ou HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` vaut `view` / `json` / `redirect`. Un tableau de valeurs est envoyé en plusieurs en-têtes du même nom ; les sauts de ligne dans les noms et les valeurs d'en-tête sont supprimés.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`) : avant la sortie du HTML complet de la page ; adapté à l'injection d'un script d'analyse ou à la modification uniforme des liens.
- `robots.txt` (`body`) : renvoie le corps complet ; on peut y ajouter des `Disallow`.
- `sitemap.xml` (`xml`) : renvoie le XML complet.

## Cycle de vie des requêtes

Ces hooks ne s'occupent d'aucune fonction précise ; ils offrent des points d'insertion sur **la requête elle-même** :

| Hook | Type | Paramètres | Usage |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Avant la correspondance des routes ; renvoyer `false` indique que vous avez déjà émis une réponse, plus de correspondance |
| `route.not_found` | run | `method, path` | Aucune route ne correspond, avant le 404 uniforme ; renvoyer `false` indique que vous avez traité la requête |
| `api.request` | filter | `params` | Après la fusion des paramètres de `/nomen-api`, avant leur validation ; les paramètres peuvent être modifiés |
| `api.response` | filter | `data` | Avant l'encodage de la réponse normale de `/nomen-api` |

`request.before` convient à une page de maintenance, à une interception par adresse IP ou à une redirection de tout le site ; `route.not_found` convient aux liens permanents personnalisés et aux redirections d'anciennes adresses. Quand ils renvoient `false`, **vous devez émettre la réponse vous-même** (`Response::redirect()` / `Response::view()` / `echo` conviennent tous), sinon le visiteur verra un 200 vide.

## Notifications de changement de compte

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) et `user.deleted` (`userId, username, email`) sont déclenchés après la réussite de l'action correspondante. `source` vaut `settings` / `recovery` / `email_code` ; utilisez-le quand vous devez distinguer l'origine du changement de mot de passe. Le hook d'avatar fournit le nom de fichier, sans le préfixe `/assets/avatars/`. Ces hooks s'exécutent après l'écriture en base ; celui de suppression de compte, avant la suppression.

## Les hooks de votre plugin

Un plugin peut aussi ouvrir ses propres hooks, auxquels d'autres plugins peuvent se brancher. Déclarez-les d'abord dans `plugin.json` :

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

Une valeur sous forme de chaîne est une simple description ; sous forme d'objet, elle peut porter `type` (`run` / `filter`), `args` et `since`.

Règles :

- Le nom d'un hook doit commencer par le slug du plugin suivi d'un point (`bookmarks.`) ; le cœur consigne un journal et ignore les noms non conformes.
- La déclaration n'est qu'un enregistrement ; pour réellement déclencher, on appelle `Hooks::run()` / `Hooks::filter()` :

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- On peut aussi l'enregistrer par le code dans `boot`, l'effet est le même :

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Les autres plugins s'y abonnent comme à un hook ordinaire, que ce soit dans la section `hooks` du manifeste ou dans `boot`.
- `php bin/nomen hooks` liste le catalogue des hooks du cœur (types, paramètres), les listeners **au moment de l'exécution**, les hooks déclarés par les plugins et ceux qui sont dépréciés ; `php bin/nomen hooks bookmarks.saved` montre le type, les paramètres et les listeners d'un hook précis. Le catalogue du cœur provient de `src/HookCatalog.php` ; docgen le génère à partir de `hooks.json`, et la CI vérifie qu'il n'est pas périmé.

### Renommer et déprécier : `Hooks::alias()`

Pour renommer un hook, ne supprimez pas directement l'ancien nom — les anciens plugins échoueraient en silence. Ajoutez un alias :

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Les deux directions fonctionnent : quand le nouveau nom est déclenché, les anciens listeners s'exécutent ; quand l'ancien nom est déclenché, les nouveaux listeners s'exécutent aussi. La première utilisation de l'ancien nom écrit un avis de dépréciation dans `error_log`. **Les paramètres doivent rester compatibles** : un alias ne change que le nom, pas l'ordre ni le sens des paramètres.

## Tous les hooks

La liste complète, groupée par domaine (types, paramètres, moments, fichiers déclencheurs), se trouve dans [la référence des hooks](../hooks/index.nomen). Ce document est généré ; si un hook est supprimé dans le code sans que la documentation suive, la CI signalera une erreur.

## Débogage

Vérifiez d'abord que le plugin est chargé :

```bash
php bin/nomen plugins list
```

Vérifiez ensuite que le hook est bien enregistré. Le plus rapide est d'écrire temporairement en première ligne de votre callback :

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` écrit dans le journal d'erreurs du serveur, sans apparaître sur la page. Pensez à le supprimer après le débogage.

Si un hook ne prend pas effet sur une page rendue par Vue, commencez par déterminer quel chemin de rendu est concerné : `auth.notice` passe par les deux chemins ; la série `admin.*` n'affecte que les données renvoyées par `/api/admin/*` ; le cache de la page ou l'état du front-end peuvent donner l'impression qu'il ne prend pas effet.
