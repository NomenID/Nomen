<h1>Error handling</h1>

There is only one principle: **the error-reporting step itself must not blow up again**. So the error page does not read the language pack, does not read the skin and does not query the database — if any of those three is broken, you still see a human sentence instead of a blank screen.

## The error page

`src/ErrorPage.php` handles every exit:

| Entry | Trigger |
| --- | --- |
| `Response::error($code, $message)` | A controller reports an error on its own |
| `set_exception_handler` | An uncaught exception |
| `register_shutdown_function` | A real fatal error (out of memory, parse error) |

It first discards whatever half-rendered HTML sits in the buffer and then renders, so you never see "a page rendered halfway + a block of red text underneath".

`Response::error()` supports these codes: `400` `403` `404` `405` `429` `500` `503`. Call it directly from plugins:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Always return 404 for unauthorized access, not 403**: 403 is equivalent to confirming "this record exists", which can be used for probing.

## The 500 error code

500 and above generate an 8-digit hexadecimal code that is written both into the error log and onto the page:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Have the user report this code to you; `grep 3f9a1c7e` locates that occurrence. 4xx responses do not generate a code (they are normal refusals, not failures).

## APP\_DEBUG

With `APP_DEBUG=1` in `.env`, the 500 page includes the exception type, message, file and line, and the stack trace; with it off, only the code is shown.

**Never enable it in production.** It exposes file paths and internal structure. It is handy for local debugging; check once before delivery:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Logging

Everything goes through `error_log()` into the PHP-FPM error log (on BaoTa setups, `/www/wwwlogs/<domain>.error.log`). Prefixes in square brackets make grepping easy:

| Prefix | Source |
| --- | --- |
| `[nomen]` | Core errors |
| `[Plugins]` | Plugin loading, hook registration |
| `[SECURITY]` | Configuration problems like a missing pepper |
| `[Session]` / `[redis]` | Session backend fallback |

For debugging inside plugins, write the same way:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Do not write user data into logs**: emails, privacy beyond IPs, tokens and password hashes all stay out. Logs are seen by operators, get backed up and get pasted around.

## Common error codes

| Code | When to use |
| --- | --- |
| 400 | Invalid arguments (not a missing CSRF — that one follows whatever 419/403 semantics you decide) |
| 403 | We clearly know who the requester is, but they lack permission |
| 404 | The resource does not exist, or you do not want to reveal whether it exists |
| 405 | Wrong method (a GET endpoint hit by POST) |
| 429 | Rate limited (the response header carries `Retry-After`) |
| 500 | A problem in code / configuration |
| 503 | Maintenance, or a dependency is unavailable |

## Blank / half pages

| Symptom | What to check first |
| --- | --- |
| Pure white, no output at all | The PHP fatal error was caught by the shutdown handler, but the log should have a `[nomen] [xxxx]` entry |
| Half a page, then it stops | A template `require`d a file that does not exist, or `exit` terminated early |
| 500 but no `[nomen]` in the log | Likely an error at the nginx / php-fpm layer (502, connection refused), not PHP |
| Chinese characters all turn into question marks | The database connection is not set to utf8mb4, or the file itself is not UTF-8 |

`php -l` only checks syntax; runtime errors (calling a method that does not exist, type mismatches) rely on the logs. PHP 8 is strict about types, so fallbacks like `$x ?? ''` must be present when they should be.

## Customizing the error page

The styles and copy of `ErrorPage` are built in and **do not go through the skin** (it displays even when the skin is broken). To change it you can only edit `src/ErrorPage.php` — not recommended in a publicly released project, since upgrades overwrite it. If you really want to brand it, change the static strings there; do not hook in a database.

## Checklist

- [ ] `APP_DEBUG` is off in production
- [ ] New `Response::error()` calls use an appropriate code (not 500 for everything)
- [ ] Unauthorized access returns 404
- [ ] The 500 code can be found in the logs
- [ ] No passwords, tokens or private keys in the logs
