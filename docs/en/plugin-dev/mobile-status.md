<h1>Mobile status and phone confirmation</h1>

Status that mobile clients poll (such as sign-in requests waiting for confirmation) comes from one endpoint, `GET /api/mobile/status`. Plugins add their own sections through the `mobile.status` hook. The core only defines the envelope and depends on no plugin.

## Endpoints

| Endpoint | Purpose |
| --- | --- |
| `GET /api/mobile/status` | Aggregate mobile status; plugins return sections |
| `POST /api/mobile/device-token` | An app server trades its OAuth access token for a long-lived device token |

`/api/mobile/status` accepts two kinds of authentication:

- `Authorization: Bearer <access token>`: an OAuth access token or device token carrying the `mobile.status` scope.
- Same-origin browser session: used by a confirmation page; only checked when no Bearer token is present.

The `access_token` query parameter is not accepted. A missing token returns 401; a token without `mobile.status` returns 403 with `missing_scope: ["mobile.status"]` so the client can re-authorize. Responses carry `Cache-Control: no-store` and are rate-limited per token/session; over the limit returns 429 with `poll_after`.

## Response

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

`poll_after` is in seconds. The top-level value is the idle suggestion (default 15); a section can ask for a smaller value when it has work (for example 1–2 while requests are pending), and clients use the smallest value present. Plugins omit their section when there is nothing to report; with no `mobile.status` listeners the response still has `ok` and empty `sections`. If one callback throws, only its own section is missing. If the whole response exceeds 64 KB, sections are dropped from the end and `truncated: true` is added.

## Scopes

The core scope table contains `mobile.status` (medium risk). Plugins register their own scopes through `oauth.scopes`; a section that reads sensitive data must check `context.scopes` for its own scope, not just the base `mobile.status` scope — otherwise a token issued before the plugin was installed would automatically see the new data.

## The mobile.status hook

With the regular `Hooks::filter`, one callback throwing would abort the whole chain; status aggregation isolates each callback. It is equivalent to `Hooks::filterIsolated('mobile.status', [], $context)`:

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

`$context` contains `user_id`, `scopes` (scopes granted to the token; all scopes for session auth), `via` (`token` / `session`), `client_id`, `user_agent`, and `ip`. Rules:

- Read-only, no side effects, JSON-serializable; the section key is the plugin slug.
- Do not put writes in the status endpoint (approve/cancel still use the plugin's own POST endpoints).
- The status response is never cached across requests.

## Device tokens

A mobile app usually cannot call the ID site directly after login. Its server can trade its own access token for a longer-lived device token carrying specific scopes:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Returns `token` (used the same way in `Authorization: Bearer`), `token_type`, `expires_in`, and `scope`. If `scope` is omitted, all scopes of the parent token are used; requested scopes must already belong to the parent token, and missing ones return 403 + `missing_scope`. Lifetime is controlled by `device_token_ttl` in `config/app.php` (30 days by default); device tokens live in the same table as regular access tokens and can be revoked the same way.

## Polling discipline

- Poll only in the foreground; stop when the page is hidden or the app goes to the background, and check once on return.
- Idle: use the top-level `poll_after` (15 seconds by default). While requests are pending, use the section's value (usually 1–2 seconds).
- On 429 back off according to `poll_after` / `Retry-After`; back off on failures too.
- There is no push. A phone with neither the page nor the app open receives nothing; keep QR login or another fallback on the computer's login page.

## Reference implementation

The bundled `device-login` plugin is a complete example: on the computer, `/device-login/start` takes the account and shows a two-digit code; on the phone, `/device-login/confirm` or an app polls with a token carrying the `mobile.status` + `device-login` scopes and approves or cancels via `POST /device-login/approve` / `deny`.
