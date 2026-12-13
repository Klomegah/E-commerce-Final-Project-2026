#!/bin/bash
set -euo pipefail

download_dir="${ASK_DOWNLOAD_DIR:-/var/www/html/downloads}"
if [[ "$download_dir" != /* ]]; then
    echo "ASK_DOWNLOAD_DIR must be an absolute path." >&2
    exit 1
fi
mkdir -p "$download_dir"
chown www-data:www-data "$download_dir"

port="${PORT:-10000}"
sed -i "s/Listen 80/Listen ${port}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
