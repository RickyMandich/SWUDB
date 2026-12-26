#!/bin/sh
set -e

# Rinfresca public/build con gli asset compilati nell'immagine (vedi Dockerfile),
# così un bind mount/volume su quel path in dev non serve mai asset "vecchi".
# Innocuo in produzione: se non c'è mount, sovrascrive con lo stesso contenuto.
if [ -d /opt/build-assets ]; then
    rm -rf /var/www/html/public/build/*
    cp -a /opt/build-assets/. /var/www/html/public/build/
fi

# Niente "chown -R" su tutto storage: storage/app contiene migliaia di immagini e riassegnarle a ogni
# avvio costa disco e CPU. Le scrive www-data, quindi basta che le cartelle siano sue.
chown -R www-data:www-data \
    /var/www/html/storage/framework \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache
find /var/www/html/storage/app -type d -exec chown www-data:www-data {} +

exec "$@"