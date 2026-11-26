#!/bin/sh
set -eu
if [ -n "${RAILWAY_ENVIRONMENT_ID:-}" ] && [ "${RAILWAY_VOLUME_MOUNT_PATH:-}" != "$BRIGHT_CRM_DATA" ]; then
    echo "Attach a persistent volume at $BRIGHT_CRM_DATA before starting the CRM." >&2
    exit 1
fi
install -d -o www-data -g www-data -m 700 "$BRIGHT_CRM_DATA"
port="${PORT:-80}"
sed -i "s/^Listen 80$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
