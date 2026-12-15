# Docker

Nomen 1.20.2 as a single container: Apache + PHP 8.2, SQLite by default.

## Start

    docker compose up -d --build

Open http://localhost:8080. On first start the entrypoint runs the installer with the values below. When `NOMEN_ADMIN_PASSWORD` is empty a random password is generated, printed in `docker compose logs nomen`, and saved to `admin-password.txt` in the data volume.

Everything that must survive a container rebuild lives in the `nomen-data` volume (`/var/lib/nomen`): the SQLite database, `installed.php`, `plugins.php`, uploads and the generated password.

## MySQL

    docker compose -f docker-compose.mysql.yml up -d --build

Set the same database password in `DB_PASS` and in the `db` service environment.

## Environment

| Variable | Default | Notes |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8080` | Public address of the site. Set this to your real URL. |
| `NOMEN_ADMIN_USER` | `admin` | 3-32 lowercase letters, digits or underscores. |
| `NOMEN_ADMIN_EMAIL` | `admin@nomenid.org` | Admin account email; reserved example domains are rejected. |
| `NOMEN_ADMIN_PASSWORD` | empty | At least 8 characters with letters and digits; empty generates one. |
| `NOMEN_PLUGINS` | `open-platform,pages,qr-login` | Comma-separated plugin directory names. |
| `APP_LANGUAGE` | `zh-hans` | Default interface language slug. |
| `BRAND_NAME` | `Nomen` | Site name. |
| `SUPPORT_EMAIL` | empty | Shown to users on sign-in and recovery pages. |
| `ADMIN_NOTIFY_EMAIL` | empty | Recipient for admin notification mail. |
| `DB_DRIVER` | `sqlite` | `sqlite`, `mysql` or `mariadb`. |
| `DB_PATH` | `/var/lib/nomen/nomen.sqlite` | SQLite file; other database fields are ignored. |
| `DB_HOST` `DB_PORT` `DB_NAME` `DB_USER` `DB_PASS` | `127.0.0.1` `3306` `nomen` `nomen` empty | MySQL / MariaDB connection. |
| `NOMEN_AUTO_INSTALL` | `1` | Set to `0` to skip auto-install and open the web installer at `/nomen-install/`. |
| `NOMEN_UPDATE_FEED` | `off` in compose | In-place updates inside the container are off; update the image instead. |
| `FEATURE_GUARDIANS`, `FEATURE_COUNTRY` | off | Optional features. |

## Build arguments

| Argument | Default | Notes |
| --- | --- | --- |
| `NOMEN_VERSION` | `1.20.2` | Release package version downloaded from `dl.caellab.com`. |
| `NOMEN_SHA256` | empty | When set, the downloaded package is verified before extraction. |

## Upgrading

Build the image with the new `NOMEN_VERSION` and replace the container. The volume keeps `config/installed.php`, `plugins.php`, uploads and the database. After a version jump run the migrations once:

    docker compose exec nomen php bin/nomen upgrade

In-panel automatic updates are disabled (`NOMEN_UPDATE_FEED=off`); container files come from the image.

## Scheduled tasks

The entrypoint starts a background loop for `bin/nomen schedule run` and `scripts/mail-drain.php`; no cron setup is needed inside the container.
