<h1>API send-code sign-in</h1>

API send-code sign-in is a bundled plugin (`plugins/api-code/`), **not enabled by default**. It registers a new sign-in method: the user binds an identifier (phone number, email, or anything your API can reach), and at sign-in the site sends the verification code through the HTTP endpoint you configure — enter the code and you're in. SMS gateways, API mail services and self-hosted webhooks all work.

## Enabling

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

If the plugin is installed but no sending endpoint is configured, this method **does not appear** on the sign-in page; it only occupies a `/api-code` page. The configuration lives in `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "your-token" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "SMS verification code",
    "base_path": "/api-code"
}
```

| Key | Description |
| --- | --- |
| `url` | **Required**. The method only shows on the sign-in page when this is non-empty; clearing it switches the method off |
| `method` | `POST` (default) or `GET`. In GET mode put `{{identifier}}` / `{{code}}` into the URL yourself; values are URL-encoded |
| `headers` | sent as-is; secrets go here — don't commit them into the repository |
| `body` | POST body template; `{{identifier}}` and `{{code}}` are replaced literally; the Content-Type is declared by you in headers |
| `timeout` | seconds, 1–15, default 5 |
| `label` | name shown on the sign-in page; defaults to the dictionary key "API verification code" |
| `base_path` | the plugin page address, default `/api-code`; can also be changed in the admin "Mounts" |

A 2xx response counts as a successful send; the plugin doesn't parse the gateway's response body. **Cloud-provider APIs with request signing** (HMAC-signed SMS from Alibaba Cloud or Tencent Cloud, that kind of thing) don't fit this generic template — wrap them in your own forwarding service instead.

## Binding

After signing in, the user visits `/api-code`: add an identifier → receive a code and confirm → binding succeeds. Binding itself also requires passing a verification code, so only identifiers that can really be reached get bound. Each account can bind at most 5; the first one automatically becomes the primary identifier; the primary identifier can be changed, and when one is deleted the oldest remaining one takes over automatically.

An identifier is globally unique and points to exactly one account — at sign-in there is no "pick an account" ambiguity.

## Sign-in

The sign-in page shows an "API verification code" (or the name you configured) option. Enter the identifier → receive the code → enter the code → signed in. The flow matches email-code sign-in: two-step verification applies when due, and unactivated accounts still land on the activation page.

## Security behavior

- Codes are stored only as hashes, valid for 10 minutes, and invalidated after 5 wrong attempts; resending replaces the old code.
- Send rate limit: one per identifier per 60 seconds, 10 per IP per hour (relies on Redis; when Redis is unavailable the request passes, matching the core policy).
- The sign-in page does not distinguish "identifier exists or not"; an unbound identifier gets the same "sent" message, avoiding account enumeration.
- A failed send only writes to the log; the gateway state is never exposed in the interface.

## License

Apache-2.0; see [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) in the plugin repository.
