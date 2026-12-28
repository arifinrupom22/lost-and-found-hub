#!/bin/sh
# Lost & Found Hub — container start script.
# Railway/Render give a PORT variable. Apache is configured for 80 by default,
# so we switch the listening port when PORT is set.
set -e

PORT="${PORT:-80}"

sed -ri "s/^Listen 80$/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

echo "Starting Lost & Found Hub on port ${PORT}"

exec apache2-foreground
