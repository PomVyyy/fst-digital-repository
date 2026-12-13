#!/bin/sh
set -e

PORT="${PORT:-80}"

rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/uploads/documents /var/www/html/database/sessions
chown -R www-data:www-data /var/www/html/uploads /var/www/html/database

exec apache2-foreground
