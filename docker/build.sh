#!/bin/bash
set -e

if ! [[ -d ../logs/apache ]]; then
    mkdir -p ../logs/docker/apache
fi

if ! [[ -d ../logs/mysql ]]; then
    mkdir -p ../logs/docker/mysql
fi

if ! [[ -d ../logs/php ]]; then
    mkdir -p ../logs/docker/php
fi

if ! [[ -d ../database ]]; then
    mkdir ../database
fi

docker-compose up -d --build

# The temporary server used during first-time setup doesn't accept TCP connections, so this waits for setup to finish
echo "Waiting for MariaDB..."
for attempt in {1..60}; do
    if docker exec ether_mysql mariadb-admin ping --host=127.0.0.1 --silent > /dev/null 2>&1; then
        break
    fi
    sleep 2
done

docker exec ether_mysql /docker-entrypoint-initdb.d/create-test-database.sh

docker exec ether_apache chown -R root:www-data /usr/local/apache2/logs
docker exec ether_php chown -R root:www-data /usr/local/etc/logs
