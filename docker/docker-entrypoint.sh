#!/bin/sh
set -e
if [ -n "$PORT" ]; then
    sed -i -E "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
    for f in /etc/apache2/sites-enabled/000-default.conf /etc/apache2/sites-available/000-default.conf; do
        if [ -f "$f" ]; then
            sed -i -E "s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/" "$f"
        fi
    done
fi
exec apache2-foreground
