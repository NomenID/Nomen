<h1>Official plugins</h1>

Six ship with the release package: `pages`, `open-platform`, `geoip`, `totp-qr`, `search` and `api-code`. The other two (`quick-central-login` and `site-notice`) aren't in the package; install them yourself as needed.

Every plugin is **its own repository, Apache-2.0**, on its own release cadence independent of the core. Enabling works the same way for all: put the directory into `plugins/`, and add the name to `enabled` in `config/plugins.php`.

| Plugin | Enabled by default | What it does | Extra requirements |
| --- | --- | --- | --- |
| [pages](pages.nomen) | Yes | On-site documentation: write Markdown pages inside the site | None |
| [open-platform](open-platform.nomen) | Yes | Developer portal: let others create OAuth apps self-service | None |
| [geoip](geoip.nomen) | Yes | Look up country / location by IP | **You must install geoip2 and the mmdb yourself** |
| [totp-qr](totp-qr.nomen) | Yes | Draw the two-step verification QR code in the browser | None |
| [search](search.nomen) | **No** | Site search | Optional external engine |
| [api-code](../api-code.nomen) | **No** | Identifier binding + code-based sign-in via an HTTP endpoint | An HTTP endpoint that can send codes |
| [quick-central-login](quick-central-login.nomen) | Not in the package | Skip-consent sign-in for first-party apps | Core ≥ 1.3.2 |
| [site-notice](site-notice.nomen) | Not in the package | Notice bar on the sign-in page | Core ≥ 1.5.0 |

## Installing one that isn't in the package

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

Then add it to `enabled` and run:

```bash
php bin/nomen plugins list      # 确认是「启用」不是「启用但加载失败」
```

## Three general troubleshooting steps

1. `php bin/nomen plugins list` — did it load, and what condition skipped it (version / PHP extension).
1. Check `error_log`; a failed plugin load writes a line with the reason.
1. Check the plugin's pages: the `mounts` paths and `specialPages` slugs in its manifest.

The most common skip reason is `requires.Nomen` not being satisfied. If a plugin suddenly "stops responding" after a core upgrade, check this first.
