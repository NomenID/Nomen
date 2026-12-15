#!/bin/sh
set -eu

DATA_DIR="${NOMEN_DATA:-/var/lib/nomen}"
APP_DIR="/var/www/html"

mkdir -p "$DATA_DIR/uploads/logos"

if [ -f "$DATA_DIR/installed.php" ] && [ ! -f "$APP_DIR/config/installed.php" ]; then
    cp "$DATA_DIR/installed.php" "$APP_DIR/config/installed.php"
fi
if [ -f "$DATA_DIR/plugins.php" ] && [ ! -f "$APP_DIR/config/plugins.php" ]; then
    cp "$DATA_DIR/plugins.php" "$APP_DIR/config/plugins.php"
fi

rm -rf "$APP_DIR/public/uploads"
ln -s "$DATA_DIR/uploads" "$APP_DIR/public/uploads"

if [ ! -f "$APP_DIR/config/installed.php" ] && [ "${NOMEN_AUTO_INSTALL:-1}" != "0" ]; then
    php /usr/local/bin/nomen-auto-install.php
fi

chown -R www-data:www-data "$DATA_DIR" "$APP_DIR/config" "$APP_DIR/database"

if [ -f "$APP_DIR/config/installed.php" ]; then
    (
        while true; do
            sleep 60
            su -s /bin/sh www-data -c "cd $APP_DIR && php bin/nomen schedule run" >/dev/null 2>&1 || true
        done
    ) &
    (
        while true; do
            su -s /bin/sh www-data -c "cd $APP_DIR && php scripts/mail-drain.php" >/dev/null 2>&1 || true
            sleep 60
        done
    ) &
fi

exec "$@"
